<?php

use App\Models\AddonCatalog;
use App\Models\Plan;
use App\Models\Tenant;
use App\Models\TenantAddon;
use Illuminate\Database\Migrations\Migration;

/**
 * Move the "website" feature from base plans to a paid add-on.
 *
 *  - Adds the "website" add-on (features: website + custom_domain).
 *  - Removes "website" from every plan's feature list.
 *  - Grants the add-on to every school that currently has a website (via its
 *    plan) so nobody loses access — their entitlement just moves to the add-on.
 *
 * hasFeature('website') resolves through TenantAddon, so all existing
 * website / custom-domain gates keep working.
 */
return new class extends Migration
{
    private const ADDON = [
        'slug'             => 'website',
        'name'             => 'School Website / CMS',
        'description'      => 'Public school website with page builder, news, events, gallery, and a custom-domain option.',
        'features'         => ['website', 'custom_domain'],
        'price'            => 1000,
        'currency'         => 'NPR',
        'billing_interval' => 'month',
        'badge'            => null,
        'sort_order'       => 1,
        'is_active'        => true,
    ];

    public function up(): void
    {
        AddonCatalog::updateOrCreate(['slug' => 'website'], self::ADDON);

        // Which plans currently grant website?
        $planHasWebsite = [];
        foreach (Plan::all() as $plan) {
            $planHasWebsite[$plan->slug] = in_array('website', $plan->features ?? [], true);
        }

        // Schools entitled to website via their plan — they keep it via the add-on.
        $tenantsToGrant = Tenant::all()
            ->filter(fn ($t) => $planHasWebsite[$t->plan] ?? false)
            ->pluck('id');

        // Remove website from every plan.
        foreach (Plan::all() as $plan) {
            $features = $plan->features ?? [];
            if (in_array('website', $features, true)) {
                $plan->features = array_values(array_diff($features, ['website']));
                $plan->saveQuietly();
            }
        }

        // Grant the add-on to those schools.
        foreach ($tenantsToGrant as $tenantId) {
            TenantAddon::firstOrCreate(
                ['tenant_id' => $tenantId, 'addon_slug' => 'website'],
                [
                    'status'     => 'active',
                    'currency'   => 'NPR',
                    'price_paid' => 0,
                    'starts_at'  => now(),
                    'note'       => 'Migrated — website was previously a plan feature',
                ]
            );
        }
    }

    public function down(): void
    {
        // Put website back on the plans of the schools we migrated.
        $migrated = TenantAddon::where('addon_slug', 'website')
            ->where('note', 'like', 'Migrated%')
            ->get();

        $planSlugs = $migrated
            ->map(fn ($ta) => Tenant::find($ta->tenant_id)?->plan)
            ->filter()
            ->unique();

        foreach ($planSlugs as $slug) {
            $plan = Plan::where('slug', $slug)->first();
            if ($plan) {
                $features = $plan->features ?? [];
                if (! in_array('website', $features, true)) {
                    $features[] = 'website';
                    $plan->features = array_values($features);
                    $plan->saveQuietly();
                }
            }
        }

        TenantAddon::where('addon_slug', 'website')->where('note', 'like', 'Migrated%')->delete();
        AddonCatalog::where('slug', 'website')->delete();
    }
};
