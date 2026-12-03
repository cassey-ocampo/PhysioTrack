<?php

namespace App\Http\Controllers;

use App\Models\Goal;
use Illuminate\Http\Request;

class GoalController extends Controller
{
    public function update(Request $request)
    {
        $validated = $request->validate([
            'goal_type' => ['nullable', 'string', 'max:30'],
            'target_weight' => ['nullable', 'numeric', 'min:1', 'max:500'],
            'target_bmi' => ['nullable', 'numeric', 'min:5', 'max:100'],
            'daily_calories' => ['nullable', 'integer', 'min:500', 'max:10000'],
            'daily_protein_g' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'daily_carbs_g' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'daily_fats_g' => ['nullable', 'integer', 'min:0', 'max:1000'],
        ]);

        $userId = auth()->id();

        Goal::updateOrCreate(
            ['user_id' => $userId],
            [
                'goal_type' => $validated['goal_type'] ?? null,
                'target_weight' => $validated['target_weight'] ?? null,
                'target_bmi' => $validated['target_bmi'] ?? null,
                'daily_calories' => $validated['daily_calories'] ?? null,
                'daily_protein_g' => $validated['daily_protein_g'] ?? null,
                'daily_carbs_g' => $validated['daily_carbs_g'] ?? null,
                'daily_fats_g' => $validated['daily_fats_g'] ?? null,
            ]
        );

        return redirect()->back()->with('success', 'Macro goal updated successfully.');
    }
}