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
</style>
<div class="sensor-list">
    @foreach($sensors as [$name, $function, $icon])
    <article class="sensor-card">
        <div class="sensor-card-head"><div class="sensor-icon"><i data-lucide="{{ $icon }}"></i></div><div><h3>{{ $name }}</h3><p>{{ $function }}</p></div></div>
        <div class="sensor-status">Not connected</div>
    </article>
    @endforeach
</div>

@endsection