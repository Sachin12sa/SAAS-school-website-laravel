<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Shikshara — Comprehensive tenant_id + academic_session_id backfill.
 *
 * ADDS tenant_id (nullable string, indexed) to every tenant-scoped table that
 * was missing it, so HasTenantScope can be applied safely.
 *
 * ADDS academic_session_id to fee_groups and exams so fee structures and exam
 * sets are properly versioned per academic year.
 *
 * All additions are guarded with Schema::hasColumn() — safe to run multiple times.
 */
return new class extends Migration
{
    private array $tenantOnlyTables = [
        'notice_boards',
        'exam_terms',
        'exam_halls',
        'exam_mark_distributions',
        'marks_grades',
        'marksheet_templates',
        'certificate_templates',
        'id_card_templates',
    ];

    public function up(): void
    {
        // ── 1. Add tenant_id to tables that are purely tenant-scoped ──────────
        foreach ($this->tenantOnlyTables as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }
            Schema::table($table, function (Blueprint $tbl) use ($table) {
                if (! Schema::hasColumn($table, 'tenant_id')) {
                    $tbl->string('tenant_id')->nullable()->index()->after('id');
                }
            });
        }

        // ── 2. fee_groups — add academic_session_id ───────────────────────────
        if (Schema::hasTable('fee_groups')) {
            Schema::table('fee_groups', function (Blueprint $table) {
                if (! Schema::hasColumn('fee_groups', 'academic_session_id')) {
                    $table->unsignedBigInteger('academic_session_id')
                          ->nullable()
                          ->index()
                          ->after('tenant_id');
                }
            });
        }

        // ── 3. exams — add academic_session_id (tenant_id added by earlier migration) ──
        if (Schema::hasTable('exams')) {
            Schema::table('exams', function (Blueprint $table) {
                if (! Schema::hasColumn('exams', 'academic_session_id')) {
                    $table->unsignedBigInteger('academic_session_id')
                          ->nullable()
                          ->index()
                          ->after('tenant_id');
                }
            });
        }
    }

    public function down(): void
    {
        foreach ($this->tenantOnlyTables as $table) {
            if (! Schema::hasTable($table)) continue;
            if (Schema::hasColumn($table, 'tenant_id')) {
                Schema::table($table, fn (Blueprint $t) => $t->dropColumn('tenant_id'));
            }
        }

        foreach (['fee_groups', 'exams'] as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'academic_session_id')) {
                Schema::table($table, fn (Blueprint $t) => $t->dropColumn('academic_session_id'));
            }
        }
    }
};
