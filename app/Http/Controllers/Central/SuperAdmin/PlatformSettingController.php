<?php

namespace App\Http\Controllers\Central\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\PlatformSetting;
use Illuminate\Http\Request;

class PlatformSettingController extends Controller
{
    public function index()
    {
        $settings = PlatformSetting::all()->pluck('value', 'key');
        return view('central.superadmin.settings.index', compact('settings'));
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'auto_approve_subscription' => ['required', 'in:yes,no'],
            'google_captcha_status'     => ['required', 'in:enable,disable'],
            'offline_payments'          => ['required', 'in:enabled,disabled'],
            'expired_alert'             => ['required', 'in:yes,no'],
            'expired_alert_days'        => ['required', 'integer', 'min:1', 'max:365'],
            'expired_reminder_message'  => ['required', 'string'],
            'expired_message'           => ['required', 'string'],
            'site_title'                => ['required', 'string', 'max:255'],
            'meta_keywords'             => ['nullable', 'string'],
            'meta_description'          => ['nullable', 'string'],
            'google_analytics'          => ['nullable', 'string'],
        ]);

        PlatformSetting::setMany($data);

        return back()->with('success', 'Platform settings saved successfully.');
    }
}