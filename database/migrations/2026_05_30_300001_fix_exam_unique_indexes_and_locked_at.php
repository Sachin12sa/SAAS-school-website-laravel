<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Fix exam-related schema issues:
 * 1. marks_registers — add (tenant_id, student_id, exam_schedule_id) unique index
 * 2. exam_schedules  — add tenant_id to existing unique index
 * 3. locked_at       — ensure it is dateTime not timestamp
 */
return new class extends Migration
{
    public function up(): void
    {
        // ── 1. marks_registers: add tenant-scoped unique index ───────────────
        // (the old 2-column unique may or may not exist depending on deployment order)
        Schema::table('marks_registers', function (Blueprint $table) {
            // Only add if not already present
            $indexes = DB::select("SHOW INDEX FROM marks_registers WHERE Key_name = 'marks_reg_tenant_student_schedule_unique'");
            if (empty($indexes)) {
                $table->unique(['tenant_id', 'student_id', 'exam_schedule_id'], 'marks_reg_tenant_student_schedule_unique');
            }

            // Fix locked_at: must be dateTime not timestamp (project rule)
            if (Schema::hasColumn('marks_registers', 'locked_at')) {
                // Check if it's currently a timestamp type
                $cols = DB::select("SHOW COLUMNS FROM marks_registers WHERE Field = 'locked_at'");
                if (! empty($cols) && str_contains(strtolower($cols[0]->Type ?? ''), 'timestamp')) {
                    $table->dateTime('locked_at')->nullable()->change();
                }
            } else {
                $table->dateTime('locked_at')->nullable()->after('is_absent');
            }
        });

        // ── 2. exam_schedules: replace unique index to include tenant_id ─────
        Schema::table('exam_schedules', function (Blueprint $table) {
            // Drop old index (without tenant_id)
            $old = DB::select("SHOW INDEX FROM exam_schedules WHERE Key_name = 'exam_schedule_unique'");
            if (! empty($old)) {
                $table->dropUnique('exam_schedule_unique');
            }

            // Add tenant-scoped unique index
            $new = DB::select("SHOW INDEX FROM exam_schedules WHERE Key_name = 'exam_schedule_tenant_unique'");
            if (empty($new)) {
                $table->unique(
                    ['tenant_id', 'exam_id', 'class_id', 'section_id', 'subject_id'],
                    'exam_schedule_tenant_unique'
                );
            }
        });
    }

    public function down(): void
    {
        Schema::table('marks_registers', function (Blueprint $table) {
            try { $table->dropUnique('marks_reg_tenant_student_schedule_unique'); } catch (\Throwable) {}
        });

        Schema::table('exam_schedules', function (Blueprint $table) {
            try { $table->dropUnique('exam_schedule_tenant_unique'); } catch (\Throwable) {}
            $table->unique(['exam_id', 'class_id', 'section_id', 'subject_id'], 'exam_schedule_unique');
        });
    }
};
