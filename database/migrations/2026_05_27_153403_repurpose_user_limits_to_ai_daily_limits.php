<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Repurpose the five user-count columns as per-role Shikshara AI daily limits.
     *
     * Old meaning (never used — all plans had 0 = unlimited):
     *   student_limit  → max number of students allowed
     *   parents_limit  → max number of parents allowed
     *   staff_limit    → max number of staff allowed
     *   teacher_limit  → max number of teachers allowed
     *   admin_limit    → max number of admins allowed
     *
     * New meaning (Shikshara AI messages per day per user of that role):
     *   student_limit  → Student  daily AI chat limit  (0 = disabled)
     *   parents_limit  → Parent   daily AI chat limit  (0 = disabled)
     *   staff_limit    → Staff    daily AI chat limit  (0 = disabled)
     *   teacher_limit  → Teacher  daily AI chat limit  (0 = disabled)
     *   admin_limit    → Admin    daily AI chat limit  (0 = disabled)
     *
     * Also drops the shikshara_daily_limit column added moments ago —
     * that was a single global limit; per-role is better.
     */
    public function up(): void
    {
        // Drop the single global limit column we just added
        if (Schema::hasColumn('plans', 'shikshara_daily_limit')) {
            Schema::table('plans', function (Blueprint $table) {
                $table->dropColumn('shikshara_daily_limit');
            });
        }

        // Seed sensible per-role AI limits for the four canonical plans.
        // These replace the old "0 = unlimited users" with "N messages/day".
        $perPlan = [
            'free' => ['admin_limit' => 20, 'teacher_limit' => 10, 'staff_limit' => 5,  'parents_limit' => 5,  'student_limit' => 5],
            'lite' => ['admin_limit' => 30, 'teacher_limit' => 15, 'staff_limit' => 8,  'parents_limit' => 8,  'student_limit' => 8],
            'pro'  => ['admin_limit' => 50, 'teacher_limit' => 25, 'staff_limit' => 15, 'parents_limit' => 15, 'student_limit' => 15],
            'max'  => ['admin_limit' => 150,'teacher_limit' => 75, 'staff_limit' => 40, 'parents_limit' => 40, 'student_limit' => 40],
        ];

        foreach ($perPlan as $slug => $limits) {
            DB::table('plans')->where('slug', $slug)->update($limits);
        }
    }

    public function down(): void
    {
        // Re-add shikshara_daily_limit and reset user counts to 0 (unlimited)
        if (! Schema::hasColumn('plans', 'shikshara_daily_limit')) {
            Schema::table('plans', function (Blueprint $table) {
                $table->integer('shikshara_daily_limit')->default(20)->after('admin_limit');
            });
        }

        DB::table('plans')->update([
            'student_limit' => 0,
            'parents_limit' => 0,
            'staff_limit'   => 0,
            'teacher_limit' => 0,
            'admin_limit'   => 0,
        ]);
    }
};
