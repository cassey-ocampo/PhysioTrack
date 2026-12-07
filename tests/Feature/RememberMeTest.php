<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class RememberMeTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_with_remember_me_sets_a_persistent_cookie_and_token(): void
    {
        $user = User::factory()->create([
            'name' => 'Remembered User',
            'remember_token' => null,
        ]);

        $response = $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'password',
            'remember' => '1',
        ]);

        $response->assertRedirectToRoute('dashboard');
        $response->assertCookie(Auth::guard()->getRecallerName());
        $response->assertCookieNotExpired(Auth::guard()->getRecallerName());
        $this->assertNotNull($user->fresh()->remember_token);

        $rememberCookieValue = $response->getCookie(Auth::guard()->getRecallerName())->getValue();
        $dashboard = $this->withCookie(Auth::guard()->getRecallerName(), $rememberCookieValue)
            ->get(route('dashboard'))
            ->assertOk();
        $dashboard->assertSee('Remembered');
    }

    public function test_login_without_remember_me_does_not_set_a_persistent_cookie(): void
    {
        $user = User::factory()->create(['remember_token' => null]);

        $response = $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertRedirectToRoute('dashboard');
        $response->assertCookieMissing(Auth::guard()->getRecallerName());
        $this->assertNull($user->fresh()->remember_token);
    }
}
