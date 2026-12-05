<?php

namespace App\Http\Controllers;

use App\Models\Goal;
use App\Models\Measurement;
use App\Models\Profile;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class MeasurementController extends Controller
{
    public function dashboard()
    {
        $userId = auth()->id();

        $profile = Profile::where('user_id', $userId)->first();
        $latest = Measurement::where('user_id', $userId)->latest()->first();
        $recent = Measurement::where('user_id', $userId)->latest()->take(5)->get();
        $goal = Goal::where('user_id', $userId)->latest()->first();

        $previous = Measurement::where('user_id', $userId)->latest()->skip(1)->first();
        $weightDelta = ($latest && $previous) ? round($latest->weight - $previous->weight, 1) : null;

        $weight = $latest ? (float) $latest->weight : null;
        $height = $latest ? (float) $latest->height : null;
        $age = $profile?->birth_date ? Carbon::parse($profile->birth_date)->age : null;

        $macroPlans = [];

        if ($latest && $height && $weight && $age !== null) {
            $bmr = (10 * $weight) + (6.25 * $height) - (5 * $age) + 5;
            $maintenanceKcal = round($bmr * 1.375);

            $macroPlans = [
            [
                'key' => 'lose_fat',
                'title' => 'Lose Fat',
                'subtitle' => 'Caloric deficit for steady weight loss',
                'badge' => '-500 kcal',
                'calories' => max(1200, $maintenanceKcal - 500),
                'protein' => round($weight * 2.0),
                'fats' => round(($maintenanceKcal - 500) * 0.25 / 9),
                'carbs' => round((($maintenanceKcal - 500) - (($weight * 2.0 * 4) + (($maintenanceKcal - 500) * 0.25))) / 4),
            ],
            [
                'key' => 'maintain',
                'title' => 'Maintain Weight',
                'subtitle' => 'Balanced daily intake to maintain body mass',
                'badge' => 'Maintenance',
                'calories' => $maintenanceKcal,
                'protein' => round($weight * 1.8),
                'fats' => round($maintenanceKcal * 0.28 / 9),
                'carbs' => round(($maintenanceKcal - (($weight * 1.8 * 4) + ($maintenanceKcal * 0.28))) / 4),
            ],
            [
                'key' => 'bulk',
                'title' => 'Bulk',
                'subtitle' => 'Caloric surplus to support strength and muscle',
                'badge' => '+350 kcal',
                'calories' => $maintenanceKcal + 350,
                'protein' => round($weight * 2.2),
                'fats' => round(($maintenanceKcal + 350) * 0.25 / 9),
                'carbs' => round((($maintenanceKcal + 350) - (($weight * 2.2 * 4) + (($maintenanceKcal + 350) * 0.25))) / 4),
            ],
            ];
        }

        return view('dashboard', compact('profile', 'latest', 'recent', 'goal', 'weightDelta', 'macroPlans'));
    }

    public function measurements()
    {
        $userId = auth()->id();
        $measurements = Measurement::where('user_id', $userId)->latest()->paginate(15);
        $latest = Measurement::where('user_id', $userId)->latest()->first();

        return view('measurements', compact('measurements', 'latest'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'weight' => 'required|numeric',
            'height' => 'required|numeric',
            'sensor_id' => 'required|string',
            'user_id' => 'nullable|integer',
        ]);

        $heightM = $validated['height'] / 100;
        $bmi = $heightM > 0 ? round($validated['weight'] / ($heightM * $heightM), 1) : null;
        $assignedUserId = !empty($validated['user_id']) ? (int) $validated['user_id'] : 3;

        $measurement = Measurement::create([
            'user_id' => $assignedUserId,
            'weight' => $validated['weight'],
            'height' => $validated['height'],
            'bmi' => $bmi,
            'sensor_id' => $validated['sensor_id'],
        ]);

        return response()->json($measurement, 201);
    }
}