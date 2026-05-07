<?php

namespace App\Http\Controllers\Tenant\SMS\Admin\LiveClass;

use App\Http\Controllers\Controller;
use App\Models\LiveClassProviderSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class LiveClassSettingController extends Controller
{
    public function edit()
    {
        return view('tenant.sms.admin.live_class.settings', [
            'zoom' => LiveClassProviderSetting::provider('zoom'),
            'googleMeet' => LiveClassProviderSetting::provider('google_meet'),
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'provider' => ['required', Rule::in(['zoom', 'google_meet'])],
            'is_enabled' => ['nullable', 'boolean'],
            'zoom.account_id' => ['required_if:is_enabled,1', 'nullable', 'string', 'max:255'],
            'zoom.client_id' => ['required_if:is_enabled,1', 'nullable', 'string', 'max:255'],
            'zoom.client_secret' => ['nullable', 'string', 'max:255'],
            'zoom.webhook_secret' => ['nullable', 'string', 'max:255'],
            'zoom.host_user' => ['nullable', 'string', 'max:255'],
            'google_meet.client_email' => ['required_if:is_enabled,1', 'nullable', 'email', 'max:255'],
            'google_meet.private_key' => ['nullable', 'string'],
            'google_meet.subject' => ['nullable', 'email', 'max:255'],
            'google_meet.calendar_id' => ['nullable', 'string', 'max:255'],
        ]);

        $setting = LiveClassProviderSetting::firstOrNew(['provider' => $data['provider']]);
        $existing = $setting->credentials ?? [];
        $incoming = $data[$data['provider']] ?? [];

        foreach (['client_secret', 'webhook_secret', 'private_key'] as $secretKey) {
            if (array_key_exists($secretKey, $incoming) && blank($incoming[$secretKey])) {
                $incoming[$secretKey] = $existing[$secretKey] ?? null;
            }
        }

        $setting->fill([
            'is_enabled' => (bool) ($data['is_enabled'] ?? false),
            'credentials' => array_filter($incoming, fn ($value) => $value !== null && $value !== ''),
            'created_by' => $setting->exists ? $setting->created_by : Auth::id(),
            'updated_by' => Auth::id(),
        ])->save();

        return back()->with('success', ucfirst(str_replace('_', ' ', $data['provider'])) . ' settings saved.');
    }
}
