<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PhysioTrack | Personal Health</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        :root {
            --teal-dark: #0f3d3e;
            --teal-btn: #267b72;
            --teal-btn-hover: #1e635c;
            --bg-light: #f4f7f7;
            --bg-about: #edf3f2;
            --text-main: #1b2424;
            --text-muted: #5d6d6d;
            --border-light: #d9e2e1;
            --error-bg: #fef2f2;
            --error-border: #fecaca;
            --error-text: #b91c1c;
        }
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background-color: var(--bg-light);
            color: var(--text-main);
            line-height: 1.5;
        }
        .topbar {
            background-color: var(--teal-dark);
            color: #ffffff;
            padding: 12px 32px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .brand { display: flex; flex-direction: column; line-height: 1.15; }
        .brand-name { font-weight: 700; font-size: 16px; }
        .brand-sub { font-size: 10px; letter-spacing: 0.08em; opacity: 0.85; text-transform: uppercase; }
        .nav-links { display: flex; gap: 24px; font-size: 14px; }
        .nav-links a { color: #e6f0ef; text-decoration: none; }
        .nav-links a:hover { text-decoration: underline; }

        .auth-section {
            padding: 48px 16px 56px;
            display: flex;
            justify-content: center;
            background-color: var(--bg-light);
        }
        .auth-card {
            width: 100%;
            max-width: 420px;
            background: #ffffff;
            border: 1px solid var(--border-light);
            border-radius: 12px;
            padding: 32px 28px;
            box-shadow: 0 8px 24px rgba(15, 61, 62, 0.06);
        }
        .auth-card h1 { font-size: 24px; text-align: center; margin-bottom: 6px; }
        .auth-subtitle { font-size: 13px; color: var(--text-muted); text-align: center; margin-bottom: 24px; }
        .error-box {
            background-color: var(--error-bg);
            border: 1px solid var(--error-border);
            color: var(--error-text);
            border-radius: 8px;
            padding: 10px 12px;
            font-size: 13px;
            margin-bottom: 16px;
        }
        .error-box ul { margin-left: 18px; }
        .form-group { margin-bottom: 16px; }
        .form-group label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 6px; }
        .form-control {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid var(--border-light);
            border-radius: 8px;
            font-size: 14px;
        }
        .form-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 13px;
            margin-bottom: 18px;
        }
        .form-row a { color: var(--teal-btn); text-decoration: none; font-weight: 500; }
        .btn-primary {
            width: 100%;
            padding: 11px;
            background-color: var(--teal-btn);
            color: #ffffff;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
        }
        .btn-primary:hover { background-color: var(--teal-btn-hover); }
        .signup-note {
            margin-top: 18px;
            text-align: center;
            font-size: 13px;
            color: var(--text-muted);
        }
        .signup-note a { color: var(--teal-btn); font-weight: 600; text-decoration: none; }
        .hidden { display: none; }

        .about-section {
            background-color: var(--bg-about);
            padding: 52px 24px;
            border-top: 1px solid var(--border-light);
        }
        .about-section h2 { text-align: center; font-size: 26px; margin-bottom: 32px; }
        .about-grid {
            max-width: 1040px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 20px;
        }
        .info-card {
            background: #ffffff;
            border: 1px solid var(--border-light);
            border-radius: 12px;
            padding: 24px;
        }
        .info-card h3 { font-size: 16px; margin-bottom: 10px; }
        .info-card p { font-size: 13px; color: var(--text-muted); }

        footer {
            background: #ffffff;
            border-top: 1px solid var(--border-light);
            padding: 16px 32px;
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            gap: 12px;
            font-size: 12px;
            color: var(--text-muted);
        }
        .footer-links { display: flex; gap: 20px; }
        .footer-links a { color: var(--text-muted); text-decoration: none; }
    </style>
</head>
<body>
    @php
        $showRegister = old('name') !== null || old('password_confirmation') !== null;
    @endphp

    <header class="topbar">
        <div class="brand">
            <span class="brand-name">PhysioTrack</span>
            <span class="brand-sub">Personal Health</span>
        </div>
        <nav class="nav-links">
            <a href="#about">Product</a>
            <a href="#about">Security</a>
            <a href="{{ route('help') }}">Contact Support</a>
        </nav>
    </header>

    <main>
        <section class="auth-section">
            <div class="auth-card">
                <div id="login-panel" class="{{ $showRegister ? 'hidden' : '' }}">
                    <h1>Welcome back</h1>
                    <p class="auth-subtitle">Sign in with your account to access your workspace.</p>

                    @if ($errors->any() && ! $showRegister)
                        <div class="error-box">
                            <ul>
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('login') }}">
                        @csrf
                        <div class="form-group">
                            <label for="login-email">Email address</label>
                            <input id="login-email" name="email" type="email" value="{{ old('email') }}" class="form-control" placeholder="name@company.com" required>
                        </div>

                        <div class="form-group">
                            <label for="login-password">Password</label>
                            <input id="login-password" name="password" type="password" class="form-control" placeholder="••••••••" required>
                        </div>

                        <div class="form-row">
                            <label><input type="checkbox" name="remember" {{ old('remember') ? 'checked' : '' }}> Remember me</label>
                            <a href="{{ route('help') }}">Forgot password?</a>
                        </div>

                        <button type="submit" class="btn-primary">Sign In</button>
                    </form>

                    <p class="signup-note">
                        Don't have an account?
                        <a href="#register" id="switch-to-register">Create an account</a>
                    </p>
                </div>

                <div id="register-panel" class="{{ $showRegister ? '' : 'hidden' }}">
                    <h1>Create an account</h1>
                    <p class="auth-subtitle">Register first to unlock your PhysioTrack workspace.</p>

                    @if ($errors->any() && $showRegister)
                        <div class="error-box">
                            <ul>
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('register') }}">
                        @csrf
                        <div class="form-group">
                            <label for="register-name">Full name</label>
                            <input id="register-name" name="name" type="text" value="{{ old('name') }}" class="form-control" placeholder="Alex Rivera" required>
                        </div>

                        <div class="form-group">
                            <label for="register-email">Email address</label>
                            <input id="register-email" name="email" type="email" value="{{ old('email') }}" class="form-control" placeholder="name@company.com" required>
                        </div>

                        <div class="form-group">
                            <label for="register-password">Password (min. 8 characters)</label>
                            <input id="register-password" name="password" type="password" class="form-control" placeholder="••••••••" required>
                        </div>

                        <div class="form-group">
                            <label for="register-password-confirmation">Confirm password</label>
                            <input id="register-password-confirmation" name="password_confirmation" type="password" class="form-control" placeholder="••••••••" required>
                        </div>

                        <button type="submit" class="btn-primary">Create Account</button>
                    </form>

                    <p class="signup-note">
                        Already have an account?
                        <a href="#login" id="switch-to-login">Sign in</a>
                    </p>
                </div>
            </div>
        </section>

        <section id="about" class="about-section">
            <h2>About PhysioTrack</h2>
            <div class="about-grid">
                <article class="info-card">
                    <h3>Objectives</h3>
                    <p>PhysioTrack streamlines body composition assessment by automatically measuring height and weight via integrated sensors. By instantly calculating BMI and matching results with user goals, the system provides personalized fitness and health recommendations in real time.</p>
                </article>
                <article class="info-card">
                    <h3>How it Works</h3>
                    <p>Step onto the measurement platform equipped with ultrasonic and load cell sensors. The microcontroller processes raw sensor inputs, automatically computes your BMI, and displays your data alongside targeted health suggestions on an intuitive digital interface.</p>
                </article>
                <article class="info-card">
                    <h3>Data Privacy &amp; Reliability</h3>
                    <p>Data privacy and accuracy are core to PhysioTrack. Calibrated sensor readings ensure precise measurements, while secure local data transmission protects individual biometric logs to keep user health information confidential and safe.</p>
                </article>
            </div>
        </section>
    </main>

    <footer>
        <div>&copy; 2026 PhysioTrack Health Systems, Inc. All rights reserved.</div>
        <div class="footer-links">
            <a href="{{ route('help') }}">Privacy Policy</a>
            <a href="{{ route('help') }}">Terms of Service</a>
            <a href="{{ route('help') }}">Trust Center</a>
        </div>
    </footer>

    <script>
        (function () {
            const loginPanel = document.getElementById('login-panel');
            const registerPanel = document.getElementById('register-panel');
            const toRegister = document.getElementById('switch-to-register');
            const toLogin = document.getElementById('switch-to-login');

            if (toRegister) {
                toRegister.addEventListener('click', function (e) {
                    e.preventDefault();
                    loginPanel.classList.add('hidden');
                    registerPanel.classList.remove('hidden');
                });
            }

            if (toLogin) {
                toLogin.addEventListener('click', function (e) {
                    e.preventDefault();
                    registerPanel.classList.add('hidden');
                    loginPanel.classList.remove('hidden');
                });
            }
        })();
    </script>
</body>
</html>