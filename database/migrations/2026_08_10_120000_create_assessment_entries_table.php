<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Assessment Engine V2 — the entry table.
 *
 * One row per student per scored thing. The "scored thing" is a component when
 * the subject has components (Theory, Practical…) and the subject itself when it
 * does not — hence `assessment_component_id` is nullable rather than there being
 * two tables.
 *
 * Key design points:
 *
 *  - `obtained` is NULLABLE and `status` is explicit. A 0 is a real score; a
 *    null with status `not_entered` means nobody has typed anything yet; absent
 *    is its own status and never a zero. V1 could not tell these apart.
 *
 *  - Override fields exist because "cannot exceed maximum" must be enforceable
 *    yet occasionally overridable by an authorised user — and when it is, the
 *    override and its reason become part of the record rather than a silent edit.
 *
 *  - Entry-level lock metadata mirrors V1's marks_registers so the same
 *    publish-lock semantics survive.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assessment_entries', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();

            $table->unsignedBigInteger('assessment_id');
            $table->unsignedBigInteger('assessment_subject_id');
            // Null = the subject is scored as a single value (no components).
            $table->unsignedBigInteger('assessment_component_id')->nullable();
            $table->unsignedBigInteger('student_id');

            // Null unless status = entered. Never write 0 to mean "absent".
            $table->decimal('obtained', 8, 2)->nullable();
            $table->string('status', 20)->default('not_entered');   // EntryStatus

            // Authorised override of the maximum-marks guard.
            $table->unsignedBigInteger('override_by')->nullable();
            $table->string('override_reason')->nullable();

            // Who last set this value, and when.
            $table->unsignedBigInteger('entered_by')->nullable();
            $table->dateTime('entered_at')->nullable();

            // Entry lock (mirrors V1 marks_registers semantics).
            $table->boolean('is_locked')->default(false);
            $table->unsignedBigInteger('locked_by')->nullable();
            $table->dateTime('locked_at')->nullable();

            $table->timestamps();

            // One value per student per scored thing. Makes saves idempotent, so
            // an entry grid can safely auto-save and be re-submitted.
            $table->unique(
                ['tenant_id', 'assessment_subject_id', 'assessment_component_id', 'student_id'],
                'aen_unique_entry'
            );
            $table->index(['tenant_id', 'assessment_id', 'student_id'], 'aen_tenant_assessment_student_idx');
            $table->index(['tenant_id', 'assessment_id', 'status'], 'aen_tenant_assessment_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assessment_entries');
    }
};
