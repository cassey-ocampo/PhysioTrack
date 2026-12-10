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
    .manual-entry { background: #fff; border: 1px solid #dce7e5; border-radius: 12px; padding: 18px; }
    .manual-entry-fields { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; margin-top: 14px; }
    .manual-entry-field label { display: block; margin-bottom: 6px; color: #29484a; font-size: 12px; font-weight: 600; }
    .manual-entry-field input { width: 100%; border: 1px solid #dce7e5; border-radius: 8px; padding: 10px 12px; }
    .manual-entry-btn { margin-top: 14px; background: #1d7369; color: #fff; border: 0; border-radius: 8px; padding: 10px 16px; font-size: 13px; font-weight: 600; cursor: pointer; }
    .manual-entry-error { color: #b42318; font-size: 12px; margin-top: 5px; }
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
    .trend-section { display: flex; flex-direction: column; gap: 14px; }
    .trend-summary { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px; }
    .trend-stat, .trend-card { background: #fff; border: 1px solid #dce7e5; border-radius: 12px; padding: 16px; }
    .trend-stat-label { color: #647573; font-size: 12px; }
    .trend-stat-value { color: #18383c; font-size: 23px; font-weight: 700; margin: 7px 0 3px; }
    .trend-stat-note { color: #7a8b89; font-size: 11px; }
    .trend-charts { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
    .trend-card h4 { font-size: 15px; margin-bottom: 3px; }
    .trend-card .muted { margin-bottom: 8px; }
    .trend-chart { display: block; width: 100%; height: auto; overflow: visible; }
    .trend-gridline { stroke: #edf2f1; stroke-width: 1; }
    .trend-axis-label { fill: #7a8b89; font-size: 11px; }
    .trend-date-label { fill: #647573; font-size: 11px; }
    .trend-line { fill: none; stroke: #1d7369; stroke-width: 3; stroke-linecap: round; stroke-linejoin: round; }
    .trend-point { fill: #fff; stroke: #1d7369; stroke-width: 3; }
    .trend-empty { color: #647573; font-size: 13px; padding: 28px 8px; text-align: center; }
    @media (max-width: 960px) { .scan-card { grid-template-columns: 1fr; } .grid-4 { grid-template-columns: repeat(2, 1fr); } }
    @media (max-width: 760px) { .trend-charts { grid-template-columns: 1fr; } }
    @media (max-width: 560px) { .manual-entry-fields { grid-template-columns: 1fr; } }
    @media (max-width: 560px) { .trend-summary { grid-template-columns: 1fr; } }
</style>

<div class="m-page">
    <div class="scan-card">
        <div class="scan-left">
            <div class="scan-tag">Sensor disconnected</div>
            <div class="scan-box">
                <div style="font-weight:700;">{{ $sensorId ?? 'No sensor connected' }}</div>
                <div class="muted">{{ $latest ? 'Last reading ' . $latest->created_at?->diffForHumans() : 'Awaiting sensor data' }}</div>
            </div>
            <div class="muted" id="scanStatusText" role="status">Sensor is not connected. Check the sensor connection or use manual entry below.</div>
        </div>
        <div class="scan-right">
            <div>
                <div class="scan-tag">Body scan unavailable</div>
                <h2 style="margin:4px 0;">Measure height &amp; weight</h2>
                <div class="muted">The scan countdown is available when a working sensor connection is detected.</div>
            </div>
            <button type="button" id="scanBtn" class="scan-btn" disabled aria-describedby="scanStatusText">Sensor unavailable</button>
        </div>
    </div>

    <section class="manual-entry" aria-labelledby="manual-entry-heading">
        <h3 id="manual-entry-heading">Add measurements manually</h3>
        <p class="muted">Save height and weight to your account when a sensor is unavailable.</p>
        <form method="POST" action="{{ route('measurements.manual.store') }}">
            @csrf
            <input type="hidden" name="return_to" value="measurements">
            <div class="manual-entry-fields">
                <div class="manual-entry-field">
                    <label for="measurement_height_cm">Height (cm)</label>
                    <input id="measurement_height_cm" name="measurement_height_cm" type="number" min="50" max="300" step="0.1" value="{{ old('measurement_height_cm', $latest?->height ?? $profile?->height_cm) }}" required>
                    @error('measurement_height_cm') <div class="manual-entry-error">{{ $message }}</div> @enderror
                </div>
                <div class="manual-entry-field">
                    <label for="measurement_weight_kg">Weight (kg)</label>
                    <input id="measurement_weight_kg" name="measurement_weight_kg" type="number" min="1" max="500" step="0.1" value="{{ old('measurement_weight_kg', $latest?->weight) }}" required>
                    @error('measurement_weight_kg') <div class="manual-entry-error">{{ $message }}</div> @enderror
                </div>
            </div>
            <button class="manual-entry-btn" type="submit">Save measurement</button>
        </form>
    </section>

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

    <section class="trend-section" aria-labelledby="trend-heading">
        <div>
            <h3 id="trend-heading">Progress at a glance</h3>
            <p class="muted">Changes from the earliest to the latest of your 12 most recent readings.</p>
        </div>

        <div class="trend-summary">
            <article class="trend-stat">
                <div class="trend-stat-label">Total recorded scans</div>
                <div class="trend-stat-value">{{ number_format($measurements->total()) }}</div>
                <div class="trend-stat-note">Across your measurement history</div>
            </article>
            <article class="trend-stat">
                <div class="trend-stat-label">Weight change</div>
                <div class="trend-stat-value">
                    @if ($trendChanges['weight'] !== null)
                        {{ $trendChanges['weight'] > 0 ? '+' : '' }}{{ number_format($trendChanges['weight'], 1) }} kg
                    @else
                        --
                    @endif
                </div>
                <div class="trend-stat-note">
                    @if ($trendChanges['weight'] !== null)
                        Across the readings shown
                    @elseif ($trendMeasurements->isEmpty())
                        Record a scan to start comparing
                    @else
                        Add another reading to compare
                    @endif
                </div>
            </article>
            <article class="trend-stat">
                <div class="trend-stat-label">BMI change</div>
                <div class="trend-stat-value">
                    @if ($trendChanges['bmi'] !== null)
                        {{ $trendChanges['bmi'] > 0 ? '+' : '' }}{{ number_format($trendChanges['bmi'], 1) }} pts
                    @else
                        --
                    @endif
                </div>
                <div class="trend-stat-note">
                    @if ($trendChanges['bmi'] !== null)
                        Across readings with a BMI value
                    @elseif ($bmiTrendMeasurements->isEmpty())
                        Record a scan with a BMI value to start comparing
                    @else
                        Add another reading with a BMI value to compare
                    @endif
                </div>
            </article>
        </div>

        <div class="trend-charts">
            @foreach ($trendCharts as $trend)
                <article class="trend-card">
                    <h4>{{ $trend['title'] }}</h4>
                    <p class="muted">{{ $trend['description'] }}</p>
                    @if (count($trend['chart']['points']) > 0)
                        <svg class="trend-chart" viewBox="0 0 360 232" role="img" aria-label="{{ $trend['title'] }}">
                            @foreach ($trend['chart']['ticks'] as $tick)
                                <line class="trend-gridline" x1="50" y1="{{ $tick['y'] }}" x2="350" y2="{{ $tick['y'] }}" />
                                <text class="trend-axis-label" x="42" y="{{ $tick['y'] + 4 }}" text-anchor="end">{{ number_format($tick['value'], 1) }}</text>
                            @endforeach
                            @if (count($trend['chart']['points']) > 1)
                                <polyline class="trend-line" points="{{ $trend['chart']['polyline'] }}" />
                            @endif
                            @foreach ($trend['chart']['points'] as $point)
                                <circle class="trend-point" cx="{{ $point['x'] }}" cy="{{ $point['y'] }}" r="5">
                                    <title>{{ $point['label'] }}: {{ number_format($point['value'], 1) }} {{ $trend['unit'] }}</title>
                                </circle>
                            @endforeach
                            @if (count($trend['chart']['points']) === 1)
                                <text class="trend-date-label" x="200" y="218" text-anchor="middle">{{ $trend['chart']['points'][0]['label'] }}</text>
                            @else
                                <text class="trend-date-label" x="50" y="218">{{ $trend['chart']['points'][0]['label'] }}</text>
                                <text class="trend-date-label" x="350" y="218" text-anchor="end">{{ $trend['chart']['points'][count($trend['chart']['points']) - 1]['label'] }}</text>
                            @endif
                        </svg>
                    @else
                        <div class="trend-empty">{{ $trend['emptyMessage'] }}</div>
                    @endif
                </article>
            @endforeach
        </div>
    </section>

    <div class="hist">
        <div style="display:flex;justify-content:space-between;align-items:center;">
            <h3>Measurement history</h3>
            <span class="muted">All recorded scans</span>
        </div>
        <table class="t">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Age</th>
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
                        <td>{{ $row->age ?? '--' }}</td>
                        <td>{{ $row->height !== null ? number_format((float) $row->height, 0).' cm' : '--' }}</td>
                        <td>{{ $row->weight !== null ? number_format((float) $row->weight, 1).' kg' : '--' }}</td>
                        <td>{{ $row->bmi !== null ? number_format((float) $row->bmi, 1) : '--' }}</td>
                        <td>{{ $row->sensor_id }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="muted" style="text-align:center;">No measurement history yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@endsection