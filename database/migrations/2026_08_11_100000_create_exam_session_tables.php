<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Assessment Engine V2 — scheduling (V2 spec §16, replacement map rows 3–4).
 *
 * exam_sessions
 *   The operational unit of exam week: one sitting of one subject, with a
 *   date, a time window, a hall and an invigilator. Conflict detection runs
 *   against these rows — student, room and invigilator overlaps are refused
 *   by ScheduleService before a row ever exists.
 *
 * exam_seat_allocations
 *   Per-student seat numbers within the session's hall. Re-runnable: seats are
 *   wiped and re-dealt by SeatingService, and printed on the hall sheet.
 *
 * exam_session_attendances
 *   Exam-day attendance, deliberately DISTINCT from daily attendance (the
 *   spec is explicit). Feeds the marks grid: applying a session's absences
 *   records absent entries through EntryService, so absent-is-not-zero holds
 *   here too.
 *
 * V1's exam_schedules/exam_halls stay untouched; sessions reference the same
 * exam_halls rows (MODIFY disposition — one hall inventory, two consumers).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exam_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();

            $table->unsignedBigInteger('assessment_id');
            $table->unsignedBigInteger('assessment_subject_id');

            $table->date('session_date');
            $table->time('starts_at');
            $table->time('ends_at');

            $table->unsignedBigInteger('exam_hall_id')->nullable();     // reuses V1 exam_halls
            $table->unsignedBigInteger('invigilator_id')->nullable();   // users (staff)

            $table->string('notes')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'assessment_id'], 'exs_tenant_assessment_idx');
            $table->index(['tenant_id', 'session_date'], 'exs_tenant_date_idx');
            // One sitting per subject per assessment — a resit is a new
            // assessment (supplementary), not a second session row.
            $table->unique(['tenant_id', 'assessment_subject_id'], 'exs_unique_subject_session');
        });

        Schema::create('exam_seat_allocations', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();

            $table->unsignedBigInteger('exam_session_id');
            $table->unsignedBigInteger('student_id');
            $table->unsignedBigInteger('exam_hall_id')->nullable();
            $table->unsignedSmallInteger('seat_no');

            $table->timestamps();

            $table->unique(['tenant_id', 'exam_session_id', 'student_id'], 'esa_unique_student');
            $table->unique(['tenant_id', 'exam_session_id', 'seat_no'], 'esa_unique_seat');
        });

        Schema::create('exam_session_attendances', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();

            $table->unsignedBigInteger('exam_session_id');
            $table->unsignedBigInteger('student_id');

            $table->string('status', 10)->default('present');   // present | absent
            $table->unsignedBigInteger('marked_by')->nullable();
            $table->dateTime('marked_at')->nullable();

            $table->timestamps();

            $table->unique(['tenant_id', 'exam_session_id', 'student_id'], 'esn_unique_student');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_session_attendances');
        Schema::dropIfExists('exam_seat_allocations');
        Schema::dropIfExists('exam_sessions');
    }
};
