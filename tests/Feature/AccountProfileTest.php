<?php

namespace Tests\Feature;

use App\Models\Profile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AccountProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_account_shows_user_details_before_a_hidden_edit_form(): void
    {
        $user = User::factory()->create([
            'name' => 'Jamie Lee',
        ]);

        $response = $this->actingAs($user)->get(route('account'));

        $response->assertOk();
        $response->assertSeeInOrder([
            'Jamie Lee',
            $user->email,
            'Birth date',
            'Edit profile',
        ]);
        $response->assertDontSee('Manual measurement');
        $response->assertDontSee('Wellness plan');
        $response->assertDontSee('Primary sensor');
        $this->assertMatchesRegularExpression(
            '/<section class="account-card" id="profile-edit-form"\s+hidden\s*>/',
            $response->getContent(),
        );
        $response->assertSee('name="profile_photo"', false);
    }

    public function test_account_logout_uses_a_styled_confirmation_dialog(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('account'));

        $response->assertOk();
        $response->assertSee('id="logout-confirm-dialog"', false);
        $response->assertSee('Log out of PhysioTrack?');
        $response->assertSee('Stay signed in');
        $response->assertDontSee('onsubmit="return confirm(', false);
    }

    public function test_profile_details_and_photo_save_and_exit_edit_mode(): void
    {
        Storage::fake('public');

        $user = User::factory()->create([
            'name' => 'Jamie Lee',
        ]);
        $profile = Profile::create([
            'user_id' => $user->id,
            'name' => $user->name,
            'birth_date' => '1990-01-01',
            'primary_sensor_id' => 'sensor-one',
        ]);
        $photo = UploadedFile::fake()->createWithContent(
            'profile.png',
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/6v8AAAAASUVORK5CYII='),
        );

        $response = $this->actingAs($user)->post(route('account.update'), [
            'name' => 'Jamie Park',
            'birth_date' => '1990-01-01',
            'height_cm' => 172.5,
            'bmr_sex' => 'female',
            'profile_photo' => $photo,
        ]);

        $response->assertRedirectToRoute('account');
        $response->assertSessionHas('status', 'Account details updated.');

        $profile->refresh();
        $this->assertSame('Jamie Park', $profile->name);
        $this->assertSame(172.5, $profile->height_cm);
        $this->assertSame('sensor-one', $profile->primary_sensor_id);
        $this->assertNotNull($profile->profile_photo_path);
        Storage::disk('public')->assertExists($profile->profile_photo_path);

        $accountPage = $this->get(route('account'));

        $accountPage->assertOk();
        $accountPage->assertSee('Jamie Park');
        $accountPage->assertSee(Storage::disk('public')->url($profile->profile_photo_path), false);
        $accountPage->assertSee(
            '<img class="avatar" src="'.Storage::disk('public')->url($profile->profile_photo_path).'" alt="">',
            false,
        );
        $this->assertMatchesRegularExpression(
            '/<section class="account-card" id="profile-edit-form"\s+hidden\s*>/',
            $accountPage->getContent(),
        );
        $this->assertDoesNotMatchRegularExpression(
            '/<section class="account-card" id="profile-summary"\s+hidden\s*>/',
            $accountPage->getContent(),
        );
    }

    public function test_invalid_profile_picture_keeps_profile_editor_open_without_saving_changes(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();

        $response = $this->actingAs($user)->from(route('account'))->followingRedirects()->post(route('account.update'), [
            'name' => $user->name,
            'birth_date' => '1990-01-01',
            'height_cm' => 180,
            'bmr_sex' => 'female',
            'profile_photo' => UploadedFile::fake()->create('profile.txt', 10, 'text/plain'),
        ]);

        $response->assertOk();
        $response->assertSee('The profile photo field must be an image.');
        $this->assertDatabaseCount('profiles', 0);

        $this->assertMatchesRegularExpression(
            '/<section class="account-card" id="profile-summary"\s+hidden\s*>/',
            $response->getContent(),
        );
        $this->assertDoesNotMatchRegularExpression(
            '/<section class="account-card" id="profile-edit-form"\s+hidden\s*>/',
            $response->getContent(),
        );
    }
}
