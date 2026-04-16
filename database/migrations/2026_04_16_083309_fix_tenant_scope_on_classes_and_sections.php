<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fixes two issues:
 *  1. classes.tenant_id was incorrectly marked UNIQUE — only one class per tenant allowed.
 *     It should just be a plain indexed column.
 *  2. class_sections.tenant_id was missing entirely — needed for HasTenantScope.
 */
return new class extends Migration
{
    public function up(): void
    {
        // ── Fix classes table ──────────────────────────────────────────────────
        Schema::table('classes', function (Blueprint $table) {
            // Drop the wrong unique constraint and re-add as a plain index
            $table->dropUnique(['tenant_id']);
            $table->index('tenant_id');
        });

        // ── Fix class_sections table ───────────────────────────────────────────
        if (! Schema::hasColumn('class_sections', 'tenant_id')) {
            Schema::table('class_sections', function (Blueprint $table) {
                $table->string('tenant_id')->nullable()->index()->after('id');
            });
        }
    }

    public function down(): void
    {
        Schema::table('classes', function (Blueprint $table) {
            $table->dropIndex(['tenant_id']);
            $table->unique('tenant_id');
        });

        Schema::table('class_sections', function (Blueprint $table) {
            $table->dropColumn('tenant_id');
        });
    }
};
