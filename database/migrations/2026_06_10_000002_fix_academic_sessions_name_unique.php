<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * academic_sessions.name was globally unique — two different schools could
 * not both create a session named "2081/82". Replace with a tenant-scoped
 * unique. Fresh installs already get the scoped unique from the (corrected)
 * 2026_04_15_052328 migration, so both operations are guarded.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('academic_sessions')) {
            return;
        }

        Schema::table('academic_sessions', function (Blueprint $table) {
            if (Schema::hasIndex('academic_sessions', 'academic_sessions_name_unique')) {
                $table->dropUnique('academic_sessions_name_unique');
            }

            if (! Schema::hasIndex('academic_sessions', 'academic_sessions_tenant_name_unique')) {
                $table->unique(['tenant_id', 'name'], 'academic_sessions_tenant_name_unique');
            }
        });
    }

    public function down(): void
    {
        // One-way fix — the global unique was a multi-tenant bug.
    }
};
