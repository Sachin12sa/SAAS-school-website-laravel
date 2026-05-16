<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ── Program Enrollments (student admitted to a program + batch) ───────
        Schema::create('program_enrollments', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->unsignedBigInteger('student_id');
            $table->unsignedBigInteger('program_id');
            $table->unsignedBigInteger('batch_id');
            $table->string('enrollment_number')->nullable();
            $table->date('enrollment_date')->nullable();
            $table->enum('status', ['active', 'completed', 'dropped', 'transferred'])->default('active');
            $table->text('remarks')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->foreign('program_id')->references('id')->on('programs')->onDelete('cascade');
            $table->foreign('batch_id')->references('id')->on('batches')->onDelete('cascade');
            $table->index(['tenant_id', 'student_id']);
            $table->index(['tenant_id', 'program_id', 'batch_id']);
        });

        // ── Level Enrollments (student in a specific semester/year) ───────────
        Schema::create('level_enrollments', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->unsignedBigInteger('program_enrollment_id');
            $table->unsignedBigInteger('program_level_id');
            $table->unsignedBigInteger('academic_session_id')->nullable();
            // enrolled=in progress, passed=cleared, back=failed+re-sitting, failed=dropped out of level
            $table->enum('status', ['enrolled', 'passed', 'back', 'failed'])->default('enrolled');
            $table->decimal('gpa', 4, 2)->nullable();       // GPA for this level
            $table->decimal('cgpa', 4, 2)->nullable();      // CGPA cumulative up to this level
            $table->decimal('percentage', 5, 2)->nullable();
            $table->date('result_date')->nullable();
            $table->text('remarks')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->foreign('program_enrollment_id')->references('id')->on('program_enrollments')->onDelete('cascade');
            $table->foreign('program_level_id')->references('id')->on('program_levels')->onDelete('cascade');
            $table->index(['tenant_id', 'program_enrollment_id']);
            $table->index(['tenant_id', 'status']);
        });

        // ── Subject Enrollments (subjects a student is taking this level) ─────
        Schema::create('subject_enrollments', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->unsignedBigInteger('level_enrollment_id');
            $table->unsignedBigInteger('subject_id');
            // regular=first attempt, back=re-sit after failing, repeat=improving grade
            $table->enum('enrollment_type', ['regular', 'back', 'repeat'])->default('regular');
            $table->enum('status', ['enrolled', 'passed', 'failed', 'absent'])->default('enrolled');
            $table->decimal('grade_point', 3, 2)->nullable();
            $table->decimal('obtained_marks', 6, 2)->nullable();
            $table->string('grade')->nullable();    // A+, A, B+… or numeric
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->foreign('level_enrollment_id')->references('id')->on('level_enrollments')->onDelete('cascade');
            $table->foreign('subject_id')->references('id')->on('subjects')->onDelete('cascade');
            $table->index(['tenant_id', 'level_enrollment_id']);
            $table->index(['tenant_id', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subject_enrollments');
        Schema::dropIfExists('level_enrollments');
        Schema::dropIfExists('program_enrollments');
    }
};
