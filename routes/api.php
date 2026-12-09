<?php

use App\Http\Controllers\MeasurementController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::post('/measurements', [MeasurementController::class, 'store'])
    ->middleware('auth:sanctum')
    ->name('measurements.store');
