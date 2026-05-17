<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('he_adhoc_lectures', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();

            // When & who
            $table->date('date');
            $table->time('start_time');
            $table->time('end_time');

            // What
            $table->unsignedBigInteger('subject_id');
            $table->unsignedBigInteger('teacher_id');
            $table->string('room_number', 80)->nullable();

            // Classification
            $table->enum('lecture_type', [
                'lecture', 'tutorial', 'lab', 'practical', 'seminar', 'combined', 'substitution', 'extra',
            ])->default('lecture');

            $table->enum('reason', [
                'extra_class',          // Teacher added extra session
                'makeup_class',         // Making up for a missed regular class
                'combined_sections',    // Multiple sections merged
                'teacher_substitution', // Regular teacher absent, another fills in
                'special_event',        // Guest lecture, workshop
                'lab_session',          // Lab requiring all sections together
                'other',
            ])->default('extra_class');

            // Combined class support
            $table->boolean('is_combined')->default(false);
            $table->string('combine_label', 120)->nullable(); // e.g. "All BBS Sem 1 Sections"

            $table->text('notes')->nullable();

            // Lifecycle
            $table->enum('status', ['scheduled', 'conducted', 'cancelled'])->default('scheduled');
            $table->dateTime('conducted_at')->nullable();
            $table->unsignedBigInteger('conducted_by')->nullable(); // who clicked "Mark Conducted"

            // Payroll integration
            $table->boolean('payroll_processed')->default(false);
            $table->unsignedBigInteger('payroll_adjustment_id')->nullable(); // FK→payroll_adjustments

            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'teacher_id', 'date']);
            $table->index(['tenant_id', 'date', 'status']);
        });

        // Sections involved in each ad-hoc lecture (multiple sections = combined)
        Schema::create('he_adhoc_lecture_sections', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('adhoc_lecture_id');
            $table->unsignedBigInteger('he_section_id');

            $table->unique(['adhoc_lecture_id', 'he_section_id']);
            $table->foreign('adhoc_lecture_id')
                  ->references('id')->on('he_adhoc_lectures')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('he_adhoc_lecture_sections');
        Schema::dropIfExists('he_adhoc_lectures');
    }
};
