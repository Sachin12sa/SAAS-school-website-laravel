<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * AI add-ons (ai_starter / ai_pro / ai_unlimited) are no longer sold as
 * purchasable catalog items.
 *
 * AI access is now granted by the Super Admin directly from the
 * Module Access panel (Tier: None / Starter / Pro / Unlimited) —
 * this writes TenantFeature records per school, no purchase needed.
 *
 * This migration marks the three AI add-on catalog rows as inactive
 * so they no longer appear in any purchasable UI.  Existing TenantAddon
 * records are left in place (historical data); hasFeature() still honours
 * the add-on path so nothing breaks for schools that previously purchased.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('addon_catalog')
            ->whereIn('slug', ['ai_starter', 'ai_pro', 'ai_unlimited'])
            ->update(['is_active' => false]);
    }

    public function down(): void
    {
        DB::table('addon_catalog')
            ->whereIn('slug', ['ai_starter', 'ai_pro', 'ai_unlimited'])
            ->update(['is_active' => true]);
    }
};
