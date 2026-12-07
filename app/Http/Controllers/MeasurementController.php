<?php

namespace App\Http\Controllers;

use App\Models\Goal;
use App\Models\Measurement;
use App\Models\Profile;
use App\Services\MacroPlanCalculator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class MeasurementController extends Controller
{
    public function dashboard(MacroPlanCalculator $macroPlanCalculator): View
    {
        $userId = auth()->id();

        $profile = Profile::where('user_id', $userId)->first();
        $latest = Measurement::where('user_id', $userId)->latest()->first();
        $recent = Measurement::where('user_id', $userId)->latest()->take(5)->get();
        $goal = Goal::where('user_id', $userId)->latest()->first();

        $previous = Measurement::where('user_id', $userId)->latest()->skip(1)->first();
        $weightDelta = ($latest && $previous) ? round($latest->weight - $previous->weight, 1) : null;

        $weight = $latest ? (float) $latest->weight : null;
        $height = $latest ? (float) $latest->height : ($profile?->height_cm !== null ? (float) $profile->height_cm : null);
        $age = $profile?->birth_date ? Carbon::parse($profile->birth_date)->age : null;
        $bmi = $weight && $height ? $this->calculateBmi($weight, $height) : null;

        $macroPlans = [];

        if ($weight && $height && $age !== null && $age >= 18 && in_array($profile?->bmr_sex, ['male', 'female'], true)) {
            $macroPlans = $macroPlanCalculator->calculate($weight, $height, $age, $profile->bmr_sex);
        }

        return view('dashboard', [
            'profile' => $profile,
            'latest' => $latest,
            'recent' => $recent,
            'goal' => $goal,
            'weightDelta' => $weightDelta,
            'macroPlans' => $macroPlans,
            'heightCm' => $height,
            'weightKg' => $weight,
            'bmi' => $bmi,
            'age' => $age,
        ]);
    }

    public function measurements(): View
    {
        $userId = auth()->id();
        $measurements = Measurement::where('user_id', $userId)->latest()->paginate(15);
        $trendMeasurements = Measurement::where('user_id', $userId)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->take(12)
            ->get()
            ->reverse()
            ->values();
        $latest = $trendMeasurements->last();
        $firstTrendMeasurement = $trendMeasurements->first();
        $lastTrendMeasurement = $trendMeasurements->last();
        $bmiTrendMeasurements = $trendMeasurements
            ->filter(fn (Measurement $measurement): bool => $measurement->bmi !== null)
            ->values();
        $firstBmiTrendMeasurement = $bmiTrendMeasurements->first();
        $lastBmiTrendMeasurement = $bmiTrendMeasurements->last();
        $trendChanges = [
            'weight' => $trendMeasurements->count() > 1
                ? round((float) $lastTrendMeasurement->weight - (float) $firstTrendMeasurement->weight, 1)
                : null,
            'bmi' => $bmiTrendMeasurements->count() > 1
                ? round((float) $lastBmiTrendMeasurement->bmi - (float) $firstBmiTrendMeasurement->bmi, 1)
                : null,
        ];
        $weightChart = $this->buildTrendChart($trendMeasurements, 'weight');
        $bmiChart = $this->buildTrendChart($bmiTrendMeasurements, 'bmi');
        $trendCharts = [
            [
                'title' => 'Weight trend',
                'description' => 'Kilograms across your recent readings',
                'unit' => 'kg',
                'emptyMessage' => 'Your weight trend will appear after your first saved scan.',
                'chart' => $weightChart,
            ],
            [
                'title' => 'BMI trend',
                'description' => 'BMI points across readings that include a BMI result',
                'unit' => 'BMI',
                'emptyMessage' => 'BMI trend will appear when your readings include BMI values.',
                'chart' => $bmiChart,
            ],
        ];

        return view('measurements', compact(
            'measurements',
            'latest',
            'trendMeasurements',
            'bmiTrendMeasurements',
            'trendChanges',
            'weightChart',
            'bmiChart',
            'trendCharts',
        ));
    }

    /**
     * @param  Collection<int, Measurement>  $measurements
     * @return array{
     *     points: list<array{x: float, y: float, label: string, value: float}>,
     *     polyline: string,
     *     ticks: list<array{y: float, value: float}>
     * }
     */
    private function buildTrendChart(Collection $measurements, string $metric): array
    {
        if ($measurements->isEmpty()) {
            return ['points' => [], 'polyline' => '', 'ticks' => []];
        }

        $values = $measurements->map(
            fn (Measurement $measurement): float => (float) $measurement->getAttribute($metric)
        );
        $minimum = (float) $values->min();
        $maximum = (float) $values->max();
        $padding = $minimum === $maximum
            ? max(abs($minimum) * 0.05, 1)
            : ($maximum - $minimum) * 0.1;
        $scaleMinimum = $minimum - $padding;
        $scaleMaximum = $maximum + $padding;
        $chartTop = 32.0;
        $chartBottom = 184.0;
        $chartLeft = 50.0;
        $chartRight = 350.0;
        $valueRange = $scaleMaximum - $scaleMinimum;
        $measurementCount = $measurements->count();

        $points = $measurements->values()->map(function (Measurement $measurement, int $index) use (
            $metric,
            $chartBottom,
            $chartLeft,
            $chartRight,
            $chartTop,
            $scaleMinimum,
            $valueRange,
            $measurementCount,
        ): array {
            $value = (float) $measurement->getAttribute($metric);

            return [
                'x' => $measurementCount === 1
                    ? ($chartLeft + $chartRight) / 2
                    : $chartLeft + ($index / ($measurementCount - 1)) * ($chartRight - $chartLeft),
                'y' => $chartBottom - (($value - $scaleMinimum) / $valueRange) * ($chartBottom - $chartTop),
                'label' => $measurement->created_at?->format('M j') ?? '',
                'value' => $value,
            ];
        })->all();

        $polyline = implode(' ', array_map(
            static fn (array $point): string => number_format($point['x'], 1, '.', '').','.number_format($point['y'], 1, '.', ''),
            $points,
        ));

        return [
            'points' => $points,
            'polyline' => $polyline,
            'ticks' => [
                ['y' => $chartTop, 'value' => $scaleMaximum],
                ['y' => ($chartTop + $chartBottom) / 2, 'value' => ($scaleMinimum + $scaleMaximum) / 2],
                ['y' => $chartBottom, 'value' => $scaleMinimum],
            ],
        ];
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'weight' => ['required', 'numeric', 'min:1', 'max:500'],
            'height' => ['required', 'numeric', 'min:50', 'max:300'],
            'sensor_id' => ['required', 'string'],
            'user_id' => ['required', 'integer', 'exists:users,id'],
        ]);

        $measurement = Measurement::create([
            'user_id' => (int) $validated['user_id'],
            'weight' => $validated['weight'],
            'height' => $validated['height'],
            'bmi' => $this->calculateBmi((float) $validated['weight'], (float) $validated['height']),
            'sensor_id' => $validated['sensor_id'],
        ]);

        return response()->json($measurement, 201);
    }

    public function storeManual(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'measurement_height_cm' => ['required', 'numeric', 'min:50', 'max:300'],
            'measurement_weight_kg' => ['required', 'numeric', 'min:1', 'max:500'],
            'return_to' => ['nullable', 'in:account,measurements'],
        ]);

        $user = $request->user();
        $heightCm = (float) $validated['measurement_height_cm'];
        $weightKg = (float) $validated['measurement_weight_kg'];

        DB::transaction(function () use ($user, $heightCm, $weightKg): void {
            $profile = Profile::firstOrNew(['user_id' => $user->id]);
            $profile->name = $profile->name ?: $user->name;
            $profile->height_cm = $heightCm;
            $profile->save();

            Measurement::create([
                'user_id' => $user->id,
                'weight' => $weightKg,
                'height' => $heightCm,
                'bmi' => $this->calculateBmi($weightKg, $heightCm),
                'sensor_id' => 'manual-entry',
            ]);
        });

        return redirect()->route($validated['return_to'] ?? 'account')->with('status', 'Manual height and weight saved.');
    }

    private function calculateBmi(float $weightKg, float $heightCm): float
    {
        $heightMeters = $heightCm / 100;

        return round($weightKg / ($heightMeters * $heightMeters), 1);
    }
}
