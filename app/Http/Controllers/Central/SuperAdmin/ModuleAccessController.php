<?php

namespace App\Http\Controllers\Central\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Central\SuperAdmin\TenantController;
use App\Models\AddonCatalog;
use App\Models\Plan;
use App\Models\Tenant;
use App\Models\TenantAddon;
use App\Models\TenantFeature;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ModuleAccessController extends Controller
{
    /**
     * AI feature tiers — features granted at each level.
     * Each tier is cumulative (Unlimited = all AI features).
     */
    public const AI_TIERS = [
        'none'      => [],
        'starter'   => [
            'ai_notices', 'ai_sms', 'ai_homework',
            'ai_report_remarks', 'ai_website_content', 'ai_leave_application',
        ],
        'pro'       => [
            'ai_notices', 'ai_sms', 'ai_homework',
            'ai_report_remarks', 'ai_website_content', 'ai_leave_application',
            'ai_attendance_insight', 'ai_fee_insight', 'ai_exam_insight',
        ],
        'unlimited' => [
            'ai_notices', 'ai_sms', 'ai_homework',
            'ai_report_remarks', 'ai_website_content', 'ai_leave_application',
            'ai_attendance_insight', 'ai_fee_insight', 'ai_exam_insight',
            'ai_copilot', 'ai_risk_analysis', 'ai_knowledge_base',
        ],
    ];

    /** All AI feature slugs (flat union of all tiers). */
    private function allAiFeatures(): array
    {
        return self::AI_TIERS['unlimited'];
    }

    /**
     * Determine the current AI tier for a school based on plan features
     * + TenantFeature overrides.
     */
    private function effectiveAiTier(array $planFeatures, array $overrideFeatures): string
    {
        $allGranted = array_unique(array_merge($planFeatures, $overrideFeatures));

        foreach (['unlimited', 'pro', 'starter'] as $tier) {
            $tierFeatures = self::AI_TIERS[$tier];
            if (count(array_diff($tierFeatures, $allGranted)) === 0) {
                return $tier;
            }
        }
        return 'none';
    }

    /**
     * Determine whether the AI tier comes from the plan itself
     * (so SA cannot downgrade below it).
     */
    private function planAiTier(array $planFeatures): string
    {
        foreach (['unlimited', 'pro', 'starter'] as $tier) {
            $tierFeatures = self::AI_TIERS[$tier];
            if (count(array_diff($tierFeatures, $planFeatures)) === 0) {
                return $tier;
            }
        }
        return 'none';
    }

    /** The modules that can be overridden per-school. */
    private function toggleable(): array
    {
        return TenantController::TOGGLEABLE_FEATURES;
    }

    /**
     * GET /superadmin/module-access
     * Displays all schools × all toggleable modules in a grid.
     */
    public function index(Request $request)
    {
        $search   = $request->query('search');
        $filter   = $request->query('filter'); // 'active' | 'suspended' | ''

        $tenants = Tenant::query()
            ->when($search, fn ($q) => $q->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            }))
            ->when($filter, fn ($q) => $q->where('status', $filter))
            ->orderBy('name')
            ->get();

        // Eager-load active overrides for all tenants in one query
        $allOverrides = TenantFeature::whereIn('tenant_id', $tenants->pluck('id'))
            ->active()
            ->get()
            ->groupBy('tenant_id');

        // Map plan slugs → features array (cached per plan slug)
        $planFeatureCache = [];
        foreach ($tenants as $tenant) {
            if (! isset($planFeatureCache[$tenant->plan])) {
                $plan = Plan::where('slug', $tenant->plan)->first();
                $planFeatureCache[$tenant->plan] = $plan?->features ?? [];
            }
        }

        $modules      = $this->toggleable();
        $totalModules = count($modules);

        // Compute AI tier per tenant (plan tier + override tier)
        $aiTierMap = [];
        foreach ($tenants as $tenant) {
            $planFeats     = $planFeatureCache[$tenant->plan] ?? [];
            $overrideFeats = $allOverrides->get($tenant->id, collect())->pluck('feature')->toArray();
            $aiTierMap[$tenant->id] = [
                'effective' => $this->effectiveAiTier($planFeats, $overrideFeats),
                'plan'      => $this->planAiTier($planFeats),
            ];
        }

        $aiTierLabels = ['none' => 'None', 'starter' => 'Starter', 'pro' => 'Pro', 'unlimited' => 'Unlimited'];

        // Paid add-ons overview (active only — AI add-ons are now deactivated)
        $addonCatalog  = AddonCatalog::active()->get();
        $allTenantAddons = TenantAddon::whereIn('tenant_id', $tenants->pluck('id'))
            ->active()
            ->get()
            ->groupBy('tenant_id');

        return view('central.superadmin.module-access.index', compact(
            'tenants', 'allOverrides', 'planFeatureCache',
            'modules', 'totalModules', 'search', 'filter',
            'addonCatalog', 'allTenantAddons',
            'aiTierMap', 'aiTierLabels'
        ));
    }

    /**
     * POST /superadmin/module-access/toggle
     * AJAX: toggle a single feature override for a school.
     * Body: { tenant_id, feature }
     * Returns: { enabled: bool, source: 'plan'|'override'|'none' }
     */
    public function toggle(Request $request)
    {
        $data = $request->validate([
            'tenant_id' => ['required', 'string', 'exists:tenants,id'],
            'feature'   => ['required', 'string', 'in:' . implode(',', array_keys($this->toggleable()))],
        ]);

        $tenant  = Tenant::findOrFail($data['tenant_id']);
        $feature = $data['feature'];

        // Check if the feature is already in the plan (cannot be overridden here)
        $plan        = Plan::where('slug', $tenant->plan)->first();
        $planFeatures = $plan?->features ?? [];

        if (in_array($feature, $planFeatures, true)) {
            return response()->json([
                'enabled' => true,
                'source'  => 'plan',
                'message' => 'This feature is included in the school\'s plan. Change the plan to remove it.',
            ], 422);
        }

        // Toggle the override
        $existing = TenantFeature::where('tenant_id', $tenant->id)
            ->where('feature', $feature)
            ->first();

        if ($existing) {
            // Currently granted → revoke
            $existing->delete();
            return response()->json([
                'enabled' => false,
                'source'  => 'none',
                'message' => 'Module access revoked.',
            ]);
        } else {
            // Not granted → grant
            TenantFeature::create([
                'tenant_id'  => $tenant->id,
                'feature'    => $feature,
                'granted_by' => Auth::id(),
                'expires_at' => null,
                'note'       => 'Enabled via Module Access panel',
            ]);
            return response()->json([
                'enabled' => true,
                'source'  => 'override',
                'message' => 'Module access granted.',
            ]);
        }
    }

    /**
     * POST /superadmin/module-access/bulk
     * Grant or revoke a module for ALL schools at once.
     * Body: { feature, action: 'grant'|'revoke' }
     */
    public function bulk(Request $request)
    {
        $data = $request->validate([
            'feature' => ['required', 'string', 'in:' . implode(',', array_keys($this->toggleable()))],
            'action'  => ['required', 'in:grant,revoke'],
        ]);

        $feature = $data['feature'];

        if ($data['action'] === 'grant') {
            $tenants = Tenant::all();
            $plan_feature_cache = [];
            $count = 0;

            foreach ($tenants as $tenant) {
                if (! isset($plan_feature_cache[$tenant->plan])) {
                    $plan = Plan::where('slug', $tenant->plan)->first();
                    $plan_feature_cache[$tenant->plan] = $plan?->features ?? [];
                }
                // Skip if already in plan
                if (in_array($feature, $plan_feature_cache[$tenant->plan], true)) continue;

                TenantFeature::updateOrCreate(
                    ['tenant_id' => $tenant->id, 'feature' => $feature],
                    ['granted_by' => Auth::id(), 'expires_at' => null, 'note' => 'Bulk grant via Module Access panel']
                );
                $count++;
            }

            return response()->json(['message' => "Granted {$feature} to {$count} school(s)."]);
        } else {
            // Revoke override only (never removes plan-included features)
            $count = TenantFeature::where('feature', $feature)->delete();
            return response()->json(['message' => "Revoked {$feature} override from {$count} school(s)."]);
        }
    }

    /**
     * POST /superadmin/module-access/set-ai-tier
     * AJAX: grant an AI tier to a school via TenantFeature overrides.
     * Body: { tenant_id, tier: 'none'|'starter'|'pro'|'unlimited' }
     *
     * - Features already in the plan are skipped (can't override down).
     * - Existing AI overrides are wiped first, then the new tier's features
     *   are re-granted (minus whatever the plan already covers).
     */
    public function setAiTier(Request $request)
    {
        $data = $request->validate([
            'tenant_id' => ['required', 'string', 'exists:tenants,id'],
            'tier'      => ['required', 'string', 'in:none,starter,pro,unlimited'],
        ]);

        $tenant  = Tenant::findOrFail($data['tenant_id']);
        $tier    = $data['tier'];

        $plan         = Plan::where('slug', $tenant->plan)->first();
        $planFeatures = $plan?->features ?? [];
        $planTier     = $this->planAiTier($planFeatures);

        // Prevent downgrading below the plan's included AI tier
        $tierOrder = ['none' => 0, 'starter' => 1, 'pro' => 2, 'unlimited' => 3];
        if ($tierOrder[$tier] < $tierOrder[$planTier]) {
            return response()->json([
                'tier'    => $planTier,
                'message' => "Cannot set below the plan's AI tier ({$planTier}). The plan already includes that level.",
            ], 422);
        }

        // Remove existing AI feature overrides for this tenant
        TenantFeature::where('tenant_id', $tenant->id)
            ->whereIn('feature', $this->allAiFeatures())
            ->delete();

        // Grant the new tier's features (skip those already in the plan)
        $toGrant = array_diff(self::AI_TIERS[$tier], $planFeatures);

        foreach ($toGrant as $feature) {
            TenantFeature::create([
                'tenant_id'  => $tenant->id,
                'feature'    => $feature,
                'granted_by' => Auth::id(),
                'expires_at' => null,
                'note'       => "AI tier set to {$tier} via Module Access panel",
            ]);
        }

        $label = ['none' => 'None', 'starter' => 'Starter', 'pro' => 'Pro', 'unlimited' => 'Unlimited'][$tier];

        return response()->json([
            'tier'    => $tier,
            'message' => "AI tier set to {$label} for {$tenant->name}.",
        ]);
    }
}
