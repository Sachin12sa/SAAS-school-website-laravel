<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Exam-level mark scheme (Theory full/pass + Internal/Practical full/pass).
 *
 * These columns make the exam's "Mark Distribution" a real, structured setting
 * that drives the Marks Register / Grade Sheet for every subject in the exam.
 * NULL = "use system default" (Theory 75 / Internal 25), resolved in
 * ExamModel::markScheme().
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('exams')) {
            return;
        }

        Schema::table('exams', function (Blueprint $table) {
            if (! Schema::hasColumn('exams', 'theory_full_marks')) {
                $table->unsignedSmallInteger('theory_full_marks')->nullable()->after('mark_distribution');
            }
            if (! Schema::hasColumn('exams', 'theory_pass_marks')) {
                $table->decimal('theory_pass_marks', 6, 2)->nullable()->after('theory_full_marks');
            }
            if (! Schema::hasColumn('exams', 'practical_full_marks')) {
                $table->unsignedSmallInteger('practical_full_marks')->nullable()->after('theory_pass_marks');
            }
            if (! Schema::hasColumn('exams', 'practical_pass_marks')) {
                $table->decimal('practical_pass_marks', 6, 2)->nullable()->after('practical_full_marks');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('exams')) {
            return;
        }

        Schema::table('exams', function (Blueprint $table) {
            foreach (['practical_pass_marks', 'practical_full_marks', 'theory_pass_marks', 'theory_full_marks'] as $col) {
                if (Schema::hasColumn('exams', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
