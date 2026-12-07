@extends('layouts.app')

@section('title', 'Goal Targets | PhysioTrack')
@section('page-title', 'Goal Targets')

@section('content')
@php
    $goal = $goal ?? $currentGoal ?? null;
    $goalType = data_get($goal, 'goal_type');
    $macroPlans = $macroPlans ?? [];
    $latest = $latest ?? null;
    $selectedPlan = $goalType ? collect($macroPlans)->firstWhere('key', $goalType) : null;
    $age = $age ?? null;
    $heightCm = $heightCm ?? null;
    $weightKg = $weightKg ?? null;
@endphp
<style>
.goals-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:14px}.goal-card{background:#fff;border:1px solid #dce7e5;border-radius:12px;padding:18px;min-height:215px}.goal-card.active{border:2px solid #278f80}.goal-head{display:flex;justify-content:space-between;align-items:flex-start}.goal-icon{width:32px;height:32px;border-radius:8px;background:#edf3f2;color:#278f80;display:flex;align-items:center;justify-content:center}.goal-card h3{font-size:15px;margin:14px 0 4px}.goal-card p{font-size:11px;color:#647573}.goal-kcal{font-size:24px;font-weight:700;margin-top:14px}.goal-kcal span{font-size:11px;color:#647573}.macros{display:grid;grid-template-columns:repeat(3,1fr);border-top:1px solid #edf2f1;margin-top:12px;padding-top:10px;gap:8px;font-size:11px;color:#647573}.macros strong{display:block;color:#18383c;font-size:14px;margin-top:3px}.goal-btn{width:100%;margin-top:14px;border:1px solid #dce7e5;background:#fff;border-radius:8px;padding:9px;font-size:12px;font-weight:600;cursor:pointer}.goal-card.active .goal-btn{background:#278f80;border-color:#278f80;color:#fff}.goal-status{margin-bottom:14px;padding:12px 14px;border-radius:8px;background:#e8f4f1;color:#19685f;font-size:13px}.goal-error{margin-bottom:14px;padding:12px 14px;border-radius:8px;background:#fff1f0;color:#b42318;font-size:13px}.planned-card{margin-bottom:18px;padding:18px;background:#103438;border-radius:12px;color:#fff}.planned-card p{color:#c4d5d2;font-size:12px}.planned-card h3{margin:4px 0 0;font-size:20px}.planned-card .goal-kcal{margin-top:10px}.planned-card .goal-kcal span{color:#c4d5d2}.planned-card .macros{border-color:#ffffff30;color:#c4d5d2}.planned-card .macros strong{color:#fff}.@media(max-width:900px){.goals-grid{grid-template-columns:1fr}}
</style>
<div>
    @if (session('status')) <div class="goal-status" role="status">{{ session('status') }}</div> @endif
    @if ($errors->any()) <div class="goal-error" role="alert">{{ $errors->first() }}</div> @endif
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px"><h3>Estimated daily macros</h3><span style="font-size:11px;color:#278f80">{{ $selectedPlan['title'] ?? 'Choose a plan' }}</span></div>
    @if ($latest && count($macroPlans))
    @if ($selectedPlan)
    <section class="planned-card" aria-labelledby="planned-macros-heading">
        <p>Your selected plan</p>
        <h3 id="planned-macros-heading">{{ $selectedPlan['title'] }}</h3>
        <p>Recalculated using age {{ $age }}, height {{ number_format((float) $heightCm, 1) }} cm, and weight {{ number_format((float) $weightKg, 1) }} kg.</p>
        <div class="goal-kcal">{{ number_format($selectedPlan['calories']) }} <span>kcal per day</span></div>
        <div class="macros">
            <div>Protein<strong>{{ $selectedPlan['protein'] }} g</strong></div>
            <div>Carbs<strong>{{ $selectedPlan['carbs'] }} g</strong></div>
            <div>Fats<strong>{{ $selectedPlan['fats'] }} g</strong></div>
        </div>
    </section>
    @endif
    <div class="goals-grid">
        @foreach($macroPlans as $plan)
        @php $active = $goalType === $plan['key']; @endphp
        <form class="goal-card {{ $active?'active':'' }}" method="POST" action="{{ route('goals.update') }}">
            @csrf
            <input type="hidden" name="goal_type" value="{{ $plan['key'] }}"><input type="hidden" name="daily_calories" value="{{ $plan['calories'] }}"><input type="hidden" name="daily_protein_g" value="{{ $plan['protein'] }}"><input type="hidden" name="daily_carbs_g" value="{{ $plan['carbs'] }}"><input type="hidden" name="daily_fats_g" value="{{ $plan['fats'] }}">
            <div class="goal-head"><div class="goal-icon"><i data-lucide="{{ $plan['icon'] }}"></i></div></div>
            <h3>{{ $plan['title'] }}</h3><p>{{ $plan['subtitle'] }}</p>
            <div class="goal-kcal">{{ number_format($plan['calories']) }} <span>kcal</span></div><div style="font-size:10px;color:#647573">{{ $plan['badge'] }}</div>
            <div class="macros"><div>Protein<strong>{{ $plan['protein'] }} g</strong></div><div>Carbs<strong>{{ $plan['carbs'] }} g</strong></div><div>Fats<strong>{{ $plan['fats'] }} g</strong></div></div>
            <label style="display:block;margin-top:12px;font-size:11px;color:#647573" for="target_weight_{{ $plan['key'] }}">Target weight (kg, optional)</label>
            <input id="target_weight_{{ $plan['key'] }}" name="target_weight" type="number" min="1" max="500" step="0.1" value="{{ old('target_weight', $goal?->target_weight) }}" style="width:100%;border:1px solid #dce7e5;border-radius:8px;padding:9px">
            <button class="goal-btn" type="submit">{{ $active?'Selected goal':'Choose '.strtolower($plan['title']) }}</button>
        </form>
        @endforeach
    </div>
    @else
    <div style="background:#fff;border:1px solid #dce7e5;border-radius:12px;padding:32px;text-align:center;max-width:680px">
        <h3 style="margin-bottom:8px">Complete your profile and measurements</h3>
        <p style="font-size:13px;color:#647573;margin-bottom:18px">Daily macro estimates require your age, height, weight, and a selected calorie formula. BMI itself uses height and weight only.</p>
        <a class="goal-btn" style="display:inline-block;text-decoration:none;width:auto;padding:10px 16px;color:#fff;background:#278f80;border-color:#278f80" href="{{ route('account') }}">Update account or add a manual measurement</a>
    </div>
    @endif
</div>
@endsection