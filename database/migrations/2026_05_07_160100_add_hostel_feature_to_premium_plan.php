<?php

use App\Models\Plan;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        Plan::where('slug', 'premium')->get()->each(function (Plan $plan) {
            $features = $plan->features ?? [];

            if (! in_array('hostel', $features, true)) {
                $features[] = 'hostel';
                $plan->forceFill(['features' => array_values($features)])->save();
            }
        });
    }

    public function down(): void
    {
        Plan::where('slug', 'premium')->get()->each(function (Plan $plan) {
            $features = array_values(array_filter($plan->features ?? [], fn ($feature) => $feature !== 'hostel'));
            $plan->forceFill(['features' => $features])->save();
        });
    }
};
