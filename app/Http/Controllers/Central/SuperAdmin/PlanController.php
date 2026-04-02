<?php

namespace App\Http\Controllers\Central\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PlanController extends Controller
{
    public function index()
    {
        $plans = Plan::withCount('tenants')->get();
        return view('central.superadmin.plans.index', compact('plans'));
    }

    public function store(Request $request)
    {
        Plan::create($request->validate([
            'name'             => ['required', 'string', 'max:100'],
            'price'            => ['required', 'numeric', 'min:0'],
            'currency'         => ['required', 'in:NPR,USD'],
            'interval'         => ['required', 'in:month,year'],
            'stripe_price_id'  => ['nullable', 'string'],
            'features'         => ['nullable', 'string'],
        ]) + [
            'slug'      => Str::slug($request->name),
            'is_active' => true,
            'features'  => $request->features
                ? array_filter(array_map('trim', explode("\n", $request->features)))
                : [],
        ]);

        return back()->with('success', 'Plan created.');
    }

    public function update(Request $request, Plan $plan)
    {
        $data = $request->validate([
            'name'            => ['required', 'string', 'max:100'],
            'price'           => ['required', 'numeric', 'min:0'],
            'stripe_price_id' => ['nullable', 'string'],
            'is_active'       => ['nullable'],
            'features'        => ['nullable', 'string'],
        ]);

        $data['is_active'] = $request->boolean('is_active');
        $data['features']  = $request->features
            ? array_filter(array_map('trim', explode("\n", $request->features)))
            : [];

        $plan->update($data);
        return back()->with('success', 'Plan updated.');
    }

    public function destroy(Plan $plan)
    {
        if ($plan->tenants()->count() > 0) {
            return back()->with('error', 'Cannot delete a plan with active schools. Deactivate it instead.');
        }
        $plan->delete();
        return back()->with('success', 'Plan deleted.');
    }
}