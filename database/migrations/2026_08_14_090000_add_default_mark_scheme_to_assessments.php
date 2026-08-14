<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The assessment-level default mark scheme — workflow parity with V1.
 *
 * V1's `exams` table carried theory_full/pass and practical_full/pass, and
 * ExamModel::markScheme() applied them to EVERY subject of the exam. A unit
 * test out of 25 was one entry, once.
 *
 * V2 moved the mark scheme to the subject, which is right when subjects
 * genuinely differ — Maths 75+25, Health 50 — and increment 23 made those
 * values inherit from the school's subject master so nothing is retyped. But it
 * lost V1's other case: an assessment where EVERY subject is out of the same
 * number. There, per-subject configuration means overriding every subject one
 * at a time, which is worse than what V1 asked for.
 *
 * These four nullable columns restore it as a default, not a rule. Precedence
 * when a subject is added:
 *
 *   1. anything typed on the form          (this subject differs)
 *   2. the assessment's default scheme     (this exam is uniform)   ← restored
 *   3. the subject's own marks             (the school's standard)
 *   4. 100                                 (nothing configured anywhere)
 *
 * The assessment default beats the subject master deliberately, matching V1:
 * "this term's unit test is out of 25" must override "Maths is normally 100".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assessments', function (Blueprint $table) {
            foreach ([
                'default_theory_full',
                'default_theory_pass',
                'default_practical_full',
                'default_practical_pass',
            ] as $column) {
                if (! Schema::hasColumn('assessments', $column)) {
                    // decimal, never float — official marks need exact arithmetic
                    // (Advanced Spec §12).
                    $table->decimal($column, 6, 2)->nullable()->after('remark_rule_id');
                }
            }
        });
    }

    public function down(): void
    {
        Schema::table('assessments', function (Blueprint $table) {
            foreach ([
                'default_practical_pass',
                'default_practical_full',
                'default_theory_pass',
                'default_theory_full',
            ] as $column) {
                if (Schema::hasColumn('assessments', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
