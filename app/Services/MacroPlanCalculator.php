<?php

namespace App\Services;

class MacroPlanCalculator
{
    /**
     * @return list<array{
     *     key: string,
     *     title: string,
     *     subtitle: string,
     *     badge: string,
     *     calories: int,
     *     protein: int,
     *     fats: int,
     *     carbs: int,
     *     icon: string
     * }>
     */
    public function calculate(float $weightKg, float $heightCm, int $age, string $sex): array
    {
        $sexAdjustment = match ($sex) {
            'male' => 5,
            'female' => -161,
            default => throw new \InvalidArgumentException('A supported BMR calculation sex is required.'),
        };
        $bmr = (10 * $weightKg) + (6.25 * $heightCm) - (5 * $age) + $sexAdjustment;
        $maintenanceCalories = (int) round($bmr * 1.375);
        $loseFatCalories = max(1200, $maintenanceCalories - 500);
        $bulkCalories = $maintenanceCalories + 350;

        return [
            [
                'key' => 'lose_fat',
                'title' => 'Lose Fat',
                'subtitle' => 'Caloric deficit for steady weight loss',
                'badge' => '-500 kcal',
                'calories' => $loseFatCalories,
                'protein' => (int) round($weightKg * 2.0),
                'fats' => (int) round($loseFatCalories * 0.25 / 9),
                'carbs' => max(0, (int) round(($loseFatCalories - ($weightKg * 2.0 * 4) - ($loseFatCalories * 0.25)) / 4)),
                'icon' => 'trending-down',
            ],
            [
                'key' => 'maintain',
                'title' => 'Maintain Weight',
                'subtitle' => 'Balanced daily intake to maintain body mass',
                'badge' => 'Maintenance',
                'calories' => $maintenanceCalories,
                'protein' => (int) round($weightKg * 1.8),
                'fats' => (int) round($maintenanceCalories * 0.28 / 9),
                'carbs' => max(0, (int) round(($maintenanceCalories - ($weightKg * 1.8 * 4) - ($maintenanceCalories * 0.28)) / 4)),
                'icon' => 'scale',
            ],
            [
                'key' => 'bulk',
                'title' => 'Bulk',
                'subtitle' => 'Caloric surplus to support strength and muscle',
                'badge' => '+350 kcal',
                'calories' => $bulkCalories,
                'protein' => (int) round($weightKg * 2.2),
                'fats' => (int) round($bulkCalories * 0.25 / 9),
                'carbs' => max(0, (int) round(($bulkCalories - ($weightKg * 2.2 * 4) - ($bulkCalories * 0.25)) / 4)),
                'icon' => 'trending-up',
            ],
        ];
    }
}
