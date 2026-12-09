<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\MeasurementController;
use App\Models\Goal;
use App\Models\Measurement;
use App\Models\Profile;
use App\Services\MacroPlanCalculator;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

Route::view('/', 'welcome')->name('welcome');
Route::view('/scan', 'scan')->name('scan');
Route::redirect('/bmi-result', '/scan')->name('bmi-result');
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

    Route::get('/goals', function (MacroPlanCalculator $macroPlanCalculator) {
        $userId = auth()->id();
        $profile = Profile::where('user_id', $userId)->first();
        $latest = Measurement::where('user_id', $userId)->latest()->first();
        $heightCm = $latest ? (float) $latest->height : ($profile?->height_cm !== null ? (float) $profile->height_cm : null);
        $weightKg = $latest ? (float) $latest->weight : null;
        $age = $profile?->birth_date ? Carbon::parse($profile->birth_date)->age : null;
        $macroPlans = [];

        if ($weightKg && $heightCm && $age !== null && $age >= 18 && in_array($profile?->bmr_sex, ['male', 'female'], true)) {
            $macroPlans = $macroPlanCalculator->calculate($weightKg, $heightCm, $age, $profile->bmr_sex);
        }

        return view('goals', [
            'goal' => Goal::where('user_id', $userId)->latest()->first(),
            'profile' => $profile,
            'latest' => $latest,
            'macroPlans' => $macroPlans,
            'age' => $age,
            'heightCm' => $heightCm,
            'weightKg' => $weightKg,
        ]);
    })->name('goals');

    Route::post('/goals', function (Request $request, MacroPlanCalculator $macroPlanCalculator) {
        if (! Measurement::where('user_id', auth()->id())->exists()) {
            return redirect()->route('measurements')->withErrors([
                'measurement' => 'Complete a body scan before choosing goal targets.',
            ]);
        }

        $validated = $request->validate([
            'goal_type' => ['required', 'in:lose_fat,maintain,bulk'],
            'target_weight' => ['nullable', 'numeric', 'min:1', 'max:500'],
            'target_bmi' => ['nullable', 'numeric', 'min:5', 'max:100'],
        ]);

        $userId = auth()->id();
        $profile = Profile::where('user_id', $userId)->first();
        $latest = Measurement::where('user_id', $userId)->latest()->first();
        $age = $profile?->birth_date ? Carbon::parse($profile->birth_date)->age : null;
        $heightCm = $latest ? (float) $latest->height : ($profile?->height_cm !== null ? (float) $profile->height_cm : null);
        $weightKg = $latest ? (float) $latest->weight : null;

        if ($age === null || $age < 18 || $heightCm === null || $weightKg === null || ! in_array($profile?->bmr_sex, ['male', 'female'], true)) {
            return redirect()->route('goals')->withErrors([
                'profile' => 'Add your birth date and calorie formula in Account before selecting a macro plan.',
            ]);
        }

        $selectedPlan = collect($macroPlanCalculator->calculate($weightKg, $heightCm, $age, $profile->bmr_sex))
            ->firstWhere('key', $validated['goal_type']);

        $payload = [
            'user_id' => $userId,
            'goal_type' => $validated['goal_type'],
            'target_weight' => $validated['target_weight'] ?? null,
            'target_bmi' => $validated['target_bmi'] ?? null,
            'daily_calories' => $selectedPlan['calories'],
            'daily_protein_g' => $selectedPlan['protein'],
            'daily_carbs_g' => $selectedPlan['carbs'],
            'daily_fats_g' => $selectedPlan['fats'],
        ];

        $goal = Goal::where('user_id', $userId)->latest()->first();
        if ($goal) {
            $goal->update($payload);
        } else {
            Goal::create($payload);
        }

        return redirect()->back()->with('status', 'Macro plan selected.');
    })->name('goals.update');

    Route::get('/sensors', function () {
        $userId = auth()->id();
        $user = auth()->user();

        return view('sensors', [
            'profile' => Profile::where('user_id', $userId)->first(),
            'latest' => Measurement::where('user_id', $userId)->latest()->first(),
            'espLastMeasurement' => Measurement::where('user_id', $userId)
                ->where('sensor_id', 'esp-12e')
                ->latest()
                ->first(),
            'espTokenConfigured' => $user->tokens()->where('name', 'ESP-12E')->exists(),
            'apiEndpoint' => url('/api/measurements'),
        ]);
    })->name('sensors');

    Route::post('/sensors/token', function (Request $request) {
        $plainTextToken = DB::transaction(function () use ($request): string {
            $user = $request->user();
            $user->tokens()->where('name', 'ESP-12E')->delete();

            return $user->createToken('ESP-12E', ['measurements:create'])->plainTextToken;
        });

        return redirect()->route('sensors')->with('espToken', $plainTextToken);
    })->name('sensors.token.create');

    Route::delete('/sensors/token', function (Request $request) {
        $request->user()->tokens()->where('name', 'ESP-12E')->delete();

        return redirect()->route('sensors')->with('status', 'ESP-12E access revoked.');
    })->name('sensors.token.destroy');

    Route::get('/account', function () {
        $userId = auth()->id();
        $profile = Profile::where('user_id', $userId)->first();

        return view('account', [
            'profile' => $profile,
            'profilePhotoUrl' => $profile?->profile_photo_path
                ? Storage::disk('public')->url($profile->profile_photo_path)
                : null,
        ]);
    })->name('account');

    Route::post('/measurements/manual', [MeasurementController::class, 'storeManual'])->name('measurements.manual.store');

    Route::post('/account', function (Request $request) {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'birth_date' => ['required', 'date', 'before_or_equal:today', 'after_or_equal:'.now()->subYears(120)->toDateString()],
            'height_cm' => ['nullable', 'numeric', 'min:50', 'max:300'],
            'bmr_sex' => ['nullable', 'in:male,female'],
            'profile_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_profile_photo' => ['nullable', 'boolean'],
        ]);

        $user = $request->user();
        $profile = Profile::firstOrNew(['user_id' => $user->id]);
        $previousPhotoPath = $profile->profile_photo_path;

        if ($request->hasFile('profile_photo')) {
            $photoPath = $request->file('profile_photo')->store('profile-photos/'.$user->id, 'public');

            if (! is_string($photoPath)) {
                return redirect()->route('account')->withErrors([
                    'profile_photo' => 'The profile photo could not be saved. Please try again.',
                ]);
            }

            $profile->profile_photo_path = $photoPath;
        } elseif ($request->boolean('remove_profile_photo')) {
            $profile->profile_photo_path = null;
        }

        $user->update(['name' => $validated['name']]);
        $profile->name = $validated['name'];
        $profile->birth_date = $validated['birth_date'];
        $profile->bmr_sex = $validated['bmr_sex'] ?? null;
        $profile->height_cm = $validated['height_cm'] ?: null;
        $profile->save();

        if ($previousPhotoPath && $previousPhotoPath !== $profile->profile_photo_path) {
            Storage::disk('public')->delete($previousPhotoPath);
        }

        return redirect()->route('account')->with('status', 'Account details updated.');
    })->name('account.update');
});
