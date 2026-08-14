<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Correction requests: a teacher asks, someone with authority decides.
 *
 * Correcting a result was immediate and admin-only. The person who NOTICES a
 * wrong mark is almost always the subject teacher, and once entry is locked
 * they had no route at all — the mark could only be changed by finding an
 * administrator and telling them verbally, which leaves no record of who
 * spotted it, what it was before, or why anybody agreed.
 *
 * So a request carries the whole story: the entry, the value it has now, the
 * value being asked for, and the reason. Approval applies it and, when results
 * are already out, re-freezes them — so the marks and the published figures
 * cannot end up disagreeing.
 *
 * `current_*` is copied at request time on purpose. It is what the requester
 * was looking at, and a reviewer reading the request a week later needs to see
 * that, not the value as it stands now — those differing is itself information.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('result_corrections', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();

            $table->unsignedBigInteger('assessment_id');
            $table->unsignedBigInteger('assessment_subject_id');
            // Null for a subject with no split — the same shape entries use.
            $table->unsignedBigInteger('assessment_component_id')->nullable();
            $table->unsignedBigInteger('student_id');

            // What the requester saw.
            $table->decimal('current_marks', 8, 2)->nullable();
            $table->string('current_status', 20)->nullable();

            // What they are asking for. Null marks with a status of absent or
            // exempt is a legitimate request, not a missing field.
            $table->decimal('requested_marks', 8, 2)->nullable();
            $table->string('requested_status', 20);

            $table->text('reason');

            // pending → approved | rejected. Applied is recorded separately,
            // because approving and applying can fail independently.
            $table->string('status', 20)->default('pending')->index();

            $table->unsignedBigInteger('requested_by')->nullable();
            $table->unsignedBigInteger('reviewed_by')->nullable();
            // dateTime, never timestamp: nullable timestamps break under MySQL
            // strict mode and on MariaDB.
            $table->dateTime('reviewed_at')->nullable();
            $table->text('review_note')->nullable();
            $table->dateTime('applied_at')->nullable();

            $table->timestamps();

            // The query the review worklist makes: this school's pending ones,
            // newest first.
            $table->index(['tenant_id', 'status', 'assessment_id'], 'rc_queue_idx');
            $table->index(['assessment_id', 'student_id'], 'rc_student_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('result_corrections');
    }
};
