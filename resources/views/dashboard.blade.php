@php
    $profile = $profile ?? null;
    $goal = $goal ?? null;
    $latest = $latest ?? null;
    $recent = $recent ?? collect();
    $heightCm = $heightCm ?? $latest?->height;
    $weightKg = $weightKg ?? $latest?->weight;
    $bmi = $bmi ?? $latest?->bmi;
    $weightDelta = $weightDelta ?? null;
    $macroPlans = $macroPlans ?? [];
    $savedGoalType = $goal?->goal_type ?: null;
    $activePlanKey = request('show_all') ? null : $savedGoalType;
    $dashboardName = $profile?->name ?? auth()->user()?->name ?? 'PhysioTrack User';
    $firstName = collect(preg_split('/\s+/', trim($dashboardName)))->filter()->first() ?: 'PhysioTrack';
    $hour = now()->hour;
    $greeting = match (true) {
        $hour < 12 => 'Good morning',
        $hour < 18 => 'Good afternoon',
        default => 'Good evening',
    };
@endphp

@extends('layouts.app')

@section('title', 'Overview | PhysioTrack')
@section('page-title', $greeting.', '.$firstName)

@section('content')
<style>
    .dash-wrap { display: flex; flex-direction: column; gap: 20px; }
    .dash-top { display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; flex-wrap: wrap; }
    .dash-sub { color: #5d6f6d; font-size: 13px; margin-top: 4px; }
    .sync-pill {
        background: #ffffff;
        border: 1px solid #d9e5e3;
        border-radius: 999px;
        padding: 6px 12px;
        font-size: 12px;
        color: #1f6f66;
        font-weight: 600;
    }

    .scan-banner {
        display: grid;
        grid-template-columns: 280px 1fr;
        background: #ffffff;
        border: 1px solid #d9e5e3;
        border-radius: 14px;
        overflow: hidden;
    }
    .sensor-pane {
        background: #e6f3f0;
        padding: 20px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        gap: 14px;
    }
    .sensor-badge { font-size: 11px; font-weight: 700; letter-spacing: 0.06em; color: #19685f; text-transform: uppercase; }
    .sensor-box { background: #ffffff; border-radius: 10px; padding: 12px; border: 1px solid #cfe3df; }
    .sensor-title { font-weight: 700; font-size: 14px; color: #122120; }
    .sensor-meta { font-size: 12px; color: #5a6c6a; margin-top: 2px; }
    .scan-pane {
        padding: 22px 24px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        flex-wrap: wrap;
    }
    .scan-kicker { font-size: 11px; font-weight: 700; letter-spacing: 0.06em; color: #1f6f66; text-transform: uppercase; }
    .scan-pane h2 { font-size: 20px; margin: 4px 0 6px; color: #122120; }
    .scan-pane p { font-size: 13px; color: #5a6c6a; max-width: 520px; }
    .scan-btn {
        background: #1d7369;
        color: #ffffff;
        border: none;
        border-radius: 8px;
        padding: 11px 18px;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
        text-decoration: none;
        display: inline-block;
    }
    .scan-btn:hover { background: #165b53; }

    .sec-head { display: flex; justify-content: space-between; align-items: baseline; margin-bottom: 10px; }
    .sec-head h3 { font-size: 16px; color: #122120; }
    .sec-head span { font-size: 12px; color: #647573; }

    .metrics-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(150px, 1fr)) 1.55fr;
        gap: 14px;
    }
    .m-card {
        background: #ffffff;
        border: 1px solid #dce7e5;
        border-radius: 12px;
        padding: 16px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        min-height: 132px;
    }
    .m-label { font-size: 12px; color: #5f716f; font-weight: 500; }
    .m-val { font-size: 26px; font-weight: 700; color: #122120; margin: 8px 0 4px; }
    .m-val span { font-size: 13px; font-weight: 500; color: #647573; }
    .m-foot { font-size: 11px; color: #6d7e7c; }

    .bmi-dark {
        background: #0b3332;
        color: #ffffff;
        border-color: #0b3332;
    }
    .bmi-dark .m-label { color: #9ec2bd; font-size: 11px; letter-spacing: 0.05em; text-transform: uppercase; }
    .bmi-dark .m-val { color: #ffffff; }
    .bmi-status { font-size: 12px; color: #7be0c3; font-weight: 600; margin-left: 6px; }
    .bmi-bar { height: 6px; border-radius: 999px; background: linear-gradient(90deg, #56a8e8 0% 25%, #37c48e 25% 65%, #f0b44c 65% 82%, #e06c53 82% 100%); margin: 10px 0 6px; }
    .bmi-scale { display: flex; justify-content: space-between; font-size: 10px; color: #9ec2bd; }

    .macros-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 14px; }
    .macros-grid.single-mode { grid-template-columns: 1fr; max-width: 500px; }
    .macros-empty {
        background: #ffffff;
        border: 1px solid #dce7e5;
        border-radius: 12px;
        padding: 20px;
        text-align: center;
        color: #647573;
        font-size: 13px;
    }
    .plan-card {
        background: #ffffff;
        border: 1px solid #dce7e5;
        border-radius: 12px;
        padding: 18px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        gap: 14px;
    }
    .plan-card.active { border: 1.5px solid #1d7369; box-shadow: 0 6px 18px rgba(29, 115, 105, 0.08); }
    .plan-top { display: flex; justify-content: space-between; align-items: flex-start; gap: 8px; }
    .plan-title { font-size: 15px; font-weight: 700; color: #122120; }
    .plan-sub { font-size: 12px; color: #647573; margin-top: 2px; }
    .plan-badge { font-size: 11px; background: #eef4f3; color: #1f6f66; padding: 3px 8px; border-radius: 6px; font-weight: 600; white-space: nowrap; }
    .plan-kcal { font-size: 24px; font-weight: 700; color: #122120; }
    .plan-kcal span { font-size: 12px; font-weight: 500; color: #647573; }
    .macro-row { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; border-top: 1px solid #eef3f2; padding-top: 10px; font-size: 12px; }
    .macro-val { font-weight: 700; color: #122120; font-size: 14px; margin-top: 2px; }
    .plan-btn {
        width: 100%;
        padding: 9px 12px;
        border-radius: 8px;
        font-size: 12px;
        font-weight: 600;
        cursor: pointer;
        border: 1px solid #d4e0de;
        background: #ffffff;
        color: #122120;
    }
    .plan-card.active .plan-btn { background: #1d7369; color: #ffffff; border-color: #1d7369; }
    .switch-link { font-size: 12px; font-weight: 600; color: #1d7369; text-decoration: none; }

    .history-card { background: #ffffff; border: 1px solid #dce7e5; border-radius: 12px; padding: 18px; }
    .history-head { display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; }
    .history-head a { font-size: 12px; font-weight: 600; color: #1d7369; text-decoration: none; }
    table.hist-table { width: 100%; border-collapse: collapse; font-size: 13px; }
    table.hist-table th { text-align: left; font-size: 11px; text-transform: uppercase; color: #7a8b89; padding: 8px 10px; border-bottom: 1px solid #edf2f1; }
    table.hist-table td { padding: 11px 10px; border-bottom: 1px solid #f3f6f5; color: #122120; }
    .bmi-dot { display: inline-block; width: 7px; height: 7px; border-radius: 50%; background: #22a06b; margin-right: 6px; }

    @media (max-width: 980px) {
        .scan-banner { grid-template-columns: 1fr; }
        .metrics-grid { grid-template-columns: repeat(2, 1fr); }
        .macros-grid { grid-template-columns: 1fr; }
    }
</style>

<div class="dash-wrap">
    <div class="dash-top">
        <div>
            <h1>{{ $greeting }}, {{ $firstName }}</h1>
            <div class="dash-sub">Here's your health snapshot for {{ now()->format('l, F j') }}.</div>
        </div>
        <div class="sync-pill">
            {{ $latest?->created_at ? 'Synced ' . $latest->created_at->diffForHumans() : 'Awaiting first sensor sync' }}
        </div>
    </div>

    <div class="scan-banner">
        <div class="sensor-pane">
            <div class="sensor-badge">Sensor Disconnected</div>
            <div class="sensor-box">
                <div class="sensor-title">{{ $latest?->sensor_id ?? ($profile?->primary_sensor_id ?? 'No sensor assigned') }}</div>
                <div class="sensor-meta">Ultrasonic + Load Cell Node</div>
            </div>
            <div class="sensor-meta">
                {{ $latest?->created_at ? 'Last reading ' . $latest->created_at->diffForHumans() : 'Ready for a new measurement' }}
            </div>
        </div>
        <div class="scan-pane">
            <div>
                <div class="scan-kicker">Quick Body Scan</div>
                <h2>Measure height &amp; weight</h2>
                <p>Step onto the sensor platform and stand straight. Height, weight, BMI, and daily targets update automatically from new readings.</p>
            </div>
            <a href="{{ route('measurements') }}" class="scan-btn">View Live Readings</a>
        </div>
    </div>

    <div>
        <div class="sec-head">
            <h3>Current measurements</h3>
            <span>{{ $latest?->created_at ? 'Last measured ' . $latest->created_at->format('M d, Y \a\t g:i A') : 'No measurements recorded yet' }}</span>
        </div>

        <div class="metrics-grid">
            <div class="m-card">
                <div class="m-label">Height</div>
                <div class="m-val">{{ $heightCm !== null ? number_format((float) $heightCm, 0) : '--' }} <span>cm</span></div>
                <div class="m-foot">{{ $latest ? 'Latest scan or manual reading' : 'Saved profile height' }}</div>
            </div>

            <div class="m-card">
                <div class="m-label">Weight</div>
                <div class="m-val">{{ $weightKg !== null ? number_format((float) $weightKg, 1) : '--' }} <span>kg</span></div>
                <div class="m-foot">
                    @if ($weightDelta !== null)
                        {{ ($weightDelta > 0 ? '+' : '') . $weightDelta }} kg vs prior scan
                    @else
                        Latest scan or manual reading
                    @endif
                </div>
            </div>

            <div class="m-card">
                <div class="m-label">Target</div>
                <div class="m-val">{{ $goal?->target_weight !== null ? number_format((float) $goal->target_weight, 1) : '--' }} <span>kg</span></div>
                <div class="m-foot">
                    @if ($weightKg !== null && $goal?->target_weight !== null)
                        {{ number_format(abs((float) $weightKg - (float) $goal->target_weight), 1) }} kg from target
                    @else
                        Set in Goal targets
                    @endif
                </div>
            </div>

            <div class="m-card bmi-dark">
                <div class="m-label">Body Mass Index</div>
                <div>
                    <span class="m-val">{{ $bmi !== null ? number_format((float) $bmi, 1) : '--' }}</span>
                    @if ($bmi !== null)
                        <span class="bmi-status">
                            @if ($age !== null && $age < 18) BMI-for-age interpretation needed
                            @elseif ($age === null) Add birth date for interpretation
                            @elseif ($bmi < 18.5) Underweight
                            @elseif ($bmi < 25) Healthy range
                            @elseif ($bmi < 30) Overweight
                            @else Obese range
                            @endif
                        </span>
                    @endif
                </div>
                <div>
                    <div class="bmi-bar"></div>
                    <div class="bmi-scale">
                        <span>Under 18.5</span>
                        <span>Healthy 18.5-24.9</span>
                        <span>30+</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div>
        <div class="sec-head">
            <h3>Estimated daily macros</h3>
            <div>
                @if ($activePlanKey)
                    <a href="{{ route('dashboard', ['show_all' => 1]) }}" class="switch-link">Switch target &rarr;</a>
                @else
                    <span>{{ $weightKg !== null ? 'Recommended daily targets based on ' . number_format((float) $weightKg, 1) . ' kg.' : 'No measurements recorded yet' }}</span>
                @endif
            </div>
        </div>
        <p class="dash-sub">Estimates use age, height, weight, the selected Mifflin–St Jeor formula, and a light-activity multiplier.</p>

        @if (count($macroPlans) > 0)
            <div class="macros-grid {{ $activePlanKey ? 'single-mode' : '' }}">
                @foreach ($macroPlans as $plan)
                    @php 
                        $planKey = $plan['key'] ?? ''; 
                        $isActive = ($planKey === $savedGoalType);
                    @endphp
                    @if (! $activePlanKey || $planKey === $activePlanKey)
                        <div class="plan-card {{ $isActive ? 'active' : '' }}">
                            <div>
                                <div class="plan-top">
                                    <div>
                                        <div class="plan-title">{{ $plan['title'] }}</div>
                                        <div class="plan-sub">{{ $plan['subtitle'] }}</div>
                                    </div>
                                    <span class="plan-badge">{{ $plan['badge'] }}</span>
                                </div>
                                <div style="margin-top: 12px;">
                                    <div class="m-label" style="font-size: 10px; text-transform: uppercase;">Daily Calories</div>
                                    <div class="plan-kcal">{{ number_format((int) $plan['calories']) }} <span>kcal</span></div>
                                </div>
                            </div>

                            <div>
                                <div class="macro-row">
                                    <div>
                                        <div class="m-label">Protein</div>
                                        <div class="macro-val">{{ $plan['protein'] }} g</div>
                                    </div>
                                    <div>
                                        <div class="m-label">Carbs</div>
                                        <div class="macro-val">{{ $plan['carbs'] }} g</div>
                                    </div>
                                    <div>
                                        <div class="m-label">Fats</div>
                                        <div class="macro-val">{{ $plan['fats'] }} g</div>
                                    </div>
                                </div>
                                <form method="POST" action="{{ route('goals.update') }}" style="margin-top: 12px;">
                                    @csrf
                                    <input type="hidden" name="goal_type" value="{{ $planKey }}">
                                    <input type="hidden" name="daily_calories" value="{{ $plan['calories'] }}">
                                    <input type="hidden" name="daily_protein_g" value="{{ $plan['protein'] }}">
                                    <input type="hidden" name="daily_carbs_g" value="{{ $plan['carbs'] }}">
                                    <input type="hidden" name="daily_fats_g" value="{{ $plan['fats'] }}">
                                    <button type="submit" class="plan-btn" {{ $isActive ? 'disabled' : '' }}>
                                        {{ $isActive ? 'Active target' : 'Choose ' . strtolower($plan['title']) }}
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endif
                @endforeach
            </div>
        @else
            <div class="macros-empty">
                No estimates yet. Save a weight measurement, your birth date, and a calorie formula in Account to generate daily macro targets.
            </div>
        @endif
    </div>

    <div class="history-card">
        <div class="history-head">
            <div>
                <h3>Measurement history</h3>
                <div class="dash-sub">Your latest height, weight, and automatic BMI results</div>
            </div>
            <a href="{{ route('measurements') }}">View all &rarr;</a>
        </div>

        <table class="hist-table">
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
                @forelse ($recent as $row)
                    <tr>
                        <td>{{ $row->created_at?->format('M d, g:i A') }}</td>
                        <td>{{ $row->age ?? '--' }}</td>
                        <td>{{ $row->height !== null ? number_format((float) $row->height, 0).' cm' : '--' }}</td>
                        <td>{{ $row->weight !== null ? number_format((float) $row->weight, 1).' kg' : '--' }}</td>
                        <td><span class="bmi-dot"></span>{{ $row->bmi !== null ? number_format((float) $row->bmi, 1) : '--' }}</td>
                        <td>{{ $row->sensor_id }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="text-align: center; color: #647573; padding: 18px;">
                            No measurements recorded yet.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection