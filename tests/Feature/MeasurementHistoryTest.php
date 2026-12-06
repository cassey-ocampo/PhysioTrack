<?php

namespace Tests\Feature;

use App\Models\Measurement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MeasurementHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_measurements_page_shows_recent_personal_weight_and_bmi_trends(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        Measurement::create([
            'user_id' => $user->id,
            'height' => 180,
            'weight' => 72,
            'bmi' => 22.2,
            'sensor_id' => 'sensor-one',
            'created_at' => '2026-01-01 09:00:00',
            'updated_at' => '2026-01-01 09:00:00',
        ]);
        Measurement::create([
            'user_id' => $user->id,
            'height' => 180,
            'weight' => 70.5,
            'bmi' => 21.7,
            'sensor_id' => 'sensor-one',
            'created_at' => '2026-01-08 09:00:00',
            'updated_at' => '2026-01-08 09:00:00',
        ]);
        Measurement::create([
            'user_id' => $otherUser->id,
            'height' => 180,
            'weight' => 94.4,
            'bmi' => 29.1,
            'sensor_id' => 'sensor-two',
            'created_at' => '2026-01-09 09:00:00',
            'updated_at' => '2026-01-09 09:00:00',
        ]);

        $response = $this->actingAs($user)->get('/measurements');

        $response->assertOk();
        $response->assertViewIs('measurements');
        $response->assertSee('Progress at a glance');
        $response->assertSee('-1.5 kg');
        $response->assertSee('-0.5 pts');
        $response->assertSee('Weight trend');
        $response->assertSee('<svg class="trend-chart"', false);
        $response->assertDontSee('94.4');
    }

    public function test_measurements_page_explains_empty_trends_without_readings(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/measurements');

        $response->assertOk();
        $response->assertSee('Your weight trend will appear after your first saved scan.');
        $response->assertSee('Record a scan to start comparing');
    }

    public function test_measurement_charts_use_the_twelve_most_recent_readings_in_order(): void
    {
        $user = User::factory()->create();

        for ($reading = 1; $reading <= 13; $reading++) {
            $timestamp = sprintf('2026-01-%02d 09:00:00', $reading);

            Measurement::create([
                'user_id' => $user->id,
                'height' => 180,
                'weight' => 60 + $reading,
                'bmi' => 20 + $reading,
                'sensor_id' => 'sensor-one',
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ]);
        }

        $response = $this->actingAs($user)->get('/measurements');

        $response->assertOk();
        $response->assertViewHas('weightChart', static fn (array $chart): bool => count($chart['points']) === 12
            && $chart['points'][0]['value'] === 62.0
            && $chart['points'][11]['value'] === 73.0);
        $response->assertViewHas('bmiChart', static fn (array $chart): bool => count($chart['points']) === 12
            && $chart['points'][0]['value'] === 22.0
            && $chart['points'][11]['value'] === 33.0);
    }
}
