<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuestScanTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_open_the_temporary_bmi_check_without_saving_a_measurement(): void
    {
        $landingPage = $this->get(route('welcome'));

        $landingPage->assertOk();
        $landingPage->assertSee('Continue as guest');

        $scanPage = $this->get(route('scan'));

        $scanPage->assertOk();
        $scanPage->assertSee('Check your BMI as a guest');
        $scanPage->assertSee('FIRST OPTION · SENSOR SCAN');
        $scanPage->assertSee('Sensor not connected');
        $scanPage->assertSee('Sensor scan unavailable');
        $scanPage->assertSee('Manual entry fallback');
        $scanPage->assertSee('name="height"', false);
        $scanPage->assertSee('name="weight"', false);
        $scanPage->assertSee('This result is calculated in your browser and is not saved.');
        $this->assertDatabaseCount('measurements', 0);
    }

    public function test_bmi_result_url_redirects_to_the_guest_scan_instead_of_showing_placeholder_data(): void
    {
        $response = $this->get(route('bmi-result'));

        $response->assertRedirectToRoute('scan');
    }
}
