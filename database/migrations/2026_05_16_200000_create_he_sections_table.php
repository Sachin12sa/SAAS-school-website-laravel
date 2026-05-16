<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('he_sections', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->unsignedBigInteger('program_id');
            $table->unsignedBigInteger('program_level_id');
            $table->unsignedBigInteger('batch_id');
            $table->string('name', 80);          // e.g. "Section A", "Group 1", "Morning Batch"
            $table->unsignedInteger('capacity')->nullable();
            $table->text('description')->nullable();
            $table->tinyInteger('is_delete')->default(0);
            $table->timestamps();

            $table->index(['tenant_id', 'program_id', 'program_level_id', 'batch_id']);
        });

        // Add he_section_id to program_enrollments so each student can be in a section
        if (Schema::hasTable('program_enrollments') && ! Schema::hasColumn('program_enrollments', 'he_section_id')) {
            Schema::table('program_enrollments', function (Blueprint $table) {
                $table->unsignedBigInteger('he_section_id')->nullable()->after('batch_id');
            });
        }

        // Add HE columns to class_subject_timetables so one timetable table serves both K-12 and HE
        if (Schema::hasTable('class_subject_timetables')) {
            Schema::table('class_subject_timetables', function (Blueprint $table) {
                if (! Schema::hasColumn('class_subject_timetables', 'he_section_id')) {
                    $table->unsignedBigInteger('he_section_id')->nullable()->after('section_id');
                }
                if (! Schema::hasColumn('class_subject_timetables', 'timetable_type')) {
                    $table->enum('timetable_type', ['k12', 'higher_ed'])->default('k12')->after('he_section_id');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('class_subject_timetables')) {
            Schema::table('class_subject_timetables', function (Blueprint $table) {
                $table->dropColumnIfExists('he_section_id');
                $table->dropColumnIfExists('timetable_type');
            });
        }
        if (Schema::hasTable('program_enrollments')) {
            Schema::table('program_enrollments', function (Blueprint $table) {
                $table->dropColumnIfExists('he_section_id');
            });
        }
        Schema::dropIfExists('he_sections');
    }
};
