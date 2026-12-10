#include <ESP8266WiFi.h>
#include <SoftwareSerial.h>
#include <stdio.h>
#include <string.h>

const char WIFI_SSID[] = "Physio";
const char WIFI_PASSWORD[] = "test123test";
const char DEVICE_TOKEN[] = "3|B23wlwPCN3IK06gS0PgttFhDjCiTdEw0roZzJjFr2ff646e3";
const char SERVER_HOST[] = "10.129.60.151";  // Change if the laptop's LAN IP changes.
const uint16_t SERVER_PORT = 8000;
const char API_PATH[] = "/api/measurements";

const unsigned long WIFI_CONNECT_TIMEOUT_MS = 20000UL;
const unsigned long WIFI_RETRY_INTERVAL_MS = 10000UL;
const size_t SERIAL_LINE_SIZE = 192;

SoftwareSerial arduinoLink(D5, D6);  // NodeMCU RX, TX.
char serialLine[SERIAL_LINE_SIZE];
size_t serialLineLength = 0;
bool serialLineOverflow = false;
unsigned long lastWifiAttempt = 0;

bool connectWifi()
{
  if (WiFi.status() == WL_CONNECTED) {
    return true;
  }

  if (strcmp(WIFI_SSID, "YOUR_WIFI_SSID") == 0 || WIFI_SSID[0] == '\0') {
    Serial.println(F("Set WIFI_SSID and WIFI_PASSWORD in the NodeMCU sketch."));
    return false;
  }

  Serial.print(F("Connecting to Wi-Fi"));
  WiFi.begin(WIFI_SSID, WIFI_PASSWORD);
  const unsigned long startedAt = millis();

  while (WiFi.status() != WL_CONNECTED &&
         millis() - startedAt < WIFI_CONNECT_TIMEOUT_MS) {
    delay(250);
    Serial.print('.');
  }
  Serial.println();

  if (WiFi.status() != WL_CONNECTED) {
    Serial.println(F("Wi-Fi connection failed."));
    return false;
  }

  Serial.print(F("Wi-Fi connected; NodeMCU IP: "));
  Serial.println(WiFi.localIP());
  return true;
}

int postMeasurement(const char *json)
{
  if (strcmp(DEVICE_TOKEN, "YOUR_DEVICE_TOKEN") == 0 || DEVICE_TOKEN[0] == '\0') {
    Serial.println(F("Set DEVICE_TOKEN in the NodeMCU sketch."));
    return 401;
  }

  if (!connectWifi()) {
    return 0;
  }

  WiFiClient client;
  client.setTimeout(8000);
  if (!client.connect(SERVER_HOST, SERVER_PORT)) {
    Serial.println(F("Could not connect to the PhysioTrack server."));
    return 0;
  }

  const size_t bodyLength = strlen(json);
  client.print(F("POST "));
  client.print(API_PATH);
  client.print(F(" HTTP/1.1\r\nHost: "));
  client.print(SERVER_HOST);
  client.print(':');
  client.print(SERVER_PORT);
  client.print(F("\r\nAuthorization: Bearer "));
  client.print(DEVICE_TOKEN);
  client.print(F("\r\nContent-Type: application/json\r\nConnection: close\r\nContent-Length: "));
  client.print(bodyLength);
  client.print(F("\r\n\r\n"));
  client.write(reinterpret_cast<const uint8_t *>(json), bodyLength);

  const String responseLine = client.readStringUntil('\n');
  client.stop();

  int statusCode = 0;
  if (sscanf(responseLine.c_str(), "HTTP/%*s %d", &statusCode) != 1) {
    Serial.println(F("The server did not return a valid HTTP status."));
    return 0;
  }

  Serial.print(F("PhysioTrack HTTP status: "));
  Serial.println(statusCode);
  return statusCode;
}

void replyToArduino(int statusCode)
{
  if (statusCode == 201) {
    arduinoLink.print(F("OK "));
  } else {
    arduinoLink.print(F("ERR "));
  }
  arduinoLink.println(statusCode);
}

void processMeasurement(const char *json)
{
  if (json[0] != '{' ||
      strstr(json, "\"age\"") == NULL ||
      strstr(json, "\"height_sensor_ok\"") == NULL ||
      strstr(json, "\"weight_sensor_ok\"") == NULL) {
    Serial.println(F("Received an invalid measurement line from the Uno."));
    replyToArduino(400);
    return;
  }

  const int statusCode = postMeasurement(json);
  replyToArduino(statusCode);
}

void readArduinoLink()
{
  while (arduinoLink.available() > 0) {
    const char character = static_cast<char>(arduinoLink.read());

    if (character == '\r') {
      continue;
    }

    if (character == '\n') {
      if (serialLineOverflow) {
        Serial.println(F("Arduino measurement exceeded the serial buffer."));
        replyToArduino(413);
      } else if (serialLineLength > 0) {
        serialLine[serialLineLength] = '\0';
        processMeasurement(serialLine);
      }

      serialLineLength = 0;
      serialLineOverflow = false;
      continue;
    }

    if (serialLineLength < sizeof(serialLine) - 1) {
      serialLine[serialLineLength++] = character;
    } else {
      serialLineOverflow = true;
    }
  }
}

void setup()
{
  Serial.begin(115200);
  arduinoLink.begin(9600);
  WiFi.mode(WIFI_STA);

  Serial.println();
  Serial.println(F("PhysioTrack NodeMCU gateway ready."));
  Serial.println(F("Serial link: D5 RX / D6 TX at 9600 baud."));
  Serial.println(F("Configure Wi-Fi, server IP, and the website device token."));

  connectWifi();
  lastWifiAttempt = millis();
}

void loop()
{
  readArduinoLink();

  if (WiFi.status() != WL_CONNECTED &&
      millis() - lastWifiAttempt >= WIFI_RETRY_INTERVAL_MS) {
    lastWifiAttempt = millis();
    connectWifi();
  }
}
