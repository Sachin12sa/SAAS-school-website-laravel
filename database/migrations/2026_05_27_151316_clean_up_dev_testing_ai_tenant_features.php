<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Remove stale "Dev testing" AI feature overrides that were manually seeded
     * across all tenants. These caused free-plan schools to incorrectly see
     * AI sidebar items and access AI generators.
     *
     * Tenants on Pro / Max plans already have ai_* features in their plan's
     * features JSON column — so path-1 of hasFeature() still grants them access.
     * Free / Lite plan tenants will correctly have no AI access after this cleanup.
     */
    public function up(): void
    {
        // Delete all ai_* TenantFeature records that carry the "Dev testing" note.
        DB::table('tenant_features')
            ->where('note', 'Dev testing')
            ->where('feature', 'like', 'ai_%')
            ->delete();
    }

    public function down(): void
    {
        // No meaningful rollback — these were test/seed records only.
    }
};
