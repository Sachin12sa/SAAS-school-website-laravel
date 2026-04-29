<?php

namespace App\Http\Controllers\Tenant\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class SettingsController extends Controller
{
    public function index()
    {
        $settings = SiteSetting::pluck('value', 'key')->toArray();
        return view('tenant.sms.admin.settings.index', [
            'settings' => $settings,
            'header_title' => 'School Settings',
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'school_name'      => ['required', 'string', 'max:150'],
            'school_tagline'   => ['nullable', 'string', 'max:200'],
            'school_email'     => ['nullable', 'email'],
            'school_phone'     => ['nullable', 'string', 'max:30'],
            'school_address'   => ['nullable', 'string', 'max:300'],
            'primary_color'    => ['nullable', 'string', 'max:10'],
            'secondary_color'  => ['nullable', 'string', 'max:10'],
            'facebook'         => ['nullable', 'url'],
            'twitter'          => ['nullable', 'url'],
            'instagram'        => ['nullable', 'url'],
            'youtube'          => ['nullable', 'url'],
            'meta_title'       => ['nullable', 'string', 'max:200'],
            'meta_description' => ['nullable', 'string', 'max:400'],
            'google_analytics' => ['nullable', 'string', 'max:20'],
            'admission_open'   => ['nullable'],
            'hero_headline'    => ['nullable', 'string', 'max:200'],
            'hero_subtext'     => ['nullable', 'string', 'max:400'],
            'stat_students'    => ['nullable', 'string', 'max:20'],
            'stat_teachers'    => ['nullable', 'string', 'max:20'],
            'stat_years'       => ['nullable', 'string', 'max:20'],
            'stat_rate'        => ['nullable', 'string', 'max:20'],
            'logo'             => ['nullable', 'image', 'max:2048'],
            'favicon'          => ['nullable', 'image', 'max:512'],
            'default_theme' => ['nullable', 'in:system,light,dark'],
            'default_locale' => ['nullable', 'string', 'max:20'],
            'timezone' => ['nullable', 'string', 'max:80'],
            'date_format' => ['nullable', 'string', 'max:30'],
            'calendar_system' => ['nullable', 'in:ad,bs,both'],
            'currency_symbol' => ['nullable', 'string', 'max:10'],
            'currency_position' => ['nullable', 'in:before,after'],
            'allow_student_profile_edit' => ['nullable'],
            'allow_parent_profile_edit' => ['nullable'],
            'allow_employee_profile_edit' => ['nullable'],
            'require_profile_photo' => ['nullable'],
            'allow_parent_child_switching' => ['nullable'],
            'require_parent_email' => ['nullable'],
            'show_student_fee_to_parent' => ['nullable'],
            'show_student_attendance_to_parent' => ['nullable'],
            'chat_student_daily_limit' => ['nullable', 'integer', 'min:0', 'max:500'],
            'chat_parent_daily_limit' => ['nullable', 'integer', 'min:0', 'max:500'],
            'chat_employee_daily_limit' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'leave_auto_notify' => ['nullable'],
            'fee_due_reminder_days' => ['nullable', 'integer', 'min:0', 'max:365'],
            'default_payment_account' => ['nullable', 'string', 'max:150'],
            'receipt_prefix' => ['nullable', 'string', 'max:20'],
            'invoice_prefix' => ['nullable', 'string', 'max:20'],
            'payslip_prefix' => ['nullable', 'string', 'max:20'],
            'session_lock_enabled' => ['nullable'],
            'password_min_length' => ['nullable', 'integer', 'min:8', 'max:32'],
            'upload_max_mb' => ['nullable', 'integer', 'min:1', 'max:25'],
            'maintenance_notice' => ['nullable', 'string', 'max:500'],
        ]);

        // Handle file uploads
        foreach (['logo', 'favicon'] as $field) {
            if ($request->hasFile($field)) {
                $path = $request->file($field)->store("tenant/media", 'public');
                $data[$field] = $path;
            } else {
                unset($data[$field]); // Don't overwrite existing with null
            }
        }

        // checkbox → string
        foreach ([
            'admission_open',
            'allow_student_profile_edit',
            'allow_parent_profile_edit',
            'allow_employee_profile_edit',
            'require_profile_photo',
            'allow_parent_child_switching',
            'require_parent_email',
            'show_student_fee_to_parent',
            'show_student_attendance_to_parent',
            'leave_auto_notify',
            'session_lock_enabled',
        ] as $checkbox) {
            $data[$checkbox] = $request->has($checkbox) ? 'true' : 'false';
        }

        foreach ($data as $key => $value) {
            SiteSetting::set($key, $value ?? '');
        }

        // Bust all tenant caches
        Cache::forget('settings_' . tenant('id'));
        Cache::forget('menu_header_' . tenant('id'));
        Cache::forget('menu_footer_' . tenant('id'));

        return back()->with('success', 'Settings saved successfully.');
    }
}
