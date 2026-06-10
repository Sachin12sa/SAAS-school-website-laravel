<?php

namespace App\Http\Controllers\Central\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\AddonCatalog;
use App\Models\Plan;
use App\Support\PlanFeatureCatalog;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PlanController extends Controller
{
    /**
     * All available features grouped by category.
     * Key   = what gets stored in plans.features JSON
     * Value = [label, description, icon (heroicon path)]
     */
    public const FEATURE_GROUPS = PlanFeatureCatalog::GROUPS;

    /** Flat key=>label map for validation. */
    public static function featuresFlat(): array
    {
        return PlanFeatureCatalog::flat();
    }

    // ── CRUD ──────────────────────────────────────────────────────────────────

    public function index()
    {
        $plans  = Plan::withCount('tenants')->orderBy('price')->get();
        $groups = self::FEATURE_GROUPS;
        $flat   = self::featuresFlat();
        $addons = AddonCatalog::active()->orderBy('sort_order')->get();
        return view('central.superadmin.plans.index', compact('plans', 'groups', 'flat', 'addons'));
    }

    public function create()
    {
        $groups = self::FEATURE_GROUPS;
        return view('central.superadmin.plans.create', compact('groups'));
    }

    public function store(Request $request)
    {
        $allowedKeys = array_keys(self::featuresFlat());

        $data = $request->validate([
            'name'            => ['required', 'string', 'max:100'],
            'price'           => ['required', 'numeric', 'min:0'],
            'discount'        => ['nullable', 'numeric', 'min:0'],
            'currency'        => ['required', 'in:NPR,USD'],
            'interval'        => ['required', 'in:month,year'],
            'period_type'     => ['required', 'in:days,months,years,lifetime'],
            'period_value'    => ['nullable', 'integer', 'min:1'],
            // Per-role Shikshara AI daily limits (0 = disabled for that role)
            'student_limit'   => ['nullable', 'integer', 'min:0'],
            'parents_limit'   => ['nullable', 'integer', 'min:0'],
            'staff_limit'     => ['nullable', 'integer', 'min:0'],
            'teacher_limit'   => ['nullable', 'integer', 'min:0'],
            'admin_limit'     => ['nullable', 'integer', 'min:0'],
            // Max Groq response tokens — bigger plans allow longer reports (200–2000)
            'ai_max_tokens'   => ['nullable', 'integer', 'min:200', 'max:2000'],
            'stripe_price_id' => ['nullable', 'string'],
            'is_recommended'  => ['nullable'],
            'is_free_trial'   => ['nullable'],
            'show_website'    => ['nullable'],
            'features'        => ['nullable', 'array'],
            'features.*'      => ['string', 'in:' . implode(',', $allowedKeys)],
        ]);

        Plan::create([
            'name'            => $data['name'],
            'slug'            => Str::slug($data['name']),
            'price'           => $data['price'],
            'discount'        => $data['discount'] ?? 0,
            'currency'        => $data['currency'],
            'interval'        => $data['interval'],
            'period_type'     => $data['period_type'],
            'period_value'    => $data['period_type'] === 'lifetime' ? 0 : ($data['period_value'] ?? 1),
            // Per-role Shikshara AI limits
            'student_limit'   => $data['student_limit'] ?? 5,
            'parents_limit'   => $data['parents_limit'] ?? 5,
            'staff_limit'     => $data['staff_limit'] ?? 5,
            'teacher_limit'   => $data['teacher_limit'] ?? 10,
            'admin_limit'     => $data['admin_limit'] ?? 20,
            'ai_max_tokens'   => $data['ai_max_tokens'] ?? 500,
            'stripe_price_id' => $data['stripe_price_id'] ?? null,
            'is_recommended'  => $request->boolean('is_recommended'),
            'is_free_trial'   => $request->boolean('is_free_trial'),
            'show_website'    => $request->boolean('show_website'),
            'features'        => $data['features'] ?? [],
            'is_active'       => true,
        ]);

        return redirect()->route('superadmin.plans.index')->with('success', 'Plan created successfully.');
    }

    public function edit(Plan $plan)
    {
        $groups = self::FEATURE_GROUPS;
        $plan->loadCount('tenants');
        return view('central.superadmin.plans.edit', compact('plan', 'groups'));
    }

    public function update(Request $request, Plan $plan)
    {
        $allowedKeys = array_keys(self::featuresFlat());

        $data = $request->validate([
            'name'            => ['required', 'string', 'max:100'],
            'price'           => ['required', 'numeric', 'min:0'],
            'discount'        => ['nullable', 'numeric', 'min:0'],
            'period_type'     => ['required', 'in:days,months,years,lifetime'],
            'period_value'    => ['nullable', 'integer', 'min:1'],
            // Per-role Shikshara AI daily limits (0 = disabled for that role)
            'student_limit'   => ['nullable', 'integer', 'min:0'],
            'parents_limit'   => ['nullable', 'integer', 'min:0'],
            'staff_limit'     => ['nullable', 'integer', 'min:0'],
            'teacher_limit'   => ['nullable', 'integer', 'min:0'],
            'admin_limit'     => ['nullable', 'integer', 'min:0'],
            // Max Groq response tokens — bigger plans allow longer reports (200–2000)
            'ai_max_tokens'   => ['nullable', 'integer', 'min:200', 'max:2000'],
            'stripe_price_id' => ['nullable', 'string'],
            'is_active'       => ['nullable'],
            'is_recommended'  => ['nullable'],
            'is_free_trial'   => ['nullable'],
            'show_website'    => ['nullable'],
            'features'        => ['nullable', 'array'],
            'features.*'      => ['string', 'in:' . implode(',', $allowedKeys)],
        ]);

        $plan->update([
            'name'            => $data['name'],
            'price'           => $data['price'],
            'discount'        => $data['discount'] ?? 0,
            'period_type'     => $data['period_type'],
            'period_value'    => $data['period_type'] === 'lifetime' ? 0 : ($data['period_value'] ?? 1),
            // Per-role Shikshara AI limits
            'student_limit'   => $data['student_limit'] ?? 0,
            'parents_limit'   => $data['parents_limit'] ?? 0,
            'staff_limit'     => $data['staff_limit'] ?? 0,
            'teacher_limit'   => $data['teacher_limit'] ?? 0,
            'admin_limit'     => $data['admin_limit'] ?? 0,
            'ai_max_tokens'   => $data['ai_max_tokens'] ?? 500,
            'stripe_price_id' => $data['stripe_price_id'] ?? null,
            'is_active'       => $request->boolean('is_active'),
            'is_recommended'  => $request->boolean('is_recommended'),
            'is_free_trial'   => $request->boolean('is_free_trial'),
            'show_website'    => $request->boolean('show_website'),
            'features'        => $data['features'] ?? [],
        ]);

        return redirect()->route('superadmin.plans.index')->with('success', 'Plan updated.');
    }

    public function destroy(Plan $plan)
    {
        $plan->loadCount('tenants');

        // Never delete a plan that schools are still subscribed to — doing so
        // would blank tenant.plan and silently strip every plan-gated feature
        // (CheckFeature middleware would deny access to everything).
        if ($plan->tenants_count > 0) {
            return redirect()
                ->route('superadmin.plans.index')
                ->with('error', "Cannot delete \"{$plan->name}\" — {$plan->tenants_count} school(s) are still subscribed to it. Reassign those schools to a different plan first (Schools → edit school → Plan), then delete this plan.");
        }

        $plan->delete();

        return redirect()
            ->route('superadmin.plans.index')
            ->with('success', 'Plan deleted.');
    }

    /** AJAX — toggle active status. */
    public function toggleActive(Plan $plan)
    {
        $plan->update(['is_active' => ! $plan->is_active]);
        return response()->json(['is_active' => $plan->is_active]);
    }
}
