<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Higher-Ed / university support for course planning.
 *
 * A university course plan is anchored on Program → Level (= semester) → Subject
 * (= course) + academic session, instead of a K-12 class-subject. This adds the
 * HE anchor columns, course-level learning outcomes (CLOs), and credit hours;
 * makes the K-12 class columns nullable; and enforces one plan per
 * (program_level + subject + session).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('course_plans')) {
            return;
        }

        Schema::table('course_plans', function (Blueprint $table) {
            if (! Schema::hasColumn('course_plans', 'program_id')) {
                $table->unsignedBigInteger('program_id')->nullable()->after('subject_id');
            }
            if (! Schema::hasColumn('course_plans', 'program_level_id')) {
                $table->unsignedBigInteger('program_level_id')->nullable()->after('program_id');
            }
            if (! Schema::hasColumn('course_plans', 'batch_id')) {
                $table->unsignedBigInteger('batch_id')->nullable()->after('program_level_id');
            }
            if (! Schema::hasColumn('course_plans', 'credit_hours')) {
                $table->decimal('credit_hours', 5, 2)->nullable()->after('total_weightage_marks');
            }
            if (! Schema::hasColumn('course_plans', 'course_outcomes')) {
                $table->json('course_outcomes')->nullable()->after('description'); // [{code, description}]
            }
        });

        // K-12 anchors are null for HE plans.
        Schema::table('course_plans', function (Blueprint $table) {
            $table->unsignedBigInteger('class_subject_id')->nullable()->change();
            $table->unsignedBigInteger('class_id')->nullable()->change();
        });

        // One plan per program-level (semester) + course + session.
        try {
            Schema::table('course_plans', function (Blueprint $table) {
                $table->unique(['tenant_id', 'program_level_id', 'subject_id', 'academic_session_id'], 'cp_he_unique');
            });
        } catch (\Throwable) {
            // index may already exist
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('course_plans')) {
            return;
        }

        try {
            Schema::table('course_plans', fn (Blueprint $t) => $t->dropUnique('cp_he_unique'));
        } catch (\Throwable) {
        }

        Schema::table('course_plans', function (Blueprint $table) {
            foreach (['course_outcomes', 'credit_hours', 'batch_id', 'program_level_id', 'program_id'] as $col) {
                if (Schema::hasColumn('course_plans', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
