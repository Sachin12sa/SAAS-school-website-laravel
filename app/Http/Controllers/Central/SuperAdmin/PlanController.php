<?php

namespace App\Http\Controllers\Central\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PlanController extends Controller
{
    /**
     * All available features grouped by category.
     * Key   = what gets stored in plans.features JSON
     * Value = [label, description, icon (heroicon path)]
     */
    public const FEATURE_GROUPS = [
        'Core Modules' => [
            'sms'            => ['School Management System', 'Full SMS portal for admins, teachers, students & parents', 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6'],
            'website'        => ['School Website / CMS', 'Public-facing school website with pages, news, gallery', 'M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9'],
            'attendance'     => ['Attendance', 'Daily student and staff attendance tracking', 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2'],
            'fee_management' => ['Fee Management', 'Student fee collection, receipts, ledger & reports', 'M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z'],
            'examination'    => ['Examinations & Results', 'Exam scheduling, marks entry & result publishing', 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z'],
            'communication'  => ['Notice Board & Communication', 'Notices, announcements & bulk messaging', 'M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9'],
        ],
        'Academic' => [
            'homework'       => ['Homework', 'Assign, track and grade homework online', 'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253'],
            'online_exam'    => ['Online Exam', 'MCQ/subjective exams students take online', 'M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z'],
            'live_class'     => ['Live Class', 'Video-based live classes integration', 'M15 10l4.553-2.276A1 1 0 0121 8.724v6.552a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z'],
            'advanced_reports'=> ['Advanced Reports', 'Detailed analytics, charts and downloadable reports', 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z'],
        ],
        'Administration' => [
            'library'        => ['Library', 'Book inventory, issue/return tracking', 'M8 14v3m4-3v3m4-3v3M3 21h18M3 10h18M3 7l9-4 9 4M4 10h16v11H4V10z'],
            'hostel'         => ['Hostel', 'Room allocation, warden management', 'M3 9l9-7 9 7v11a2 2 0 01-2 2H5a2 2 0 01-2-2z'],
            'transport'      => ['Transport', 'School bus routes and vehicle management', 'M8 17H5a2 2 0 01-2-2V9a2 2 0 012-2h12a2 2 0 012 2v6a2 2 0 01-2 2h-3m-8 0v2m8-2v2M3 11h18'],
            'human_resource' => ['Human Resource', 'Staff payroll, leave, and performance', 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z'],
            'id_cards'       => ['ID Card Generation', 'Print student and staff ID cards', 'M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2'],
            'certificate'    => ['Certificate', 'Generate and print student certificates', 'M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z'],
        ],
        'Add-ons' => [
            'qr_attendance'  => ['QR Code Attendance', 'Scan QR codes for contactless attendance', 'M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z'],
            'custom_domain'  => ['Custom Domain', 'Use school\'s own domain (school.com)', 'M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064M21 12a9 9 0 11-18 0 9 9 0 0118 0z'],
            'bulk_sms_email' => ['Bulk SMS & Email', 'Send mass messages to parents and students', 'M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z'],
            'two_factor_auth'=> ['Two Factor Auth', 'Extra login security for staff accounts', 'M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z'],
            'health'         => ['Health', 'Student medical notes, wellness records and health alerts', 'M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z'],
            'alumni'         => ['Alumni Network', 'Alumni portal and contact management', 'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z'],
            'reception'      => ['Reception', 'Visitor log and front-desk management', 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z'],
            'inventory'      => ['Inventory', 'School asset and stock management', 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4'],
            'office_accounting'=> ['Office Accounting', 'School income, expenses and ledger', 'M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z'],
            'multi_class'    => ['Multi Class', 'Students enrolled in multiple classes', 'M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10'],
            'card_management'=> ['Card Management', 'Manage student/staff access cards', 'M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z'],
            'attachments_book'=> ['Attachments Book', 'Digital document/file management per student', 'M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13'],
        ],
    ];

    /** Flat key=>label map for validation. */
    public static function featuresFlat(): array
    {
        $flat = [];
        foreach (self::FEATURE_GROUPS as $items) {
            foreach ($items as $key => [$label]) {
                $flat[$key] = $label;
            }
        }
        return $flat;
    }

    // ── CRUD ──────────────────────────────────────────────────────────────────

    public function index()
    {
        $plans  = Plan::withCount('tenants')->orderBy('price')->get();
        $groups = self::FEATURE_GROUPS;
        $flat   = self::featuresFlat();
        return view('central.superadmin.plans.index', compact('plans', 'groups', 'flat'));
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
            'student_limit'   => ['nullable', 'integer', 'min:0'],
            'parents_limit'   => ['nullable', 'integer', 'min:0'],
            'staff_limit'     => ['nullable', 'integer', 'min:0'],
            'teacher_limit'   => ['nullable', 'integer', 'min:0'],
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
            'features.*'      => ['string', 'in:' . implode(',', $allowedKeys)],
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
        $plan->loadCount('tenants');
        if ($plan->tenants_count > 0) {
            return back()->with('error', 'Cannot delete a plan with active schools. Deactivate it instead.');
        }
        $plan->delete();
        return redirect()->route('superadmin.plans.index')->with('success', 'Plan deleted.');
    }

    /** AJAX — toggle active status. */
    public function toggleActive(Plan $plan)
    {
        $plan->update(['is_active' => ! $plan->is_active]);
        return response()->json(['is_active' => $plan->is_active]);
    }
}
