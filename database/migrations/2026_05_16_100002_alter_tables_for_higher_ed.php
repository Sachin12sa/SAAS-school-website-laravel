<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ── subjects: link to program/level + subject type ────────────────────
        Schema::table('subjects', function (Blueprint $table) {
            if (! Schema::hasColumn('subjects', 'program_id')) {
                // nullable = K-12 subjects stay unlinked; higher-ed subjects link to a program
                $table->unsignedBigInteger('program_id')->nullable()->after('tenant_id');
                $table->foreign('program_id')->references('id')->on('programs')->nullOnDelete();
            }
            if (! Schema::hasColumn('subjects', 'program_level_id')) {
                $table->unsignedBigInteger('program_level_id')->nullable()->after('program_id');
                $table->foreign('program_level_id')->references('id')->on('program_levels')->nullOnDelete();
            }
            if (! Schema::hasColumn('subjects', 'subject_type')) {
                $table->enum('subject_type', ['core', 'elective', 'optional'])
                      ->default('core')
                      ->after('program_level_id');
            }
        });

        // ── student_attendances: nullable subject_id for per-subject tracking ─
        Schema::table('student_attendances', function (Blueprint $table) {
            if (! Schema::hasColumn('student_attendances', 'subject_id')) {
                $table->unsignedBigInteger('subject_id')->nullable()->after('class_id');
                $table->index(['tenant_id', 'subject_id']);
            }
        });

        // ── exams: link to program/level + grading system ─────────────────────
        Schema::table('exams', function (Blueprint $table) {
            if (! Schema::hasColumn('exams', 'program_id')) {
                $table->unsignedBigInteger('program_id')->nullable()->after('tenant_id');
                $table->foreign('program_id')->references('id')->on('programs')->nullOnDelete();
            }
            if (! Schema::hasColumn('exams', 'program_level_id')) {
                $table->unsignedBigInteger('program_level_id')->nullable()->after('program_id');
                $table->foreign('program_level_id')->references('id')->on('program_levels')->nullOnDelete();
            }
            if (! Schema::hasColumn('exams', 'grading_system')) {
                $table->enum('grading_system', ['neb', 'percentage', 'gpa'])
                      ->default('neb')
                      ->after('program_level_id');
            }
        });

        // ── marks_registers: GPA fields for credit-hour calculation ──────────
        Schema::table('marks_registers', function (Blueprint $table) {
            if (! Schema::hasColumn('marks_registers', 'credit_hours')) {
                $table->decimal('credit_hours', 4, 2)->nullable()->after('full_mark');
            }
            if (! Schema::hasColumn('marks_registers', 'grade_point')) {
                $table->decimal('grade_point', 3, 2)->nullable()->after('credit_hours');
            }
            if (! Schema::hasColumn('marks_registers', 'cgpa_contribution')) {
                // grade_point × credit_hours — stored to avoid re-calculation in reports
                $table->decimal('cgpa_contribution', 5, 2)->nullable()->after('grade_point');
            }
        });

        // ── fee_types: scope to a specific program / level ────────────────────
        Schema::table('fee_types', function (Blueprint $table) {
            if (! Schema::hasColumn('fee_types', 'program_id')) {
                $table->unsignedBigInteger('program_id')->nullable()->after('tenant_id');
                $table->foreign('program_id')->references('id')->on('programs')->nullOnDelete();
            }
            if (! Schema::hasColumn('fee_types', 'program_level_id')) {
                $table->unsignedBigInteger('program_level_id')->nullable()->after('program_id');
                $table->foreign('program_level_id')->references('id')->on('program_levels')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('fee_types', function (Blueprint $table) {
            $table->dropForeign(['program_level_id']);
            $table->dropForeign(['program_id']);
            $table->dropColumn(['program_level_id', 'program_id']);
        });

        Schema::table('marks_registers', function (Blueprint $table) {
            $table->dropColumn(['cgpa_contribution', 'grade_point', 'credit_hours']);
        });

        Schema::table('exams', function (Blueprint $table) {
            $table->dropColumn('grading_system');
            $table->dropForeign(['program_level_id']);
            $table->dropForeign(['program_id']);
            $table->dropColumn(['program_level_id', 'program_id']);
        });

        Schema::table('student_attendances', function (Blueprint $table) {
            $table->dropIndex(['tenant_id', 'subject_id']);
            $table->dropColumn('subject_id');
        });

        Schema::table('subjects', function (Blueprint $table) {
            $table->dropColumn('subject_type');
            $table->dropForeign(['program_level_id']);
            $table->dropForeign(['program_id']);
            $table->dropColumn(['program_level_id', 'program_id']);
        });
    }
};
