<?php

use App\Models\Plan;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $this->mergeFeatures('gold', [
            'smart_timetable',
            'timetable_conflicts',
        ]);

        $this->mergeFeatures('premium', [
            'smart_timetable',
            'timetable_conflicts',
            'schedule_substitution',
            'schedule_exchange',
            'workload_payroll',
            'transport',
        ]);
    }

    public function down(): void
    {
        foreach (['gold', 'premium'] as $slug) {
            Plan::where('slug', $slug)->get()->each(function (Plan $plan) {
                $remove = [
                    'smart_timetable',
                    'timetable_conflicts',
                    'schedule_substitution',
                    'schedule_exchange',
                    'workload_payroll',
                    'transport',
                ];

                $plan->forceFill([
                    'features' => array_values(array_filter($plan->features ?? [], fn ($feature) => ! in_array($feature, $remove, true))),
                ])->save();
            });
        }
    }

    private function mergeFeatures(string $slug, array $features): void
    {
        Plan::where('slug', $slug)->get()->each(function (Plan $plan) use ($features) {
            $current = $plan->features ?? [];
            $plan->forceFill([
                'features' => array_values(array_unique(array_merge($current, $features))),
            ])->save();
        });
    }
};
