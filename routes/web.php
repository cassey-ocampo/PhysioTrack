<?php

use App\Models\Measurement;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

function isGoogleOrMicrosoftEmail(string $email): bool
{
    $domain = strtolower(substr(strrchr($email, '@') ?: '', 1));
    $allowedDomains = [
        'gmail.com',
        'googlemail.com',
        'outlook.com',
        'hotmail.com',
        'live.com',
        'msn.com',
        'mcc.edu.ph',
    ];

    return in_array($domain, $allowedDomains, true);
}

Route::get('/', function (Request $request) {
    $rememberedEmail = $request->session()->get('pt_last_email')
        ?? $request->cookie('pt_last_email', '');

    return view('welcome', [
        'rememberedEmail' => $rememberedEmail,
    ]);
})->name('welcome');

Route::post('/login', function (Request $request) {
    $credentials = $request->validate([
        'email' => ['required', 'email'],
        'password' => ['required', 'string'],
    ]);

    $email = strtolower(trim($credentials['email']));
    $user = User::whereRaw('LOWER(email) = ?', [$email])->first();

    if (! $user || ! Hash::check($credentials['password'], $user->password)) {
        throw ValidationException::withMessages([
            'email' => ['Invalid email or password. Make sure you registered this account first.'],
        ]);
    }

    $request->session()->put('pt_user', [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'provider' => 'Microsoft',
            'plan' => 'Microsoft Connected',
            'logged_in_at' => now()->toDateTimeString(),
            ]);
    $request->session()->put('pt_last_email', $user->email);
    $request->session()->regenerate();

    return redirect('/dashboard')->withCookie(cookie('pt_last_email', $user->email, 60 * 24 * 30));
})->name('login');

Route::view('/register', 'register')->name('register');

Route::post('/register', function (Request $request) {
    $data = $request->validate([
        'name' => ['required', 'string', 'max:120'],
        'email' => ['required', 'email', 'max:255', 'unique:users,email'],
        'password' => ['required', 'string', 'min:8', 'confirmed'],
    ]);

    $email = strtolower(trim($data['email']));

    if (! isGoogleOrMicrosoftEmail($email)) {
        throw ValidationException::withMessages([
            'email' => ['Please use a valid Google, Microsoft, or MCC email address.'],
        ]);
    }

    $user = User::create([
        'name' => trim($data['name']),
        'email' => $email,
        'password' => Hash::make($data['password']),
    ]);

    $provider = 'Microsoft Email';
    if (str_ends_with($email, '@gmail.com') || str_ends_with($email, '@googlemail.com')) {
        $provider = 'Google Email';
    }

    $request->session()->put('pt_user', [
        'id' => $user->id,
        'name' => $user->name,
        'email' => $user->email,
        'provider' => $provider,
        'plan' => 'Personal Account',
        'logged_in_at' => now()->toDateTimeString(),
    ]);
    $request->session()->put('pt_last_email', $user->email);
    $request->session()->regenerate();

    return redirect('/dashboard')->withCookie(cookie('pt_last_email', $user->email, 60 * 24 * 30));
})->name('register.store');

Route::get('/auth/microsoft', function (Request $request) {
    $clientId = config('services.microsoft.client_id');
    $tenant = config('services.microsoft.tenant', 'common');
    $redirectUri = config('services.microsoft.redirect') ?: url('/auth/microsoft/callback');

    if (! $clientId) {
        return redirect('/')->withErrors([
            'email' => ['Microsoft OAuth is not configured yet. Add MICROSOFT_CLIENT_ID and MICROSOFT_CLIENT_SECRET in .env.'],
        ]);
    }

    $state = Str::random(40);
    $request->session()->put('ms_oauth_state', $state);

    $query = http_build_query([
        'client_id' => $clientId,
        'response_type' => 'code',
        'redirect_uri' => $redirectUri,
        'response_mode' => 'query',
        'scope' => 'openid profile email User.Read',
        'prompt' => 'select_account',
        'state' => $state,
    ]);

    return redirect("https://login.microsoftonline.com/{$tenant}/oauth2/v2.0/authorize?{$query}");
})->name('auth.microsoft');

Route::get('/auth/microsoft/callback', function (Request $request) {
    $expectedState = $request->session()->pull('ms_oauth_state');

    if (! $expectedState || $request->get('state') !== $expectedState || ! $request->has('code')) {
        return redirect('/')->withErrors([
            'email' => ['Microsoft sign-in was cancelled or could not be verified.'],
        ]);
    }

    $clientId = config('services.microsoft.client_id');
    $clientSecret = config('services.microsoft.client_secret');
    $tenant = config('services.microsoft.tenant', 'common');
    $redirectUri = config('services.microsoft.redirect') ?: url('/auth/microsoft/callback');

    $tokenResponse = Http::asForm()->post(
        "https://login.microsoftonline.com/{$tenant}/oauth2/v2.0/token",
        [
            'client_id' => $clientId,
            'client_secret' => $clientSecret,
            'grant_type' => 'authorization_code',
            'code' => $request->get('code'),
            'redirect_uri' => $redirectUri,
            'scope' => 'openid profile email User.Read',
        ]
    );

    if (! $tokenResponse->successful() || ! $tokenResponse->json('access_token')) {
        return redirect('/')->withErrors([
            'email' => ['Could not verify your Microsoft sign-in token.'],
        ]);
    }

    $profileResponse = Http::withToken($tokenResponse->json('access_token'))
        ->get('https://graph.microsoft.com/v1.0/me');

    $msEmail = strtolower(trim(
        $profileResponse->json('mail')
        ?? $profileResponse->json('userPrincipalName')
        ?? ''
    ));

    if (! $msEmail) {
        return redirect('/')->withErrors([
            'email' => ['No email address was returned by your Microsoft account.'],
        ]);
    }

    $msName = trim($profileResponse->json('displayName') ?? explode('@', $msEmail)[0]);

    $user = User::firstOrCreate(
        ['email' => $msEmail],
        [
            'name' => $msName,
            'password' => Hash::make(Str::random(32)),
        ]
    );

    $request->session()->put('pt_user', [
        'id' => $user->id,
        'name' => $user->name,
        'email' => $user->email,
        'provider' => 'Microsoft',
        'plan' => 'Microsoft Connected',
        'logged_in_at' => now()->toDateTimeString(),
    ]);
    $request->session()->put('pt_last_email', $user->email);
    $request->session()->regenerate();

    return redirect('/dashboard')->withCookie(cookie('pt_last_email', $user->email, 60 * 24 * 30));
})->name('auth.microsoft.callback');

Route::get('/dashboard', function (Request $request) {
    $user = $request->session()->get('pt_user');

    if (! $user) {
        return redirect('/');
    }

    $measurements = Measurement::orderByDesc('created_at')
        ->orderByDesc('id')
        ->take(20)
        ->get();

    $registeredAccounts = User::orderBy('name')
        ->get(['id', 'name', 'email']);

    return view('dashboard', [
        'ptUser' => $user,
        'dbMeasurements' => $measurements,
        'registeredAccounts' => $registeredAccounts,
    ]);
})->name('dashboard');

Route::post('/measurements', function (Request $request) {
    if (! $request->session()->has('pt_user')) {
        return response()->json(['message' => 'Unauthenticated'], 401);
    }

    $validated = $request->validate([
        'height_cm' => ['required', 'numeric', 'min:50', 'max:260'],
        'weight_kg' => ['required', 'numeric', 'min:10', 'max:400'],
    ]);

    $heightCm = (float) $validated['height_cm'];
    $weightKg = (float) $validated['weight_kg'];
    $heightMeters = $heightCm / 100;
    $bmi = round($weightKg / ($heightMeters * $heightMeters), 1);

    $measurement = Measurement::create([
        'height_cm' => $heightCm,
        'weight_kg' => $weightKg,
        'bmi' => $bmi,
    ]);

    if ($request->wantsJson()) {
        return response()->json([
            'ok' => true,
            'measurement' => $measurement,
            'formatted_date' => $measurement->created_at->format('M d, Y'),
            'formatted_time' => $measurement->created_at->format('g:i A'),
        ], 201);
    }

    return redirect('/dashboard');
})->name('measurements.store');

Route::post('/logout', function (Request $request) {
    $currentUser = $request->session()->get('pt_user');
    $lastEmail = $currentUser['email'] ?? $request->session()->get('pt_last_email') ?? $request->cookie('pt_last_email');

    $request->session()->forget('pt_user');
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    if ($lastEmail) {
        $request->session()->put('pt_last_email', $lastEmail);
    }

    $redirect = redirect('/');
    if ($lastEmail) {
        $redirect->withCookie(cookie('pt_last_email', $lastEmail, 60 * 24 * 30));
    }

    return $redirect;
})->name('logout');

foreach (['measurements', 'goals', 'sensors', 'help'] as $page) {
    Route::get("/{$page}", function (Request $request) use ($page) {
        return view($page, [
            'ptUser' => $request->session()->get('pt_user'),
        ]);
    })->name($page);
}