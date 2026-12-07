<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Guest BMI check | PhysioTrack</title><link rel="icon" type="image/png" href="/favicon.png"><link rel="stylesheet" href="/physiotrack.css?v={{ filemtime(public_path('physiotrack.css')) }}"><link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet"><script src="https://unpkg.com/lucide@latest"></script>
<style>
    .guest-scan-page { display:block; padding:48px clamp(16px,6vw,96px); }
    .guest-scan-card { max-width:760px; margin:28px auto 0; padding:clamp(24px,5vw,44px); }
    .guest-scan-fields { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:16px; text-align:left; }
    .guest-scan-field label { display:block; margin-bottom:7px; color:#29484a; font-size:13px; font-weight:600; }
    .guest-scan-field input { width:100%; min-height:46px; padding:10px 12px; border:1px solid #dce7e5; border-radius:8px; color:#18383c; font:inherit; }
    .guest-scan-field input:focus { border-color:#278f80; outline:3px solid rgba(39,143,128,.15); }
    .guest-scan-submit { width:auto; height:auto; margin-top:20px; padding:12px 20px; }
    .sensor-first { padding:20px; border:1px solid #cfe3df; border-radius:12px; background:#edf7f4; text-align:left; }
    .sensor-first h2 { margin:6px 0; font-size:18px; }
    .sensor-first p { color:#647573; font-size:13px; }
    .sensor-state { display:inline-block; margin-top:12px; padding:6px 10px; border-radius:999px; background:#fff; color:#647573; font-size:12px; font-weight:600; }
    .sensor-scan-button { margin-top:14px; padding:10px 14px; border:0; border-radius:8px; background:#91a5a5; color:#fff; font:inherit; font-weight:600; cursor:not-allowed; }
    .manual-fallback { margin-top:18px; border-top:1px solid #e8efed; padding-top:16px; text-align:left; }
    .manual-fallback summary { color:#1d7369; font-size:13px; font-weight:600; cursor:pointer; }
    .manual-fallback form { margin-top:18px; }
    .guest-result { margin-top:24px; padding:22px; border-radius:12px; background:#103438; color:#fff; text-align:left; }
    .guest-result h2 { margin:8px 0; font-size:32px; }
    .guest-result p { color:#c4d5d2; font-size:13px; }
    .guest-privacy { margin-top:18px; color:#71898b; font-size:12px; }
    @media (max-width:560px) { .guest-scan-fields { grid-template-columns:1fr; } }
</style>
</head>
<body>
<header class="navbar"><a class="brand" href="{{ route('welcome') }}"><span class="brand-logo"><img src="/physiotrack-logo.png" alt="PhysioTrack"></span><span class="brand-name"><h2>PhysioTrack</h2><span>PERSONAL HEALTH</span></span></a><nav class="nav-links"><span style="color:#c5d7d4;font-size:12px">Guest mode · Not saved</span><a href="{{ route('login.page') }}" style="background:#fff;color:#18383c;padding:10px 24px;border-radius:8px">Log in</a></nav></header>
<main class="login-section guest-scan-page">
    <a href="{{ route('welcome') }}" style="color:#278f80;text-decoration:none;font-size:13px;font-weight:600">&larr; Back to home</a>
    <section class="login-card guest-scan-card">
        <div class="login-heading">
            <h1>Check your BMI as a guest</h1>
            <p>Start with a sensor scan. If the sensor is unavailable, you can enter your height and weight manually.</p>
        </div>
        <section class="sensor-first" aria-labelledby="sensor-scan-heading">
            <p>FIRST OPTION · SENSOR SCAN</p>
            <h2 id="sensor-scan-heading">Use the PhysioTrack sensor</h2>
            <p>Try the sensor first. If it cannot provide a reading, open the manual entry option below.</p>
            <span class="sensor-state" role="status">Sensor not connected</span>
            <p id="sensor-scan-note">Live sensor scanning is not connected to this app yet.</p>
            <button class="sensor-scan-button" type="button" disabled aria-describedby="sensor-scan-note">Sensor scan unavailable</button>
        </section>
        <details class="manual-fallback">
            <summary>Manual entry fallback</summary>
            <form id="guest-bmi-form">
                <div class="guest-scan-fields">
                    <div class="guest-scan-field">
                        <label for="guest-height">Height (cm)</label>
                        <input id="guest-height" name="height" type="number" min="50" max="300" step="0.1" inputmode="decimal" required>
                    </div>
                    <div class="guest-scan-field">
                        <label for="guest-weight">Weight (kg)</label>
                        <input id="guest-weight" name="weight" type="number" min="1" max="500" step="0.1" inputmode="decimal" required>
                    </div>
                </div>
                <button class="signin-button guest-scan-submit" type="submit">Calculate my BMI</button>
            </form>
        </details>
        <section id="guest-bmi-result" class="guest-result" aria-live="polite" hidden>
            <p>Your BMI estimate</p>
            <h2><span id="guest-bmi-value"></span> <span id="guest-bmi-category" style="font-size:14px;color:#7ecbc0"></span></h2>
            <p id="guest-bmi-details"></p>
        </section>
        <p class="guest-privacy">This result is calculated in your browser and is not saved. Leaving or refreshing this page clears it.</p>
    </section>
</main>
<script>
    lucide.createIcons();

    document.getElementById('guest-bmi-form').addEventListener('submit', function (event) {
        event.preventDefault();

        const heightCm = Number(document.getElementById('guest-height').value);
        const weightKg = Number(document.getElementById('guest-weight').value);
        if (!this.reportValidity()) {
            return;
        }

        const bmi = weightKg / ((heightCm / 100) ** 2);
        const category = bmi < 18.5 ? 'Underweight' : bmi < 25 ? 'Healthy range' : bmi < 30 ? 'Overweight' : 'Obesity range';
        document.getElementById('guest-bmi-value').textContent = bmi.toFixed(1);
        document.getElementById('guest-bmi-category').textContent = category;
        document.getElementById('guest-bmi-details').textContent = `Height: ${heightCm} cm · Weight: ${weightKg} kg`;
        document.getElementById('guest-bmi-result').hidden = false;
    });
</script>
</body>
</html>
