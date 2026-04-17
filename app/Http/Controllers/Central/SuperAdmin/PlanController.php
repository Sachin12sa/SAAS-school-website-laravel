<?php

namespace App\Http\Controllers\Central\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PlanController extends Controller
{
    public const FEATURES = [
        'sms'                => 'School Management System',
        'alumni'             => 'Alumni',
        'attachments_book'   => 'Attachments Book',
        'attendance'         => 'Attendance',
        'bulk_sms_email'     => 'Bulk SMS & Email',
        'card_management'    => 'Card Management',
        'certificate'        => 'Certificate',
        'custom_domain'      => 'Custom Domain',
        'events'             => 'Events',
        'homework'           => 'Homework',
        'hostel'             => 'Hostel',
        'human_resource'     => 'Human Resource',
        'inventory'          => 'Inventory',
        'library'            => 'Library',
        'live_class'         => 'Live Class',
        'multi_class'        => 'Multi Class',
        'office_accounting'  => 'Office Accounting',
        'online_exam'        => 'Online Exam',
        'qr_attendance'      => 'QR Code Attendance',
        'reception'          => 'Reception',
        'fee_management'     => 'Student Accounting',
        'transport'          => 'Transport',
        'two_factor_auth'    => 'Two Factor Authenticator',
        'website'            => 'Website',
        'examination'        => 'Examinations & Results',
        'advanced_reports'   => 'Advanced Reports',
        'id_cards'           => 'ID Card Generation',
        'communication'      => 'Notice Board & Communication',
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
            'discount'        => ['nullable', 'numeric', 'min:0'],
            'currency'        => ['required', 'in:NPR,USD'],
            'interval'        => ['required', 'in:month,year'],
            'period_type'     => ['required', 'in:days,months,years,lifetime'],
            'period_value'    => ['nullable', 'integer', 'min:1'],
            'student_limit'   => ['nullable', 'integer', 'min:0'],
            'parents_limit'   => ['nullable', 'integer', 'min:0'],
            'staff_limit'     => ['nullable', 'integer', 'min:0'],
            'teacher_limit'   => ['nullable', 'integer', 'min:0'],
            'stripe_price_id' => ['nullable', 'string'],
            'is_recommended'  => ['nullable'],
            'is_free_trial'   => ['nullable'],
            'show_website'    => ['nullable'],
            'features'        => ['nullable', 'array'],
            'features.*'      => ['string', 'in:' . implode(',', array_keys(self::FEATURES))],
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
            'student_limit'   => $data['student_limit'] ?? 0,
            'parents_limit'   => $data['parents_limit'] ?? 0,
            'staff_limit'     => $data['staff_limit'] ?? 0,
            'teacher_limit'   => $data['teacher_limit'] ?? 0,
            'stripe_price_id' => $data['stripe_price_id'] ?? null,
            'is_recommended'  => $request->boolean('is_recommended'),
            'is_free_trial'   => $request->boolean('is_free_trial'),
            'show_website'    => $request->boolean('show_website'),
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
            'discount'        => ['nullable', 'numeric', 'min:0'],
            'period_type'     => ['required', 'in:days,months,years,lifetime'],
            'period_value'    => ['nullable', 'integer', 'min:1'],
            'student_limit'   => ['nullable', 'integer', 'min:0'],
            'parents_limit'   => ['nullable', 'integer', 'min:0'],
            'staff_limit'     => ['nullable', 'integer', 'min:0'],
            'teacher_limit'   => ['nullable', 'integer', 'min:0'],
            'stripe_price_id' => ['nullable', 'string'],
            'is_active'       => ['nullable'],
            'is_recommended'  => ['nullable'],
            'is_free_trial'   => ['nullable'],
            'show_website'    => ['nullable'],
            'features'        => ['nullable', 'array'],
            'features.*'      => ['string', 'in:' . implode(',', array_keys(self::FEATURES))],
        ]);

        $plan->update([
            'name'            => $data['name'],
            'price'           => $data['price'],
            'discount'        => $data['discount'] ?? 0,
            'period_type'     => $data['period_type'],
            'period_value'    => $data['period_type'] === 'lifetime' ? 0 : ($data['period_value'] ?? 1),
            'student_limit'   => $data['student_limit'] ?? 0,
            'parents_limit'   => $data['parents_limit'] ?? 0,
            'staff_limit'     => $data['staff_limit'] ?? 0,
            'teacher_limit'   => $data['teacher_limit'] ?? 0,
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
        if ($plan->tenants()->count() > 0) {
            return back()->with('error', 'Cannot delete a plan with active schools. Deactivate it instead.');
        }
        $plan->delete();
        return redirect()->route('superadmin.plans.index')->with('success', 'Plan deleted.');
    }
}