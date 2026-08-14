<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Per-unit weighting for schools running their own continuous assessment.
 *
 * The CDC guideline weights every indicator equally: a unit percentage is
 * sum(ratings) ÷ (maxLevel × assessed) × 100, and a unit contributes only in
 * proportion to how many indicators it has. That is the government rule and it
 * does not change.
 *
 * A school running its own scheme usually wants something else — Homework 20%,
 * Classwork 30%, Project 50% — where a unit's contribution is declared rather
 * than derived from its indicator count.
 *
 * `weight` is therefore NULLABLE and ignored entirely in CDC mode. A school
 * that never leaves CDC will never see it, and the existing 15-test
 * characterisation suite over the CDC arithmetic must keep passing untouched —
 * that suite is the guard on this change.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('curriculum_units', function (Blueprint $table) {
            if (! Schema::hasColumn('curriculum_units', 'weight')) {
                // decimal, not float: a weighted average of official marks needs
                // exact arithmetic.
                $table->decimal('weight', 6, 2)->nullable()->after('sort_order');
            }
        });
    }

    public function down(): void
    {
        Schema::table('curriculum_units', function (Blueprint $table) {
            if (Schema::hasColumn('curriculum_units', 'weight')) {
                $table->dropColumn('weight');
            }
        });
    }
};
