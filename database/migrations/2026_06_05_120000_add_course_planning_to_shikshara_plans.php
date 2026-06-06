<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Bundle the Course & Lesson Planning module into the Shikshara Pro and Max
 * plans. Idempotent — adds the `course_planning` feature only if missing.
 * Lower plans (Free / Lite) can still receive it via a per-school override
 * in the Super Admin Module Access panel.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('plans')
            ->whereIn('name', ['Shikshara Pro', 'Shikshara Max'])
            ->get()
            ->each(function ($plan) {
                $features = json_decode($plan->features ?? '[]', true) ?: [];
                if (! in_array('course_planning', $features, true)) {
                    $features[] = 'course_planning';
                    DB::table('plans')->where('id', $plan->id)
                        ->update(['features' => json_encode(array_values($features))]);
                }
            });
    }

    public function down(): void
    {
        DB::table('plans')
            ->whereIn('name', ['Shikshara Pro', 'Shikshara Max'])
            ->get()
            ->each(function ($plan) {
                $features = json_decode($plan->features ?? '[]', true) ?: [];
                $features = array_values(array_filter($features, fn ($f) => $f !== 'course_planning'));
                DB::table('plans')->where('id', $plan->id)
                    ->update(['features' => json_encode($features)]);
            });
    }
};
