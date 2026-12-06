@extends('layouts.app')

@section('title', 'Your account | PhysioTrack')
@section('page-title', 'Your account')

@section('content')
<style>
.account-grid { max-width: 980px; display: grid; gap: 16px; }
.account-card { background:#fff; border:1px solid #dce7e5; border-radius:12px; padding:22px; }
.account-card h3 { margin-bottom:8px; }
.account-card p { color:#647573; font-size:13px; }
.profile-list { margin-top:18px; border:1px solid #edf2f1; border-radius:10px; }
.profile-row { display:flex; justify-content:space-between; gap:16px; padding:16px 18px; border-bottom:1px solid #edf2f1; font-size:13px; }
.profile-row:last-child { border-bottom:0; }
.profile-row span:first-child { color:#647573; }
.logout-card { display:flex; justify-content:space-between; align-items:center; gap:16px; }
.logout-card form { margin:0; }
.logout-btn, .save-btn { border:0; border-radius:8px; padding:10px 16px; font-weight:600; cursor:pointer; }
.logout-btn { background:#fff; border:1px solid #dce7e5; color:#18383c; }
.save-btn { background:#278f80; color:#fff; margin-top:12px; }
.edit-grid { display:grid; grid-template-columns:1fr 1fr; gap:12px; margin-top:16px; }
.account-field label { display:block; font-size:12px; font-weight:600; color:#29484a; margin-bottom:6px; }
.account-field input, .account-field select { width:100%; border:1px solid #dce7e5; border-radius:8px; padding:10px 12px; }
.field-error { color:#b42318; font-size:12px; margin-top:5px; }
.status { color:#278f80; font-size:13px; margin-bottom:10px; }
@media(max-width:700px){ .edit-grid{grid-template-columns:1fr;} .logout-card{align-items:flex-start;flex-direction:column;} }
</style>

<div class="account-grid">
    @if(session('status')) <div class="status">{{ session('status') }}</div> @endif

    <div class="account-card">
        <h3>Profile details</h3>
        <p>Manage your profile and sensor preferences.</p>
        <form method="POST" action="{{ route('account.update') }}">
            @csrf
            <div class="edit-grid">
                <div class="account-field">
                    <label for="name">Full name</label>
                    <input id="name" name="name" value="{{ old('name', $profile?->name ?? auth()->user()->name) }}" required>
                </div>
                <div class="account-field">
                    <label for="height_cm">Height (cm)</label>
                    <input id="height_cm" name="height_cm" type="number" min="50" max="300" value="{{ old('height_cm', $profile?->height_cm) }}">
                </div>
                <div class="account-field">
                    <label for="birth_date">Birth date</label>
                    <input id="birth_date" name="birth_date" type="date" max="{{ now()->toDateString() }}" min="{{ now()->subYears(120)->toDateString() }}" value="{{ old('birth_date', $profile?->birth_date) }}" required>
                </div>
                <div class="account-field">
                    <label for="bmr_sex">Sex used for calorie estimates</label>
                    <select id="bmr_sex" name="bmr_sex">
                        <option value="">Choose if you want personalized calorie estimates</option>
                        <option value="female" @selected(old('bmr_sex', $profile?->bmr_sex) === 'female')>Female formula</option>
                        <option value="male" @selected(old('bmr_sex', $profile?->bmr_sex) === 'male')>Male formula</option>
                    </select>
                </div>
                <div class="account-field">
                    <label for="primary_sensor_id">Primary sensor</label>
                    <input id="primary_sensor_id" name="primary_sensor_id" value="{{ old('primary_sensor_id', $profile?->primary_sensor_id ?? 'physiotrack-01') }}">
                </div>
            </div>
            <p style="margin-top:10px">This setting selects the sex-specific Mifflin–St Jeor formula for estimated calories. It is optional; macro estimates stay hidden until it is selected.</p>
            <button class="save-btn" type="submit">Save changes</button>
        </form>
    </div>

    <div class="account-card">
        <h3>Manual measurement</h3>
        <p>Use this if the sensor could not measure you or returned an error. Saving creates a personal measurement and updates your profile height.</p>
        <form method="POST" action="{{ route('measurements.manual.store') }}">
            @csrf
            <div class="edit-grid">
                <div class="account-field">
                    <label for="measurement_height_cm">Height (cm)</label>
                    <input id="measurement_height_cm" name="measurement_height_cm" type="number" min="50" max="300" step="0.1" value="{{ old('measurement_height_cm', $latest?->height ?? $profile?->height_cm) }}" required>
                    @error('measurement_height_cm') <div class="field-error">{{ $message }}</div> @enderror
                </div>
                <div class="account-field">
                    <label for="measurement_weight_kg">Weight (kg)</label>
                    <input id="measurement_weight_kg" name="measurement_weight_kg" type="number" min="1" max="500" step="0.1" value="{{ old('measurement_weight_kg', $latest?->weight) }}" required>
                    @error('measurement_weight_kg') <div class="field-error">{{ $message }}</div> @enderror
                </div>
            </div>
            <button class="save-btn" type="submit">Save manual measurement</button>
        </form>
    </div>

    <div class="account-card">
        <h3>A little about you.</h3>
        <p>Your profile and access to PhysioTrack, all in one place.</p>
        <div class="profile-list">
            <div class="profile-row"><span>Full name</span><strong>{{ $profile?->name ?? auth()->user()->name }}</strong></div>
            <div class="profile-row"><span>Email</span><strong>{{ auth()->user()->email }}</strong></div>
            <div class="profile-row"><span>Birth date</span><strong>{{ $profile?->birth_date ? \Illuminate\Support\Carbon::parse($profile->birth_date)->format('F j, Y') : 'Not set' }}</strong></div>
            <div class="profile-row"><span>Plan</span><strong>Wellness plan</strong></div>
        </div>
    </div>

    <div class="account-card logout-card">
        <div>
            <h3>Log out</h3>
            <p>Log out when you're finished. Your saved measurements will still be here next time.</p>
        </div>
        <form method="POST" action="{{ route('logout') }}" onsubmit="return confirm('Are you sure you want to log out?');">
            @csrf
            <button class="logout-btn" type="submit">Log out</button>
        </form>
    </div>
</div>
@endsection
