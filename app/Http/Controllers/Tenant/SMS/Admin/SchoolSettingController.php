<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SchoolSettingController extends Controller
{
    public function index()
    {
        $settings = SiteSetting::pluck('value', 'key')->toArray();

        return view('tenant.sms.admin.settings.index', compact('settings'));
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            // School Identity
            'school_name'        => ['required', 'string', 'max:200'],
            'school_tagline'     => ['nullable', 'string', 'max:200'],
            'school_email'       => ['nullable', 'email', 'max:150'],
            'school_phone'       => ['nullable', 'string', 'max:30'],
            'school_address'     => ['nullable', 'string', 'max:500'],
            'default_theme'      => ['nullable', 'in:system,light,dark'],
            'logo'               => ['nullable', 'image', 'max:2048'],
            'favicon'            => ['nullable', 'image', 'max:512'],
            // Login backgrounds
            'login_background_images'    => ['nullable', 'array', 'max:10'],
            'login_background_images.*'  => ['nullable', 'image', 'max:3072'],
            'remove_login_background_images'    => ['nullable', 'array'],
            'remove_login_background_images.*'  => ['nullable', 'string'],
            // System Defaults
            'default_locale'     => ['nullable', 'string', 'max:10'],
            'timezone'           => ['nullable', 'string', 'max:60'],
            'date_format'        => ['nullable', 'string', 'max:30'],
            'calendar_system'    => ['nullable', 'in:ad,bs,both'],
            'currency_symbol'    => ['nullable', 'string', 'max:10'],
            'currency_position'  => ['nullable', 'in:before,after'],
            // Account & Relative Rules (stored as 'true'/'false' strings)
            'allow_student_profile_edit'        => ['nullable', 'in:true,false'],
            'allow_parent_profile_edit'         => ['nullable', 'in:true,false'],
            'allow_employee_profile_edit'       => ['nullable', 'in:true,false'],
            'require_profile_photo'             => ['nullable', 'in:true,false'],
            'allow_parent_child_switching'      => ['nullable', 'in:true,false'],
            'require_parent_email'              => ['nullable', 'in:true,false'],
            'show_student_fee_to_parent'        => ['nullable', 'in:true,false'],
            'show_student_attendance_to_parent' => ['nullable', 'in:true,false'],
            // Communication & Limits
            'chat_student_daily_limit'  => ['nullable', 'integer', 'min:0', 'max:9999'],
            'chat_parent_daily_limit'   => ['nullable', 'integer', 'min:0', 'max:9999'],
            'chat_employee_daily_limit' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'fee_due_reminder_days'     => ['nullable', 'integer', 'min:0', 'max:365'],
            'maintenance_notice'        => ['nullable', 'string', 'max:500'],
            'leave_auto_notify'         => ['nullable', 'in:true,false'],
            // Finance Defaults
            'default_payment_account' => ['nullable', 'string', 'max:150'],
            'receipt_prefix'          => ['nullable', 'string', 'max:20'],
            'invoice_prefix'          => ['nullable', 'string', 'max:20'],
            'payslip_prefix'          => ['nullable', 'string', 'max:20'],
            // Security & Uploads
            'password_min_length' => ['nullable', 'integer', 'min:4', 'max:64'],
            'upload_max_mb'       => ['nullable', 'integer', 'min:1', 'max:100'],
            'session_lock_enabled'=> ['nullable', 'in:true,false'],
            // WhatsApp Integration (Max plan)
            'whatsapp_phone_number_id' => ['nullable', 'string', 'max:100'],
            'whatsapp_access_token'    => ['nullable', 'string', 'max:500'],
            'whatsapp_verify_token'    => ['nullable', 'string', 'max:100'],

            // ── School Identity extras ──
            'school_website'           => ['nullable', 'url', 'max:255'],
            'institute_name'           => ['nullable', 'string', 'max:200'],  // canonical alias for school_name
            'institute_address'        => ['nullable', 'string', 'max:500'],
            'institute_phone'          => ['nullable', 'string', 'max:30'],
            'institute_email'          => ['nullable', 'email', 'max:150'],
            'institute_tagline'        => ['nullable', 'string', 'max:200'],

            // ── Academic Settings ──
            'academic_year_start_month'  => ['nullable', 'integer', 'min:1', 'max:12'],
            'academic_year_end_month'    => ['nullable', 'integer', 'min:1', 'max:12'],
            'default_grading_system'     => ['nullable', 'in:neb_marks_grade,neb_gpa,neb_marks,percentage,letter'],
            'default_pass_percentage'    => ['nullable', 'numeric', 'min:0', 'max:100'],
            'promotion_mode'             => ['nullable', 'in:manual,exam_based'],
            'result_publish_policy'      => ['nullable', 'in:admin_only,auto'],

            // ── Attendance Settings ──
            'attendance_cutoff_time'       => ['nullable', 'string', 'max:10'],   // HH:MM
            'attendance_late_threshold_min'=> ['nullable', 'integer', 'min:0', 'max:120'],
            'attendance_notify_parents'    => ['nullable', 'in:true,false'],
            'attendance_notify_channel'    => ['nullable', 'in:sms,email,both,none'],

            // ── Admission Settings ──
            'admission_number_format'      => ['nullable', 'string', 'max:50'],
            'admission_default_password'   => ['nullable', 'in:dob,mobile,random,custom'],
            'admission_custom_password'    => ['nullable', 'string', 'max:50'],

            // ── Finance & Fee Settings ──
            'fee_late_fine_per_day'        => ['nullable', 'numeric', 'min:0'],
            'fee_tax_percent'              => ['nullable', 'numeric', 'min:0', 'max:100'],
            'fee_bank_details'             => ['nullable', 'string', 'max:500'],

            // ── Security Settings ──
            'login_max_attempts'           => ['nullable', 'integer', 'min:1', 'max:20'],
            'session_timeout_minutes'      => ['nullable', 'integer', 'min:5', 'max:1440'],
            'require_2fa_admin'            => ['nullable', 'in:true,false'],

            // ── SMS Gateway (Nepal) ──
            'sms_gateway_provider'         => ['nullable', 'in:sparrow,aakash,ncell,none'],
            'sms_gateway_token'            => ['nullable', 'string', 'max:500'],
            'sms_gateway_sender_id'        => ['nullable', 'string', 'max:30'],

            // Audit C5 FIX: map_embed must only contain an iframe tag (Google Maps)
            // Prevents admin from injecting <script> tags via the map field
            'map_embed' => ['nullable', 'string', 'max:1000', 'regex:/^(\s*<iframe[^>]*><\/iframe>\s*)?$/i'],
        ]);

        // ── Toggle fields default to 'false' when unchecked (no checkbox value sent) ──
        $toggleKeys = [
            'allow_student_profile_edit', 'allow_parent_profile_edit',
            'allow_employee_profile_edit', 'require_profile_photo',
            'allow_parent_child_switching', 'require_parent_email',
            'show_student_fee_to_parent', 'show_student_attendance_to_parent',
            'leave_auto_notify', 'session_lock_enabled',
            'attendance_notify_parents', 'require_2fa_admin',
        ];
        foreach ($toggleKeys as $key) {
            if (! isset($validated[$key])) {
                $validated[$key] = 'false';
            }
        }

        // Keep institute_name in sync with school_name (canonical alias used by builders)
        if (! empty($validated['school_name'])) {
            $validated['institute_name'] = $validated['school_name'];
        }
        if (! empty($validated['school_address'])) {
            $validated['institute_address'] = $validated['school_address'];
        }
        if (! empty($validated['school_phone'])) {
            $validated['institute_phone'] = $validated['school_phone'];
        }
        if (! empty($validated['school_email'])) {
            $validated['institute_email'] = $validated['school_email'];
        }

        // ── Logo upload — store under 'school_logo' to match ID card + report card readers ──
        if ($request->hasFile('logo')) {
            $old = SiteSetting::get('school_logo') ?: SiteSetting::get('logo');
            if ($old && !str_starts_with($old, '/')) Storage::disk('public')->delete($old);
            $path = $request->file('logo')->store('tenant/media', 'public');
            $validated['school_logo'] = $path;   // canonical key
            $validated['logo']        = $path;   // legacy key for backwards compat
        } else {
            unset($validated['logo']);
        }

        // ── Favicon upload ──
        if ($request->hasFile('favicon')) {
            $old = SiteSetting::get('favicon');
            if ($old) Storage::disk('public')->delete($old);
            $validated['favicon'] = $request->file('favicon')->store('tenant/media', 'public');
        } else {
            unset($validated['favicon']);
        }

        // ── Login background images: remove checked ones ──
        $currentBgs = collect(json_decode(SiteSetting::get('login_background_images', '[]'), true) ?: []);
        $toRemove   = collect($request->input('remove_login_background_images', []));

        if ($toRemove->isNotEmpty()) {
            $toRemove->each(fn ($path) => Storage::disk('public')->delete($path));
            $currentBgs = $currentBgs->reject(fn ($p) => $toRemove->contains($p))->values();
        }

        // ── Login background images: add new ones ──
        if ($request->hasFile('login_background_images')) {
            foreach ($request->file('login_background_images') as $file) {
                if ($currentBgs->count() >= 10) break;
                $currentBgs->push($file->store('tenant/login-bg', 'public'));
            }
        }

        SiteSetting::set('login_background_images', json_encode($currentBgs->values()->toArray()));
        unset($validated['login_background_images'], $validated['remove_login_background_images']);

        // ── Persist all remaining validated fields ──
        // Security: skip whatsapp_access_token if empty (keep existing value, don't expose in HTML)
        if (empty($validated['whatsapp_access_token'])) {
            unset($validated['whatsapp_access_token']);
        }
        if (empty($validated['sms_gateway_token'])) {
            unset($validated['sms_gateway_token']);
        }

        foreach ($validated as $key => $value) {
            SiteSetting::set($key, $value ?? '');
        }
        // Cache is busted automatically by SiteSetting::set()

        return back()->with('success', 'School settings saved successfully.');
    }
}
