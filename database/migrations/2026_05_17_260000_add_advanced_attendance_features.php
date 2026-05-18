<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ── 1. Add remarks to student_attendances ─────────────────────────────
        if (Schema::hasTable('student_attendances') && ! Schema::hasColumn('student_attendances', 'remarks')) {
            Schema::table('student_attendances', function (Blueprint $table) {
                $table->string('remarks', 500)->nullable()->after('attendance_type');
            });
        }

        // ── 2. Add remarks to teacher_attendances ─────────────────────────────
        if (Schema::hasTable('teacher_attendances') && ! Schema::hasColumn('teacher_attendances', 'remarks')) {
            Schema::table('teacher_attendances', function (Blueprint $table) {
                $table->string('remarks', 500)->nullable()->after('attendance_type');
            });
        }

        // ── 3. HE subject-wise attendance table ───────────────────────────────
        if (! Schema::hasTable('he_subject_attendances')) {
            Schema::create('he_subject_attendances', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id')->index();
                $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
                $table->unsignedBigInteger('subject_id');   // programs subject
                $table->unsignedBigInteger('program_id');
                $table->unsignedBigInteger('batch_id')->nullable();
                $table->unsignedBigInteger('level_id')->nullable();
                $table->date('attendance_date');
                $table->unsignedTinyInteger('attendance_type'); // same TYPES as student
                $table->string('remarks', 500)->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->unique(
                    ['tenant_id', 'student_id', 'subject_id', 'attendance_date'],
                    'he_subject_att_unique'
                );
                $table->index(['tenant_id', 'program_id', 'subject_id', 'attendance_date'], 'he_subject_att_prog_idx');
                $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('he_subject_attendances');

        if (Schema::hasTable('teacher_attendances') && Schema::hasColumn('teacher_attendances', 'remarks')) {
            Schema::table('teacher_attendances', function (Blueprint $table) {
                $table->dropColumn('remarks');
            });
        }

        if (Schema::hasTable('student_attendances') && Schema::hasColumn('student_attendances', 'remarks')) {
            Schema::table('student_attendances', function (Blueprint $table) {
                $table->dropColumn('remarks');
            });
        }
    }
};
