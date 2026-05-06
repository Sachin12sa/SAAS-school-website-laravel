<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds tenant_id to exam-related tables so they can use HasTenantScope.
 *
 * Before this migration the `exams`, `exam_schedules`, and `marks_registers`
 * tables were shared globally across ALL tenants — a multi-tenant data leak.
 *
 * After running this migration, add HasTenantScope to:
 *   - App\Models\ExamScheduleModel
 *   - App\Models\MarksRegisterModel
 *
 * Data backfill: rows inserted before this migration will have tenant_id = NULL.
 * Run the backfill artisan command or manually update via SQL if needed:
 *   UPDATE exams e
 *   JOIN classes c ON c.id = (SELECT class_id FROM exam_schedules WHERE exam_id = e.id LIMIT 1)
 *   SET e.tenant_id = c.tenant_id
 *   WHERE e.tenant_id IS NULL;
 */
return new class extends Migration
{
    public function up(): void
    {
        // ── exams ─────────────────────────────────────────────────────────────
        if (Schema::hasTable('exams') && ! Schema::hasColumn('exams', 'tenant_id')) {
            Schema::table('exams', function (Blueprint $table) {
                $table->string('tenant_id')->nullable()->index()->after('id');
            });
        }

        // ── exam_schedules ────────────────────────────────────────────────────
        if (Schema::hasTable('exam_schedules') && ! Schema::hasColumn('exam_schedules', 'tenant_id')) {
            Schema::table('exam_schedules', function (Blueprint $table) {
                $table->string('tenant_id')->nullable()->index()->after('id');
                $table->index(['tenant_id', 'exam_id', 'class_id'], 'es_tenant_exam_class_idx');
            });
        }

        // ── marks_registers ───────────────────────────────────────────────────
        if (Schema::hasTable('marks_registers') && ! Schema::hasColumn('marks_registers', 'tenant_id')) {
            Schema::table('marks_registers', function (Blueprint $table) {
                $table->string('tenant_id')->nullable()->index()->after('id');
                $table->index(['tenant_id', 'exam_id', 'class_id'], 'mr_tenant_exam_class_idx');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('marks_registers') && Schema::hasColumn('marks_registers', 'tenant_id')) {
            Schema::table('marks_registers', function (Blueprint $table) {
                $table->dropIndex('mr_tenant_exam_class_idx');
                $table->dropColumn('tenant_id');
            });
        }

        if (Schema::hasTable('exam_schedules') && Schema::hasColumn('exam_schedules', 'tenant_id')) {
            Schema::table('exam_schedules', function (Blueprint $table) {
                $table->dropIndex('es_tenant_exam_class_idx');
                $table->dropColumn('tenant_id');
            });
        }

        if (Schema::hasTable('exams') && Schema::hasColumn('exams', 'tenant_id')) {
            Schema::table('exams', function (Blueprint $table) {
                $table->dropColumn('tenant_id');
            });
        }
    }
};
