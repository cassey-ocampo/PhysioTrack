@extends('layouts.app')

@section('title', 'Your account | PhysioTrack')
@section('page-title', 'Your account')

@section('content')
@php
    $profileName = $profile?->name ?? auth()->user()->name;
    $editing = $errors->hasAny([
        'name',
        'birth_date',
        'height_cm',
        'bmr_sex',
        'profile_photo',
        'remove_profile_photo',
    ]);
    $initials = collect(preg_split('/\s+/', trim($profileName)))
        ->filter()
        ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
        ->take(2)
        ->implode('');
@endphp
<style>
.account-grid { max-width: 980px; display: grid; gap: 16px; }
.account-card { background:#fff; border:1px solid #dce7e5; border-radius:12px; padding:22px; }
.account-card h3 { margin-bottom:8px; }
.account-card p { color:#647573; font-size:13px; }
.profile-header { display:flex; align-items:center; gap:18px; }
.profile-avatar { width:88px; height:88px; flex:none; border-radius:50%; object-fit:cover; background:#e6f3f0; }
.profile-avatar-fallback { display:flex; align-items:center; justify-content:center; color:#19685f; font-size:26px; font-weight:700; }
.profile-title h3 { margin:0 0 5px; font-size:20px; }
.profile-title p { margin:0; }
.profile-list { margin-top:22px; border:1px solid #edf2f1; border-radius:10px; }
.profile-row { display:flex; justify-content:space-between; gap:16px; padding:15px 18px; border-bottom:1px solid #edf2f1; font-size:13px; }
.profile-row:last-child { border-bottom:0; }
.profile-row span:first-child { color:#647573; }
.logout-card { display:flex; justify-content:space-between; align-items:center; gap:16px; }
.logout-card form { margin:0; }
.logout-btn, .save-btn, .cancel-btn { border:0; border-radius:8px; padding:10px 16px; font-weight:600; cursor:pointer; }
.logout-btn, .cancel-btn { background:#fff; border:1px solid #dce7e5; color:#18383c; }
.save-btn { background:#278f80; color:#fff; margin-top:16px; }
.edit-actions { display:flex; gap:10px; flex-wrap:wrap; margin-top:16px; }
.edit-actions .save-btn { margin-top:0; }
.edit-grid { display:grid; grid-template-columns:1fr 1fr; gap:12px; margin-top:16px; }
.account-field label { display:block; font-size:12px; font-weight:600; color:#29484a; margin-bottom:6px; }
.account-field input, .account-field select { width:100%; border:1px solid #dce7e5; border-radius:8px; padding:10px 12px; }
.account-field input[type="file"] { background:#f7faf9; }
.field-error { color:#b42318; font-size:12px; margin-top:5px; }
.status { color:#278f80; font-size:13px; margin-bottom:10px; }
.photo-editor { display:flex; align-items:center; gap:16px; margin-top:16px; }
.photo-editor .account-field { flex:1; }
.checkbox-field { display:flex; align-items:center; gap:8px; margin-top:10px; color:#647573; font-size:12px; }
.checkbox-field input { width:auto; }
.form-note { margin-top:6px; font-size:11px !important; color:#71898b !important; }
.account-card[hidden] { display:none; }
.logout-dialog { width:min(440px, calc(100vw - 32px)); border:1px solid #dce7e5; border-radius:16px; padding:24px; color:#18383c; box-shadow:0 24px 70px rgba(9,39,42,.24); }
.logout-dialog::backdrop { background:rgba(9,35,38,.56); backdrop-filter:blur(3px); }
.logout-dialog-heading { display:flex; align-items:flex-start; gap:14px; }
.logout-dialog-icon { width:42px; height:42px; flex:none; display:grid; place-items:center; border-radius:12px; background:#fff1f0; color:#b42318; }
.logout-dialog-icon svg { width:20px; height:20px; }
.logout-dialog h3 { margin:2px 0 6px; font-size:18px; }
.logout-dialog p { color:#647573; line-height:1.55; }
.logout-dialog-actions { display:flex; justify-content:flex-end; gap:10px; margin-top:24px; }
.logout-dialog-actions button { min-height:40px; border-radius:8px; padding:9px 14px; font:inherit; font-size:13px; font-weight:600; cursor:pointer; }
.logout-dialog-cancel { border:1px solid #dce7e5; background:#fff; color:#18383c; }
.logout-dialog-confirm { border:1px solid #b42318; background:#b42318; color:#fff; }
.logout-dialog-actions button:focus-visible { outline:3px solid rgba(39,143,128,.35); outline-offset:2px; }
@media(max-width:700px){ .edit-grid{grid-template-columns:1fr;} .logout-card{align-items:flex-start;flex-direction:column;} .profile-row{align-items:flex-start;flex-direction:column;gap:4px;} }
</style>

<div class="account-grid">
    @if(session('status')) <div class="status" role="status">{{ session('status') }}</div> @endif

    <section class="account-card" id="profile-summary" @if($editing) hidden @endif>
        <div class="profile-header">
            @if ($profilePhotoUrl)
                <img class="profile-avatar" src="{{ $profilePhotoUrl }}" alt="{{ $profileName }}'s profile picture">
            @else
                <div class="profile-avatar profile-avatar-fallback" aria-label="Profile initials">{{ $initials ?: 'PT' }}</div>
            @endif
            <div class="profile-title">
                <h3>{{ $profileName }}</h3>
                <p>{{ auth()->user()->email }}</p>
            </div>
        </div>
        <div class="profile-list">
            <div class="profile-row"><span>Full name</span><strong>{{ $profileName }}</strong></div>
            <div class="profile-row"><span>Email</span><strong>{{ auth()->user()->email }}</strong></div>
            <div class="profile-row"><span>Birth date</span><strong>{{ $profile?->birth_date ? \Illuminate\Support\Carbon::parse($profile->birth_date)->format('F j, Y') : 'Not set' }}</strong></div>
            <div class="profile-row"><span>Height</span><strong>{{ $profile?->height_cm !== null ? number_format((float) $profile->height_cm, 1).' cm' : 'Not set' }}</strong></div>
            <div class="profile-row"><span>Calorie formula</span><strong>{{ $profile?->bmr_sex ? ucfirst($profile->bmr_sex).' formula' : 'Not selected' }}</strong></div>
        </div>
        <button class="save-btn" id="edit-profile-button" type="button">Edit profile</button>
    </section>

    <section class="account-card" id="profile-edit-form" @unless($editing) hidden @endunless>
        <h3>Edit profile</h3>
        <p>Update your details and profile picture.</p>
        <form method="POST" action="{{ route('account.update') }}" enctype="multipart/form-data">
            @csrf
            <div class="edit-grid">
                <div class="account-field">
                    <label for="name">Full name</label>
                    <input id="name" name="name" value="{{ old('name', $profileName) }}" required>
                    @error('name') <div class="field-error">{{ $message }}</div> @enderror
                </div>
                <div class="account-field">
                    <label for="height_cm">Height (cm)</label>
                    <input id="height_cm" name="height_cm" type="number" min="50" max="300" step="0.1" value="{{ old('height_cm', $profile?->height_cm) }}">
                    @error('height_cm') <div class="field-error">{{ $message }}</div> @enderror
                </div>
                <div class="account-field">
                    <label for="birth_date">Birth date</label>
                    <input id="birth_date" name="birth_date" type="date" max="{{ now()->toDateString() }}" min="{{ now()->subYears(120)->toDateString() }}" value="{{ old('birth_date', $profile?->birth_date) }}" required>
                    @error('birth_date') <div class="field-error">{{ $message }}</div> @enderror
                </div>
                <div class="account-field">
                    <label for="bmr_sex">Sex used for calorie estimates</label>
                    <select id="bmr_sex" name="bmr_sex">
                        <option value="">Choose if you want personalized calorie estimates</option>
                        <option value="female" @selected(old('bmr_sex', $profile?->bmr_sex) === 'female')>Female formula</option>
                        <option value="male" @selected(old('bmr_sex', $profile?->bmr_sex) === 'male')>Male formula</option>
                    </select>
                    @error('bmr_sex') <div class="field-error">{{ $message }}</div> @enderror
                </div>
            </div>
            <div class="photo-editor">
                @if ($profilePhotoUrl)
                    <img class="profile-avatar" id="profile-photo-preview" src="{{ $profilePhotoUrl }}" alt="Current profile picture preview">
                @else
                    <img class="profile-avatar" id="profile-photo-preview" alt="Profile picture preview" hidden>
                @endif
                <div class="account-field">
                    <label for="profile_photo">Profile picture</label>
                    <input id="profile_photo" name="profile_photo" type="file" accept="image/jpeg,image/png,image/webp">
                    <p class="form-note">Choose a JPG, PNG, or WebP image up to 2 MB.</p>
                    @error('profile_photo') <div class="field-error">{{ $message }}</div> @enderror
                    @if ($profilePhotoUrl)
                        <label class="checkbox-field" for="remove_profile_photo">
                            <input id="remove_profile_photo" name="remove_profile_photo" type="checkbox" value="1">
                            Remove current profile picture
                        </label>
                    @endif
                </div>
            </div>
            <p style="margin-top:10px">This setting selects the sex-specific Mifflin–St Jeor formula for estimated calories. It is optional; macro estimates stay hidden until it is selected.</p>
            <div class="edit-actions">
                <button class="save-btn" type="submit">Save profile</button>
                <button class="cancel-btn" id="cancel-profile-edit" type="button">Cancel</button>
            </div>
        </form>
    </section>

    <div class="account-card logout-card">
        <div>
            <h3>Log out</h3>
            <p>Log out when you're finished. Your saved measurements will still be here next time.</p>
        </div>
        <form method="POST" action="{{ route('logout') }}" id="logout-form">
            @csrf
            <button class="logout-btn" type="submit">Log out</button>
        </form>
    </div>
</div>
<dialog class="logout-dialog" id="logout-confirm-dialog" aria-labelledby="logout-confirm-title" aria-describedby="logout-confirm-description">
    <div class="logout-dialog-heading">
        <span class="logout-dialog-icon" aria-hidden="true"><i data-lucide="log-out"></i></span>
        <div>
            <h3 id="logout-confirm-title">Log out of PhysioTrack?</h3>
            <p id="logout-confirm-description">You can sign back in anytime. Are you sure you want to log out?</p>
        </div>
    </div>
    <div class="logout-dialog-actions">
        <button class="logout-dialog-cancel" id="cancel-logout-button" type="button" autofocus>Stay signed in</button>
        <button class="logout-dialog-confirm" id="confirm-logout-button" type="button">Log out</button>
    </div>
</dialog>
<script>
    const profileSummary = document.getElementById('profile-summary');
    const profileEditor = document.getElementById('profile-edit-form');
    const editProfileButton = document.getElementById('edit-profile-button');
    const cancelProfileEditButton = document.getElementById('cancel-profile-edit');
    const logoutForm = document.getElementById('logout-form');
    const logoutDialog = document.getElementById('logout-confirm-dialog');

    function setProfileEditing(isEditing) {
        profileSummary.hidden = isEditing;
        profileEditor.hidden = !isEditing;
    }

    editProfileButton?.addEventListener('click', () => setProfileEditing(true));
    cancelProfileEditButton?.addEventListener('click', () => setProfileEditing(false));

    logoutForm?.addEventListener('submit', (event) => {
        if (logoutForm.dataset.confirmed === 'true') {
            return;
        }

        event.preventDefault();
        logoutDialog.showModal();
    });

    document.getElementById('cancel-logout-button')?.addEventListener('click', () => logoutDialog.close());
    document.getElementById('confirm-logout-button')?.addEventListener('click', () => {
        logoutForm.dataset.confirmed = 'true';
        logoutForm.requestSubmit();
    });

    document.getElementById('profile_photo')?.addEventListener('change', (event) => {
        const [file] = event.target.files;
        if (!file) {
            return;
        }

        const preview = document.getElementById('profile-photo-preview');
        preview.src = URL.createObjectURL(file);
        preview.hidden = false;
    });
</script>
@endsection
