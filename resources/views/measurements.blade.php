@extends('layouts.app')

@section('title', 'Measurements | PhysioTrack')
@section('page-title', 'Measurements')

@section('content')
@php
    $profile = $profile ?? null;
    $goal = $goal ?? null;
    $latest = $latest ?? null;
    $measurements = $measurements ?? collect();
    $sensorId = $latest?->sensor_id ?? $profile?->primary_sensor_id ?? null;
@endphp

<style>
    .m-page { display: flex; flex-direction: column; gap: 20px; }
    .scan-card { display: grid; grid-template-columns: 270px 1fr; background: #fff; border: 1px solid #dce7e5; border-radius: 14px; overflow: hidden; }
    .scan-left { background: #e6f3f0; padding: 18px; display: flex; flex-direction: column; justify-content: space-between; gap: 12px; }
    .scan-tag { font-size: 11px; font-weight: 700; color: #19685f; text-transform: uppercase; }
    .scan-box { background: #fff; border: 1px solid #cfe3df; border-radius: 10px; padding: 12px; }
    .scan-right { padding: 20px 24px; display: flex; justify-content: space-between; align-items: center; gap: 16px; flex-wrap: wrap; }
    .scan-btn { background: #1d7369; color: #fff; border: none; border-radius: 8px; padding: 10px 16px; font-size: 13px; font-weight: 600; cursor: pointer; }
    .scan-btn:disabled { opacity: 0.7; cursor: not-allowed; }
    .grid-4 { display: grid; grid-template-columns: repeat(3, minmax(140px, 1fr)) 1.5fr; gap: 14px; }
    .box { background: #fff; border: 1px solid #dce7e5; border-radius: 12px; padding: 16px; }
    .box.dark { background: #0b3332; color: #fff; border-color: #0b3332; }
    .num { font-size: 26px; font-weight: 700; margin: 8px 0 4px; }
    .muted { font-size: 12px; color: #647573; }
    .box.dark .muted { color: #9ec2bd; }
    .hist { background: #fff; border: 1px solid #dce7e5; border-radius: 12px; padding: 18px; }
    table.t { width: 100%; border-collapse: collapse; font-size: 13px; margin-top: 10px; }
    table.t th { text-align: left; font-size: 11px; color: #7a8b89; text-transform: uppercase; padding: 8px; border-bottom: 1px solid #edf2f1; }
    table.t td { padding: 10px 8px; border-bottom: 1px solid #f3f6f5; }
    @media (max-width: 960px) { .scan-card { grid-template-columns: 1fr; } .grid-4 { grid-template-columns: repeat(2, 1fr); } }
</style>

<div class="m-page">
    <div class="scan-card">
        <div class="scan-left">
            <div class="scan-tag">{{ $latest ? 'Sensor Connected' : 'Sensor Standby' }}</div>
            <div class="scan-box">
                <div style="font-weight:700;">{{ $sensorId ?? 'No sensor connected' }}</div>
                <div class="muted">{{ $latest ? 'Last reading ' . $latest->created_at?->diffForHumans() : 'Awaiting sensor data' }}</div>
            </div>
            <div class="muted" id="scanStatusText">Stand centered &middot; Hold still for 5 sec</div>
        </div>
        <div class="scan-right">
            <div>
                <div class="scan-tag">Quick Body Scan</div>
                <h2 style="margin:4px 0;">Measure height &amp; weight</h2>
                <div class="muted">Step onto the sensor barefoot and stand tall. Measurements and BMI update automatically.</div>
            </div>
            <button type="button" id="scanBtn" class="scan-btn" onclick="triggerScanUI()">Start body scan</button>
        </div>
    </div>

    <div>
        <h3 style="margin-bottom:10px;">Current measurements</h3>
        <div class="grid-4">
            <div class="box">
                <div class="muted">Height</div>
                <div class="num" id="val-height">{{ $latest?->height !== null ? number_format((float) $latest->height, 0) : '--' }} <span class="muted">cm</span></div>
                <div class="muted">Latest ultrasonic reading</div>
            </div>
            <div class="box">
                <div class="muted">Weight</div>
                <div class="num" id="val-weight">{{ $latest?->weight !== null ? number_format((float) $latest->weight, 1) : '--' }} <span class="muted">kg</span></div>
                <div class="muted">Latest load cell reading</div>
            </div>
            <div class="box">
                <div class="muted">Target</div>
                <div class="num">{{ $goal?->target_weight !== null ? number_format((float) $goal->target_weight, 1) : '--' }} <span class="muted">kg</span></div>
                <div class="muted">Target weight goal</div>
            </div>
            <div class="box dark">
                <div class="muted">Body Mass Index</div>
                <div class="num" id="val-bmi">{{ $latest?->bmi !== null ? number_format((float) $latest->bmi, 1) : '--' }}</div>
                <div class="muted">Under 18.5 &middot; Healthy 18.5-24.9 &middot; 30+</div>
            </div>
        </div>
    </div>

    <div class="hist">
        <div style="display:flex;justify-content:space-between;align-items:center;">
            <h3>Measurement history</h3>
            <span class="muted">All recorded scans</span>
        </div>
        <table class="t">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Height</th>
                    <th>Weight</th>
                    <th>BMI</th>
                    <th>Sensor</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($measurements as $row)
                    <tr>
                        <td>{{ $row->created_at?->format('M d, g:i A') }}</td>
                        <td>{{ number_format((float) $row->height, 0) }} cm</td>
                        <td>{{ number_format((float) $row->weight, 1) }} kg</td>
                        <td>{{ $row->bmi !== null ? number_format((float) $row->bmi, 1) : '--' }}</td>
                        <td>{{ $row->sensor_id }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="muted" style="text-align:center;">No measurement history yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<script>
let scanInterval = null;

function triggerScanUI() {
    const btn = document.getElementById('scanBtn');
    const statusText = document.getElementById('scanStatusText');
    if (!btn || scanInterval) return;

    let secondsLeft = 5;
    btn.disabled = true;
    btn.textContent = `Scanning (${secondsLeft}s)...`;
    if (statusText) {
        statusText.textContent = `Hold still... ${secondsLeft}s remaining`;
    }

    scanInterval = setInterval(() => {
        secondsLeft -= 1;
        if (secondsLeft > 0) {
            btn.textContent = `Scanning (${secondsLeft}s)...`;
            if (statusText) {
                statusText.textContent = `Hold still... ${secondsLeft}s remaining`;
            }
        } else {
            clearInterval(scanInterval);
            scanInterval = null;
            btn.textContent = 'Updating...';
            if (statusText) {
                statusText.textContent = 'Refreshing latest reading...';
            }
            window.location.reload();
        }
    }, 1000);
}
</script>
@endsection