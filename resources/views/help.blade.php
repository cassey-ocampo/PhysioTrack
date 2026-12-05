
@extends('layouts.app')

@section('title', 'Help Center | PhysioTrack')
@section('page-title', 'Help Center')

@section('content')

<style>.help-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:14px}.help-card{background:#fff;border:1px solid #dce7e5;border-radius:10px;padding:22px}.help-card h3{font-size:13px;margin:14px 0 8px}.help-card p{font-size:13px;font-weight:700}.help-icon{width:34px;height:34px;border-radius:8px;background:#edf3f2;color:#278f80;display:flex;align-items:center;justify-content:center}@media(max-width:800px){.help-grid{grid-template-columns:1fr}}</style>
<h3 style="margin-bottom:12px">Contact Info</h3>
<div class="help-grid">
    <article class="help-card"><div class="help-icon"><i data-lucide="mail"></i></div><h3>Email</h3><p>physiotracking@gmail.com</p></article>
    <article class="help-card"><div class="help-icon"><i data-lucide="phone"></i></div><h3>Number</h3><p>09894375922</p></article>
    <article class="help-card"><div class="help-icon"><i data-lucide="mail"></i></div><h3>Email</h3><p>physiotracking@gmail.com</p></article>
</div>

@endsection
