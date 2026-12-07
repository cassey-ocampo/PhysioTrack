<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PhysioTrack | Personal Health</title>
    <link rel="icon" type="image/png" href="/favicon.png">
    <link rel="stylesheet" href="/physiotrack.css?v={{ filemtime(public_path('physiotrack.css')) }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body>
<div class="pt-welcome-shell">
    <header class="navbar">
        <a class="brand" href="{{ route('welcome') }}">
            <span class="brand-logo"><img src="/physiotrack-logo.png" alt="PhysioTrack"></span>
            <span class="brand-name"><h2>PhysioTrack</h2><span>PERSONAL HEALTH</span></span>
        </a>
        <nav class="nav-links">
            @auth
                <a href="{{ route('dashboard') }}">Dashboard</a>
            @else
                <a href="{{ route('login.page') }}" style="background:#fff;color:#18383c;padding:10px 24px;border-radius:8px">Log in</a>
                <a href="{{ route('scan') }}" style="background:#278f80;color:#fff;padding:10px 24px;border-radius:8px">Continue as guest</a>
            @endauth
        </nav>
    </header>

    <main>
        <section class="login-section" style="align-items:center;min-height:520px;padding-top:70px;padding-bottom:70px">
            <div style="width:100%;max-width:1080px;display:grid;grid-template-columns:1.1fr 1fr;align-items:center;gap:70px">
                <div>
                    <p style="color:#278f80;font-size:11px;font-weight:800;letter-spacing:.12em;margin-bottom:18px">PERSONAL HEALTH, SIMPLIFIED</p>
                    <h1 style="font-size:48px;line-height:1.12;margin-bottom:18px;max-width:620px">Your health journey<br>starts with a simple BMI check.</h1>
                    <p style="font-size:16px;color:#71898b;max-width:560px;margin-bottom:24px">Get a quick BMI estimate from your height and weight. Guest checks stay private and are not saved to an account.</p>
                    <div style="display:flex;gap:12px;flex-wrap:wrap">
                        <a class="signin-button" href="{{ route('scan') }}" style="width:auto;height:auto;text-decoration:none;padding:12px 20px">Check my BMI</a>
                        <a href="{{ route('login.page') }}" style="border:1px solid #dce7e5;border-radius:8px;background:#fff;color:#294447;text-decoration:none;padding:11px 20px;font-size:14px;font-weight:600">Log in to my account</a>
                    </div>
                    <p style="font-size:12px;color:#91a5a5;margin-top:20px">Guest BMI checks are temporary and are not saved to an account.</p>
                </div>
                <aside style="background:#103438;border-radius:18px;color:#fff;padding:38px 36px;min-height:320px">
                    <p style="font-size:28px;line-height:1.25;font-weight:700">Two measurements.<br>One clear number.</p>
                    <div style="margin-top:48px">
                        <p style="font-size:12px;text-transform:uppercase;letter-spacing:.08em;color:#b7cdca">Body Mass Index</p>
                        <p style="font-size:13px;color:#c4d5d2;margin-top:10px;max-width:420px">A numerical estimate of body fat based on a person's height and weight. Healthcare providers use it as a general screening tool for body size.</p>
                    </div>
                </aside>
            </div>
        </section>

        <section id="about" class="about-section">
            <h2>About PhysioTrack</h2>
            <div class="about-cards">
                <article class="about-card"><div class="about-icon"><i data-lucide="activity"></i></div><h3>Objectives</h3><p>PhysioTrack streamlines body composition assessment by automatically measuring height and weight through integrated sensors.</p></article>
                <article class="about-card"><div class="about-icon"><i data-lucide="zap"></i></div><h3>How it Works</h3><p>Step onto the measurement platform equipped with ultrasonic and load cell sensors. Your readings are processed and displayed in real time.</p></article>
                <article class="about-card"><div class="about-icon"><i data-lucide="shield-check"></i></div><h3>Data Privacy &amp; Reliability</h3><p>Calibrated sensor readings provide accurate results while secure account access protects individual health information.</p></article>
            </div>
        </section>
    </main>

    <footer class="footer">
        <p>&copy; 2026 PhysioTrack Health Systems, Inc. All rights reserved.</p>
        <div class="footer-links"><a href="{{ route('help') }}">Privacy Policy</a><a href="{{ route('help') }}">Terms of Service</a></div>
    </footer>
</div>
<script>lucide.createIcons();</script>
</body>
</html>
