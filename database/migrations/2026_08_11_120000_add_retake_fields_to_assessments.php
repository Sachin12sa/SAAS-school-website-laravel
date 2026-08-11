<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Supplementary / improvement lifecycle (replacement map row 18, OPEN-004).
 *
 * Today a school with failing students creates a second, unrelated exam —
 * which corrupts ranks, analytics and the transcript, because nothing records
 * that the two sittings are the same paper for the same children.
 *
 * A retake is therefore a real assessment (its own subjects, entries, marks,
 * governance) that KNOWS its parent and how its result supersedes:
 *
 *   supplementary  exists so a failing student can pass; capped at the pass
 *                  mark by convention, so a resit cannot out-score the cohort
 *   improvement    exists so a passing student can raise a grade; best-of
 *
 * The original attempt is never overwritten. Both sittings stay on the record
 * and the transcript shows which one is official.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assessments', function (Blueprint $table) {
            if (! Schema::hasColumn('assessments', 'parent_assessment_id')) {
                // The sitting this one is a retake of.
                $table->unsignedBigInteger('parent_assessment_id')->nullable()->after('exam_term_id');
            }
            if (! Schema::hasColumn('assessments', 'retake_kind')) {
                // supplementary | improvement — null for a first sitting.
                $table->string('retake_kind', 20)->nullable()->after('parent_assessment_id');
            }
            if (! Schema::hasColumn('assessments', 'retake_policy')) {
                // How the retake result supersedes the original:
                // capped | best_of | latest  (OPEN-004)
                $table->string('retake_policy', 20)->nullable()->after('retake_kind');
            }
        });

        Schema::table('assessment_results', function (Blueprint $table) {
            if (! Schema::hasColumn('assessment_results', 'superseded_by_assessment_id')) {
                // Set on the ORIGINAL result when a retake supersedes it, so a
                // transcript can show both and mark which is official without
                // rewriting history.
                $table->unsignedBigInteger('superseded_by_assessment_id')->nullable()->after('rank_scope');
            }
            if (! Schema::hasColumn('assessment_results', 'is_retake_result')) {
                $table->boolean('is_retake_result')->default(false)->after('superseded_by_assessment_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('assessment_results', function (Blueprint $table) {
            foreach (['is_retake_result', 'superseded_by_assessment_id'] as $col) {
                if (Schema::hasColumn('assessment_results', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('assessments', function (Blueprint $table) {
            foreach (['retake_policy', 'retake_kind', 'parent_assessment_id'] as $col) {
                if (Schema::hasColumn('assessments', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
