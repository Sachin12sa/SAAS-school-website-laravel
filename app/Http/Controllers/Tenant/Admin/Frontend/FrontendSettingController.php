<?php

namespace App\Http\Controllers\Tenant\Admin\Frontend;

use App\Http\Controllers\Controller;
use App\Models\CmsMenu;
use App\Models\SiteSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class FrontendSettingController extends Controller
{
    public function index()
    {
        $settings = SiteSetting::pluck('value', 'key')->toArray();

        // Ensure default menu items exist for this tenant
        CmsMenu::seedDefaults(tenant('id'));

        return view('tenant.admin.frontend.setting.index', compact('settings'));
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'cms_title'          => ['required', 'string', 'max:200'],
            'cms_url_alias'      => ['required', 'string', 'max:100', 'alpha_dash'],
            'cms_frontend'       => ['required', 'in:enabled,disabled'],
            'online_admission'   => ['required', 'in:enabled,disabled'],
            'show_admit_card'     => ['nullable', 'in:enabled,disabled'],
            'show_exam_results'   => ['nullable', 'in:enabled,disabled'],
            'show_certificates'   => ['nullable', 'in:enabled,disabled'],
            'receive_email_to'   => ['nullable', 'email', 'max:150'],
            'captcha_status'     => ['nullable', 'in:enable,disable'],
            'working_hours'      => ['nullable', 'string', 'max:500'],
            'logo'               => ['nullable', 'image', 'max:2048'],
            'fav_icon'           => ['nullable', 'image', 'max:512'],
            'address'            => ['nullable', 'string', 'max:500'],
            'map_address'        => ['nullable', 'string', 'max:500'],
            'map_embed'          => ['nullable', 'string', 'max:5000'],
            'map_link'           => ['nullable', 'string', 'max:500'],
            'google_analytics'   => ['nullable', 'string', 'max:500'],
            // Theme
            'website_template'    => ['nullable', 'in:template_1,template_2'],
            'primary_color'      => ['nullable', 'string', 'max:10'],
            'secondary_color'    => ['nullable', 'string', 'max:10'],
            'accent_color'       => ['nullable', 'string', 'max:10'],
            'surface_color'      => ['nullable', 'string', 'max:10'],
            'nav_bg_color'       => ['nullable', 'string', 'max:10'],
            'nav_text_color'     => ['nullable', 'string', 'max:10'],
            'hero_bg_color'      => ['nullable', 'string', 'max:10'],
            'hero_text_color'    => ['nullable', 'string', 'max:10'],
            'menu_bg_color'      => ['nullable', 'string', 'max:10'],
            'button_hover_color' => ['nullable', 'string', 'max:10'],
            'text_color'         => ['nullable', 'string', 'max:10'],
            'text_secondary_color' => ['nullable', 'string', 'max:10'],
            'footer_bg_color'    => ['nullable', 'string', 'max:10'],
            'footer_text_color'  => ['nullable', 'string', 'max:10'],
            'copyright_bg_color' => ['nullable', 'string', 'max:10'],
            'copyright_text_color' => ['nullable', 'string', 'max:10'],
            'border_radius'      => ['nullable', 'integer', 'min:0', 'max:50'],
            'button_radius'      => ['nullable', 'integer', 'min:0', 'max:40'],
            'card_radius'        => ['nullable', 'integer', 'min:0', 'max:40'],
            'section_spacing'    => ['nullable', 'integer', 'min:40', 'max:180'],
            'display_font'       => ['nullable', 'in:cormorant,playfair,lora,merriweather'],
            'body_font'          => ['nullable', 'in:jakarta,dm-sans,inter,outfit'],
            'nav_style'          => ['nullable', 'in:solid,glass,two-tier'],
            'hero_style'         => ['nullable', 'in:centered,left,split'],
            'animation_style'    => ['nullable', 'in:none,elegant,float,reveal'],
            'particle_style'     => ['nullable', 'in:none,stars,geometric,bubbles'],
            'section_shape'      => ['nullable', 'in:clean,soft,wave'],
            'card_style'         => ['nullable', 'in:flat,lift,glass,bordered'],
            'show_announcement_bar' => ['nullable', 'in:enabled,disabled'],
            'announcement_text'  => ['nullable', 'string', 'max:300'],
            'announcement_url'   => ['nullable', 'string', 'max:300'],
            // Contact
            'mobile_no'          => ['nullable', 'string', 'max:30'],
            'email'              => ['nullable', 'email', 'max:150'],
            'fax'                => ['nullable', 'string', 'max:30'],
            'footer_about_text'  => ['nullable', 'string', 'max:1000'],
            'copyright_text'     => ['nullable', 'string', 'max:300'],
            // Social
            'facebook_url'       => ['nullable', 'url', 'max:300'],
            'twitter_url'        => ['nullable', 'url', 'max:300'],
            'youtube_url'        => ['nullable', 'url', 'max:300'],
            'google_plus_url'    => ['nullable', 'url', 'max:300'],
            'linkedin_url'       => ['nullable', 'url', 'max:300'],
            'pinterest_url'      => ['nullable', 'url', 'max:300'],
            'instagram_url'      => ['nullable', 'url', 'max:300'],
        ]);

        // Handle file uploads
        foreach (['logo' => 'logo', 'fav_icon' => 'fav_icon'] as $field => $key) {
            if ($request->hasFile($field)) {
                // Delete old file
                $old = SiteSetting::get($key);
                if ($old) Storage::disk('public')->delete($old);

                $path = $request->file($field)->store('tenant/media', 'public');
                SiteSetting::set($key, $path);
            }
        }

        // Save all other fields
        $fileFields = ['logo', 'fav_icon'];
        foreach ($validated as $key => $value) {
            if (in_array($key, $fileFields)) continue;
            SiteSetting::set($key, $value ?? '');
        }

        Cache::forget('settings_' . tenant('id'));

        return back()->with('success', 'Website settings saved successfully.');
    }
}
