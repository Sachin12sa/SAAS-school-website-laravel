<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Add shikshara_daily_limit to plans.
     *
     * This controls how many Shikshara AI messages a user may send per day
     * on this plan.  0 = completely disabled (bot shows "not available").
     * Unlike user-count limits (student_limit etc.), 0 here means "none".
     *
     * Per-plan defaults that ship with VidyaSetu:
     *   free  → 20   (light trial access — admin can lower/disable)
     *   lite  → 30
     *   pro   → 50
     *   max   → 150
     */
    public function up(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            $table->integer('shikshara_daily_limit')->default(20)->after('admin_limit');
        });

        // Seed sensible defaults for the four canonical Shikshara plans.
        $defaults = [
            'free' => 20,
            'lite' => 30,
            'pro'  => 50,
            'max'  => 150,
        ];

        foreach ($defaults as $slug => $limit) {
            DB::table('plans')->where('slug', $slug)->update(['shikshara_daily_limit' => $limit]);
        }
    }

    public function down(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            $table->dropColumn('shikshara_daily_limit');
        });
    }
};
