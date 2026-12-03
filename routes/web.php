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

Route::view('/', 'welcome')->name('welcome');
Route::view('/help', 'help')->name('help');

Route::view('/login', 'welcome');
Route::post('/register', [AuthController::class, 'register'])->name('register');
Route::post('/login', [AuthController::class, 'login'])->name('login');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [MeasurementController::class, 'dashboard'])->name('dashboard');
    Route::get('/measurements', [MeasurementController::class, 'measurements'])->name('measurements');

    Route::get('/goals', function () {
        $userId = auth()->id();

        return view('goals', [
            'goal' => Goal::where('user_id', $userId)->latest()->first() ?? Goal::first(),
            'profile' => Profile::where('user_id', $userId)->first() ?? Profile::first(),
        ]);
    })->name('goals');

    Route::post('/goals', function (Request $request) {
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

        $goal = Goal::where('user_id', $userId)->latest()->first() ?? Goal::whereNull('user_id')->first();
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
});