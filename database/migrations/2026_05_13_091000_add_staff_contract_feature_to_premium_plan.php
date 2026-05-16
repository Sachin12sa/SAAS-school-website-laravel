<?php

use App\Models\Plan;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        Plan::where('slug', 'premium')->get()->each(function (Plan $plan) {
            $features = $plan->features ?? [];

            $plan->update([
                'features' => array_values(array_unique(array_merge($features, ['staff_contracts']))),
            ]);
        });
    }

    public function down(): void
    {
        Plan::where('slug', 'premium')->get()->each(function (Plan $plan) {
            $plan->update([
                'features' => array_values(array_filter($plan->features ?? [], fn ($feature) => $feature !== 'staff_contracts')),
            ]);
        });
    }
};
