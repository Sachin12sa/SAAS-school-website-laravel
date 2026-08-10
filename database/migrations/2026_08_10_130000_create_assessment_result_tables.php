<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Assessment Engine V2 — computed results.
 *
 * Two tables rather than V1's single row with a `subject_results` JSON blob:
 * a subject result is a core academic fact and should be queryable, sortable and
 * indexable (the spec is explicit that flexibility belongs in rules and
 * templates, not in turning academic facts into JSON).
 *
 * Nullability carries meaning throughout, because everything is optional:
 *
 *   is_pass  = null  the school has no pass concept configured
 *   gpa      = null  GPA is switched off
 *   rank     = null  ranking is switched off, or the student is not eligible
 *   percentage = null the subject was absent/exempt, so no percentage exists
 *
 * Storing 0 for any of these would be a lie the reports would then repeat.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assessment_subject_results', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();

            $table->unsignedBigInteger('assessment_id');
            $table->unsignedBigInteger('assessment_subject_id');
            $table->unsignedBigInteger('student_id');

            $table->decimal('obtained', 8, 2)->nullable();
            $table->decimal('full_marks', 8, 2)->default(0);
            $table->decimal('percentage', 6, 2)->nullable();

            $table->string('grade', 10)->nullable();
            $table->decimal('grade_point', 4, 2)->nullable();
            $table->decimal('credit_hours', 4, 2)->nullable();

            // null = no pass rule configured for this assessment
            $table->boolean('is_pass')->nullable();

            // entered | absent | exempt | na | incomplete — derived from entries
            $table->string('status', 20)->default('entered');

            $table->timestamps();

            $table->unique(
                ['tenant_id', 'assessment_subject_id', 'student_id'],
                'asr_unique_subject_result'
            );
            $table->index(['tenant_id', 'assessment_id', 'student_id'], 'asr_assessment_student_idx');
        });

        Schema::create('assessment_results', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();

            $table->unsignedBigInteger('assessment_id');
            $table->unsignedBigInteger('student_id');
            $table->unsignedBigInteger('class_id')->nullable();
            $table->unsignedBigInteger('section_id')->nullable();

            $table->decimal('total_obtained', 10, 2)->default(0);
            $table->decimal('total_full_marks', 10, 2)->default(0);
            $table->decimal('percentage', 6, 2)->nullable();

            $table->string('grade', 10)->nullable();
            $table->decimal('gpa', 4, 2)->nullable();          // null = GPA disabled
            $table->boolean('is_pass')->nullable();            // null = no pass concept

            // Ranking is optional and scoped; null means "not ranked".
            $table->unsignedSmallInteger('rank')->nullable();
            $table->string('rank_scope', 20)->nullable();      // section|class|program|institution

            $table->string('remark')->nullable();

            // Counts that make the failure list and analytics cheap to build.
            $table->unsignedSmallInteger('subjects_counted')->default(0);
            $table->unsignedSmallInteger('subjects_failed')->default(0);
            $table->unsignedSmallInteger('subjects_absent')->default(0);
            $table->unsignedSmallInteger('subjects_incomplete')->default(0);

            $table->dateTime('calculated_at')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'assessment_id', 'student_id'], 'ars_unique_result');
            $table->index(['tenant_id', 'assessment_id', 'class_id', 'section_id'], 'ars_scope_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assessment_results');
        Schema::dropIfExists('assessment_subject_results');
    }
};
