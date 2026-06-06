<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Course & Lesson Planning Engine
 * ================================
 * Five tables that map onto the existing infrastructure:
 *
 *  course_plans          — one per class_subject + academic_session (the annual roadmap)
 *  course_plan_units     — chapters / themes under a plan
 *  lesson_plans          — daily execution steps linked to a unit
 *  lesson_plan_logs      — immutable post-lesson reflection records
 *  lesson_plan_feedbacks — coordinator feedback thread on plans
 */
return new class extends Migration
{
    public function up(): void
    {
        // ── 1. COURSE PLANS ───────────────────────────────────────────────
        Schema::create('course_plans', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();

            // Hierarchy anchors
            $table->unsignedBigInteger('academic_session_id');
            $table->unsignedBigInteger('class_subject_id');  // → class_subjects.id
            $table->unsignedBigInteger('class_id');           // denormalised for fast filtering
            $table->unsignedBigInteger('subject_id');         // denormalised
            $table->unsignedBigInteger('teacher_id');         // primary owner

            // Level track — determines form shape
            // academic | primary | preschool
            $table->string('level_track', 20)->default('academic');

            // Meta
            $table->string('title', 200);
            $table->string('academic_year_label', 30)->nullable(); // "2083"
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('total_planned_periods')->default(0);
            $table->unsignedTinyInteger('total_weightage_marks')->default(0);

            // Approval state machine
            // draft | pending_review | approved | revision_required
            $table->string('status', 30)->default('draft');
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->dateTime('reviewed_at')->nullable();

            $table->unsignedBigInteger('created_by')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['tenant_id', 'academic_session_id', 'class_id']);
            $table->unique(['tenant_id', 'class_subject_id', 'academic_session_id'], 'cp_unique');
        });

        // ── 2. COURSE PLAN UNITS (chapters / themes) ─────────────────────
        Schema::create('course_plan_units', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->unsignedBigInteger('course_plan_id');

            // Ordering
            $table->unsignedSmallInteger('sort_order')->default(1);

            // Core fields (shared by all tracks)
            $table->string('title', 255);                     // "Unit 1: Mensuration" | "My Environment"
            $table->text('description')->nullable();

            // Delivery planning
            $table->unsignedSmallInteger('estimated_teaching_periods')->default(1);
            $table->unsignedTinyInteger('exam_weightage_marks')->default(0);
            $table->unsignedBigInteger('target_term_id')->nullable(); // → exam_terms.id
            $table->date('target_completion_date')->nullable();        // fallback hard date

            // Resources (JSON array of {type, label, url})
            $table->json('learning_resources')->nullable();

            // ── Academic / Secondary track fields ────────────────────────
            $table->string('board_competency_code', 80)->nullable();  // CDC-NP-MATH-10-01
            $table->text('sub_topics')->nullable();                    // comma-separated or JSON
            $table->string('textbook_reference', 255)->nullable();    // "Pgs 45–72, Ex 3.1–3.4"

            // ── Pre-School / Primary track fields ────────────────────────
            $table->string('theme', 100)->nullable();                  // "My Environment"
            $table->json('sensory_activities')->nullable();            // ["sand-play", "drawing"]
            $table->json('behavioral_objectives')->nullable();         // ["sharing", "fine motor"]
            $table->string('storybook_reference', 255)->nullable();

            // Progress tracking (denormalised counters updated by triggers/service)
            $table->unsignedSmallInteger('actual_periods_executed')->default(0);
            $table->string('completion_status', 20)->default('not_started');
            // not_started | in_progress | completed | behind_schedule

            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->foreign('course_plan_id')->references('id')->on('course_plans')->cascadeOnDelete();
            $table->index(['tenant_id', 'course_plan_id', 'sort_order']);
        });

        // ── 3. LESSON PLANS ───────────────────────────────────────────────
        Schema::create('lesson_plans', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->unsignedBigInteger('course_plan_unit_id');
            $table->unsignedBigInteger('course_plan_id');   // denormalised
            $table->unsignedBigInteger('teacher_id');
            $table->unsignedBigInteger('class_id');
            $table->unsignedBigInteger('subject_id');

            // Scheduling
            $table->date('planned_date');
            $table->unsignedTinyInteger('period_number')->default(1);
            $table->unsignedTinyInteger('duration_minutes')->default(45);

            // ── 5E Instructional Model fields ─────────────────────────────
            // 1. Learning objectives (JSON array with Bloom's taxonomy verb)
            $table->json('learning_objectives')->nullable();
            // [{"verb":"identify","objective":"Students can identify types of triangles"}]

            // 2. Instructional materials
            $table->json('instructional_materials')->nullable();
            // [{"type":"flashcard","label":"Triangle types chart"}]

            // 3. Minds-On / Hook (5 min)
            $table->text('hook_activity')->nullable();
            $table->unsignedTinyInteger('hook_duration_minutes')->default(5);

            // 4. Teaching methodology (25 min) — JSON steps
            $table->json('teaching_steps')->nullable();
            // [{"step":1,"method":"lecture","description":"Explain...","duration":10}]

            // 5. Assessment / Exit ticket (10 min)
            $table->text('assessment_description')->nullable();
            $table->unsignedTinyInteger('assessment_duration_minutes')->default(10);
            $table->string('assessment_type', 30)->default('classwork');
            // classwork | quiz | oral | practical | worksheet

            // Homework reference (linked to HomeworkModel)
            $table->unsignedBigInteger('homework_id')->nullable();

            // Approval state
            $table->string('status', 30)->default('draft');
            // draft | pending_review | approved | revision_required | executed

            $table->unsignedBigInteger('approved_by')->nullable();
            $table->dateTime('approved_at')->nullable();

            // Proxy teacher — if set, they have read access
            $table->unsignedBigInteger('proxy_teacher_id')->nullable();
            $table->unsignedBigInteger('substitute_assignment_id')->nullable();

            $table->unsignedBigInteger('created_by')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->foreign('course_plan_unit_id')->references('id')->on('course_plan_units')->cascadeOnDelete();
            $table->index(['tenant_id', 'teacher_id', 'planned_date']);
            $table->index(['tenant_id', 'class_id', 'planned_date']);
        });

        // ── 4. LESSON PLAN LOGS (immutable post-lesson reflection) ────────
        Schema::create('lesson_plan_logs', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->unsignedBigInteger('lesson_plan_id');
            $table->unsignedBigInteger('teacher_id');

            // Execution status
            $table->string('execution_status', 30);
            // completed | partially_completed | delayed | cancelled

            $table->text('teacher_note')->nullable();
            $table->unsignedTinyInteger('actual_duration_minutes')->nullable();
            $table->unsignedTinyInteger('students_present')->nullable();

            // What was covered (vs planned)
            $table->json('objectives_achieved')->nullable(); // array of booleans matching lesson_plans.learning_objectives
            $table->string('next_action', 30)->default('continue');
            // continue | extend | remediate | skip

            $table->text('next_action_note')->nullable();

            // Immutability: no updated_at, no soft deletes
            $table->unsignedBigInteger('logged_by');
            $table->dateTime('logged_at');
            $table->timestamps();

            $table->foreign('lesson_plan_id')->references('id')->on('lesson_plans')->cascadeOnDelete();
            $table->index(['tenant_id', 'lesson_plan_id']);
        });

        // ── 5. LESSON PLAN FEEDBACKS (coordinator feedback thread) ────────
        Schema::create('lesson_plan_feedbacks', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();

            // Polymorphic — can be feedback on a lesson_plan or a course_plan
            $table->string('feedbackable_type', 60);
            $table->unsignedBigInteger('feedbackable_id');

            $table->unsignedBigInteger('from_user_id');
            $table->string('feedback_type', 20)->default('revision');
            // revision | approval | acknowledgement | general

            $table->text('message');
            $table->dateTime('read_at')->nullable();
            $table->timestamps();

            $table->index(['feedbackable_type', 'feedbackable_id']);
            $table->index(['tenant_id', 'from_user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lesson_plan_feedbacks');
        Schema::dropIfExists('lesson_plan_logs');
        Schema::dropIfExists('lesson_plans');
        Schema::dropIfExists('course_plan_units');
        Schema::dropIfExists('course_plans');
    }
};
