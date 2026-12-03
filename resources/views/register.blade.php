<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Account | PhysioTrack</title>
    <link rel="stylesheet" href="/register.css">
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body>

<div class="pt-register-shell">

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
            <a href="/#about">Product</a>
            <a href="/#security">Security</a>
            <a href="/#footer">Contact Support</a>
        </nav>
    </header>

    <main class="register-section">
        <div class="register-card">
            <div class="register-heading">
                <h1>Create an account</h1>
                <p>Register using a real Google or Microsoft email address.</p>
            </div>

            @if ($errors->any())
                <div class="pt-auth-error" role="alert">
                    {{ $errors->first() }}
                </div>
            @endif

            <form action="/register" method="POST">
                @csrf

                <div class="form-group">
                    <label for="name">Full name</label>
                    <div class="input-wrapper">
                        <span class="input-icon">
                            <i data-lucide="user" width="16" height="16"></i>
                        </span>
                        <input type="text"
                               id="name"
                               name="name"
                               value="{{ old('name') }}"
                               placeholder="Your full name"
                               autocomplete="name"
                               required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="email">Google or Microsoft email</label>
                    <div class="input-wrapper">
                        <span class="input-icon">
                            <i data-lucide="mail" width="16" height="16"></i>
                        </span>
                        <input type="email"
                               id="email"
                               name="email"
                               value="{{ old('email') }}"
                               placeholder="you@gmail.com or you@outlook.com"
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
                               autocomplete="new-password"
                               required>
                        <button type="button"
                                class="password-toggle"
                                onclick="toggleRegPassword('password', 'regEye1')"
                                aria-label="Toggle password visibility">
                            <i data-lucide="eye" id="regEye1" width="16" height="16"></i>
                        </button>
                    </div>
                </div>

                <div class="form-group">
                    <label for="password_confirmation">Confirm password</label>
                    <div class="input-wrapper">
                        <span class="input-icon">
                            <i data-lucide="lock" width="16" height="16"></i>
                        </span>
                        <input type="password"
                               id="password_confirmation"
                               name="password_confirmation"
                               placeholder="••••••••"
                               autocomplete="new-password"
                               required>
                        <button type="button"
                                class="password-toggle"
                                onclick="toggleRegPassword('password_confirmation', 'regEye2')"
                                aria-label="Toggle confirm password visibility">
                            <i data-lucide="eye" id="regEye2" width="16" height="16"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="register-button">Create Account</button>
            </form>

            <div class="login-link">
                <span>Already have an account?</span>
                <a href="/">Sign in</a>
            </div>
        </div>
    </main>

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
    if (window.lucide) {
        lucide.createIcons();
    }

    function toggleRegPassword(inputId, iconId) {
        const input = document.getElementById(inputId);
        const icon = document.getElementById(iconId);
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        if (icon) {
            icon.setAttribute('data-lucide', show ? 'eye-off' : 'eye');
            if (window.lucide) lucide.createIcons();
        }
    }
</script>

</body>
</html>