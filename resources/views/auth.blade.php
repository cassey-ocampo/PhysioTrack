<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $panel === 'register' ? 'Create account' : 'Welcome' }} | PhysioTrack</title>
    <link rel="icon" type="image/png" href="/favicon.png">
    <link rel="stylesheet" href="/physiotrack.css?v={{ filemtime(public_path('physiotrack.css')) }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body>
<div class="pt-welcome-shell">
    <header class="navbar">
        <a class="brand" href="{{ route('welcome') }}"><span class="brand-logo"><img src="/physiotrack-logo.png" alt="PhysioTrack"></span><span class="brand-name"><h2>PhysioTrack</h2><span>PERSONAL HEALTH</span></span></a>
    </header>
    <main class="login-section">
        <div class="login-card">
            @if($errors->any())<div class="pt-auth-error">{{ $errors->first() }}</div>@endif
            @if($panel === 'register')
                <div class="login-heading"><h1>Create an account</h1><p>Save your scans, track your progress, and take the next step toward better health.</p></div>
                <form method="POST" action="{{ route('register') }}">
                    @csrf
                    <div class="form-group"><label for="name">Full name</label><div class="input-wrapper"><i data-lucide="user" class="input-icon"></i><input id="name" name="name" value="{{ old('name') }}" placeholder="Enter your full name" required></div></div>
                    <div class="form-group"><label for="email">Email address</label><div class="input-wrapper"><i data-lucide="mail" class="input-icon"></i><input id="email" name="email" type="email" value="{{ old('email') }}" placeholder="you@example.com" required></div></div>
                    <div class="form-group"><label for="birth_date">Birth date</label><div class="input-wrapper"><i data-lucide="calendar" class="input-icon"></i><input id="birth_date" name="birth_date" type="date" value="{{ old('birth_date') }}" max="{{ now()->toDateString() }}" min="{{ now()->subYears(120)->toDateString() }}" required></div></div>
                    <div class="form-group"><label for="password">Password</label><div class="input-wrapper"><i data-lucide="lock" class="input-icon"></i><input id="password" name="password" type="password" placeholder="Create a password" required><button type="button" class="password-toggle" onclick="togglePassword('password')"><i data-lucide="eye"></i></button></div><small style="color:#91a5a5">Use at least 8 characters, including a number.</small></div>
                    <div class="form-group"><label for="password_confirmation">Confirm password</label><div class="input-wrapper"><i data-lucide="lock" class="input-icon"></i><input id="password_confirmation" name="password_confirmation" type="password" placeholder="Re-enter your password" required></div></div>
                    <div class="form-options" style="justify-content:flex-start"><label class="remember-me"><input type="checkbox" required> I agree to the Terms of Service and Privacy Policy</label></div>
                    <button class="signin-button" type="submit">Create an account</button>
                </form>
                <div class="register-link"><span>Already have an account?</span><a href="{{ route('login.page') }}">Sign in</a></div>
            @else
                <div class="login-heading"><h1>Welcome</h1><p>Enter your credentials to save scan results and have full access.</p></div>
                <form method="POST" action="{{ route('login') }}">
                    @csrf
                    <div class="form-group"><label for="email">Email address</label><div class="input-wrapper"><i data-lucide="mail" class="input-icon"></i><input id="email" name="email" type="email" value="{{ old('email') }}" placeholder="name@company.com" required></div></div>
                    <div class="form-group"><label for="password">Password</label><div class="input-wrapper"><i data-lucide="lock" class="input-icon"></i><input id="password" name="password" type="password" placeholder="••••••••" required><button type="button" class="password-toggle" onclick="togglePassword('password')"><i data-lucide="eye"></i></button></div></div>
                    <div class="form-options"><label class="remember-me"><input type="checkbox" name="remember" value="1" {{ old('remember')?'checked':'' }}> Remember me</label><a class="forgot-password" href="{{ route('help') }}">Forgot password?</a></div>
                    <button class="signin-button" type="submit">Sign in</button>
                </form>
                <div class="divider"><span></span><p>OR</p><span></span></div>
                <button class="microsoft-button" type="button"><span class="microsoft-logo"><i></i><i></i><i></i><i></i></span> Sign in with Microsoft</button>
                <div class="register-link"><span>Don't have an account?</span><a href="{{ route('register.page') }}">Create an account</a></div>
            @endif
        </div>
    </main>
    <footer class="footer"><p>&copy; 2026 PhysioTrack Health Systems, Inc. All rights reserved.</p><div class="footer-links"><a href="{{ route('help') }}">Privacy Policy</a><a href="{{ route('help') }}">Terms of Service</a></div></footer>
</div>
<script>
lucide.createIcons();
function togglePassword(id){const el=document.getElementById(id);el.type=el.type==='password'?'text':'password'}
</script>
</body>
</html>
