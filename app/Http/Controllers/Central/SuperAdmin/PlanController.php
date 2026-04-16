<?php

namespace App\Http\Controllers\Central\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PlanController extends Controller
{
    /**
     * All features that can be toggled per plan.
     * Add new features here as you build them.
     */
    public const FEATURES = [
        'sms'              => 'School Management System (SMS)',
        'attendance'       => 'Attendance Tracking',
        'fee_management'   => 'Fee Management',
        'library'          => 'Library Management',
        'homework'         => 'Homework & Assignments',
        'examination'      => 'Examinations & Results',
        'communication'    => 'Notice Board & Communication',
        'id_cards'         => 'ID Card Generation',
        'advanced_reports' => 'Advanced Reports & Analytics',
    ];

    public function index()
    {
        $plans    = Plan::withCount('tenants')->get();
        $features = self::FEATURES;
        return view('central.superadmin.plans.index', compact('plans', 'features'));
    }

    public function create()
    {
        $features = self::FEATURES;
        return view('central.superadmin.plans.create', compact('features'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'            => ['required', 'string', 'max:100'],
            'price'           => ['required', 'numeric', 'min:0'],
            'currency'        => ['required', 'in:NPR,USD'],
            'interval'        => ['required', 'in:month,year'],
            'stripe_price_id' => ['nullable', 'string'],
            'features'        => ['nullable', 'array'],
            'features.*'      => ['string', 'in:' . implode(',', array_keys(self::FEATURES))],
        ]);

        Plan::create([
            'name'            => $data['name'],
            'slug'            => Str::slug($data['name']),
            'price'           => $data['price'],
            'currency'        => $data['currency'],
            'interval'        => $data['interval'],
            'stripe_price_id' => $data['stripe_price_id'] ?? null,
            'features'        => $data['features'] ?? [],
            'is_active'       => true,
        ]);

        return redirect()->route('superadmin.plans.index')->with('success', 'Plan created.');
    }

    public function edit(Plan $plan)
    {
        $features = self::FEATURES;
        return view('central.superadmin.plans.edit', compact('plan', 'features'));
    }

    public function update(Request $request, Plan $plan)
    {
        $data = $request->validate([
            'name'            => ['required', 'string', 'max:100'],
            'price'           => ['required', 'numeric', 'min:0'],
            'stripe_price_id' => ['nullable', 'string'],
            'is_active'       => ['nullable'],
            'features'        => ['nullable', 'array'],
            'features.*'      => ['string', 'in:' . implode(',', array_keys(self::FEATURES))],
        ]);

        $plan->update([
            'name'            => $data['name'],
            'price'           => $data['price'],
            'stripe_price_id' => $data['stripe_price_id'] ?? null,
            'is_active'       => $request->boolean('is_active'),
            'features'        => $data['features'] ?? [],
        ]);

        return redirect()->route('superadmin.plans.index')->with('success', 'Plan updated.');
    }

    public function destroy(Plan $plan)
    {
        if ($plan->tenants()->count() > 0) {
            return back()->with('error', 'Cannot delete a plan that has active schools. Deactivate it instead.');
        }
        $plan->delete();
        return redirect()->route('superadmin.plans.index')->with('success', 'Plan deleted.');
    }
}
