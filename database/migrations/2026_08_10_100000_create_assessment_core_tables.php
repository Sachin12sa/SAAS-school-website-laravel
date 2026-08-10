<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Assessment Engine V2 — core tables.
 *
 * These generalise the V1 `exams` table into the shape the V2 spec describes:
 *
 *   assessments            what is being conducted (type-driven) + its lifecycle
 *   assessment_scopes      who sits it (classes/sections, or HE programme/batch)
 *   assessment_subjects    per-subject configuration for THIS assessment
 *   assessment_components  theory / practical / internal / … within a subject
 *
 * Two deliberate design decisions:
 *
 * 1. Mark scheme moves OFF the assessment. V1 carries theory_full_marks,
 *    theory_pass_marks, practical_full_marks and practical_pass_marks directly
 *    on `exams`, which forces every subject in an exam to share one scheme.
 *    Here it lives on assessment_subjects/components where it belongs — and it
 *    stops `assessments` growing into the "giant table of every setting" the
 *    spec explicitly warns against.
 *
 * 2. Rule references are nullable. The seven configuration objects
 *    (calculation profile, grading system, pass/GPA/ranking/remark rules) land
 *    in the next migration; a null rule means "engine default", which is also
 *    exactly what a school that configures nothing should get.
 *
 * V1 tables are left untouched — the new engine is built alongside and the old
 * one keeps working until feature parity is reached.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assessments', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();

            // ── Identity ──────────────────────────────────────────────────
            $table->string('type', 30)->default('examination');   // AssessmentType
            $table->string('name');
            $table->string('code', 40)->nullable();               // school's own reference
            $table->text('description')->nullable();

            // ── Academic placement ────────────────────────────────────────
            $table->unsignedBigInteger('academic_session_id')->nullable();
            $table->unsignedBigInteger('exam_term_id')->nullable();   // reuses existing exam_terms

            // ── Lifecycle (V2 §9) ─────────────────────────────────────────
            // Calculated != Published. Transitions are owned by the governance
            // service; nothing else may write this column.
            $table->string('status', 20)->default('draft');           // AssessmentStatus
            $table->dateTime('calculated_at')->nullable();
            $table->dateTime('verified_at')->nullable();
            $table->dateTime('approved_at')->nullable();
            $table->dateTime('published_at')->nullable();
            $table->unsignedBigInteger('verified_by')->nullable();
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->unsignedBigInteger('published_by')->nullable();

            // ── Configuration (the seven objects; tables follow) ──────────
            $table->unsignedBigInteger('grading_system_id')->nullable();
            $table->unsignedBigInteger('calculation_profile_id')->nullable();
            $table->unsignedBigInteger('pass_rule_id')->nullable();
            $table->unsignedBigInteger('gpa_rule_id')->nullable();
            $table->unsignedBigInteger('ranking_rule_id')->nullable();
            $table->unsignedBigInteger('remark_rule_id')->nullable();

            // ── Dates ─────────────────────────────────────────────────────
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->date('result_date')->nullable();

            $table->unsignedBigInteger('created_by')->nullable();
            $table->boolean('is_delete')->default(false);
            $table->timestamps();

            $table->index(['tenant_id', 'type'],                'asm_tenant_type_idx');
            $table->index(['tenant_id', 'status'],              'asm_tenant_status_idx');
            $table->index(['tenant_id', 'academic_session_id'], 'asm_tenant_session_idx');
        });

        // Who sits this assessment. A row per class/section (school) or per
        // programme/batch (higher education). Kept as its own table so one
        // assessment can span several classes without duplicating config.
        Schema::create('assessment_scopes', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->unsignedBigInteger('assessment_id');

            $table->unsignedBigInteger('class_id')->nullable();
            $table->unsignedBigInteger('section_id')->nullable();   // null = whole class
            $table->unsignedBigInteger('program_id')->nullable();   // higher education
            $table->unsignedBigInteger('batch_id')->nullable();
            $table->unsignedBigInteger('he_section_id')->nullable();

            $table->timestamps();

            $table->index(['tenant_id', 'assessment_id'], 'asc_tenant_assessment_idx');
            $table->index(['tenant_id', 'class_id', 'section_id'], 'asc_tenant_class_section_idx');
        });

        // Per-subject configuration for THIS assessment.
        Schema::create('assessment_subjects', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->unsignedBigInteger('assessment_id');
            $table->unsignedBigInteger('subject_id');

            // Marks. pass_marks is nullable because Pass/Fail is optional —
            // a school may record marks only (V2 §14, a hard requirement).
            $table->decimal('full_marks', 6, 2)->default(100);
            $table->decimal('pass_marks', 6, 2)->nullable();
            $table->decimal('credit_hours', 4, 2)->nullable();     // higher education

            // OPEN-002: an optional/elective subject may legitimately count
            // toward some aggregates and not others. Three independent flags,
            // defaulting to true so behaviour matches V1 unless changed.
            $table->boolean('is_optional')->default(false);
            $table->boolean('counts_toward_total')->default(true);
            $table->boolean('counts_toward_gpa')->default(true);
            $table->boolean('counts_toward_rank')->default(true);

            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['tenant_id', 'assessment_id', 'subject_id'], 'asu_unique_subject');
            $table->index(['tenant_id', 'assessment_id'], 'asu_tenant_assessment_idx');
        });

        // Components within a subject: Theory, Practical, Internal, Viva, …
        // A subject with no practical simply has no practical row, so the entry
        // screen renders no practical column (V2 §7: contextual fields).
        Schema::create('assessment_components', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->unsignedBigInteger('assessment_subject_id');

            $table->string('name');                                 // column header
            $table->string('component_type', 30)->default('theory');// theory|practical|internal|project|oral|assignment|custom
            $table->decimal('full_marks', 6, 2)->default(0);
            $table->decimal('pass_marks', 6, 2)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);

            $table->timestamps();

            $table->index(['tenant_id', 'assessment_subject_id'], 'acm_tenant_subject_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assessment_components');
        Schema::dropIfExists('assessment_subjects');
        Schema::dropIfExists('assessment_scopes');
        Schema::dropIfExists('assessments');
    }
};
