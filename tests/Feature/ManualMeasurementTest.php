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
            'primary_sensor_id' => 'sensor-one',
        ]);

        $response->assertRedirectToRoute('account');
        $this->assertDatabaseHas('profiles', [
            'user_id' => $user->id,
            'birth_date' => '1990-01-01',
            'bmr_sex' => 'male',
        ]);
    }

    public function test_account_page_offers_manual_measurement_and_calculation_formula_controls(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('account'));

        $response->assertOk();
        $response->assertSee('Save manual measurement');
        $response->assertSee('Female formula');
        $response->assertSee('Male formula');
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
        $user = User::factory()->create();
        Measurement::create([
            'user_id' => $user->id,
            'height' => 180,
            'weight' => 80,
            'bmi' => 24.7,
            'sensor_id' => 'manual-entry',
        ]);

        $response = $this->actingAs($user)->post(route('goals.update'), [
            'goal_type' => 'maintain',
            'target_weight' => 72.5,
            'daily_calories' => 2000,
            'daily_protein_g' => 120,
            'daily_carbs_g' => 220,
            'daily_fats_g' => 60,
        ]);

        $response->assertRedirectToRoute('dashboard');
        $this->assertDatabaseHas('goals', [
            'user_id' => $user->id,
            'target_weight' => 72.5,
            'daily_calories' => 2000,
            'daily_protein_g' => 120,
        ]);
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

    public function test_sensor_post_requires_an_explicit_account_instead_of_defaulting_to_user_three(): void
    {
        $user = User::factory()->create();

        $response = $this->postJson('/api/measurements', [
            'weight' => 80,
            'height' => 180,
            'sensor_id' => 'sensor-one',
        ]);

        $response->assertUnprocessable();
        $response->assertJsonValidationErrors('user_id');
        $this->assertDatabaseCount('measurements', 0);

        $response = $this->postJson('/api/measurements', [
            'user_id' => $user->id,
            'weight' => 80,
            'height' => 180,
            'sensor_id' => 'sensor-one',
        ]);

        $response->assertCreated();
        $this->assertDatabaseHas('measurements', [
            'user_id' => $user->id,
            'bmi' => 24.7,
        ]);
    }
}
