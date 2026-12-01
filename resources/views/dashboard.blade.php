@extends('layouts.app')

@section('title', 'Overview | PhysioTrack')
@section('page-title', 'Overview')

@section('content')

<div class="pt-ov-wrap">

    {{-- HEADER + DETECTED USER PROFILE --}}
    <div class="pt-ov-header">
        <div>
            <h1 class="pt-ov-greeting">
                <span id="ovGreeting">Good morning</span>, <span id="ovFirstName">{{ explode(' ', trim($ptUser['name'] ?? 'User'))[0] }}</span>
            </h1>
            <p class="pt-ov-subtitle">
                Signed in as <strong>{{ $ptUser['name'] ?? 'User' }}</strong> ({{ $ptUser['email'] ?? '' }}) · <span id="ovFullDate">Monday, November 30</span>.
            </p>
        </div>

        <div class="pt-ov-header-right">
            <div class="pt-ov-profile-chip">
                <span class="pt-ov-chip-avatar" id="ovChipAvatar">PT</span>
                <div>
                    <strong id="ovChipName">{{ $ptUser['name'] ?? 'User' }}</strong>
                    <small id="ovChipMeta">{{ $ptUser['email'] ?? '' }} · {{ $ptUser['provider'] ?? 'Account' }}</small>
                </div>
            </div>
            <div class="pt-ov-sync-pill" id="ovSyncPill">
                <span class="pt-ov-dot"></span>
                <span id="ovSyncLabel">Synced just now</span>
            </div>
            <form action="/logout" method="POST" style="display:inline;">
                @csrf
                <button type="submit" class="pt-ov-logout-btn">Sign out</button>
            </form>
        </div>
    </div>

    {{-- REGISTERED ACCOUNTS & PROFILE SUMMARY --}}
    <section class="pt-ov-card pt-ov-accounts-card">
        <div class="pt-ov-section-head">
            <div>
                <h2>Active Profile &amp; Registered Accounts</h2>
                <p>Detected accounts stored in your PhysioTrack database ({{ count($registeredAccounts ?? []) }} total)</p>
            </div>
            <a href="/register" class="pt-ov-view-all">+ Register another account</a>
        </div>

        <div class="pt-ov-account-list">
            @foreach (($registeredAccounts ?? []) as $acct)
                @php
                    $isCurrent = (int) ($acct->id ?? 0) === (int) ($ptUser['id'] ?? 0);
                    $words = preg_split('/\s+/', trim($acct->name ?? 'U'));
                    $initials = strtoupper(substr($words[0] ?? 'U', 0, 1) . substr($words[1] ?? '', 0, 1));
                @endphp
                <div class="pt-ov-account-item {{ $isCurrent ? 'is-current' : '' }}">
                    <span class="pt-ov-acct-avatar">{{ $initials }}</span>
                    <div class="pt-ov-acct-info">
                        <strong>{{ $acct->name }}</strong>
                        <small>{{ $acct->email }}</small>
                    </div>
                    @if ($isCurrent)
                        <span class="pt-ov-pill-green">Active Profile</span>
                    @endif
                </div>
            @endforeach
        </div>
    </section>

    {{-- QUICK BODY SCAN (ARDUINO SENSOR) --}}
    <section class="pt-ov-card pt-ov-scan-card">
        <div class="pt-ov-scan-sensor">
            <span class="pt-ov-eyebrow pt-ov-green">● SENSOR CONNECTED</span>
            <div class="pt-ov-sensor-box">
                <div class="pt-ov-sensor-icon">
                    <i data-lucide="scale" width="22" height="22"></i>
                </div>
                <div>
                    <strong>PT Sensor One</strong>
                    <p>Arduino height &amp; weight · Ready</p>
                </div>
            </div>
            <small class="pt-ov-ready">● Awaiting scan trigger</small>
        </div>

        <div class="pt-ov-scan-body">
            <div>
                <span class="pt-ov-eyebrow">QUICK BODY SCAN</span>
                <h2>Measure height &amp; weight</h2>
                <p>Step onto the sensor barefoot and stand tall. Scanned height and weight from Arduino update your BMI, daily macros, and history automatically.</p>
                <div class="pt-ov-scan-checks">
                    <span>✓ Stand centered</span>
                    <span>✓ Hold still for 5 sec</span>
                </div>
            </div>

            <div class="pt-ov-scan-action">
                <button type="button" class="pt-ov-btn-primary" id="ovStartScanBtn">
                    <i data-lucide="scan-line" width="16" height="16"></i>
                    <span id="ovScanBtnText">Start body scan</span>
                </button>
                <small id="ovScanHint">Reads Arduino height &amp; weight</small>
            </div>
        </div>
    </section>

    {{-- ARDUINO SCAN INPUT PANEL --}}
    <section class="pt-ov-card pt-ov-arduino-panel" id="ovArduinoPanel" style="display:none;">
        <div class="pt-ov-arduino-head">
            <div>
                <span class="pt-ov-eyebrow">ARDUINO SENSOR INPUT</span>
                <h3>Record Scanned Height &amp; Weight</h3>
            </div>
            <button type="button" class="pt-ov-close-btn" id="ovCloseArduinoBtn" aria-label="Close">&times;</button>
        </div>

        <form id="ovArduinoForm" class="pt-ov-arduino-form">
            @csrf
            <div class="pt-ov-field">
                <label for="arduinoHeight">Scanned Height (cm)</label>
                <input type="number" step="0.01" min="50" max="260" id="arduinoHeight" name="height_cm" required>
            </div>
            <div class="pt-ov-field">
                <label for="arduinoWeight">Scanned Weight (kg)</label>
                <input type="number" step="0.01" min="10" max="400" id="arduinoWeight" name="weight_kg" required>
            </div>
            <div class="pt-ov-field pt-ov-field-submit">
                <button type="submit" class="pt-ov-btn-primary" id="ovSaveScanBtn">
                    Save Scan &amp; Calculate
                </button>
            </div>
        </form>
    </section>

    {{-- CURRENT MEASUREMENTS --}}
    <section class="pt-ov-section">
        <div class="pt-ov-section-head">
            <div>
                <h2>Current measurements</h2>
                <p id="ovLastMeasured">Last measured --</p>
            </div>
            <span class="pt-ov-pill-green" id="ovNetChangeBadge">● Calculated from scan</span>
        </div>

        <div class="pt-ov-metrics-grid">
            <div class="pt-ov-metric-card">
                <div class="pt-ov-metric-top">
                    <span>Height</span>
                    <i data-lucide="ruler" width="15" height="15"></i>
                </div>
                <div class="pt-ov-metric-num">
                    <strong id="ovHeightVal">--</strong> <small>cm</small>
                </div>
                <p class="pt-ov-metric-sub">Latest scanned height</p>
            </div>

            <div class="pt-ov-metric-card">
                <div class="pt-ov-metric-top">
                    <span>Weight</span>
                    <i data-lucide="shopping-bag" width="15" height="15"></i>
                </div>
                <div class="pt-ov-metric-num">
                    <strong id="ovWeightVal">--</strong> <small>kg</small>
                </div>
                <p class="pt-ov-metric-sub">Latest scanned weight</p>
            </div>

            <div class="pt-ov-metric-card">
                <div class="pt-ov-metric-top">
                    <span>Target</span>
                    <i data-lucide="crosshair" width="15" height="15"></i>
                </div>
                <div class="pt-ov-metric-num">
                    <strong id="ovTargetVal">72.0</strong> <small>kg</small>
                </div>
                <p class="pt-ov-metric-sub" id="ovTargetDiff">-- kg from target</p>
            </div>

            <div class="pt-ov-bmi-card">
                <div class="pt-ov-bmi-top">
                    <span class="pt-ov-eyebrow pt-ov-bmi-eyebrow">BODY MASS INDEX</span>
                    <i data-lucide="heart" width="15" height="15"></i>
                </div>
                <div class="pt-ov-bmi-main">
                    <strong id="ovBmiVal">--</strong>
                    <span id="ovBmiCategory">Awaiting scan</span>
                </div>
                <div class="pt-ov-bmi-track">
                    <span class="pt-ov-bmi-pin" id="ovBmiPin" style="left: 50%;"></span>
                </div>
                <div class="pt-ov-bmi-labels">
                    <span>Under 18.5</span>
                    <span>Healthy 18.5–24.9</span>
                    <span>30+</span>
                </div>
            </div>
        </div>
    </section>

    {{-- ESTIMATED DAILY MACROS --}}
    <section class="pt-ov-section">
        <div class="pt-ov-section-head">
            <div>
                <h2>
                    Estimated daily macros
                    <span class="pt-ov-tag" id="ovMacroWeightTag">Based on -- kg</span>
                </h2>
                <p>Recommended daily targets calculated from your latest scanned weight and moderate activity.</p>
            </div>
            <span class="pt-ov-pill-green" id="ovGoalSelectedBadge">✓ Maintain selected</span>
        </div>

        <div class="pt-ov-goals-grid">
            <article class="pt-ov-goal-card" data-goal="lose">
                <div class="pt-ov-goal-top">
                    <div>
                        <h3>Lose Fat</h3>
                        <p>A steady calorie deficit that protects lean mass.</p>
                    </div>
                    <span class="pt-ov-radio"></span>
                </div>
                <div class="pt-ov-cals">
                    <small>DAILY CALORIES</small>
                    <div><strong id="ovLoseCals">--</strong> <small>kcal</small> <span>-300 kcal</span></div>
                </div>
                <div class="pt-ov-macros">
                    <div><span>Protein</span><strong id="ovLoseP">-- g</strong></div>
                    <div><span>Carbs</span><strong id="ovLoseC">-- g</strong></div>
                    <div><span>Fats</span><strong id="ovLoseF">-- g</strong></div>
                </div>
                <button type="button" class="pt-ov-goal-btn" data-goal-btn="lose">Choose lose fat</button>
            </article>

            <article class="pt-ov-goal-card is-selected" data-goal="maintain">
                <div class="pt-ov-goal-top">
                    <div>
                        <h3>Maintain</h3>
                        <p>Balanced energy for stable weight and recovery.</p>
                    </div>
                    <span class="pt-ov-radio"></span>
                </div>
                <div class="pt-ov-cals">
                    <small>DAILY CALORIES</small>
                    <div><strong id="ovMaintainCals">--</strong> <small>kcal</small> <span>Baseline</span></div>
                </div>
                <div class="pt-ov-macros">
                    <div><span>Protein</span><strong id="ovMaintainP">-- g</strong></div>
                    <div><span>Carbs</span><strong id="ovMaintainC">-- g</strong></div>
                    <div><span>Fats</span><strong id="ovMaintainF">-- g</strong></div>
                </div>
                <button type="button" class="pt-ov-goal-btn" data-goal-btn="maintain">Selected goal</button>
            </article>

            <article class="pt-ov-goal-card" data-goal="bulk">
                <div class="pt-ov-goal-top">
                    <div>
                        <h3>Bulk</h3>
                        <p>A controlled surplus to support strength and muscle.</p>
                    </div>
                    <span class="pt-ov-radio"></span>
                </div>
                <div class="pt-ov-cals">
                    <small>DAILY CALORIES</small>
                    <div><strong id="ovBulkCals">--</strong> <small>kcal</small> <span>+330 kcal</span></div>
                </div>
                <div class="pt-ov-macros">
                    <div><span>Protein</span><strong id="ovBulkP">-- g</strong></div>
                    <div><span>Carbs</span><strong id="ovBulkC">-- g</strong></div>
                    <div><span>Fats</span><strong id="ovBulkF">-- g</strong></div>
                </div>
                <button type="button" class="pt-ov-goal-btn" data-goal-btn="bulk">Choose bulk</button>
            </article>
        </div>
    </section>

    {{-- MEASUREMENT HISTORY --}}
    <section class="pt-ov-card pt-ov-section">
        <div class="pt-ov-section-head">
            <div>
                <h2>Measurement history</h2>
                <p>Recorded height, weight, BMI, and timestamp from previous scans</p>
            </div>
            <a href="/measurements" class="pt-ov-view-all">View all →</a>
        </div>

        <div class="pt-ov-table-wrap">
            <table class="pt-ov-table">
                <thead>
                    <tr>
                        <th>DATE &amp; TIME</th>
                        <th>HEIGHT</th>
                        <th>WEIGHT</th>
                        <th>BMI</th>
                        <th class="pt-ov-right">CHANGE</th>
                    </tr>
                </thead>
                <tbody id="ovHistoryBody"></tbody>
            </table>
        </div>
    </section>

</div>

<style>
    .pt-ov-wrap { display: flex; flex-direction: column; gap: 20px; }
    .pt-ov-header { display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; flex-wrap: wrap; }
    .pt-ov-greeting { font-size: clamp(24px, 2.5vw, 30px); font-weight: 700; color: #122624; }
    .pt-ov-subtitle { font-size: 13px; color: #6c807e; margin-top: 2px; }
    .pt-ov-header-right { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
    .pt-ov-profile-chip { display: inline-flex; align-items: center; gap: 10px; background: #fff; border: 1px solid #e2ece9; padding: 6px 12px; border-radius: 12px; }
    .pt-ov-profile-chip strong { display: block; font-size: 12.5px; color: #122624; }
    .pt-ov-profile-chip small { display: block; font-size: 11px; color: #6c807e; }
    .pt-ov-chip-avatar { width: 30px; height: 30px; border-radius: 50%; background: #103438; color: #fff; font-size: 11px; font-weight: 700; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; }
    .pt-ov-sync-pill { display: inline-flex; align-items: center; gap: 8px; background: #fff; border: 1px solid #e2ece9; padding: 8px 14px; border-radius: 999px; font-size: 12px; color: #2b4542; }
    .pt-ov-dot { width: 7px; height: 7px; border-radius: 50%; background: #1d9a78; display: inline-block; }
    .pt-ov-logout-btn { background: #fff; border: 1px solid #d7e3e0; color: #2b4542; padding: 8px 14px; border-radius: 10px; font-size: 12.5px; font-weight: 600; cursor: pointer; }
    .pt-ov-logout-btn:hover { background: #f2f7f5; }
    .pt-ov-card { background: #fff; border: 1px solid #e4ecea; border-radius: 18px; padding: clamp(16px, 2.2vw, 22px); }
    .pt-ov-account-list { display: grid; grid-template-columns: repeat(auto-fit, minmax(230px, 1fr)); gap: 12px; margin-top: 8px; }
    .pt-ov-account-item { display: flex; align-items: center; gap: 10px; padding: 10px 12px; border: 1px solid #e4ecea; border-radius: 12px; background: #f9fcfa; }
    .pt-ov-account-item.is-current { border-color: #1d8a6c; background: #eef7f4; }
    .pt-ov-acct-avatar { width: 34px; height: 34px; border-radius: 50%; background: #103438; color: #fff; font-size: 11.5px; font-weight: 700; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; }
    .pt-ov-acct-info { display: flex; flex-direction: column; min-width: 0; flex: 1; }
    .pt-ov-acct-info strong { font-size: 13px; color: #122624; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .pt-ov-acct-info small { font-size: 11.5px; color: #6c807e; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .pt-ov-scan-card { display: grid; grid-template-columns: minmax(240px, 280px) 1fr; gap: 22px; align-items: center; }
    .pt-ov-scan-sensor { background: #eef7f4; border-radius: 14px; padding: 16px; display: flex; flex-direction: column; gap: 12px; }
    .pt-ov-eyebrow { font-size: 10px; font-weight: 700; letter-spacing: 0.06em; color: #1b8a6b; display: block; margin-bottom: 4px; }
    .pt-ov-sensor-box { display: flex; align-items: center; gap: 12px; background: #fff; padding: 12px; border-radius: 12px; }
    .pt-ov-sensor-icon { width: 40px; height: 40px; border-radius: 10px; background: #e3f3ee; color: #1b8a6b; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
    .pt-ov-sensor-box p { font-size: 11.5px; color: #6c807e; margin-top: 2px; }
    .pt-ov-ready { font-size: 11px; color: #1b8a6b; }
    .pt-ov-scan-body { display: flex; justify-content: space-between; align-items: center; gap: 18px; flex-wrap: wrap; }
    .pt-ov-scan-body h2 { font-size: clamp(19px, 2vw, 22px); color: #122624; margin-bottom: 6px; }
    .pt-ov-scan-body p { font-size: 13px; color: #657977; max-width: 540px; line-height: 1.5; }
    .pt-ov-scan-checks { display: flex; flex-wrap: wrap; gap: 16px; margin-top: 12px; font-size: 12px; color: #4f6563; }
    .pt-ov-scan-action { text-align: center; }
    .pt-ov-scan-action small { display: block; margin-top: 6px; font-size: 11px; color: #7c908e; }
    .pt-ov-btn-primary { background: #1d8a6c; color: #fff; border: none; border-radius: 10px; padding: 11px 18px; font-size: 13px; font-weight: 600; display: inline-flex; align-items: center; gap: 8px; cursor: pointer; }
    .pt-ov-btn-primary:hover { background: #167259; }
    .pt-ov-arduino-panel { border-color: #1d8a6c; background: #f9fcfa; }
    .pt-ov-arduino-head { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 14px; }
    .pt-ov-arduino-head h3 { font-size: 16px; color: #122624; }
    .pt-ov-close-btn { border: none; background: transparent; font-size: 22px; color: #6c807e; cursor: pointer; line-height: 1; }
    .pt-ov-arduino-form { display: grid; grid-template-columns: repeat(3, 1fr); gap: 14px; align-items: end; }
    .pt-ov-field label { display: block; font-size: 12px; font-weight: 600; color: #2b4542; margin-bottom: 6px; }
    .pt-ov-field input { width: 100%; height: 40px; border: 1px solid #d5e2df; border-radius: 10px; padding: 0 12px; font-size: 13.5px; background: #fff; }
    .pt-ov-section { display: flex; flex-direction: column; gap: 12px; }
    .pt-ov-section-head { display: flex; justify-content: space-between; align-items: flex-end; gap: 12px; flex-wrap: wrap; }
    .pt-ov-section-head h2 { font-size: 17px; color: #122624; display: inline-flex; align-items: center; gap: 8px; flex-wrap: wrap; }
    .pt-ov-section-head p { font-size: 12.5px; color: #708482; margin-top: 2px; }
    .pt-ov-tag { font-size: 11px; background: #e5f2ee; color: #1b7e63; padding: 3px 9px; border-radius: 999px; font-weight: 600; }
    .pt-ov-pill-green { font-size: 12px; font-weight: 600; color: #1b8a6b; background: #eaf6f2; padding: 6px 11px; border-radius: 999px; }
    .pt-ov-metrics-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 14px; }
    .pt-ov-metric-card { background: #fff; border: 1px solid #e4ecea; border-radius: 16px; padding: 18px; display: flex; flex-direction: column; justify-content: space-between; min-height: 142px; }
    .pt-ov-metric-top { display: flex; justify-content: space-between; align-items: center; font-size: 13px; color: #5f7371; }
    .pt-ov-metric-num strong { font-size: 28px; color: #122624; }
    .pt-ov-metric-num small { font-size: 13px; color: #7a8e8c; }
    .pt-ov-metric-sub { font-size: 11.5px; color: #839694; }
    .pt-ov-bmi-card { background: linear-gradient(135deg, #0b2e2b, #144943); color: #fff; border-radius: 16px; padding: 18px; display: flex; flex-direction: column; justify-content: space-between; min-height: 142px; }
    .pt-ov-bmi-eyebrow { color: #8ad3be; }
    .pt-ov-bmi-top { display: flex; justify-content: space-between; align-items: center; }
    .pt-ov-bmi-main { display: flex; align-items: baseline; gap: 8px; }
    .pt-ov-bmi-main strong { font-size: 28px; }
    .pt-ov-bmi-main span { font-size: 12px; color: #9ce0cb; }
    .pt-ov-bmi-track { position: relative; height: 6px; border-radius: 999px; background: linear-gradient(90deg, #56b4e9 0% 25%, #2ec492 25% 60%, #e6b84c 60% 82%, #e06c53 82% 100%); margin: 8px 0 4px; }
    .pt-ov-bmi-pin { position: absolute; top: -4px; width: 14px; height: 14px; border-radius: 50%; background: #fff; border: 2px solid #0b2e2b; transform: translateX(-50%); }
    .pt-ov-bmi-labels { display: flex; justify-content: space-between; font-size: 10px; color: #b8d6ce; }
    .pt-ov-goals-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; }
    .pt-ov-goal-card { background: #fff; border: 1.5px solid #e4ecea; border-radius: 16px; padding: 20px; display: flex; flex-direction: column; gap: 14px; cursor: pointer; }
    .pt-ov-goal-card.is-selected { border-color: #1d8a6c; box-shadow: 0 6px 20px rgba(29, 138, 108, 0.08); }
    .pt-ov-goal-top { display: flex; justify-content: space-between; gap: 10px; }
    .pt-ov-goal-top h3 { font-size: 16px; color: #122624; }
    .pt-ov-goal-top p { font-size: 12px; color: #718583; margin-top: 3px; }
    .pt-ov-radio { width: 18px; height: 18px; border-radius: 50%; border: 2px solid #c5d4d1; flex-shrink: 0; }
    .pt-ov-goal-card.is-selected .pt-ov-radio { border-color: #1d8a6c; box-shadow: inset 0 0 0 4px #1d8a6c; }
    .pt-ov-cals small { font-size: 10px; color: #7c908e; font-weight: 600; }
    .pt-ov-cals strong { font-size: 24px; color: #122624; }
    .pt-ov-cals div span { font-size: 11px; padding: 2px 7px; border-radius: 999px; background: #f1f6f4; color: #546967; margin-left: 6px; }
    .pt-ov-macros { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; padding-top: 10px; border-top: 1px solid #eef4f2; }
    .pt-ov-macros span { display: block; font-size: 11px; color: #7c908e; }
    .pt-ov-macros strong { font-size: 14px; color: #122624; }
    .pt-ov-goal-btn { width: 100%; padding: 10px; border-radius: 10px; border: 1px solid #d7e3e0; background: #fff; color: #1b3330; font-weight: 600; font-size: 13px; cursor: pointer; }
    .pt-ov-goal-card.is-selected .pt-ov-goal-btn { background: #1d8a6c; color: #fff; border-color: #1d8a6c; }
    .pt-ov-table-wrap { overflow-x: auto; }
    .pt-ov-table { width: 100%; border-collapse: collapse; font-size: 13px; }
    .pt-ov-table th { text-align: left; font-size: 10.5px; color: #829694; padding: 10px 8px; border-bottom: 1px solid #edf3f1; }
    .pt-ov-table td { padding: 12px 8px; border-bottom: 1px solid #f4f8f7; color: #2b4542; }
    .pt-ov-table small { color: #859997; }
    .pt-ov-bmi-dot { width: 7px; height: 7px; border-radius: 50%; background: #1d9a78; display: inline-block; margin-right: 6px; }
    .pt-ov-right { text-align: right; }
    .pt-ov-neg { color: #1b8a6b; font-weight: 600; }
    .pt-ov-view-all { font-size: 12.5px; font-weight: 600; color: #1b8a6b; text-decoration: none; }
    @media (max-width: 1024px) {
        .pt-ov-scan-card { grid-template-columns: 1fr; }
        .pt-ov-metrics-grid { grid-template-columns: repeat(2, 1fr); }
        .pt-ov-goals-grid { grid-template-columns: 1fr; }
        .pt-ov-arduino-form { grid-template-columns: 1fr; }
    }
    @media (max-width: 600px) {
        .pt-ov-metrics-grid { grid-template-columns: 1fr; }
    }
</style>

<script>
(function () {
    const GOAL_KEY = 'physiotrack_active_goal_v1';
    const TARGET_KEY = 'physiotrack_target_kg_v1';
    const sessionUser = @json($ptUser ?? null);
    const dbRows = @json($dbMeasurements ?? []);

    function formatDateStr(isoOrDate) {
        const d = isoOrDate ? new Date(isoOrDate) : new Date();
        return d.toLocaleDateString('en-US', { month: 'short', day: '2-digit', year: 'numeric' });
    }

    function formatTimeStr(isoOrDate) {
        const d = isoOrDate ? new Date(isoOrDate) : new Date();
        return d.toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit' });
    }

    function computeBmi(heightCm, weightKg) {
        const hM = Number(heightCm) / 100;
        if (!hM || !Number(weightKg)) return 0;
        return Number((Number(weightKg) / (hM * hM)).toFixed(1));
    }

    let records = (Array.isArray(dbRows) ? dbRows : []).map(r => ({
        id: r.id,
        height_cm: Number(r.height_cm),
        weight_kg: Number(r.weight_kg),
        bmi: r.bmi !== null && r.bmi !== undefined ? Number(r.bmi) : computeBmi(r.height_cm, r.weight_kg),
        created_at: r.created_at || new Date().toISOString()
    }));

    let activeGoal = localStorage.getItem(GOAL_KEY) || 'maintain';
    let targetKg = Number(localStorage.getItem(TARGET_KEY) || 72.0);
    let lastSyncTime = Date.now();

    function syncAccountUI() {
        const fullName = (sessionUser && sessionUser.name) ? sessionUser.name : 'User';
        const firstName = fullName.trim().split(/\s+/)[0] || 'User';
        const email = (sessionUser && sessionUser.email) ? sessionUser.email : '';
        const provider = (sessionUser && sessionUser.provider) ? sessionUser.provider : 'Account';
        const parts = fullName.trim().split(/\s+/);
        const initials = ((parts[0]?.[0] || '') + (parts[1]?.[0] || '')).toUpperCase() || 'PT';

        document.getElementById('ovFirstName').textContent = firstName;
        document.getElementById('ovChipName').textContent = fullName;
        document.getElementById('ovChipMeta').textContent = email ? `${email} · ${provider}` : provider;
        document.getElementById('ovChipAvatar').textContent = initials;

        const sidebarName = document.querySelector('.sidebar-bottom .profile strong');
        const sidebarPlan = document.querySelector('.sidebar-bottom .profile small');
        const sidebarAvatar = document.querySelector('.sidebar-bottom .avatar');

        if (sidebarName) sidebarName.textContent = fullName;
        if (sidebarPlan) sidebarPlan.textContent = email || provider;
        if (sidebarAvatar) sidebarAvatar.textContent = initials;
    }

    function syncClockUI() {
        const now = new Date();
        const hour = now.getHours();
        let greeting = 'Good evening';
        if (hour < 12) greeting = 'Good morning';
        else if (hour < 18) greeting = 'Good afternoon';

        document.getElementById('ovGreeting').textContent = greeting;
        document.getElementById('ovFullDate').textContent = now.toLocaleDateString('en-US', {
            weekday: 'long',
            month: 'long',
            day: 'numeric'
        });

        const minsAgo = Math.max(0, Math.floor((Date.now() - lastSyncTime) / 60000));
        document.getElementById('ovSyncLabel').textContent = minsAgo === 0
            ? 'Synced just now'
            : `Synced ${minsAgo} min${minsAgo === 1 ? '' : 's'} ago`;
    }

    function syncMeasurementsAndMacros() {
        const latest = records[0] || null;
        const heightEl = document.getElementById('ovHeightVal');
        const weightEl = document.getElementById('ovWeightVal');
        const targetEl = document.getElementById('ovTargetVal');
        const targetDiffEl = document.getElementById('ovTargetDiff');
        const bmiEl = document.getElementById('ovBmiVal');
        const bmiCatEl = document.getElementById('ovBmiCategory');
        const bmiPinEl = document.getElementById('ovBmiPin');
        const lastMeasEl = document.getElementById('ovLastMeasured');
        const macroTagEl = document.getElementById('ovMacroWeightTag');

        targetEl.textContent = Number(targetKg).toFixed(1);

        if (!latest) {
            heightEl.textContent = '--';
            weightEl.textContent = '--';
            bmiEl.textContent = '--';
            bmiCatEl.textContent = 'No scan yet';
            targetDiffEl.textContent = 'Scan to compare';
            lastMeasEl.textContent = 'No measurements recorded yet — start a body scan';
            macroTagEl.textContent = 'Awaiting scan weight';

            ['ovLoseCals', 'ovMaintainCals', 'ovBulkCals'].forEach(id => {
                document.getElementById(id).textContent = '--';
            });
            ['ovLoseP', 'ovLoseC', 'ovLoseF', 'ovMaintainP', 'ovMaintainC', 'ovMaintainF', 'ovBulkP', 'ovBulkC', 'ovBulkF'].forEach(id => {
                document.getElementById(id).textContent = '-- g';
            });
            return;
        }

        const bmi = computeBmi(latest.height_cm, latest.weight_kg);
        heightEl.textContent = Number(latest.height_cm).toFixed(0);
        weightEl.textContent = Number(latest.weight_kg).toFixed(1);
        bmiEl.textContent = bmi.toFixed(1);
        lastMeasEl.textContent = `Last measured ${formatDateStr(latest.created_at)} at ${formatTimeStr(latest.created_at)}`;

        const diff = Math.abs(Number((latest.weight_kg - targetKg).toFixed(1)));
        targetDiffEl.textContent = `${diff.toFixed(1)} kg from target`;

        let category = 'Healthy range';
        let pinPct = 50;
        if (bmi < 18.5) {
            category = 'Underweight';
            pinPct = 14;
        } else if (bmi < 25) {
            category = 'Healthy range';
            pinPct = Math.min(58, Math.max(28, ((bmi - 18.5) / 6.4) * 30 + 28));
        } else if (bmi < 30) {
            category = 'Overweight';
            pinPct = Math.min(80, Math.max(62, ((bmi - 25) / 5) * 18 + 62));
        } else {
            category = 'Obese';
            pinPct = 90;
        }
        bmiCatEl.textContent = category;
        bmiPinEl.style.left = `${pinPct}%`;

        const w = Number(latest.weight_kg);
        macroTagEl.textContent = `Based on ${w.toFixed(1)} kg`;

        const maintainCals = Math.round(w * 28.6);
        const loseCals = Math.max(1200, maintainCals - 300);
        const bulkCals = maintainCals + 330;

        document.getElementById('ovLoseCals').textContent = loseCals.toLocaleString();
        document.getElementById('ovLoseP').textContent = `${Math.round(w * 1.75)} g`;
        document.getElementById('ovLoseC').textContent = `${Math.round(w * 2.55)} g`;
        document.getElementById('ovLoseF').textContent = `${Math.round(w * 0.8)} g`;

        document.getElementById('ovMaintainCals').textContent = maintainCals.toLocaleString();
        document.getElementById('ovMaintainP').textContent = `${Math.round(w * 1.62)} g`;
        document.getElementById('ovMaintainC').textContent = `${Math.round(w * 3.3)} g`;
        document.getElementById('ovMaintainF').textContent = `${Math.round(w * 0.94)} g`;

        document.getElementById('ovBulkCals').textContent = bulkCals.toLocaleString();
        document.getElementById('ovBulkP').textContent = `${Math.round(w * 1.82)} g`;
        document.getElementById('ovBulkC').textContent = `${Math.round(w * 4.04)} g`;
        document.getElementById('ovBulkF').textContent = `${Math.round(w * 1.08)} g`;
    }

    function syncGoalCards() {
        const badgeText = {
            lose: '✓ Lose Fat selected',
            maintain: '✓ Maintain selected',
            bulk: '✓ Bulk selected'
        };
        document.getElementById('ovGoalSelectedBadge').textContent = badgeText[activeGoal] || '✓ Maintain selected';

        document.querySelectorAll('.pt-ov-goal-card').forEach(card => {
            const g = card.dataset.goal;
            const selected = g === activeGoal;
            card.classList.toggle('is-selected', selected);
            const btn = card.querySelector('.pt-ov-goal-btn');
            if (selected) btn.textContent = 'Selected goal';
            else if (g === 'lose') btn.textContent = 'Choose lose fat';
            else if (g === 'bulk') btn.textContent = 'Choose bulk';
            else btn.textContent = 'Choose maintain';
        });
    }

    function syncHistoryTable() {
        const tbody = document.getElementById('ovHistoryBody');
        if (!records.length) {
            tbody.innerHTML = `<tr><td colspan="5" style="text-align:center;color:#7a8e8c;padding:18px;">No measurements recorded yet.</td></tr>`;
            return;
        }

        tbody.innerHTML = records.slice(0, 8).map((row, idx) => {
            const prev = records[idx + 1] || null;
            let changeHtml = `<small>—</small>`;
            if (prev) {
                const diff = Number((row.weight_kg - prev.weight_kg).toFixed(1));
                if (diff < 0) changeHtml = `<span class="pt-ov-neg">${diff.toFixed(1)} kg</span>`;
                else if (diff > 0) changeHtml = `<span>+${diff.toFixed(1)} kg</span>`;
                else changeHtml = `<small>0.0 kg</small>`;
            }

            const bmi = computeBmi(row.height_cm, row.weight_kg).toFixed(1);
            return `
                <tr>
                    <td>
                        <strong>${formatDateStr(row.created_at)}</strong><br>
                        <small>${formatTimeStr(row.created_at)}</small>
                    </td>
                    <td>${Number(row.height_cm).toFixed(0)} cm</td>
                    <td><strong>${Number(row.weight_kg).toFixed(1)}</strong> kg</td>
                    <td><span class="pt-ov-bmi-dot"></span>${bmi}</td>
                    <td class="pt-ov-right">${changeHtml}</td>
                </tr>
            `;
        }).join('');
    }

    const panel = document.getElementById('ovArduinoPanel');
    const startBtn = document.getElementById('ovStartScanBtn');
    const closeBtn = document.getElementById('ovCloseArduinoBtn');
    const form = document.getElementById('ovArduinoForm');

    startBtn.addEventListener('click', () => {
        panel.style.display = panel.style.display === 'none' ? 'block' : 'none';
        if (panel.style.display === 'block') {
            document.getElementById('arduinoHeight').focus();
        }
    });

    closeBtn.addEventListener('click', () => {
        panel.style.display = 'none';
    });

    document.querySelectorAll('.pt-ov-goal-card').forEach(card => {
        card.addEventListener('click', () => {
            activeGoal = card.dataset.goal || 'maintain';
            localStorage.setItem(GOAL_KEY, activeGoal);
            syncGoalCards();
        });
    });

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const saveBtn = document.getElementById('ovSaveScanBtn');
        const heightVal = Number(document.getElementById('arduinoHeight').value);
        const weightVal = Number(document.getElementById('arduinoWeight').value);
        const csrfToken = form.querySelector('input[name="_token"]')?.value || '';

        saveBtn.disabled = true;
        saveBtn.textContent = 'Saving...';

        try {
            const res = await fetch('/measurements', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({ height_cm: heightVal, weight_kg: weightVal })
            });

            if (!res.ok) {
                throw new Error('Failed to save measurement');
            }

            const data = await res.json();
            const created = data.measurement || {};
            records.unshift({
                id: created.id || Date.now(),
                height_cm: Number(created.height_cm ?? heightVal),
                weight_kg: Number(created.weight_kg ?? weightVal),
                bmi: Number(created.bmi ?? computeBmi(heightVal, weightVal)),
                created_at: created.created_at || new Date().toISOString()
            });

            lastSyncTime = Date.now();
            syncMeasurementsAndMacros();
            syncHistoryTable();
            syncClockUI();
            form.reset();
            panel.style.display = 'none';
        } catch (err) {
            alert('Could not save scan. Check your inputs and try again.');
        } finally {
            saveBtn.disabled = false;
            saveBtn.textContent = 'Save Scan & Calculate';
        }
    });

    syncAccountUI();
    syncClockUI();
    syncMeasurementsAndMacros();
    syncGoalCards();
    syncHistoryTable();
    setInterval(syncClockUI, 30000);
})();
</script>

@endsection