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
        return view('tenant.website.admin.settings', compact('settings'));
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
        $data['admission_open'] = $request->has('admission_open') ? 'true' : 'false';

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