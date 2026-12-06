<?php

namespace Tests\Feature;

use App\Models\Profile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }

    public function test_goals_require_a_completed_scan(): void
    {
        $user = User::factory()->create();
        Profile::create([
            'user_id' => $user->id,
            'name' => $user->name,
            'birth_date' => '2000-01-01',
            'primary_sensor_id' => 'physiotrack-01',
        ]);

        $response = $this->actingAs($user)->get('/goals');

        $response->assertOk();
        $response->assertSee('Complete your profile and measurements');
        $response->assertDontSee('Lose Fat');
    }

    public function test_sensor_settings_show_measurement_sensors_as_disconnected(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/sensors');

        $response->assertOk();
        $response->assertSee('Ultrasonic Sensor');
        $response->assertSee('Measures height');
        $response->assertSee('Load Cell Sensor');
        $response->assertSee('Measures weight');
        $response->assertSee('Not connected');
        $response->assertDontSee('Available');
        $response->assertDontSee('Strong signal');
    }
}
