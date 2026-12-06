<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>BMI result | PhysioTrack</title><link rel="icon" type="image/png" href="/favicon.png"><link rel="stylesheet" href="/physiotrack.css?v={{ filemtime(public_path('physiotrack.css')) }}"><link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet"><script src="https://unpkg.com/lucide@latest"></script>
</head>
<body>
<header class="navbar"><a class="brand" href="{{ route('welcome') }}"><span class="brand-logo"><img src="/physiotrack-logo.png" alt="PhysioTrack"></span><span class="brand-name"><h2>PhysioTrack</h2><span>PERSONAL HEALTH</span></span></a><nav class="nav-links"><span style="color:#c5d7d4;font-size:12px">Guest session</span><a href="{{ route('login.page') }}" style="background:#fff;color:#18383c;padding:10px 24px;border-radius:8px">Log in</a></nav></header>
<main class="login-section" style="display:block;padding:48px clamp(16px,6vw,96px)">
<a href="{{ route('welcome') }}" style="color:#278f80;text-decoration:none;font-size:13px;font-weight:600">&larr; Back to home</a>
<h1 style="margin-top:28px;margin-bottom:8px">Your BMI result</h1><p style="color:#71898b;margin-bottom:24px">Scan complete. You're viewing the guest experience.</p>
<div style="background:#103438;border-radius:16px;color:#fff;padding:24px;display:grid;grid-template-columns:1fr 1fr 1.5fr;gap:16px">
<div style="background:#fff;color:#18383c;border-radius:12px;padding:20px"><p style="color:#71898b;font-size:12px">Height</p><h2 style="font-size:28px;margin-top:12px">178 <span style="font-size:12px">cm</span></h2><p style="font-size:11px;color:#91a5a5;margin-top:14px">Stable from last scan</p></div>
<div style="background:#fff;color:#18383c;border-radius:12px;padding:20px"><p style="color:#71898b;font-size:12px">Weight</p><h2 style="font-size:28px;margin-top:12px">74.2 <span style="font-size:12px">kg</span></h2><p style="font-size:11px;color:#91a5a5;margin-top:14px">Healthy weekly trend</p></div>
<div style="padding:12px 8px"><p style="color:#b7cdca;font-size:11px;text-transform:uppercase">Body Mass Index</p><h2 style="font-size:34px;margin-top:10px">23.4 <span style="font-size:12px;color:#7ecbc0">Healthy range</span></h2><div style="height:8px;border-radius:999px;background:linear-gradient(90deg,#69a6df,#59c1b0 40%,#f1bc58 70%,#df7b65);margin-top:34px"></div><div style="display:flex;justify-content:space-between;font-size:9px;color:#b7cdca;margin-top:6px"><span>Under 18.5</span><span>Healthy 18.5-24.9</span><span>30+</span></div></div>
</div>
<div style="background:#edf3f2;border:1px solid #dce7e5;border-radius:10px;padding:18px;margin-top:18px"><strong>You are in guest mode.</strong><p style="color:#71898b;font-size:13px;margin-top:4px">Log in to view height, weight, measurement history, and goal targets. These details are not available in this guest session.</p></div>
<div style="display:flex;gap:12px;margin-top:18px"><a href="{{ route('login.page') }}" class="signin-button" style="height:auto;width:auto;text-decoration:none;padding:12px 20px">Log in for full access</a><a href="{{ route('scan') }}" style="border:1px solid #dce7e5;border-radius:8px;background:#fff;color:#18383c;text-decoration:none;padding:11px 20px;font-size:13px;font-weight:600">Scan again</a></div>
<p style="font-size:11px;color:#91a5a5;margin-top:52px">BMI is a screening measure, not a medical diagnosis.</p>
</main>
<script>lucide.createIcons();</script>
</body>
</html>
