@extends('layouts.app')

@section('title', 'Sensor Settings | PhysioTrack')
@section('page-title', 'Sensor Settings')

@section('content')

@php
    $sensors = [
        ['Ultrasonic Sensor', 'Measures height', 'ruler'],
        ['Load Cell Sensor', 'Measures weight', 'scale'],
    ];
@endphp

<style>
.sensor-list{display:grid;gap:12px}.sensor-card{background:#fff;border:1px solid #dce7e5;border-radius:10px;padding:18px}.sensor-card-head{display:flex;align-items:center;gap:12px}.sensor-card h3{font-size:14px}.sensor-card p{font-size:11px;color:#647573}.sensor-icon{width:36px;height:36px;border-radius:8px;background:#edf3f2;color:#278f80;display:flex;align-items:center;justify-content:center}.sensor-status{display:flex;gap:8px;align-items:center;color:#647573;font-size:11px;border-top:1px solid #edf2f1;margin-top:14px;padding-top:12px}.sensor-status::before{content:'';width:7px;height:7px;border-radius:50%;background:#a6b2b0}
.esp-setup{background:#fff;border:1px solid #dce7e5;border-radius:10px;padding:20px}.esp-setup h3{margin:0 0 8px;font-size:16px}.esp-setup p,.esp-setup li{color:#647573;font-size:13px;line-height:1.6}.esp-setup code,.esp-setup pre{font-family:Consolas,monospace}.esp-setup pre{overflow:auto;padding:14px;border-radius:8px;background:#f3f7f6;color:#18383c;font-size:12px}.esp-token{padding:14px;border:1px solid #e7c56b;border-radius:8px;background:#fff9e8}.esp-token code{overflow-wrap:anywhere;color:#18383c}.esp-actions{display:flex;flex-wrap:wrap;gap:10px;margin-top:14px}.esp-actions button{border:0;border-radius:7px;padding:10px 14px;background:#1d7369;color:#fff;font:inherit;font-weight:600;cursor:pointer}.esp-actions .revoke{background:#a63d40}.esp-notice{margin:0 0 14px;padding:12px;border-radius:8px;background:#edf7f4;color:#19685f;font-size:13px}
</style>
@if (session('status'))
    <p class="esp-notice" role="status">{{ session('status') }}</p>
@endif

<div class="sensor-list">
    @foreach($sensors as [$name, $function, $icon])
    <article class="sensor-card">
        <div class="sensor-card-head"><div class="sensor-icon"><i data-lucide="{{ $icon }}"></i></div><div><h3>{{ $name }}</h3><p>{{ $function }}</p></div></div>
        <div class="sensor-status">Not connected</div>
    </article>
    @endforeach
</div>

<section class="esp-setup" aria-labelledby="esp-setup-heading" style="margin-top:16px">
    <h3 id="esp-setup-heading">Connect your ESP-12E</h3>
    <p>The Arduino Uno reads the sensors and keypad; the NodeMCU connects to Wi-Fi and sends a scan to PhysioTrack when the user presses A.</p>

    @if (session('espToken'))
        <div class="esp-token" role="alert">
            <strong>Copy this token now. It is only shown once.</strong>
            <p><code>{{ session('espToken') }}</code></p>
        </div>
    @endif

    <p>
        Device status:
        @if ($espLastMeasurement)
            Last reading received {{ $espLastMeasurement->created_at?->diffForHumans() }}.
        @elseif ($espTokenConfigured)
            Token ready; awaiting the first reading.
        @else
            Not configured.
        @endif
    </p>

    <ol>
        <li>Generate a token here and copy it into <code>DEVICE_TOKEN</code> in the NodeMCU sketch. Keep it private; rotating or revoking it disables the old token.</li>
        <li>Set <code>WIFI_SSID</code>, <code>WIFI_PASSWORD</code>, <code>SERVER_HOST</code>, and <code>SERVER_PORT</code> in the NodeMCU sketch. For local testing, use the computer's LAN IP (not <code>localhost</code>), run <code>php artisan serve --host=0.0.0.0 --port=8000</code>, and connect both boards and the computer to the same 2.4 GHz Wi-Fi network.</li>
        <li>The Uno prompts for age and asks the user to step onto the platform. Press A to upload the displayed results; press B to rescan. The NodeMCU sends the JSON below to <code>{{ $apiEndpoint }}</code> with <code>Authorization: Bearer YOUR_DEVICE_TOKEN</code>.</li>
    </ol>
    <pre>{
  "age": 34,
  "height": 175.5,
  "weight": 72.4,
  "height_sensor_ok": true,
  "weight_sensor_ok": true
}</pre>
    <p>Send <code>null</code> for a failed measurement and set its sensor flag to <code>false</code>. At least one sensor must succeed for a scan to be saved. Height is in centimeters and weight is in kilograms. The supplied NodeMCU sketch uses plain HTTP for trusted local-network testing; for a public website, use HTTPS and validate the site's trusted root certificate.</p>

    <div class="esp-actions">
        <form method="POST" action="{{ route('sensors.token.create') }}">
            @csrf
            <button type="submit">{{ $espTokenConfigured ? 'Rotate device token' : 'Generate device token' }}</button>
        </form>
        @if ($espTokenConfigured)
            <form method="POST" action="{{ route('sensors.token.destroy') }}">
                @csrf
                @method('DELETE')
                <button class="revoke" type="submit">Revoke device access</button>
            </form>
        @endif
    </div>
</section>

@endsection