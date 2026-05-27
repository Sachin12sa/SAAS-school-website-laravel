<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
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
        ]);

        // ── Toggle fields default to 'false' when unchecked (no checkbox value sent) ──
        $toggleKeys = [
            'allow_student_profile_edit', 'allow_parent_profile_edit',
            'allow_employee_profile_edit', 'require_profile_photo',
            'allow_parent_child_switching', 'require_parent_email',
            'show_student_fee_to_parent', 'show_student_attendance_to_parent',
            'leave_auto_notify', 'session_lock_enabled',
        ];
        foreach ($toggleKeys as $key) {
            if (! isset($validated[$key])) {
                $validated[$key] = 'false';
            }
        }

        // ── Logo upload ──
        if ($request->hasFile('logo')) {
            $old = SiteSetting::get('logo');
            if ($old) Storage::disk('public')->delete($old);
            $validated['logo'] = $request->file('logo')->store('tenant/media', 'public');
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
        foreach ($validated as $key => $value) {
            SiteSetting::set($key, $value ?? '');
        }

        Cache::forget('settings_' . tenant('id'));

        return back()->with('success', 'School settings saved successfully.');
    }
}
