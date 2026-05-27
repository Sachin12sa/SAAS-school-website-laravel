<?php

use Illuminate\Database\Migrations\Migration;
use App\Models\Plan;

return new class extends Migration
{
    /**
     * Remove 'communication' from the Free plan's features JSON.
     *
     * The free trial (14-day) is core-only: portal, attendance, fees, exams,
     * homework.  Notice board / bulk SMS / bulk email (all gated by
     * 'communication') are Lite-and-above features.
     */
    public function up(): void
    {
        $plan = Plan::where('slug', 'free')->first();

        if (! $plan) {
            return;
        }

        $features = array_values(array_filter(
            $plan->features ?? [],
            fn ($f) => $f !== 'communication',
        ));

        $plan->update(['features' => $features]);
    }

    public function down(): void
    {
        $plan = Plan::where('slug', 'free')->first();

        if (! $plan) {
            return;
        }

        $features = $plan->features ?? [];

        if (! in_array('communication', $features, strict: true)) {
            $plan->update(['features' => array_merge($features, ['communication'])]);
        }
    }
};
