<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Scanning | PhysioTrack</title><link rel="icon" type="image/png" href="/favicon.png"><link rel="stylesheet" href="/physiotrack.css?v={{ filemtime(public_path('physiotrack.css')) }}"><link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet"><script src="https://unpkg.com/lucide@latest"></script>
</head>
<body>
<header class="navbar"><a class="brand" href="{{ route('welcome') }}"><span class="brand-logo"><img src="/physiotrack-logo.png" alt="PhysioTrack"></span><span class="brand-name"><h2>PhysioTrack</h2><span>PERSONAL HEALTH</span></span></a><nav class="nav-links"><span style="color:#c5d7d4;font-size:12px">Guest session</span><a href="{{ route('login.page') }}" style="background:#fff;color:#18383c;padding:10px 24px;border-radius:8px">Log in</a></nav></header>
<main class="login-section" style="display:block;padding:48px clamp(16px,6vw,96px)">
<a href="{{ route('welcome') }}" style="color:#278f80;text-decoration:none;font-size:13px;font-weight:600">&larr; Back to home</a>
<h1 style="margin-top:28px;margin-bottom:8px">Your scan is in progress</h1><p style="color:#71898b;margin-bottom:24px">Stay centered on the platform and hold still.</p>
<div class="login-card" style="max-width:none;text-align:center;padding:44px 24px">
<p style="color:#278f80;font-size:11px;font-weight:700;letter-spacing:.06em">STEP 02 / SCANNING</p>
<h2 id="scan-title" style="font-size:30px;margin-top:18px">Measuring...</h2><p id="scan-copy" style="color:#71898b;margin:12px 0 28px">This takes about 10 seconds.</p>
<div style="height:10px;border-radius:999px;background:#dfe7e5;overflow:hidden;max-width:760px;margin:0 auto"><div id="progress" style="height:100%;width:12%;background:#278f80;border-radius:999px;transition:width .25s"></div></div>
<p id="scan-note" style="font-size:12px;color:#91a5a5;margin-top:18px">Your BMI will appear automatically when the scan finishes.</p>
<button id="cancel-btn" class="microsoft-button" type="button" style="max-width:150px;margin:18px auto 0" onclick="window.location='{{ route('welcome') }}'">Cancel scan</button>
</div>
<p style="font-size:11px;color:#91a5a5;margin-top:52px">PhysioTrack · Guest BMI check</p>
</main>
<script>
lucide.createIcons();
let elapsed=0;
const timer=setInterval(()=>{elapsed+=10;document.getElementById('progress').style.width=Math.min(elapsed,100)+'%';if(elapsed>=100){clearInterval(timer);document.getElementById('scan-title').textContent='Scan complete';document.getElementById('scan-copy').textContent='Preparing your BMI result...';setTimeout(()=>window.location='{{ route('bmi-result') }}',400)}},100);
</script>
</body>
</html>
