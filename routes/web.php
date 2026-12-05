<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\MeasurementController;
use App\Models\Goal;
use App\Models\Measurement;
use App\Models\Profile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Carbon;

Route::view('/', 'welcome')->name('welcome');
Route::view('/scan', 'scan')->name('scan');
Route::view('/bmi-result', 'bmi-result')->name('bmi-result');
Route::view('/help', 'help')->name('help');

Route::get('/login', function () {
    return view('auth', ['panel' => 'login']);
})->name('login.page');
Route::get('/register', function () {
    return view('auth', ['panel' => 'register']);
})->name('register.page');
Route::post('/register', [AuthController::class, 'register'])->name('register');
Route::post('/login', [AuthController::class, 'login'])->name('login');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [MeasurementController::class, 'dashboard'])->name('dashboard');
    Route::get('/measurements', [MeasurementController::class, 'measurements'])->name('measurements');

    Route::get('/goals', function () {
        $userId = auth()->id();
        $profile = Profile::where('user_id', $userId)->first();
        $latest = Measurement::where('user_id', $userId)->latest()->first();
        $macroPlans = [];

        if ($latest && $profile?->birth_date) {
            $weight = (float) $latest->weight;
            $height = (float) $latest->height;
            $age = Carbon::parse($profile->birth_date)->age;
            $bmr = (10 * $weight) + (6.25 * $height) - (5 * $age) + 5;
            $maintenanceKcal = round($bmr * 1.375);

            $macroPlans = [
                ['key' => 'lose_fat', 'title' => 'Lose Fat', 'subtitle' => 'A steady caloric deficit that protects muscle', 'badge' => '-500 kcal', 'calories' => max(1200, $maintenanceKcal - 500), 'protein' => round($weight * 2.0), 'carbs' => round((($maintenanceKcal - 500) - (($weight * 2.0 * 4) + (($maintenanceKcal - 500) * 0.25))) / 4), 'fats' => round(($maintenanceKcal - 500) * 0.25 / 9), 'icon' => 'trending-down'],
                ['key' => 'maintain', 'title' => 'Maintain', 'subtitle' => 'Balanced energy for stable weight and recovery', 'badge' => 'Baseline', 'calories' => $maintenanceKcal, 'protein' => round($weight * 1.8), 'carbs' => round(($maintenanceKcal - (($weight * 1.8 * 4) + ($maintenanceKcal * 0.28))) / 4), 'fats' => round($maintenanceKcal * 0.28 / 9), 'icon' => 'scale'],
                ['key' => 'bulk', 'title' => 'Bulk', 'subtitle' => 'A caloric surplus to support strength and muscle', 'badge' => '+350 kcal', 'calories' => $maintenanceKcal + 350, 'protein' => round($weight * 2.2), 'carbs' => round((($maintenanceKcal + 350) - (($weight * 2.2 * 4) + (($maintenanceKcal + 350) * 0.25))) / 4), 'fats' => round(($maintenanceKcal + 350) * 0.25 / 9), 'icon' => 'trending-up'],
            ];
        }

        return view('goals', [
            'goal' => Goal::where('user_id', $userId)->latest()->first(),
            'profile' => $profile,
            'latest' => $latest,
            'macroPlans' => $macroPlans,
        ]);
    })->name('goals');

    Route::post('/goals', function (Request $request) {
        if (! Measurement::where('user_id', auth()->id())->exists()) {
            return redirect()->route('measurements')->withErrors([
                'measurement' => 'Complete a body scan before choosing goal targets.',
            ]);
        }

        $validated = $request->validate([
            'goal_type' => ['nullable', 'string', 'max:50'],
            'target_weight' => ['nullable', 'numeric', 'min:1', 'max:500'],
            'target_bmi' => ['nullable', 'numeric', 'min:5', 'max:100'],
            'daily_calories' => ['required', 'integer', 'min:500', 'max:15000'],
            'daily_protein_g' => ['nullable', 'integer', 'min:0', 'max:2000'],
            'daily_carbs_g' => ['nullable', 'integer', 'min:0', 'max:2000'],
            'daily_fats_g' => ['nullable', 'integer', 'min:0', 'max:2000'],
        ]);

        $userId = auth()->id();

        $payload = [
            'user_id' => $userId,
            'goal_type' => $validated['goal_type'] ?? null,
            'target_weight' => $validated['target_weight'] ?? null,
            'target_bmi' => $validated['target_bmi'] ?? null,
            'daily_calories' => $validated['daily_calories'],
            'daily_protein_g' => $validated['daily_protein_g'] ?? 0,
            'daily_carbs_g' => $validated['daily_carbs_g'] ?? 0,
            'daily_fats_g' => $validated['daily_fats_g'] ?? 0,
        ];

        $goal = Goal::where('user_id', $userId)->latest()->first();
        if ($goal) {
            $goal->update($payload);
        } else {
            Goal::create($payload);
        }

        return redirect()->route('dashboard')->with('status', 'Goal updated.');
    })->name('goals.update');

    Route::get('/sensors', function () {
        $userId = auth()->id();

        return view('sensors', [
            'profile' => Profile::where('user_id', $userId)->first(),
            'latest' => Measurement::where('user_id', $userId)->latest()->first(),
        ]);
    })->name('sensors');

    Route::get('/account', function () {
        $userId = auth()->id();

        return view('account', [
            'profile' => Profile::where('user_id', $userId)->first(),
        ]);
    })->name('account');

    Route::post('/account', function (Request $request) {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'birth_date' => ['required', 'date', 'before_or_equal:today', 'after_or_equal:' . now()->subYears(120)->toDateString()],
            'height_cm' => ['nullable', 'numeric', 'min:50', 'max:300'],
            'primary_sensor_id' => ['nullable', 'string', 'max:100'],
        ]);

        $user = $request->user();
        $user->update(['name' => $validated['name']]);

        $profile = Profile::where('user_id', $user->id)->first();
        if ($profile) {
            $profile->update([
                'name' => $validated['name'],
                'birth_date' => $validated['birth_date'],
                'height_cm' => $validated['height_cm'] ?: null,
                'primary_sensor_id' => $validated['primary_sensor_id'] ?: 'physiotrack-01',
            ]);
        } else {
            Profile::create([
                'name' => $validated['name'],
                'birth_date' => $validated['birth_date'],
                'height_cm' => $validated['height_cm'] ?: null,
                'primary_sensor_id' => $validated['primary_sensor_id'] ?: 'physiotrack-01',
                'user_id' => $user->id,
            ]);
        }

        return redirect()->route('account')->with('status', 'Account details updated.');
    })->name('account.update');
});