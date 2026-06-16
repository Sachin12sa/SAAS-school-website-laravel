<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Repair migration: `exam_category` is used by ExamModel and ExaminationController
 * (combined/terminal/semester… exams) but no migration ever created the column —
 * 2026_05_17_270000_upgrade_exams_advanced_module wrongly assumed an earlier
 * migration had added it. This adds it if missing.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('exams') && ! Schema::hasColumn('exams', 'exam_category')) {
            Schema::table('exams', function (Blueprint $table) {
                $table->string('exam_category', 40)
                    ->nullable()
                    ->default('terminal')
                    ->after('exam_type');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('exams') && Schema::hasColumn('exams', 'exam_category')) {
            Schema::table('exams', function (Blueprint $table) {
                $table->dropColumn('exam_category');
            });
        }
    }
};
