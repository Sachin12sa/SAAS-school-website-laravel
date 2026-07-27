<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Pre-stage the database-per-tenant capability WITHOUT enabling it.
     *
     * The platform runs single-database today (shared tables + tenant_id +
     * HasTenantScope on 226 models). If a customer ever contractually requires
     * a dedicated database, these two columns let a future custom tenancy
     * bootstrapper decide, per tenant, which DB connection to use — with NO
     * schema change to the central `tenants` table at that later, higher-load
     * moment. Every existing tenant stays 'shared'; behaviour is unchanged.
     *
     * See docs/architecture/tenancy-scaling.md for the full migration playbook.
     */
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            // 'shared'    = lives in the shared central DB (current default, all tenants)
            // 'dedicated' = has its own database (future enterprise tier)
            $table->string('db_mode', 20)->default('shared')->after('id')->index();

            // The dedicated database name when db_mode = 'dedicated'; null while shared.
            $table->string('tenant_database')->nullable()->after('db_mode');
        });
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropIndex(['db_mode']);
            $table->dropColumn(['db_mode', 'tenant_database']);
        });
    }
};
