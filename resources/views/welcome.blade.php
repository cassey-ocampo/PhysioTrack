@extends('layouts.app')

@section('title', 'Welcome | PhysioTrack')

@section('content')

<div class="pt-welcome-shell">

    <header class="navbar">
        <a href="/" class="brand">
            <div class="brand-logo" aria-hidden="true">
                <svg viewBox="0 0 36 36" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <circle cx="18" cy="18" r="16.5" stroke="#8AD3BE" stroke-width="1.5"/>
                    <path d="M5 22C9.5 22 12 15 17 15C21.5 15 23.5 21 29.5 13" stroke="#FFFFFF" stroke-width="1.8" stroke-linecap="round"/>
                    <path d="M26.5 12.5L30 12.5L29.5 16" stroke="#8AD3BE" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                    <path d="M6 25.5C11.5 27.5 22.5 27.5 30 24.5" stroke="#8AD3BE" stroke-width="1.3" stroke-linecap="round"/>
                </svg>
            </div>
            <div class="brand-name">
                <h2>PhysioTrack</h2>
                <span>PERSONAL HEALTH</span>
            </div>
        </a>

        <nav class="nav-links" aria-label="Primary Navigation">
            <a href="#about">Product</a>
            <a href="#security">Security</a>
            <a href="#footer">Contact Support</a>
        </nav>
    </header>

    <main class="login-section">
        <div class="login-card">
            <div class="login-heading">
                <h1>Welcome back</h1>
                <p>Enter your credentials to access your workspace.</p>
            </div>

            @if ($errors->any())
                <div class="pt-auth-error" role="alert">
                    {{ $errors->first() }}
                </div>
            @endif

            <form action="/login" method="POST">
                @csrf

                <div class="form-group">
                    <label for="email">Email address</label>
                    <div class="input-wrapper">
                        <span class="input-icon">
                            <i data-lucide="mail" width="16" height="16"></i>
                        </span>
                        <input type="email"
                               id="email"
                               name="email"
                               value="{{ old('email', $rememberedEmail ?? '') }}"
                               placeholder="name@gmail.com or name@outlook.com"
                               autocomplete="email"
                               required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="input-wrapper">
                        <span class="input-icon">
                            <i data-lucide="lock" width="16" height="16"></i>
                        </span>
                        <input type="password"
                               id="password"
                               name="password"
                               placeholder="••••••••"
                               autocomplete="current-password"
                               required>
                        <button type="button"
                                class="password-toggle"
                                onclick="togglePassword()"
                                aria-label="Toggle password visibility">
                            <i data-lucide="eye" id="passwordEyeIcon" width="16" height="16"></i>
                        </button>
                    </div>
                </div>

                <div class="form-options">
                    <label class="remember-me">
                        <input type="checkbox" name="remember" checked>
                        <span>Remember account</span>
                    </label>
                    <a href="/register" class="forgot-password">New user? Register</a>
                </div>

                <button type="submit" class="signin-button">Sign In</button>
            </form>

            <div class="divider">
                <span></span>
                <p>OR</p>
                <span></span>
            </div>

            <a href="/auth/microsoft" class="microsoft-button" style="text-decoration:none;">
                <span class="microsoft-logo" aria-hidden="true">
                    <i></i><i></i><i></i><i></i>
                </span>
                Sign in with Microsoft
            </a>

            <div class="register-link">
                <span>Don't have an account?</span>
                <a href="/register">Create an account</a>
            </div>
        </div>
    </main>

    <section class="about-section" id="about">
        <h2>About PhysioTrack</h2>

        <div class="about-cards">
            <article class="about-card">
                <div class="about-icon">
                    <i data-lucide="activity" width="20" height="20"></i>
                </div>
                <h3>Objectives</h3>
                <p>
                    PhysioTrack streamlines body composition assessment by automatically measuring height and weight via integrated sensors. By instantly calculating BMI and matching results with user goals, the system provides personalized fitness and health recommendations in real time.
                </p>
            </article>

            <article class="about-card">
                <div class="about-icon">
                    <i data-lucide="zap" width="20" height="20"></i>
                </div>
                <h3>How it Works</h3>
                <p>
                    Step onto the measurement platform equipped with ultrasonic and load cell sensors. The microcontroller processes raw sensor inputs, automatically computes your BMI, and displays your data alongside targeted health suggestions on an intuitive digital interface.
                </p>
            </article>

            <article class="about-card" id="security">
                <div class="about-icon">
                    <i data-lucide="shield" width="20" height="20"></i>
                </div>
                <h3>Data Privacy &amp; Reliability</h3>
                <p>
                    Data privacy and accuracy are core to PhysioTrack. Calibrated sensor readings ensure precise measurements, while secure local data transmission protects individual biometric logs to keep user health information confidential and safe.
                </p>
            </article>
        </div>
    </section>

    <footer class="footer" id="footer">
        <p>&copy; 2026 PhysioTrack Health Systems, Inc. All rights reserved.</p>
        <div class="footer-links">
            <a href="#">Privacy Policy</a>
            <a href="#">Terms of Service</a>
            <a href="#">Trust Center</a>
        </div>
    </footer>

</div>

<script>
    function togglePassword() {
        const input = document.getElementById('password');
        const icon = document.getElementById('passwordEyeIcon');
        const isHidden = input.type === 'password';
        input.type = isHidden ? 'text' : 'password';
        if (icon) {
            icon.setAttribute('data-lucide', isHidden ? 'eye-off' : 'eye');
            if (window.lucide) lucide.createIcons();
        }
    }
</script>

@endsection