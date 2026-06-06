<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Add tenant_id to homework_submits.
 *
 * Without this column the table was not directly tenant-scoped —
 * safety relied on validating through HomeworkModel first.
 * This migration adds proper first-class tenant scoping so
 * HasTenantScope can be applied to HomeworkSubmitModel.
 *
 * Backfills existing rows from the related homeworks.tenant_id.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('homework_submits', 'tenant_id')) {
            return; // already ran
        }

        Schema::table('homework_submits', function (Blueprint $table) {
            $table->string('tenant_id')->nullable()->index()->after('id');
        });

        if (! Schema::hasTable('homeworks')) {
            return;
        }

        if (DB::getDriverName() === 'mysql') {
            DB::statement('
                UPDATE homework_submits
                INNER JOIN homeworks ON homeworks.id = homework_submits.homework_id
                SET homework_submits.tenant_id = homeworks.tenant_id
                WHERE homework_submits.tenant_id IS NULL
            ');

            return;
        }

        DB::table('homework_submits')
            ->whereNull('tenant_id')
            ->update([
                'tenant_id' => DB::raw('(SELECT homeworks.tenant_id FROM homeworks WHERE homeworks.id = homework_submits.homework_id)'),
            ]);
    }

    public function down(): void
    {
        if (Schema::hasColumn('homework_submits', 'tenant_id')) {
            Schema::table('homework_submits', function (Blueprint $table) {
                $table->dropColumn('tenant_id');
            });
        }
    }
};
