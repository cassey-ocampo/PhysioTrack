@extends('layouts.app')

@section('title', 'Sensor Settings | PhysioTrack')
@section('page-title', 'Sensor Settings')

@section('content')

@php
    $profile = $profile ?? null;
    $latest = $latest ?? null;
    $sensorId = $latest?->sensor_id ?? $profile?->primary_sensor_id ?? null;
@endphp

<h3 class="section-title">Connected IoT Devices</h3>

@if ($sensorId)
    <div class="grid">
        <div class="card">
            <div class="card-icon">
                <i data-lucide="radio"></i>
            </div>

            <h3>{{ $sensorId }}</h3>

            <h2>{{ $latest ? 'Active' : 'Configured' }}</h2>

            <span class="tag">{{ $latest ? 'Recent Reading' : 'Standby' }}</span>

            <br><br>

            <p>Device ID: {{ $sensorId }}</p>
            <p>Last Sync: {{ $latest?->created_at ? $latest->created_at->diffForHumans() : 'No readings yet' }}</p>
            @if ($latest)
                <p>Latest Reading: {{ number_format((float) $latest->height, 0) }} cm &middot; {{ number_format((float) $latest->weight, 1) }} kg</p>
            @endif
        </div>
    </div>
@else
    <div class="card">
        <div class="card-icon">
            <i data-lucide="radio-off"></i>
        </div>

        <h3>No Sensor Connected</h3>

        <p>No IoT measurement device is paired or recorded for this account yet.</p>
    </div>
@endif

<div class="card">

    <h3 class="section-title">Sensor Information</h3>

    <p>
        PhysioTrack uses connected measurement sensors to
        collect body measurement information.
    </p>

    <br>

    <p>
        Sensor readings can be transmitted through a microcontroller
        such as an ESP8266, ESP32, or Arduino to the PhysioTrack backend.
    </p>

    <br>

    <span class="tag">IoT Monitoring System</span>

</div>

@endsection