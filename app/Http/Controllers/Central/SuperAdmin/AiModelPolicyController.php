<?php

namespace App\Http\Controllers\Central\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\AiModelPolicy;
use App\Models\AiUsageLog;
use App\Services\AI\AiCreditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Super Admin — AI Model Policy Control Panel.
 *
 * Lets the Super Admin:
 *   - Enable/disable AI providers
 *   - Set credit weights (how expensive each provider is in virtual credits)
 *   - Set daily global caps per provider
 *   - Change quality tier mapping
 *   - View cross-tenant credit consumption stats
 *
 * Never exposes provider names to schools — schools see quality tiers only.
 */
class AiModelPolicyController extends Controller
{
    // ── Policy list page ──────────────────────────────────────────────────────

    public function index()
    {
        $policies = AiModelPolicy::orderBy('quality_tier')->orderBy('priority')->get();

        // Cross-tenant usage today (using allTenants scope escape hatch)
        $todayUsage = AiUsageLog::allTenants()
            ->whereDate('created_at', now()->toDateString())
            ->where('status', 'success')
            ->select('provider')
            ->selectRaw('COUNT(*) as calls, SUM(credits_used) as credits')
            ->groupBy('provider')
            ->get()
            ->keyBy('provider');

        // Monthly breakdown
        $monthUsage = AiUsageLog::allTenants()
            ->where('created_at', '>=', now()->startOfMonth())
            ->where('status', 'success')
            ->select('provider')
            ->selectRaw('COUNT(*) as calls, SUM(credits_used) as credits, SUM(estimated_cost) as cost_usd')
            ->groupBy('provider')
            ->get()
            ->keyBy('provider');

        // Plan budget reference
        $creditBudgets = AiCreditService::DAILY_BUDGETS;

        return view('central.superadmin.ai-usage.policies', compact(
            'policies', 'todayUsage', 'monthUsage', 'creditBudgets'
        ));
    }

    // ── Update a single policy ────────────────────────────────────────────────

    public function update(Request $request, AiModelPolicy $policy)
    {
        $validated = $request->validate([
            'credit_weight'      => ['required', 'integer', 'min:1', 'max:100'],
            'daily_global_limit' => ['nullable', 'integer', 'min:1', 'max:999999'],
            'quality_tier'       => ['required', 'string', 'in:standard,enhanced,premium'],
            'enabled'            => ['boolean'],
            'priority'           => ['required', 'integer', 'min:1', 'max:99'],
        ]);

        $validated['enabled'] = $request->boolean('enabled');

        $policy->update($validated);

        // Bust policy cache immediately
        Cache::forget('ai_model_policies_all');

        return back()->with('success', "Policy for {$policy->display_name} updated successfully.");
    }

    // ── Quick toggle enable/disable ───────────────────────────────────────────

    public function toggle(AiModelPolicy $policy)
    {
        $policy->update(['enabled' => ! $policy->enabled]);
        Cache::forget('ai_model_policies_all');

        $status = $policy->enabled ? 'enabled' : 'disabled';
        return back()->with('success', "{$policy->display_name} {$status}.");
    }

    // ── Update plan credit budgets (stored as JSON in system_settings) ────────

    public function updateBudgets(Request $request)
    {
        $validated = $request->validate([
            'budgets'          => ['required', 'array'],
            'budgets.silver'   => ['required', 'integer', 'min:0'],
            'budgets.gold'     => ['required', 'integer', 'min:0'],
            'budgets.premium'  => ['required', 'integer', 'min:0'],
            'budgets.pro'      => ['required', 'integer', 'min:0'],
        ]);

        // Store overrides in DB (could extend to a system_settings table;
        // for now write to cache with a very long TTL — restart-safe via DB).
        // We keep defaults in AiCreditService::DAILY_BUDGETS as code baseline.
        // TODO: create system_settings table and persist here instead of cache.
        Cache::forever('ai_credit_budgets_override', $validated['budgets']);

        return back()->with('success', 'Plan credit budgets updated.');
    }
}
