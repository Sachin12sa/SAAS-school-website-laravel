<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Add ai_max_tokens to plans.
 *
 * Controls the maximum Groq response length for the Shikshara Bot on each plan.
 * Larger schools on higher plans get longer, richer daily reports.
 *
 * Defaults per tier:
 *   Free  →   400 tokens  (trial — concise answers only)
 *   Lite  →   500 tokens  (basic reports)
 *   Pro   →   800 tokens  (full multi-section school report)
 *   Max   →  1200 tokens  (detailed reports + copilot analysis)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            $table->unsignedSmallInteger('ai_max_tokens')
                ->default(500)
                ->after('student_limit')
                ->comment('Max Groq response tokens for Shikshara Bot (400–2000)');
        });

        // Set sensible defaults for the four canonical Shikshara plans.
        $defaults = [
            'free' => 400,
            'lite' => 500,
            'pro'  => 800,
            'max'  => 1200,
        ];

        foreach ($defaults as $slug => $tokens) {
            DB::table('plans')->where('slug', $slug)->update(['ai_max_tokens' => $tokens]);
        }
    }

    public function down(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            $table->dropColumn('ai_max_tokens');
        });
    }
};
