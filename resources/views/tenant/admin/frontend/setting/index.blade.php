@extends('tenant.sms.layouts.app')
@section('style')
@include('tenant.admin.frontend.layouts._styles')
@endsection
@section('page-title', 'Frontend')
@section('title', 'Website Settings')

@section('content')
<div style="padding:20px;">

    <form method="POST" action="{{ route('admin.frontend.setting.update') }}" enctype="multipart/form-data">
        @csrf

        {{-- ── Website Settings Card ── --}}
        <div class="card">
            <div class="card-header">
                <i class="fas fa-gear" style="color:var(--red);"></i>
                <span class="card-title">Website Settings</span>
            </div>
            <div class="card-body">

                {{-- CMS Title --}}
                <div class="form-row-label">
                    <label>CMS Title <span class="req">*</span></label>
                    <input type="text" name="cms_title" class="form-control"
                           value="{{ old('cms_title', $settings['cms_title'] ?? '') }}" required>
                </div>

                {{-- CMS URL Alias --}}
                <div class="form-row-label">
                    <label>CMS Url Alias <span class="req">*</span></label>
                    <input type="text" name="cms_url_alias" class="form-control"
                           value="{{ old('cms_url_alias', $settings['cms_url_alias'] ?? '') }}" required>
                </div>

                {{-- CMS Frontend --}}
                <div class="form-row-label">
                    <label>CMS Frontend <span class="req">*</span></label>
                    <div class="radio-group">
                        <label class="radio-item">
                            <input type="radio" name="cms_frontend" value="enabled"
                                {{ ($settings['cms_frontend'] ?? 'enabled') === 'enabled' ? 'checked' : '' }}>
                            <span class="radio-dot"></span><label>Enabled</label>
                        </label>
                        <label class="radio-item">
                            <input type="radio" name="cms_frontend" value="disabled"
                                {{ ($settings['cms_frontend'] ?? '') === 'disabled' ? 'checked' : '' }}>
                            <label>Disabled</label>
                        </label>
                    </div>
                </div>

                {{-- Online Admission --}}
                <div class="form-row-label">
                    <label>Online Admission <span class="req">*</span></label>
                    <div class="radio-group">
                        <label class="radio-item">
                            <input type="radio" name="online_admission" value="enabled"
                                {{ ($settings['online_admission'] ?? 'enabled') === 'enabled' ? 'checked' : '' }}>
                            <span class="radio-dot"></span><label>Enabled</label>
                        </label>
                        <label class="radio-item">
                            <input type="radio" name="online_admission" value="disabled"
                                {{ ($settings['online_admission'] ?? '') === 'disabled' ? 'checked' : '' }}>
                            <label>Disabled</label>
                        </label>
                    </div>
                </div>

                {{-- Built-in Student Tools --}}
                <div class="form-row-label" style="align-items:start;">
                    <label>Built-in Student Tools</label>
                    <div class="theme-box">
                        <div class="theme-title">More menu pages</div>
                        <p style="margin:0 0 12px;color:var(--fe-text-m);font-size:12px;line-height:1.7;">
                            These pages are built into the website and read live tenant SMS data. Turn them off when the school does not want students to access them publicly.
                        </p>
                        <div style="display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px;">
                            @foreach([
                                ['show_admit_card', 'Admit Card', 'Students search by roll, class, and exam.'],
                                ['show_exam_results', 'Exam Results', 'Students view marks already entered in SMS.'],
                                ['show_certificates', 'Certificates', 'Students search available certificate templates.'],
                            ] as [$field, $label, $help])
                                <div style="border:1px solid var(--fe-border);border-radius:12px;padding:12px;background:var(--fe-card);">
                                    <div style="font-weight:800;color:var(--fe-text);margin-bottom:6px;">{{ $label }}</div>
                                    <p style="font-size:11px;color:var(--fe-text-m);line-height:1.5;margin:0 0 10px;">{{ $help }}</p>
                                    <div class="radio-group">
                                        <label class="radio-item">
                                            <input type="radio" name="{{ $field }}" value="enabled"
                                                {{ old($field, $settings[$field] ?? 'enabled') === 'enabled' ? 'checked' : '' }}>
                                            <span class="radio-dot"></span><label>Show</label>
                                        </label>
                                        <label class="radio-item">
                                            <input type="radio" name="{{ $field }}" value="disabled"
                                                {{ old($field, $settings[$field] ?? 'enabled') === 'disabled' ? 'checked' : '' }}>
                                            <label>Hide</label>
                                        </label>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- Receive Email To --}}
                <div class="form-row-label">
                    <label>Receive Email To <span class="req">*</span></label>
                    <input type="email" name="receive_email_to" class="form-control"
                           value="{{ old('receive_email_to', $settings['receive_email_to'] ?? 'info@example.com') }}">
                </div>

                {{-- Captcha Status --}}
                <div class="form-row-label">
                    <label>Captcha Status <span class="req">*</span></label>
                    <div class="form-select-wrap" style="max-width:300px;">
                        <select name="captcha_status" class="form-control">
                            <option value="disable" {{ ($settings['captcha_status'] ?? 'disable') === 'disable' ? 'selected' : '' }}>Disable</option>
                            <option value="enable"  {{ ($settings['captcha_status'] ?? '') === 'enable' ? 'selected' : '' }}>Enable</option>
                        </select>
                    </div>
                </div>

                {{-- Working Hours --}}
                <div class="form-row-label">
                    <label>Working Hours</label>
                    <textarea name="working_hours" class="form-control" rows="3">{{ old('working_hours', $settings['working_hours'] ?? '') }}</textarea>
                </div>

                {{-- Logo --}}
                <div class="form-row-label">
                    <label>Logo <span class="req">*</span></label>
                    <div>
                        <label class="img-upload-box" style="cursor:pointer;" onclick="document.getElementById('logo-inp').click()">
                            @if(!empty($settings['logo']))
                                <img src="{{ asset('storage/'.$settings['logo']) }}" alt="Logo">
                            @else
                                <span class="upload-icon"><i class="fas fa-cloud-arrow-up"></i></span>
                                <span class="upload-text">Click to upload logo</span>
                            @endif
                        </label>
                        <input type="file" id="logo-inp" name="logo" accept="image/*" onchange="previewImg(this,'logo-prev')" style="display:none">
                        <img id="logo-prev" src="" style="display:none;max-height:50px;margin-top:6px;">
                    </div>
                </div>

                {{-- Fav Icon --}}
                <div class="form-row-label">
                    <label>Fav Icon <span class="req">*</span></label>
                    <div>
                        <label class="img-upload-box" style="cursor:pointer;" onclick="document.getElementById('fav-inp').click()">
                            @if(!empty($settings['fav_icon']))
                                <img src="{{ asset('storage/'.$settings['fav_icon']) }}" alt="Favicon">
                            @else
                                <span class="upload-icon"><i class="fas fa-cloud-arrow-up"></i></span>
                                <span class="upload-text">Click to upload favicon</span>
                            @endif
                        </label>
                        <input type="file" id="fav-inp" name="fav_icon" accept="image/*" onchange="previewImg(this,'fav-prev')" style="display:none">
                        <img id="fav-prev" src="" style="display:none;max-height:40px;margin-top:6px;">
                    </div>
                </div>

                {{-- Address --}}
                <div class="form-row-label">
                    <label>Address <span class="req">*</span></label>
                    <textarea name="address" class="form-control" rows="3">{{ old('address', $settings['address'] ?? '') }}</textarea>
                </div>

                {{-- Google Map --}}
                <div class="form-row-label" style="align-items:start;">
                    <label>Google Map / Location</label>
                    <div class="theme-box">
                        <div class="theme-title">Live location preview</div>
                        <p style="margin:0 0 12px;color:var(--fe-text-m);font-size:12px;line-height:1.7;">
                            Paste the Google Maps embed iframe here. The public contact page and any Map Embed section will use this location.
                        </p>
                        <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;align-items:start;">
                            <div style="display:grid;gap:10px;">
                                <label class="form-label">Map Address</label>
                                <input type="text" name="map_address" id="map-address-input" class="form-control"
                                       value="{{ old('map_address', $settings['map_address'] ?? $settings['address'] ?? '') }}"
                                       placeholder="123 School Lane, Education City">

                                <label class="form-label">Google Maps Share Link</label>
                                <input type="text" name="map_link" class="form-control"
                                       value="{{ old('map_link', $settings['map_link'] ?? '') }}"
                                       placeholder="https://maps.google.com/...">

                                <label class="form-label">Google Maps Embed Iframe</label>
                                <textarea name="map_embed" id="map-embed-input" class="form-control" rows="6"
                                          placeholder='<iframe src="https://www.google.com/maps/embed?..." width="600" height="450"></iframe>'>{{ old('map_embed', $settings['map_embed'] ?? '') }}</textarea>
                                <small class="text-muted">In Google Maps: Share → Embed a map → Copy HTML.</small>
                            </div>
                            <div>
                                <div id="map-preview" style="height:260px;border-radius:16px;overflow:hidden;border:1px solid var(--fe-border);background:var(--fe-input-bg);display:flex;align-items:center;justify-content:center;color:var(--fe-text-m);text-align:center;padding:20px;">
                                    @if(!empty($settings['map_embed']))
                                        {!! $settings['map_embed'] !!}
                                    @else
                                        <div>
                                            <i class="fas fa-location-dot" style="font-size:28px;color:var(--fe-accent);display:block;margin-bottom:10px;"></i>
                                            <strong style="color:var(--fe-text);">{{ $settings['school_name'] ?? $settings['cms_title'] ?? tenant('name') }}</strong>
                                            <p style="margin:6px 0 0;">{{ $settings['map_address'] ?? $settings['address'] ?? 'Add Google Maps embed to preview location.' }}</p>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Google Analytics --}}
                <div class="form-row-label">
                    <label>Google Analytics</label>
                    <textarea name="google_analytics" class="form-control" rows="3">{{ old('google_analytics', $settings['google_analytics'] ?? '') }}</textarea>
                </div>

                {{-- Theme --}}
                <div class="form-row-label" style="align-items:start;">
                    <label>Template & Theme <span class="req">*</span></label>
                    <div class="theme-box">
                        <div class="theme-title">Template 1 Design Controls</div>
                        <p style="margin:0 0 14px;color:var(--fe-text-m);font-size:12px;line-height:1.7;">
                            Use these controls to make every school website feel different while staying inside the same Template 1 design system.
                            Template 2 is reserved for the Premium Plus design you will provide later.
                        </p>

                        <div style="display:grid;grid-template-columns:200px 1fr;align-items:center;gap:10px;margin-bottom:10px;">
                            <label class="form-label" style="margin:0;">Website Template</label>
                            <div>
                                <input type="text" class="form-control"
                                       value="{{ (tenant('website_template') ?? 'template_1') === 'template_1' ? 'Template 1 — Premium School Website' : 'Template 2 — Premium Plus' }}"
                                       disabled>
                                <p style="font-size:11px;color:var(--fe-text-m);margin:6px 0 0;">
                                    Template selection is controlled by the super admin. This page controls the design settings inside the selected template.
                                </p>
                            </div>
                        </div>

                        <div style="display:grid;gap:10px;">
                            @php
                            $themeFields = [
                                ['primary_color',        'Primary / Navy'],
                                ['secondary_color',      'Secondary / Gold'],
                                ['accent_color',         'Accent Highlight'],
                                ['surface_color',        'Soft Section Background'],
                                ['nav_bg_color',         'Navigation Background'],
                                ['nav_text_color',       'Navigation Text'],
                                ['hero_bg_color',        'Hero Background'],
                                ['hero_text_color',      'Hero Text'],
                                ['text_color',           'Main Text'],
                                ['text_secondary_color', 'Muted Text'],
                                ['footer_bg_color',      'Footer Background'],
                                ['footer_text_color',    'Footer Text'],
                            ];
                            $defaults = [
                                'primary_color'=>'#0D1B2E','secondary_color'=>'#C9A227','accent_color'=>'#E2B93B',
                                'surface_color'=>'#FAF7F2','nav_bg_color'=>'#ffffff','nav_text_color'=>'#0D1B2E',
                                'hero_bg_color'=>'#060e1c','hero_text_color'=>'#ffffff',
                                'text_color'=>'#0D1B2E','text_secondary_color'=>'#6B7A8D',
                                'footer_bg_color'=>'#07172e','footer_text_color'=>'#d8d8d8',
                            ];
                            @endphp
                            @foreach($themeFields as [$field, $label])
                            @php $val = old($field, $settings[$field] ?? ($defaults[$field] ?? '#000000')); @endphp
                            <div style="display:grid;grid-template-columns:200px 1fr;align-items:center;gap:10px;">
                                <label class="form-label" style="margin:0;">{{ $label }} <span class="req">*</span></label>
                                <div class="color-input-group">
                                    <input type="text" name="{{ $field }}" id="txt-{{ $field }}" class="form-control" value="{{ $val }}">
                                    <input type="color" data-text-id="txt-{{ $field }}" value="{{ $val }}" oninput="document.getElementById('txt-{{ $field }}').value=this.value">
                                </div>
                            </div>
                            @endforeach

                            @php
                                $selects = [
                                    ['display_font', 'Heading Font', ['cormorant' => 'Cormorant Garamond', 'playfair' => 'Playfair Display', 'lora' => 'Lora', 'merriweather' => 'Merriweather']],
                                    ['body_font', 'Body Font', ['jakarta' => 'Plus Jakarta Sans', 'dm-sans' => 'DM Sans', 'inter' => 'Inter', 'outfit' => 'Outfit']],
                                    ['nav_style', 'Navigation Style', ['two-tier' => 'Two-tier school style', 'solid' => 'Solid compact', 'glass' => 'Glass overlay']],
                                    ['hero_style', 'Hero Layout', ['centered' => 'Centered editorial', 'left' => 'Left aligned', 'split' => 'Split text/media']],
                                    ['animation_style', 'Animation Style', ['elegant' => 'Elegant reveal', 'float' => 'Floating motion', 'reveal' => 'Clean reveal', 'none' => 'No animation']],
                                    ['particle_style', 'Particle Style', ['stars' => 'Subtle stars', 'geometric' => 'Geometric dots', 'bubbles' => 'Soft bubbles', 'none' => 'None']],
                                    ['section_shape', 'Section Shape', ['clean' => 'Clean bands', 'soft' => 'Soft rounded', 'wave' => 'Wave separators']],
                                    ['card_style', 'Card Style', ['lift' => 'Lift on hover', 'glass' => 'Glass cards', 'bordered' => 'Bordered', 'flat' => 'Flat']],
                                ];
                            @endphp
                            @foreach($selects as [$field, $label, $options])
                                <div style="display:grid;grid-template-columns:200px 1fr;align-items:center;gap:10px;">
                                    <label class="form-label" style="margin:0;">{{ $label }}</label>
                                    <div class="form-select-wrap">
                                        <select name="{{ $field }}" class="form-control">
                                            @foreach($options as $value => $optionLabel)
                                                <option value="{{ $value }}" {{ old($field, $settings[$field] ?? array_key_first($options)) === $value ? 'selected' : '' }}>{{ $optionLabel }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            @endforeach

                            <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:10px;">
                                @foreach([
                                    ['button_radius', 'Button Radius', 10, 0, 40],
                                    ['card_radius', 'Card Radius', 14, 0, 40],
                                    ['section_spacing', 'Section Spacing', 96, 40, 180],
                                ] as [$field, $label, $default, $min, $max])
                                    <div>
                                        <label class="form-label">{{ $label }}</label>
                                        <input type="number" name="{{ $field }}" class="form-control"
                                               value="{{ old($field, $settings[$field] ?? $default) }}" min="{{ $min }}" max="{{ $max }}">
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Announcement Bar --}}
                <div class="form-row-label" style="align-items:start;">
                    <label>Announcement Bar</label>
                    <div style="display:grid;gap:10px;">
                        <div class="radio-group">
                            <label class="radio-item">
                                <input type="radio" name="show_announcement_bar" value="enabled"
                                    {{ ($settings['show_announcement_bar'] ?? 'disabled') === 'enabled' ? 'checked' : '' }}>
                                <span class="radio-dot"></span><label>Show</label>
                            </label>
                            <label class="radio-item">
                                <input type="radio" name="show_announcement_bar" value="disabled"
                                    {{ ($settings['show_announcement_bar'] ?? 'disabled') === 'disabled' ? 'checked' : '' }}>
                                <label>Hide</label>
                            </label>
                        </div>
                        <input type="text" name="announcement_text" class="form-control"
                               placeholder="Admissions open for 2026-27"
                               value="{{ old('announcement_text', $settings['announcement_text'] ?? '') }}">
                        <input type="text" name="announcement_url" class="form-control"
                               placeholder="/admissions or https://..."
                               value="{{ old('announcement_url', $settings['announcement_url'] ?? '') }}">
                    </div>
                </div>

                {{-- Mobile No --}}
                <div class="form-row-label">
                    <label>Mobile No <span class="req">*</span></label>
                    <input type="text" name="mobile_no" class="form-control"
                           value="{{ old('mobile_no', $settings['mobile_no'] ?? '') }}">
                </div>

                {{-- Email --}}
                <div class="form-row-label">
                    <label>Email <span class="req">*</span></label>
                    <input type="email" name="email" class="form-control"
                           value="{{ old('email', $settings['email'] ?? '') }}">
                </div>

                {{-- Fax --}}
                <div class="form-row-label">
                    <label>Fax <span class="req">*</span></label>
                    <input type="text" name="fax" class="form-control"
                           value="{{ old('fax', $settings['fax'] ?? '') }}">
                </div>

                {{-- Footer About Text --}}
                <div class="form-row-label">
                    <label>Footer About Text <span class="req">*</span></label>
                    <textarea name="footer_about_text" class="form-control" rows="4">{{ old('footer_about_text', $settings['footer_about_text'] ?? '') }}</textarea>
                </div>

                {{-- Copyright Text --}}
                <div class="form-row-label">
                    <label>Copyright Text <span class="req">*</span></label>
                    <textarea name="copyright_text" class="form-control" rows="3">{{ old('copyright_text', $settings['copyright_text'] ?? '') }}</textarea>
                </div>

                {{-- Social URLs --}}
                @php
                $socials = [
                    ['facebook_url',  'Facebook Url'],
                    ['twitter_url',   'Twitter Url'],
                    ['youtube_url',   'Youtube Url'],
                    ['google_plus_url','Google Plus'],
                    ['linkedin_url',  'Linkedin Url'],
                    ['pinterest_url', 'Pinterest Url'],
                    ['instagram_url', 'Instagram Url'],
                ];
                @endphp
                @foreach($socials as [$field, $label])
                <div class="form-row-label">
                    <label>{{ $label }}</label>
                    <input type="url" name="{{ $field }}" class="form-control"
                           value="{{ old($field, $settings[$field] ?? '') }}">
                </div>
                @endforeach

                {{-- Save --}}
                <div class="save-row">
                    <button type="submit" class="btn btn-save">
                        <i class="fas fa-circle-plus btn-icon"></i> Save
                    </button>
                </div>

            </div>
        </div>
    </form>

</div>
@endsection

@push('scripts')
<script>
function previewImg(input, previewId) {
    const file = input.files[0];
    if (!file) return;
    const reader = new FileReader();
    reader.onload = e => {
        const img = document.getElementById(previewId);
        img.src = e.target.result;
        img.style.display = 'block';
        // Also update the upload box if it exists
        const box = input.closest('div').querySelector('.img-upload-box');
        if (box) {
            box.innerHTML = '<img src="' + e.target.result + '" style="max-height:60px;max-width:160px;object-fit:contain;">';
        }
    };
    reader.readAsDataURL(file);
}

document.addEventListener('DOMContentLoaded', function () {
    const embed = document.getElementById('map-embed-input');
    const address = document.getElementById('map-address-input');
    const preview = document.getElementById('map-preview');
    if (!embed || !preview) return;

    function renderMapPreview() {
        const html = embed.value.trim();
        if (html && html.toLowerCase().includes('<iframe')) {
            preview.innerHTML = html;
            const iframe = preview.querySelector('iframe');
            if (iframe) {
                iframe.style.width = '100%';
                iframe.style.height = '100%';
                iframe.style.border = '0';
                iframe.loading = 'lazy';
            }
            return;
        }

        preview.innerHTML =
            '<div><i class="fas fa-location-dot" style="font-size:28px;color:var(--fe-accent);display:block;margin-bottom:10px;"></i>' +
            '<strong style="color:var(--fe-text);">{{ addslashes($settings['school_name'] ?? $settings['cms_title'] ?? tenant('name')) }}</strong>' +
            '<p style="margin:6px 0 0;">' + (address?.value || 'Add Google Maps embed to preview location.') + '</p></div>';
    }

    embed.addEventListener('input', renderMapPreview);
    address?.addEventListener('input', renderMapPreview);
    renderMapPreview();
});
</script>
@endpush
