<?php

use App\Models\AddonCatalog;
use App\Models\Plan;
use App\Models\TenantFeature;
use Illuminate\Database\Migrations\Migration;

/**
 * Consolidate the six individual AI generator feature keys into one bundle
 * key, "ai_generators", across plans, add-on catalogs and per-tenant overrides.
 *
 * Tenant::hasFeature() expands "ai_generators" back to the six members, so all
 * existing route gates (feature:ai_notices, etc.) keep working unchanged.
 */
return new class extends Migration
{
    private const GENERATORS = [
        'ai_notices', 'ai_sms', 'ai_homework',
        'ai_report_remarks', 'ai_website_content', 'ai_leave_application',
    ];

    public function up(): void
    {
        foreach (Plan::all() as $plan) {
            $plan->features = $this->collapse($plan->features ?? []);
            $plan->saveQuietly();
        }

        if (class_exists(AddonCatalog::class)) {
            foreach (AddonCatalog::all() as $addon) {
                $addon->features = $this->collapse($addon->features ?? []);
                $addon->saveQuietly();
            }
        }

        // Collapse any generator-key overrides into a single "ai_generators" row per tenant.
        $rows = TenantFeature::whereIn('feature', self::GENERATORS)->get();
        foreach ($rows->groupBy('tenant_id') as $tenantId => $group) {
            $first = $group->first();
            TenantFeature::where('tenant_id', $tenantId)
                ->whereIn('feature', self::GENERATORS)
                ->delete();
            TenantFeature::firstOrCreate(
                ['tenant_id' => $tenantId, 'feature' => 'ai_generators'],
                [
                    'granted_by' => $first->granted_by,
                    'expires_at' => $first->expires_at,
                    'note'       => $first->note ?: 'Consolidated AI generator features',
                ]
            );
        }
    }

    public function down(): void
    {
        foreach (Plan::all() as $plan) {
            $plan->features = $this->expand($plan->features ?? []);
            $plan->saveQuietly();
        }

        if (class_exists(AddonCatalog::class)) {
            foreach (AddonCatalog::all() as $addon) {
                $addon->features = $this->expand($addon->features ?? []);
                $addon->saveQuietly();
            }
        }

        foreach (TenantFeature::where('feature', 'ai_generators')->get() as $row) {
            foreach (self::GENERATORS as $gen) {
                TenantFeature::firstOrCreate(
                    ['tenant_id' => $row->tenant_id, 'feature' => $gen],
                    ['granted_by' => $row->granted_by, 'expires_at' => $row->expires_at, 'note' => $row->note]
                );
            }
            $row->delete();
        }
    }

    private function collapse(array $features): array
    {
        if (! array_intersect(self::GENERATORS, $features)) {
            return array_values($features);
        }
        $features   = array_values(array_diff($features, self::GENERATORS));
        $features[] = 'ai_generators';

        return array_values(array_unique($features));
    }

    private function expand(array $features): array
    {
        if (! in_array('ai_generators', $features, true)) {
            return array_values($features);
        }
        $features = array_values(array_diff($features, ['ai_generators']));

        return array_values(array_unique(array_merge($features, self::GENERATORS)));
    }
};
