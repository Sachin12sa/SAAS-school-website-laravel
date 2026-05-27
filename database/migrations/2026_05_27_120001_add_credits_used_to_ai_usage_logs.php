<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Add credits_used and quality_tier to ai_usage_logs.
 *
 * credits_used  → virtual credit cost of this call (from model policy weight)
 * quality_tier  → 'standard' | 'enhanced' | 'premium' — what the school selected
 *
 * Existing rows get credits_used = 0 (acceptable — they predate the credit system).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ai_usage_logs', function (Blueprint $table) {
            $table->unsignedTinyInteger('credits_used')->default(0)
                ->after('estimated_cost')
                ->comment('Virtual credit cost deducted from school daily budget');

            $table->string('quality_tier', 20)->nullable()
                ->after('credits_used')
                ->comment('standard | enhanced | premium — tier the school chose');
        });
    }

    public function down(): void
    {
        Schema::table('ai_usage_logs', function (Blueprint $table) {
            $table->dropColumn(['credits_used', 'quality_tier']);
        });
    }
};
