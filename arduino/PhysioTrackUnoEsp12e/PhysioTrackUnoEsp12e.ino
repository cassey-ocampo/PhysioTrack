#include <SoftwareSerial.h>
#include <Wire.h>
#include <LiquidCrystal_I2C.h>
#include <Keypad.h>
#include <HX711.h>
#include <stdlib.h>
#include <string.h>

const float SENSOR_MOUNT_HEIGHT_CM = 109.0f;  // Set to the measured sensor-to-platform distance.
const float MAX_WEIGHT_KG = 200.0f;
const float HX711_CALIBRATION_FACTOR = 1.0f;
const bool HX711_IS_CALIBRATED = false;
const unsigned long NODE_SERIAL_BAUD = 9600;

const byte LOAD_CELL_DT_PIN = 2;
const byte LOAD_CELL_SCK_PIN = 3;
const byte ULTRASONIC_TRIG_PIN = 9;
const byte ULTRASONIC_ECHO_PIN = 10;

const byte KEYPAD_ROWS = 4;
const byte KEYPAD_COLUMNS = 4;
char keypadMap[KEYPAD_ROWS][KEYPAD_COLUMNS] = {
  {'1', '2', '3', 'A'},
  {'4', '5', '6', 'B'},
  {'7', '8', '9', 'C'},
  {'*', '0', '#', 'D'}
};
byte keypadRowPins[KEYPAD_ROWS] = {8, 7, 6, 5};
byte keypadColumnPins[KEYPAD_COLUMNS] = {4, 11, 12, 13};

SoftwareSerial nodeSerial(A0, A1);  // Uno RX, TX; TX must go through a divider.
LiquidCrystal_I2C lcd(0x27, 16, 2);
Keypad keypad = Keypad(
  makeKeymap(keypadMap),
  keypadRowPins,
  keypadColumnPins,
  KEYPAD_ROWS,
  KEYPAD_COLUMNS
);
HX711 scale;

char ageInput[4] = "";
byte ageInputLength = 0;
int age = 0;
float heightCm = 0.0f;
float weightKg = 0.0f;
float bmi = 0.0f;
bool heightSensorOk = false;
bool weightSensorOk = false;
bool resultsReady = false;
bool waitingForNewUser = false;
bool showSaveInstructions = false;
bool scaleReady = false;
unsigned long resultsPageChangedAt = 0;
int lastNodeStatusCode = 0;

char mapKey(char key)
{
  switch (key) {
    case 'D': return '1';
    case 'C': return '2';
    case 'B': return '3';
    case '1': return 'D';
    case '2': return 'C';
    case '3': return 'B';
    case '9': return '5';
    case '5': return '9';
    case '4': return '#';
    case '#': return '4';
    case '0': return '7';
    case '7': return '0';
    default: return key;
  }
}

char readMappedKey(char &rawKey)
{
  rawKey = keypad.getKey();
  if (rawKey == NO_KEY) {
    return NO_KEY;
  }

  const char mappedKey = mapKey(rawKey);
  Serial.print(F("Raw keypad key: "));
  Serial.print(rawKey);
  Serial.print(F(" | Mapped key: "));
  Serial.println(mappedKey);
  return mappedKey;
}

void clearAge()
{
  ageInputLength = 0;
  ageInput[0] = '\0';
  age = 0;
}

void showWelcome()
{
  lcd.clear();
  lcd.setCursor(0, 0);
  lcd.print(F("Welcome to"));
  lcd.setCursor(0, 1);
  lcd.print(F("PHYSIOTRACK"));
  Serial.println(F("Welcome to PhysioTrack."));
  delay(1200);
}

void showAgePrompt()
{
  lcd.clear();
  lcd.setCursor(0, 0);
  lcd.print(F("Enter age 1-120"));
  lcd.setCursor(0, 1);
  if (ageInputLength > 0) {
    lcd.print(F("Age "));
    lcd.print(ageInput);
    lcd.print(F(" #=Scan"));
  } else {
    lcd.print(F("#=Scan *=Clear"));
  }
}

float measureHeight()
{
  float totalDistanceCm = 0.0f;
  byte validReadings = 0;

  for (byte index = 0; index < 5; index++) {
    digitalWrite(ULTRASONIC_TRIG_PIN, LOW);
    delayMicroseconds(2);
    digitalWrite(ULTRASONIC_TRIG_PIN, HIGH);
    delayMicroseconds(10);
    digitalWrite(ULTRASONIC_TRIG_PIN, LOW);

    const unsigned long duration = pulseIn(ULTRASONIC_ECHO_PIN, HIGH, 30000UL);
    if (duration > 0) {
      const float distanceCm = duration * 0.0343f / 2.0f;
      if (distanceCm > 2.0f && distanceCm < SENSOR_MOUNT_HEIGHT_CM) {
        totalDistanceCm += distanceCm;
        validReadings++;
      }
    }

    delay(60);
  }

  if (validReadings == 0) {
    return -1.0f;
  }

  const float measuredHeightCm = SENSOR_MOUNT_HEIGHT_CM - (totalDistanceCm / validReadings);
  if (measuredHeightCm < 50.0f || measuredHeightCm > 300.0f) {
    return -1.0f;
  }

  return measuredHeightCm;
}

float measureWeight()
{
  if (!HX711_IS_CALIBRATED || !scaleReady || !scale.is_ready()) {
    return -1.0f;
  }

  const float measuredWeightKg = scale.get_units(10);
  if (measuredWeightKg < 1.0f || measuredWeightKg > MAX_WEIGHT_KG) {
    return -1.0f;
  }

  return measuredWeightKg;
}

float calculateBmi(float measuredWeightKg, float measuredHeightCm)
{
  const float heightMeters = measuredHeightCm / 100.0f;
  return measuredWeightKg / (heightMeters * heightMeters);
}

void showResultsPage()
{
  lcd.clear();
  lcd.setCursor(0, 0);

  if (heightSensorOk && weightSensorOk) {
    lcd.print(F("W"));
    lcd.print(weightKg, 1);
    lcd.print(F(" H"));
    lcd.print(heightCm, 1);
  } else if (weightSensorOk) {
    lcd.print(F("Weight "));
    lcd.print(weightKg, 1);
    lcd.print(F(" kg"));
  } else if (heightSensorOk) {
    lcd.print(F("Height "));
    lcd.print(heightCm, 1);
    lcd.print(F(" cm"));
  }

  lcd.setCursor(0, 1);
  if (showSaveInstructions) {
    lcd.print(F("A=Save B=Rescan"));
  } else if (heightSensorOk && weightSensorOk) {
    lcd.print(F("BMI "));
    lcd.print(bmi, 1);
    lcd.print(F(" A/B"));
  } else {
    lcd.print(F("A=Save B=Rescan"));
  }

  resultsPageChangedAt = millis();
}

void printResultsToSerial()
{
  Serial.println(F("----- PHYSIOTRACK SCAN -----"));
  Serial.print(F("Age: "));
  Serial.println(age);
  Serial.print(F("Height: "));
  if (heightSensorOk) {
    Serial.print(heightCm, 1);
    Serial.println(F(" cm"));
  } else {
    Serial.println(F("sensor reading failed"));
  }
  Serial.print(F("Weight: "));
  if (weightSensorOk) {
    Serial.print(weightKg, 1);
    Serial.println(F(" kg"));
  } else {
    Serial.println(HX711_IS_CALIBRATED ? F("sensor reading failed") : F("HX711 needs calibration"));
  }
  Serial.print(F("BMI: "));
  if (heightSensorOk && weightSensorOk) {
    bmi = calculateBmi(weightKg, heightCm);
    Serial.println(bmi, 1);
  } else {
    bmi = 0.0f;
    Serial.println(F("not available"));
  }
  Serial.println(F("Press A to save or B to rescan."));
}

void takeMeasurement()
{
  age = atoi(ageInput);
  if (age < 1 || age > 120) {
    lcd.clear();
    lcd.print(F("Age must be"));
    lcd.setCursor(0, 1);
    lcd.print(F("between 1 and 120"));
    delay(1500);
    clearAge();
    showAgePrompt();
    return;
  }

  lcd.clear();
  lcd.setCursor(0, 0);
  lcd.print(F("Step on platform"));
  lcd.setCursor(0, 1);
  lcd.print(F("Hold still..."));
  Serial.println(F("Step onto the platform and hold still."));
  delay(1800);

  lcd.clear();
  lcd.print(F("Measuring..."));
  heightCm = measureHeight();
  weightKg = measureWeight();
  heightSensorOk = heightCm >= 0.0f;
  weightSensorOk = weightKg >= 0.0f;

  if (!heightSensorOk && !weightSensorOk) {
    resultsReady = false;
    lcd.clear();
    lcd.print(F("Scan failed"));
    lcd.setCursor(0, 1);
    lcd.print(F("# retry B new age"));
    Serial.println(F("Both sensors failed. Press # to retry this age or B for a new user."));
    return;
  }

  resultsReady = true;
  showSaveInstructions = false;
  printResultsToSerial();
  showResultsPage();
}

bool waitForNodeMcuResult()
{
  char response[32];
  byte responseLength = 0;
  const unsigned long startedAt = millis();
  lastNodeStatusCode = 0;

  while (millis() - startedAt < 35000UL) {
    while (nodeSerial.available() > 0) {
      const char character = static_cast<char>(nodeSerial.read());
      Serial.write(character);

      if (character == '\r') {
        continue;
      }
      if (character == '\n') {
        response[responseLength] = '\0';
        if (strncmp(response, "OK ", 3) == 0) {
          lastNodeStatusCode = atoi(response + 3);
          return true;
        }
        if (strncmp(response, "ERR ", 4) == 0) {
          lastNodeStatusCode = atoi(response + 4);
          return false;
        }
        responseLength = 0;
        continue;
      }

      if (responseLength < sizeof(response) - 1) {
        response[responseLength++] = character;
      } else {
        responseLength = 0;
      }
    }
  }

  Serial.println(F("No response from NodeMCU before timeout."));
  return false;
}

bool sendResultsToWebsite()
{
  while (nodeSerial.available() > 0) {
    nodeSerial.read();
  }

  nodeSerial.print(F("{\"age\":"));
  nodeSerial.print(age);
  nodeSerial.print(F(",\"height\":"));
  if (heightSensorOk) {
    nodeSerial.print(heightCm, 1);
  } else {
    nodeSerial.print(F("null"));
  }
  nodeSerial.print(F(",\"weight\":"));
  if (weightSensorOk) {
    nodeSerial.print(weightKg, 1);
  } else {
    nodeSerial.print(F("null"));
  }
  nodeSerial.print(F(",\"height_sensor_ok\":"));
  nodeSerial.print(heightSensorOk ? F("true") : F("false"));
  nodeSerial.print(F(",\"weight_sensor_ok\":"));
  nodeSerial.print(weightSensorOk ? F("true") : F("false"));
  nodeSerial.println(F("}"));

  Serial.println(F("Sending saved scan to NodeMCU."));
  return waitForNodeMcuResult();
}

void saveResults()
{
  if (!resultsReady) {
    return;
  }

  lcd.clear();
  lcd.print(F("Saving to site"));
  if (sendResultsToWebsite()) {
    resultsReady = false;
    waitingForNewUser = true;
    clearAge();
    lcd.clear();
    lcd.print(F("Saved to website"));
    lcd.setCursor(0, 1);
    lcd.print(F("B=New user"));
    Serial.println(F("Website accepted the measurement."));
  } else {
    lcd.clear();
    lcd.print(F("Upload HTTP "));
    lcd.print(lastNodeStatusCode);
    lcd.setCursor(0, 1);
    if (lastNodeStatusCode == 0) {
      lcd.print(F("Check WiFi/link"));
    } else if (lastNodeStatusCode == 401 || lastNodeStatusCode == 403) {
      lcd.print(F("Check device token"));
    } else if (lastNodeStatusCode == 422) {
      lcd.print(F("Check sensor data"));
    } else {
      lcd.print(F("A retry B rescan"));
    }
    Serial.print(F("Upload failed with status "));
    Serial.println(lastNodeStatusCode);
    delay(2500);
    showSaveInstructions = true;
    showResultsPage();
  }
}

void setup()
{
  Serial.begin(115200);
  nodeSerial.begin(NODE_SERIAL_BAUD);

  pinMode(ULTRASONIC_TRIG_PIN, OUTPUT);
  pinMode(ULTRASONIC_ECHO_PIN, INPUT);

  lcd.init();
  lcd.backlight();

  scale.begin(LOAD_CELL_DT_PIN, LOAD_CELL_SCK_PIN);
  if (scale.is_ready()) {
    scale.set_scale(HX711_CALIBRATION_FACTOR);
    scale.tare();
    scaleReady = true;
  } else {
    Serial.println(F("HX711 not detected. Check D2/D3 wiring."));
  }

  Serial.println(F("PhysioTrack Arduino Uno ready. Serial Monitor: 115200 baud."));
  Serial.println(F("NodeMCU link: 9600 baud on Uno A0 (RX) and A1 (TX)."));
  if (!HX711_IS_CALIBRATED) {
    Serial.println(F("Calibrate the load cell, set the factor, then set HX711_IS_CALIBRATED to true."));
  }

  showWelcome();
  showAgePrompt();
}

void loop()
{
  if (waitingForNewUser) {
    char rawKey;
    const char key = readMappedKey(rawKey);
    if (key == 'B' || rawKey == 'B') {
      waitingForNewUser = false;
      clearAge();
      showWelcome();
      showAgePrompt();
    }
    return;
  }

  if (resultsReady) {
    char rawKey;
    const char key = readMappedKey(rawKey);
    if (key == 'A') {
      saveResults();
    } else if (key == 'B' || rawKey == 'B') {
      resultsReady = false;
      takeMeasurement();
    } else if (millis() - resultsPageChangedAt >= 3000UL) {
      showSaveInstructions = !showSaveInstructions;
      showResultsPage();
    }
    return;
  }

  char rawKey;
  const char key = readMappedKey(rawKey);
  if (key >= '0' && key <= '9') {
    if (ageInputLength < sizeof(ageInput) - 1) {
      ageInput[ageInputLength++] = key;
      ageInput[ageInputLength] = '\0';
      showAgePrompt();
    }
  } else if (key == '*') {
    clearAge();
    showAgePrompt();
  } else if (key == '#') {
    if (ageInputLength > 0) {
      takeMeasurement();
    }
  } else if (key == 'B') {
    clearAge();
    showWelcome();
    showAgePrompt();
  }
}
