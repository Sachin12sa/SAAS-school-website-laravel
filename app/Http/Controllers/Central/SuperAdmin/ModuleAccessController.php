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

        // Paid add-ons overview
        $addonCatalog  = AddonCatalog::active()->get();
        $allTenantAddons = TenantAddon::whereIn('tenant_id', $tenants->pluck('id'))
            ->active()
            ->get()
            ->groupBy('tenant_id');

        return view('central.superadmin.module-access.index', compact(
            'tenants', 'allOverrides', 'planFeatureCache',
            'modules', 'totalModules', 'search', 'filter',
            'addonCatalog', 'allTenantAddons'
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
}
