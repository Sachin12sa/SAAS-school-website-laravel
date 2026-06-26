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
            'cms_title'          => ['nullable', 'string', 'max:200'],
            'cms_url_alias'      => ['nullable', 'string', 'max:100', 'alpha_dash'],
            'cms_frontend'       => ['required', 'in:enabled,disabled'],
            // One-page landing (shown when the full website is not live)
            'landing_tagline'      => ['nullable', 'string', 'max:120'],
            'landing_intro'        => ['nullable', 'string', 'max:400'],
            'landing_show_contact' => ['nullable', 'in:enabled,disabled'],
            'landing_coming_soon'  => ['nullable', 'in:enabled,disabled'],
            'online_admission'   => ['required', 'in:enabled,disabled'],
            'admission_academic_year' => ['nullable', 'string', 'max:60'],
            'admission_class_options' => ['nullable', 'string', 'max:1000'],
            'admission_intro' => ['nullable', 'string', 'max:500'],
            'admission_success_message' => ['nullable', 'string', 'max:500'],
            'admission_visible_fields' => ['nullable', 'array'],
            'admission_visible_fields.*' => ['string', 'max:80'],
            'admission_required_fields' => ['nullable', 'array'],
            'admission_required_fields.*' => ['string', 'max:80'],
            'show_admit_card'     => ['nullable', 'in:enabled,disabled'],
            'show_exam_results'   => ['nullable', 'in:enabled,disabled'],
            'show_certificates'   => ['nullable', 'in:enabled,disabled'],
            'receive_email_to'   => ['nullable', 'email', 'max:150'],
            'captcha_status'     => ['nullable', 'in:enable,disable'],
            'working_hours'      => ['nullable', 'string', 'max:500'],
            'logo'               => ['nullable', 'image', 'max:8192'],
            'fav_icon'           => ['nullable', 'image', 'max:512'],
            'address'            => ['nullable', 'string', 'max:500'],
            'map_address'        => ['nullable', 'string', 'max:500'],
            'map_embed'          => ['nullable', 'string', 'max:5000'],
            'map_link'           => ['nullable', 'string', 'max:500'],
            'google_analytics'   => ['nullable', 'string', 'max:500'],
            // Theme — website_template is superadmin-only; NOT accepted here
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
            'nav_variant'        => ['nullable', 'in:classic,centered,modern'],
            'hero_style'         => ['nullable', 'in:centered,left,split'],
            'animation_style'    => ['nullable', 'in:none,elegant,float,reveal'],
            'particle_style'     => ['nullable', 'in:none,stars,geometric,bubbles'],
            'section_shape'      => ['nullable', 'in:clean,soft,wave'],
            'card_style'         => ['nullable', 'in:flat,lift,glass,bordered'],
            'plus_cyan_hsl'      => ['nullable', 'string', 'max:40'],
            'plus_violet_hsl'    => ['nullable', 'string', 'max:40'],
            'plus_emerald_hsl'   => ['nullable', 'string', 'max:40'],
            'plus_abyss_hsl'     => ['nullable', 'string', 'max:40'],
            'plus_nav_style'     => ['nullable', 'in:glass,solid,minimal'],
            'plus_nav_density'   => ['nullable', 'in:compact,standard,wide'],
            'plus_apply_label'   => ['nullable', 'string', 'max:60'],
            'plus_apply_url'     => ['nullable', 'string', 'max:255'],
            'show_announcement_bar' => ['nullable', 'in:enabled,disabled'],
            'announcement_text'  => ['nullable', 'string', 'max:300'],
            'announcement_url'   => ['nullable', 'string', 'max:300'],
            'popup_enabled'      => ['nullable', 'in:enabled,disabled'],
            'popup_style'        => ['nullable', 'in:school,aurora,compact'],
            'popup_frequency'    => ['nullable', 'in:once,session,always'],
            'popup_delay'        => ['nullable', 'integer', 'min:0', 'max:30'],
            'popup_badge'        => ['nullable', 'string', 'max:80'],
            'popup_title'        => ['nullable', 'string', 'max:180'],
            'popup_highlight'    => ['nullable', 'string', 'max:120'],
            'popup_description'  => ['nullable', 'string', 'max:500'],
            'popup_features'     => ['nullable', 'string', 'max:500'],
            'popup_notice_label' => ['nullable', 'string', 'max:80'],
            'popup_notice_text'  => ['nullable', 'string', 'max:180'],
            'popup_primary_text' => ['nullable', 'string', 'max:80'],
            'popup_primary_url'  => ['nullable', 'string', 'max:300'],
            'popup_secondary_text' => ['nullable', 'string', 'max:80'],
            'popup_secondary_url' => ['nullable', 'string', 'max:300'],
            // Contact
            'mobile_no'          => ['nullable', 'string', 'max:30'],
            'email'              => ['nullable', 'email', 'max:150'],
            'fax'                => ['nullable', 'string', 'max:30'],
            'footer_about_text'  => ['nullable', 'string', 'max:1000'],
            'footer_badge_text'   => ['nullable', 'string', 'max:120'],
            'footer_cta_title'    => ['nullable', 'string', 'max:180'],
            'footer_cta_text'     => ['nullable', 'string', 'max:500'],
            'footer_cta_label'    => ['nullable', 'string', 'max:80'],
            'footer_cta_url'      => ['nullable', 'string', 'max:300'],
            'footer_link_groups'  => ['nullable', 'string', 'max:5000'],
            'footer_highlights'   => ['nullable', 'string', 'max:1500'],
            'footer_legal_links'  => ['nullable', 'string', 'max:1500'],
            'copyright_text'     => ['nullable', 'string', 'max:300'],
            // Security & Legal
            'cookie_consent_enabled'     => ['nullable', 'in:enabled,disabled'],
            'cookie_consent_position'    => ['nullable', 'in:top,bottom'],
            'cookie_consent_style'       => ['nullable', 'in:banner,compact,modal'],
            'cookie_consent_title'       => ['nullable', 'string', 'max:120'],
            'cookie_consent_text'        => ['nullable', 'string', 'max:500'],
            'cookie_consent_accept_text' => ['nullable', 'string', 'max:60'],
            'cookie_consent_show_reject' => ['nullable', 'in:enabled,disabled'],
            'cookie_consent_reject_text' => ['nullable', 'string', 'max:60'],
            'privacy_policy_url'         => ['nullable', 'string', 'max:300'],
            'terms_url'                  => ['nullable', 'string', 'max:300'],
            // Social
            'facebook_url'       => ['nullable', 'url', 'max:300'],
            'twitter_url'        => ['nullable', 'url', 'max:300'],
            'youtube_url'        => ['nullable', 'url', 'max:300'],
            'google_plus_url'    => ['nullable', 'url', 'max:300'],
            'linkedin_url'       => ['nullable', 'url', 'max:300'],
            'pinterest_url'      => ['nullable', 'url', 'max:300'],
            'instagram_url'      => ['nullable', 'url', 'max:300'],
        ]);

        // The website title should never be blank — fall back to the school name.
        if (empty($validated['cms_title'])) {
            $validated['cms_title'] = SiteSetting::get('school_name') ?: (tenant('name') ?: 'Our School');
        }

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
        $jsonFields = ['admission_visible_fields', 'admission_required_fields'];
        foreach ($validated as $key => $value) {
            if (in_array($key, $fileFields)) continue;
            if (in_array($key, $jsonFields)) continue;
            SiteSetting::set($key, $value ?? '');
        }

        foreach ($jsonFields as $key) {
            SiteSetting::set($key, json_encode(array_values($request->input($key, []))));
        }

        Cache::forget('settings_' . tenant('id'));

        return back()->with('success', 'Website settings saved successfully.');
    }
}
