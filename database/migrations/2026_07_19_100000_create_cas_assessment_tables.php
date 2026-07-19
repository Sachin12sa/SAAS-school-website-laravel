<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CAS — Continuous Assessment System (विद्यार्थी मूल्याङ्कन मार्गदर्शन २०८३).
 *
 * Implements the CDC guideline for Basic Level classes 4-5 (extensible to 1-8):
 *   Subject → Curriculum Unit (विषयक्षेत्र/एकाइ) → Learning Outcome Indicators,
 *   each indicator rated 1-4 (Below Basic / Basic / Proficient / Advanced),
 *   recorded twice: regular assessment + re-assessment after remedial support.
 *
 * Unit %    = sum(ratings) / (4 × indicators assessed) × 100
 * Subject % = same formula across all indicators → letter grade via GradeScale.
 */
return new class extends Migration
{
    public function up(): void
    {
        // ── Curriculum units (विषयक्षेत्र / एकाइ) per class + subject ─────────
        Schema::create('curriculum_units', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->unsignedBigInteger('class_id');
            $table->unsignedBigInteger('subject_id');
            $table->string('title');                                  // e.g. "कविता (नीतिपरक)" / "Greeting, Introducing and Leave Taking"
            $table->string('content_domain')->nullable();             // e.g. "विधा तथा विषयवस्तुको क्षेत्र १" / "Unit 1"
            $table->string('source', 20)->default('school');          // cdc | school — seed packs vs school-authored
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'class_id', 'subject_id'], 'cu_tenant_class_subject_idx');
        });

        // ── Learning outcome indicators (सिकाइ उपलब्धि सूचक) ─────────────────
        Schema::create('learning_outcomes', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->unsignedBigInteger('curriculum_unit_id');
            $table->string('content_area')->nullable();               // विषयवस्तु: सुनाइ / Listening / ज्यामिति…
            $table->text('description');                              // the indicator text itself
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['tenant_id', 'curriculum_unit_id'], 'lo_tenant_unit_idx');
        });

        // ── Ratings: one row per student × indicator × session ───────────────
        Schema::create('cas_assessments', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->unsignedBigInteger('academic_session_id');
            $table->unsignedBigInteger('student_id');
            $table->unsignedBigInteger('learning_outcome_id');

            $table->unsignedTinyInteger('regular_rating')->nullable();   // 1-4 — नियमित पठनपाठनपछिको मूल्याङ्कन
            $table->date('regular_date')->nullable();
            $table->unsignedTinyInteger('support_rating')->nullable();   // 1-4 — थप सहायतापछिको मूल्याङ्कन
            $table->date('support_date')->nullable();

            $table->string('method', 40)->nullable();                    // observation | oral | written | discussion | project | practical | performance | peer | self | parent
            $table->string('remarks')->nullable();                       // कैफियत
            $table->unsignedBigInteger('rated_by')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'academic_session_id', 'student_id', 'learning_outcome_id'], 'cas_unique_rating');
            $table->index(['tenant_id', 'student_id', 'academic_session_id'], 'cas_student_session_idx');
        });

        // ── Project / practical / creative work logs (guideline p.7-8) ───────
        Schema::create('cas_work_logs', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->unsignedBigInteger('academic_session_id');
            $table->unsignedBigInteger('student_id');
            $table->unsignedBigInteger('curriculum_unit_id');
            $table->string('type', 20)->default('project');           // project | practical | creative | portfolio
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('covered_outcomes')->nullable();           // free-text list of LO numbers covered
            $table->unsignedTinyInteger('rating')->nullable();        // 1-4
            $table->string('suggestion')->nullable();                 // दिइएको सुझाव
            $table->string('file_path')->nullable();                  // portfolio evidence upload
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'student_id', 'curriculum_unit_id'], 'cwl_student_unit_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cas_work_logs');
        Schema::dropIfExists('cas_assessments');
        Schema::dropIfExists('learning_outcomes');
        Schema::dropIfExists('curriculum_units');
    }
};
