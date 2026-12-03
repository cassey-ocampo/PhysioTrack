@extends('layouts.app')

@section('title', 'Goal Targets | PhysioTrack')
@section('page-title', 'Goal Targets')

@section('content')

@php
    $goal = $goal ?? $currentGoal ?? null;
    $goalTitle = data_get($goal, 'goal_type') ?? data_get($goal, 'type') ?? data_get($goal, 'name');
    $calories = data_get($goal, 'calories') ?? data_get($goal, 'daily_calories');
    $protein = data_get($goal, 'protein') ?? data_get($goal, 'protein_g');
    $carbs = data_get($goal, 'carbs') ?? data_get($goal, 'carbohydrates') ?? data_get($goal, 'carbs_g');
    $fat = data_get($goal, 'fat') ?? data_get($goal, 'fat_g');
@endphp

<h3 class="section-title">Your Fitness Goals</h3>

<div class="grid">

    <div class="card">
        <div class="card-icon"><i data-lucide="trending-down"></i></div>
        <h3>Lose Fat</h3>
        <p>Focus on gradual fat reduction and balanced nutrition.</p>
        <br>
        <span class="tag">Goal Option</span>
    </div>

    <div class="card">
        <div class="card-icon"><i data-lucide="scale"></i></div>
        <h3>Maintain</h3>
        <p>Maintain your current weight and healthy habits.</p>
        <br>
        <span class="tag">Goal Option</span>
    </div>

    <div class="card">
        <div class="card-icon"><i data-lucide="trending-up"></i></div>
        <h3>Bulk</h3>
        <p>Support muscle development with appropriate nutrition.</p>
        <br>
        <span class="tag">Goal Option</span>
    </div>

    <div class="card">
        <div class="card-icon"><i data-lucide="target"></i></div>
        <h3>Current Goal</h3>
        <h2>{{ $goalTitle ?: 'Not set yet' }}</h2>
        <p>{{ $goalTitle ? 'Active selected goal' : 'No goal recorded yet' }}</p>
    </div>

</div>

<div class="card">

    <h3 class="section-title">Daily Nutrition Targets</h3>

    <div class="grid">

        <div>
            <h3>Calories</h3>
            <h2>{{ $calories !== null ? number_format((float) $calories) . ' kcal' : '--' }}</h2>
        </div>

        <div>
            <h3>Protein</h3>
            <h2>{{ $protein !== null ? $protein . ' g' : '--' }}</h2>
        </div>

        <div>
            <h3>Carbohydrates</h3>
            <h2>{{ $carbs !== null ? $carbs . ' g' : '--' }}</h2>
        </div>

        <div>
            <h3>Fat</h3>
            <h2>{{ $fat !== null ? $fat . ' g' : '--' }}</h2>
        </div>

    </div>

</div>

@endsection