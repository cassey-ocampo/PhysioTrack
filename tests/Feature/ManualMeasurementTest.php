<?php

namespace Tests\Feature;

use App\Models\Measurement;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ManualMeasurementTest extends TestCase
{
    use RefreshDatabase;

    public function test_manual_measurement_saves_owned_reading_bmi_and_profile_height(): void
    {
        $this->travelTo(Carbon::parse('2026-12-06 12:00:00'));

        $user = User::factory()->create();
        Profile::create([
            'user_id' => $user->id,
            'name' => $user->name,
            'birth_date' => '1990-01-01',
            'bmr_sex' => 'female',
            'primary_sensor_id' => 'sensor-one',
        ]);

        $response = $this->actingAs($user)->post(route('measurements.manual.store'), [
            'measurement_height_cm' => 180,
            'measurement_weight_kg' => 80,
        ]);

        $response->assertRedirectToRoute('account');
        $response->assertSessionHas('status', 'Manual height and weight saved.');
        $this->assertDatabaseHas('measurements', [
            'user_id' => $user->id,
            'height' => 180,
            'weight' => 80,
            'bmi' => 24.7,
            'sensor_id' => 'manual-entry',
        ]);
        $this->assertDatabaseHas('profiles', [
            'user_id' => $user->id,
            'height_cm' => 180,
        ]);

        $dashboard = $this->get(route('dashboard'));

        $dashboard->assertOk();
        $dashboard->assertViewHas('bmi', 24.7);
        $dashboard->assertViewHas('macroPlans', static fn (array $plans): bool => $plans[1]['calories'] === 2178);
    }

    public function test_manual_measurement_rejects_out_of_range_values_without_saving(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->from(route('account'))->post(route('measurements.manual.store'), [
            'measurement_height_cm' => 0,
            'measurement_weight_kg' => 80,
        ]);

        $response->assertRedirect(route('account'));
        $response->assertSessionHasErrors('measurement_height_cm');
        $this->assertDatabaseCount('measurements', 0);
    }

    public function test_account_update_saves_bmr_formula_choice(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('account.update'), [
            'name' => $user->name,
            'birth_date' => '1990-01-01',
            'height_cm' => 180,
            'bmr_sex' => 'male',
        ]);

        $response->assertRedirectToRoute('account');
        $this->assertDatabaseHas('profiles', [
            'user_id' => $user->id,
            'birth_date' => '1990-01-01',
            'bmr_sex' => 'male',
        ]);
    }

    public function test_account_page_shows_calorie_formula_options_without_manual_measurement_entry(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('account'));

        $response->assertOk();
        $response->assertDontSee('Save manual measurement');
        $response->assertSee('Female formula');
        $response->assertSee('Male formula');
    }

    public function test_measurements_page_offers_manual_height_and_weight_entry(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('measurements'));

        $response->assertOk();
        $response->assertSee('Add measurements manually');
        $response->assertSee('name="measurement_height_cm"', false);
        $response->assertSee('name="measurement_weight_kg"', false);
        $response->assertSee('Sensor is not connected. Check the sensor connection or use manual entry below.');
        $response->assertSee('Sensor unavailable');
        $response->assertSee('id="scanBtn" class="scan-btn" disabled', false);
    }

    public function test_manual_measurement_from_measurements_returns_to_measurements(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('measurements.manual.store'), [
            'measurement_height_cm' => 180,
            'measurement_weight_kg' => 80,
            'return_to' => 'measurements',
        ]);

        $response->assertRedirectToRoute('measurements');
        $this->assertDatabaseHas('measurements', [
            'user_id' => $user->id,
            'height' => 180,
            'weight' => 80,
            'sensor_id' => 'manual-entry',
        ]);
    }

    #[DataProvider('dashboardGreetingCases')]
    public function test_dashboard_greeting_uses_local_time_and_first_name(string $dateTime, string $greeting): void
    {
        $this->travelTo(Carbon::parse($dateTime, 'Asia/Manila'));
        $user = User::factory()->create(['name' => 'Jamie Lee']);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSeeInOrder([
            '<h2>'.$greeting.', Jamie</h2>',
            '<h1>'.$greeting.', Jamie</h1>',
        ], false);
    }

    public static function dashboardGreetingCases(): array
    {
        return [
            'morning' => ['2026-12-07 11:59:00', 'Good morning'],
            'afternoon starts at noon' => ['2026-12-07 12:00:00', 'Good afternoon'],
            'afternoon' => ['2026-12-07 17:59:00', 'Good afternoon'],
            'evening starts at six' => ['2026-12-07 18:00:00', 'Good evening'],
        ];
    }

    #[DataProvider('bmrCalculationCases')]
    public function test_macro_plans_use_the_selected_sex_specific_bmr_formula(string $sex, int $expectedMaintenanceCalories): void
    {
        $this->travelTo(Carbon::parse('2026-12-06 12:00:00'));

        $user = User::factory()->create();
        Profile::create([
            'user_id' => $user->id,
            'name' => $user->name,
            'birth_date' => '1990-01-01',
            'bmr_sex' => $sex,
            'primary_sensor_id' => 'sensor-one',
        ]);
        Measurement::create([
            'user_id' => $user->id,
            'height' => 180,
            'weight' => 80,
            'bmi' => 24.7,
            'sensor_id' => 'sensor-one',
        ]);

        $response = $this->actingAs($user)->get(route('goals'));

        $response->assertOk();
        $response->assertViewHas('macroPlans', static fn (array $plans): bool => $plans[1]['calories'] === $expectedMaintenanceCalories);
    }

    public static function bmrCalculationCases(): array
    {
        return [
            'male formula' => ['male', 2406],
            'female formula' => ['female', 2178],
        ];
    }

    public function test_goal_choice_saves_the_optional_target_weight_and_daily_macros(): void
    {
        $this->travelTo(Carbon::parse('2026-12-06 12:00:00'));

        $user = User::factory()->create();
        Profile::create([
            'user_id' => $user->id,
            'name' => $user->name,
            'birth_date' => '1990-01-01',
            'bmr_sex' => 'female',
            'primary_sensor_id' => 'sensor-one',
        ]);
        Measurement::create([
            'user_id' => $user->id,
            'height' => 180,
            'weight' => 80,
            'bmi' => 24.7,
            'sensor_id' => 'manual-entry',
        ]);

        $response = $this->actingAs($user)->from(route('goals'))->post(route('goals.update'), [
            'goal_type' => 'maintain',
            'target_weight' => 72.5,
            'daily_calories' => 2000,
            'daily_protein_g' => 120,
            'daily_carbs_g' => 220,
            'daily_fats_g' => 60,
        ]);

        $response->assertRedirectToRoute('goals');
        $this->assertDatabaseHas('goals', [
            'user_id' => $user->id,
            'goal_type' => 'maintain',
            'target_weight' => 72.5,
            'daily_calories' => 2178,
            'daily_protein_g' => 144,
            'daily_carbs_g' => 248,
            'daily_fats_g' => 68,
        ]);

        $goalsPage = $this->get(route('goals'));

        $goalsPage->assertOk();
        $goalsPage->assertSee('Your selected plan');
        $goalsPage->assertSee('Recalculated using age 36, height 180.0 cm, and weight 80.0 kg.');
        $goalsPage->assertSee('2,178');
        $goalsPage->assertSee('144 g');
        $goalsPage->assertSee('248 g');
        $goalsPage->assertSee('68 g');
    }

    public function test_goal_page_explains_when_a_calculation_formula_is_missing(): void
    {
        $user = User::factory()->create();
        Profile::create([
            'user_id' => $user->id,
            'name' => $user->name,
            'birth_date' => '1990-01-01',
            'primary_sensor_id' => 'sensor-one',
        ]);
        Measurement::create([
            'user_id' => $user->id,
            'height' => 180,
            'weight' => 80,
            'bmi' => 24.7,
            'sensor_id' => 'sensor-one',
        ]);

        $response = $this->actingAs($user)->get(route('goals'));

        $response->assertOk();
        $response->assertSee('Complete your profile and measurements');
        $response->assertDontSee('Lose Fat');
    }

    public function test_sensor_post_requires_authentication(): void
    {
        $response = $this->postJson('/api/measurements', [
            'weight' => 80,
            'height' => 180,
        ]);

        $response->assertUnauthorized();
        $this->assertDatabaseCount('measurements', 0);
    }

    public function test_sensor_post_saves_to_the_token_owner_and_ignores_a_client_account_id(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $token = $user->createToken('ESP-12E', ['measurements:create'])->plainTextToken;

        $response = $this->withToken($token)->postJson('/api/measurements', [
            'user_id' => $otherUser->id,
            'age' => 34,
            'weight' => 80,
            'height' => 180,
            'height_sensor_ok' => true,
            'weight_sensor_ok' => true,
        ]);

        $response->assertCreated();
        $response->assertJsonPath('user_id', $user->id);
        $response->assertJsonPath('sensor_id', 'esp-12e');
        $this->assertDatabaseHas('measurements', [
            'user_id' => $user->id,
            'age' => 34,
            'bmi' => 24.7,
        ]);
        $this->assertDatabaseMissing('measurements', [
            'user_id' => $otherUser->id,
        ]);
    }

    public function test_sensor_post_rejects_tokens_without_measurement_permission(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('Read-only', ['profile:read'])->plainTextToken;

        $response = $this->withToken($token)->postJson('/api/measurements', [
            'age' => 34,
            'weight' => 80,
            'height' => 180,
            'height_sensor_ok' => true,
            'weight_sensor_ok' => true,
        ]);

        $response->assertForbidden();
        $this->assertDatabaseCount('measurements', 0);
    }

    public function test_sensor_post_rejects_invalid_measurement_values(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('ESP-12E', ['measurements:create'])->plainTextToken;

        $response = $this->withToken($token)->postJson('/api/measurements', [
            'age' => 34,
            'weight' => 80,
            'height' => 0,
            'height_sensor_ok' => true,
            'weight_sensor_ok' => true,
        ]);

        $response->assertUnprocessable();
        $response->assertJsonValidationErrors('height');
        $this->assertDatabaseCount('measurements', 0);
    }

    public function test_sensor_post_saves_a_valid_sensor_and_ignores_a_failed_measurement(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('ESP-12E', ['measurements:create'])->plainTextToken;

        $response = $this->withToken($token)->postJson('/api/measurements', [
            'age' => 34,
            'height' => null,
            'weight' => 72.4,
            'height_sensor_ok' => false,
            'weight_sensor_ok' => true,
        ]);

        $response->assertCreated();
        $response->assertJsonPath('age', 34);
        $response->assertJsonPath('height', null);
        $response->assertJsonPath('weight', 72.4);
        $response->assertJsonPath('bmi', null);
        $this->assertDatabaseHas('measurements', [
            'user_id' => $user->id,
            'age' => 34,
            'height' => null,
            'weight' => 72.4,
            'bmi' => null,
        ]);

        $dashboard = $this->actingAs($user)->get(route('dashboard'));

        $dashboard->assertOk();
        $dashboard->assertViewHas('heightCm', null);
        $dashboard->assertViewHas('weightKg', 72.4);
        $dashboard->assertViewHas('bmi', null);

        $history = $this->actingAs($user)->get(route('measurements'));

        $history->assertOk();
        $history->assertSee('34');
        $history->assertSee('72.4 kg');
        $history->assertSee('BMI trend will appear when your readings include BMI values.');
        $history->assertViewHas('weightChart', static fn (array $chart): bool => count($chart['points']) === 1
            && $chart['points'][0]['value'] === 72.4);
    }

    public function test_sensor_post_rejects_scans_when_both_sensors_failed(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('ESP-12E', ['measurements:create'])->plainTextToken;

        $response = $this->withToken($token)->postJson('/api/measurements', [
            'age' => 34,
            'height' => null,
            'weight' => null,
            'height_sensor_ok' => false,
            'weight_sensor_ok' => false,
        ]);

        $response->assertUnprocessable();
        $response->assertJsonPath('message', 'At least one sensor must provide a valid measurement.');
        $this->assertDatabaseCount('measurements', 0);
    }

    public function test_sensor_settings_can_issue_display_and_revoke_the_device_token(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('sensors.token.create'));

        $response->assertRedirectToRoute('sensors');
        $response->assertSessionHas('espToken');
        $this->assertDatabaseHas('personal_access_tokens', [
            'tokenable_id' => $user->id,
            'name' => 'ESP-12E',
            'abilities' => '["measurements:create"]',
        ]);

        $plainTextToken = $response->getSession()->get('espToken');
        $sensorsPage = $this->get(route('sensors'));

        $sensorsPage->assertOk();
        $sensorsPage->assertSee('Connect your ESP-12E');
        $sensorsPage->assertSee('/api/measurements');
        $sensorsPage->assertSee('Authorization: Bearer YOUR_DEVICE_TOKEN');
        $this->assertIsString($plainTextToken);
        $sensorsPage->assertSee($plainTextToken);
        $sensorsPage->assertSee('Token ready; awaiting the first reading.');
        $sensorsPage->assertSessionMissing('espToken');

        $deviceResponse = $this->withToken($plainTextToken)->postJson('/api/measurements', [
            'age' => 34,
            'height' => 175.5,
            'weight' => 72.4,
            'height_sensor_ok' => true,
            'weight_sensor_ok' => true,
        ]);

        $deviceResponse->assertCreated();
        $this->assertDatabaseHas('measurements', [
            'user_id' => $user->id,
            'sensor_id' => 'esp-12e',
            'height' => 175.5,
            'weight' => 72.4,
        ]);

        $updatedSensorsPage = $this->get(route('sensors'));
        $updatedSensorsPage->assertSee('Last reading received');

        $revokeResponse = $this->delete(route('sensors.token.destroy'));

        $revokeResponse->assertRedirectToRoute('sensors');
        $revokeResponse->assertSessionHas('status', 'ESP-12E access revoked.');
        $this->assertDatabaseMissing('personal_access_tokens', [
            'tokenable_id' => $user->id,
            'name' => 'ESP-12E',
        ]);

    }
}
