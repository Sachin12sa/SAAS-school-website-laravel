@extends('tenant.sms.layouts.app')
@section('style')
@include('tenant.admin.frontend.layouts._styles')
<style>
.settings-tabbar{display:flex;gap:8px;flex-wrap:wrap;margin:0 0 14px;padding:10px;background:var(--fe-card);border:1px solid var(--fe-border);border-radius:14px}
.settings-tabbar button{border:1px solid transparent;background:transparent;color:var(--fe-text-m);border-radius:10px;padding:9px 13px;font-size:12px;font-weight:800;cursor:pointer}
.settings-tabbar button.active{background:var(--fe-accent);color:#fff;box-shadow:0 8px 18px rgba(13,27,46,.16)}
.settings-panel-note{display:none;margin:0 0 14px;color:var(--fe-text-m);font-size:12px}
.settings-panel-note.active{display:block}
</style>
@endsection
@section('page-title', 'Frontend')
@section('title', 'Website Settings')

@section('content')
<div style="padding:20px;">
    @php
        $activeTemplate = tenant('website_template') ?: ($settings['website_template'] ?? 'template_1');
        $admissionFieldGroups = [
            'Student Info' => [
                'first_name' => 'Student First Name',
                'last_name' => 'Student Last Name',
                'date_of_birth' => 'Date of Birth',
                'gender' => 'Gender',
                'nationality' => 'Nationality',
                'religion' => 'Religion',
                'address' => 'Permanent Address',
            ],
            'Guardian Info' => [
                'parent_name' => 'Parent / Guardian Name',
                'relationship' => 'Relationship',
                'parent_email' => 'Email Address',
                'parent_phone' => 'Phone Number',
                'occupation' => 'Occupation',
                'annual_income' => 'Annual Income',
            ],
            'Academic Details' => [
                'applying_for_class' => 'Class Applying For',
                'previous_school' => 'Previous School',
                'last_class' => 'Last Class / Grade',
                'message' => 'Additional Message',
            ],
        ];
        $admissionDefaultVisible = collect($admissionFieldGroups)->flatMap(fn ($fields) => array_keys($fields))->values()->all();
        $admissionDefaultRequired = ['first_name', 'date_of_birth', 'gender', 'parent_name', 'parent_email', 'parent_phone', 'applying_for_class'];
        $admissionVisibleRaw = json_decode($settings['admission_visible_fields'] ?? 'null', true);
        $admissionRequiredRaw = json_decode($settings['admission_required_fields'] ?? 'null', true);
        $admissionVisible = is_array($admissionVisibleRaw) ? $admissionVisibleRaw : $admissionDefaultVisible;
        $admissionRequired = is_array($admissionRequiredRaw) ? $admissionRequiredRaw : $admissionDefaultRequired;
    @endphp

    <form method="POST" action="{{ route('admin.frontend.setting.update') }}" enctype="multipart/form-data">
        @csrf

        @if(session('success'))
            <div style="display:flex;align-items:center;gap:10px;margin:0 0 14px;padding:12px 16px;border-radius:12px;background:#ecfdf5;border:1px solid #a7f3d0;color:#065f46;font-size:13.5px;font-weight:600;">
                <i class="fas fa-circle-check"></i> {{ session('success') }}
            </div>
        @endif

        @if($errors->any())
            <div style="margin:0 0 14px;padding:12px 16px;border-radius:12px;background:#fef2f2;border:1px solid #fecaca;color:#991b1b;font-size:13.5px;">
                <div style="display:flex;align-items:center;gap:10px;font-weight:700;margin-bottom:6px;">
                    <i class="fas fa-triangle-exclamation"></i> Please fix the following before saving:
                </div>
                <ul style="margin:0;padding-left:30px;">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="settings-tabbar" data-settings-tabs>
            <button type="button" class="active" data-settings-tab="identity"><i class="fas fa-school"></i> School Identity</button>
            <button type="button" data-settings-tab="branding"><i class="fas fa-image"></i> Logo & Media</button>
            @if($activeTemplate === 'template_2')
                <button type="button" data-settings-tab="theme"><i class="fas fa-wand-magic-sparkles"></i> Aurora Style</button>
            @else
                <button type="button" data-settings-tab="theme"><i class="fas fa-palette"></i> Colors & Fonts</button>
            @endif
            <button type="button" data-settings-tab="student"><i class="fas fa-id-card"></i> Student Tools</button>
            <button type="button" data-settings-tab="admissions"><i class="fas fa-clipboard-list"></i> Admissions Form</button>
            <button type="button" data-settings-tab="location"><i class="fas fa-location-dot"></i> Contact & Map</button>
            <button type="button" data-settings-tab="popup"><i class="fas fa-bullhorn"></i> Popup Banner</button>
            <button type="button" data-settings-tab="footer"><i class="fas fa-shoe-prints"></i> Footer</button>
            <button type="button" data-settings-tab="social"><i class="fas fa-share-nodes"></i> Social Media</button>
            <button type="button" data-settings-tab="analytics"><i class="fas fa-magnifying-glass-chart"></i> SEO & Scripts</button>
            <button type="button" data-settings-tab="security"><i class="fas fa-shield-halved"></i> Security & Legal</button>
        </div>

        {{-- ── Website Settings Card ── --}}
        <div class="card">
            <div class="card-header">
                <i class="fas fa-gear" style="color:var(--red);"></i>
                <span class="card-title">Website Settings</span>
            </div>
            <div class="card-body">
                <p class="settings-panel-note active" data-settings-note="identity">Basic website status, contact inbox, school hours, and address.</p>
                <p class="settings-panel-note" data-settings-note="branding">Logo, favicon, and announcement bar.</p>
                @if($activeTemplate === 'template_2')
                    <p class="settings-panel-note" data-settings-note="theme">Aurora color palette (HSL values), navbar style, height, and apply-button text for Template 2.</p>
                @else
                    <p class="settings-panel-note" data-settings-note="theme">Colors, fonts, navigation style, hero layout, animations, and spacing for Template 1.</p>
                @endif
                <p class="settings-panel-note" data-settings-note="student">Built-in SMS-powered public tools shown under the More menu.</p>
                <p class="settings-panel-note" data-settings-note="admissions">Control the three-step public application form, class choices, visible fields, and required fields.</p>
                <p class="settings-panel-note" data-settings-note="location">Public contact details and Google Maps live location preview.</p>
                <p class="settings-panel-note" data-settings-note="popup">Control the public popup banner, timing, buttons, and template-specific visual style.</p>
                <p class="settings-panel-note" data-settings-note="footer">Footer copy and copyright text without changing the footer design.</p>
                <p class="settings-panel-note" data-settings-note="social">Social links used by the website header/footer.</p>
                <p class="settings-panel-note" data-settings-note="analytics">Google Analytics or verification scripts.</p>
                <p class="settings-panel-note" data-settings-note="security">Cookie consent banner and legal page links shown on the public website.</p>

                {{-- CMS Title --}}
                <div class="form-row-label">
                    <label>CMS Title</label>
                    <input type="text" name="cms_title" class="form-control"
                           placeholder="{{ $settings['school_name'] ?? tenant('name') ?? 'Our School' }}"
                           value="{{ old('cms_title', $settings['cms_title'] ?? '') }}">
                </div>

                {{-- CMS URL Alias --}}
                <div class="form-row-label">
                    <label>CMS Url Alias <span style="color:var(--fe-text-m);font-weight:400;">(optional)</span></label>
                    <input type="text" name="cms_url_alias" class="form-control"
                           value="{{ old('cms_url_alias', $settings['cms_url_alias'] ?? '') }}">
                </div>

                {{-- Public Site Mode --}}
                <div class="form-row-label">
                    <label>Public Site Mode <span class="req">*</span></label>
                    <div class="radio-group">
                        <label class="radio-item">
                            <input type="radio" name="cms_frontend" value="enabled"
                                {{ ($settings['cms_frontend'] ?? 'disabled') === 'enabled' ? 'checked' : '' }}>
                            <span class="radio-dot"></span><label>Full Website</label>
                        </label>
                        <label class="radio-item">
                            <input type="radio" name="cms_frontend" value="disabled"
                                {{ ($settings['cms_frontend'] ?? 'disabled') !== 'enabled' ? 'checked' : '' }}>
                            <span class="radio-dot"></span><label>One-Page Landing</label>
                        </label>
                    </div>
                </div>
                <p class="settings-panel-note" style="display:block;margin:-6px 0 14px;color:#94a3b8;font-size:12.5px;">
                    <strong>Full Website</strong> shows your multi-page CMS site (requires the Website feature in your plan).
                    <strong>One-Page Landing</strong> shows a clean, auto-built single page with your school details and a portal login —
                    ideal if you don't need a full website.
                </p>

                {{-- One-page landing settings (used when Public Site Mode = One-Page Landing) --}}
                <div class="form-row-label">
                    <label>Landing Tagline</label>
                    <input type="text" name="landing_tagline" class="form-control" placeholder="Excellence in Education"
                           value="{{ old('landing_tagline', $settings['landing_tagline'] ?? '') }}">
                </div>
                <div class="form-row-label">
                    <label>Landing Intro</label>
                    <textarea name="landing_intro" class="form-control" rows="2"
                              placeholder="A short welcome line shown on your one-page landing">{{ old('landing_intro', $settings['landing_intro'] ?? '') }}</textarea>
                </div>
                <div class="form-row-label">
                    <label>Show Contact on Landing</label>
                    <div class="radio-group">
                        <label class="radio-item">
                            <input type="radio" name="landing_show_contact" value="enabled"
                                {{ ($settings['landing_show_contact'] ?? 'enabled') !== 'disabled' ? 'checked' : '' }}>
                            <span class="radio-dot"></span><label>Show</label>
                        </label>
                        <label class="radio-item">
                            <input type="radio" name="landing_show_contact" value="disabled"
                                {{ ($settings['landing_show_contact'] ?? '') === 'disabled' ? 'checked' : '' }}>
                            <span class="radio-dot"></span><label>Hide</label>
                        </label>
                    </div>
                </div>
                <div class="form-row-label">
                    <label>“Coming Soon” Ribbon</label>
                    <div class="radio-group">
                        <label class="radio-item">
                            <input type="radio" name="landing_coming_soon" value="enabled"
                                {{ ($settings['landing_coming_soon'] ?? '') === 'enabled' ? 'checked' : '' }}>
                            <span class="radio-dot"></span><label>On</label>
                        </label>
                        <label class="radio-item">
                            <input type="radio" name="landing_coming_soon" value="disabled"
                                {{ ($settings['landing_coming_soon'] ?? 'disabled') !== 'enabled' ? 'checked' : '' }}>
                            <span class="radio-dot"></span><label>Off</label>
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

                {{-- Admissions Form --}}
                <div class="form-row-label" style="align-items:start;">
                    <label>Admissions Form</label>
                    <div class="theme-box">
                        <div class="theme-title">Three-step application form</div>
                        <p style="margin:0 0 14px;color:var(--fe-text-m);font-size:12px;line-height:1.7;">
                            These settings control both Template 1 and Template 2 admissions. Required fields block moving to the next step and block final submit until completed.
                        </p>

                        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:14px;">
                            <div>
                                <label class="form-label">Academic Year</label>
                                <input type="text" name="admission_academic_year" class="form-control" value="{{ old('admission_academic_year', $settings['admission_academic_year'] ?? '2026-27') }}" placeholder="2026-27">
                            </div>
                            <div>
                                <label class="form-label">Class Options</label>
                                <input type="text" name="admission_class_options" class="form-control" value="{{ old('admission_class_options', $settings['admission_class_options'] ?? 'Grade 1|Grade 2|Grade 3|Grade 4|Grade 5|Grade 6|Grade 7|Grade 8|Grade 9|Grade 10|Grade 11|Grade 12') }}" placeholder="Grade 1|Grade 2|Grade 3">
                                <small class="text-muted">Separate choices with <strong>|</strong>.</small>
                            </div>
                        </div>

                        <div style="display:grid;gap:12px;margin-bottom:16px;">
                            <div>
                                <label class="form-label">Form Intro Text</label>
                                <textarea name="admission_intro" class="form-control" rows="3">{{ old('admission_intro', $settings['admission_intro'] ?? 'Complete this form to apply for admission. Our admissions team will contact you within 2-3 working days.') }}</textarea>
                            </div>
                            <div>
                                <label class="form-label">Success Message</label>
                                <textarea name="admission_success_message" class="form-control" rows="2">{{ old('admission_success_message', $settings['admission_success_message'] ?? 'Your application has been submitted successfully.') }}</textarea>
                            </div>
                        </div>

                        <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                            <div style="border:1px solid var(--fe-border);border-radius:14px;padding:14px;background:var(--fe-card);">
                                <div style="font-weight:900;color:var(--fe-text);margin-bottom:6px;">Visible Fields</div>
                                <p style="font-size:11px;color:var(--fe-text-m);margin:0 0 12px;">Choose what appears on the public application form.</p>
                                @foreach($admissionFieldGroups as $group => $fields)
                                    <div style="font-size:11px;font-weight:900;text-transform:uppercase;letter-spacing:.08em;color:var(--fe-accent);margin:12px 0 8px;">{{ $group }}</div>
                                    <div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px;">
                                        @foreach($fields as $key => $label)
                                            <label style="display:flex;align-items:center;gap:8px;border:1px solid var(--fe-border);border-radius:10px;padding:9px 10px;color:var(--fe-text-m);font-size:12px;">
                                                <input type="checkbox" name="admission_visible_fields[]" value="{{ $key }}" {{ in_array($key, $admissionVisible, true) ? 'checked' : '' }}>
                                                <span>{{ $label }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                @endforeach
                            </div>

                            <div style="border:1px solid var(--fe-border);border-radius:14px;padding:14px;background:var(--fe-card);">
                                <div style="font-weight:900;color:var(--fe-text);margin-bottom:6px;">Required Fields</div>
                                <p style="font-size:11px;color:var(--fe-text-m);margin:0 0 12px;">Required fields must be completed before next step or submit.</p>
                                @foreach($admissionFieldGroups as $group => $fields)
                                    <div style="font-size:11px;font-weight:900;text-transform:uppercase;letter-spacing:.08em;color:var(--fe-accent);margin:12px 0 8px;">{{ $group }}</div>
                                    <div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px;">
                                        @foreach($fields as $key => $label)
                                            <label style="display:flex;align-items:center;gap:8px;border:1px solid var(--fe-border);border-radius:10px;padding:9px 10px;color:var(--fe-text-m);font-size:12px;">
                                                <input type="checkbox" name="admission_required_fields[]" value="{{ $key }}" {{ in_array($key, $admissionRequired, true) ? 'checked' : '' }}>
                                                <span>{{ $label }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                @endforeach
                            </div>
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
                                <img src="{{ url(Storage::url($settings['logo'])) }}" alt="Logo">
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
                                <img src="{{ url(Storage::url($settings['fav_icon'])) }}" alt="Favicon">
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

                {{-- Theme — label keyed to 'theme' so JS tab routing picks it up --}}
                <div class="form-row-label" style="align-items:start;">
                    <label>{{ $activeTemplate === 'template_2' ? 'Aurora Style' : 'Colors & Fonts' }}</label>
                    <div class="theme-box">
                        {{-- Active template badge --}}
                        <div style="display:flex;align-items:center;gap:10px;margin-bottom:14px;padding:10px 14px;border-radius:10px;background:var(--fe-bg);border:1px solid var(--fe-border);">
                            @if($activeTemplate === 'template_2')
                                <span style="display:inline-flex;align-items:center;gap:6px;background:rgba(34,211,238,.12);color:#06b6d4;font-size:11px;font-weight:800;padding:5px 10px;border-radius:99px;border:1px solid rgba(34,211,238,.25);">
                                    <i class="fas fa-wand-magic-sparkles"></i> Template 2 — Premium Plus Aurora
                                </span>
                            @else
                                <span style="display:inline-flex;align-items:center;gap:6px;background:rgba(13,27,46,.08);color:var(--fe-text);font-size:11px;font-weight:800;padding:5px 10px;border-radius:99px;border:1px solid var(--fe-border);">
                                    <i class="fas fa-graduation-cap"></i> Template 1 — Premium School Website
                                </span>
                            @endif
                            <span style="font-size:11px;color:var(--fe-text-m);">Template is set by your super admin.</span>
                        </div>

                        <div style="display:grid;gap:10px;">
                            @if($activeTemplate === 'template_1')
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
                                    ['nav_variant', 'Navbar Design', ['classic' => 'Classic — two-tier with sub-bar', 'centered' => 'Centered — links with sub-labels', 'modern' => 'Modern — clean pill bar']],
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
                            @else
                                <div style="padding:12px;border:1px solid var(--fe-border);border-radius:12px;background:rgba(34,211,238,.06);color:var(--fe-text-m);font-size:12px;line-height:1.7;">
                                    Template 2 uses the Aurora visual system: 3D hero objects, orbit rings, glowing cards, and a dark premium layout. Use HSL values so one school can feel cyan, another violet, another emerald, without changing the template structure.
                                </div>

                                @php
                                    $plusFields = [
                                        ['plus_cyan_hsl', 'Aurora Cyan', '190 95% 55%'],
                                        ['plus_emerald_hsl', 'Aurora Emerald', '160 75% 50%'],
                                        ['plus_violet_hsl', 'Aurora Violet', '270 70% 45%'],
                                        ['plus_abyss_hsl', 'Abyss Background', '240 50% 4%'],
                                    ];
                                @endphp
                                @foreach($plusFields as [$field, $label, $default])
                                    @php $val = old($field, $settings[$field] ?? $default); @endphp
                                    <div style="display:grid;grid-template-columns:200px 1fr;align-items:center;gap:10px;">
                                        <label class="form-label" style="margin:0;">{{ $label }}</label>
                                        <div style="display:flex;gap:10px;align-items:center;">
                                            <span style="width:42px;height:42px;border-radius:12px;border:1px solid var(--fe-border);background:hsl({{ $val }});box-shadow:0 10px 24px hsla({{ $val }} / .24);"></span>
                                            <input type="text" name="{{ $field }}" class="form-control" value="{{ $val }}" placeholder="{{ $default }}">
                                        </div>
                                    </div>
                                @endforeach

                                @php
                                    $plusSelects = [
                                        ['plus_nav_style', 'Navbar Style', ['glass' => 'Glass aurora bar', 'solid' => 'Solid dark bar', 'minimal' => 'Minimal transparent']],
                                        ['plus_nav_density', 'Navbar Height', ['standard' => 'Standard', 'compact' => 'Compact', 'wide' => 'Wide cinematic']],
                                    ];
                                @endphp
                                @foreach($plusSelects as [$field, $label, $options])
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

                                <div style="display:grid;grid-template-columns:200px 1fr;align-items:center;gap:10px;">
                                    <label class="form-label" style="margin:0;">Apply Button</label>
                                    <div style="display:grid;grid-template-columns:180px 1fr;gap:10px;">
                                        <input type="text" name="plus_apply_label" class="form-control" value="{{ old('plus_apply_label', $settings['plus_apply_label'] ?? 'Apply Now') }}" placeholder="Apply Now">
                                        <input type="text" name="plus_apply_url" class="form-control" value="{{ old('plus_apply_url', $settings['plus_apply_url'] ?? '/admissions') }}" placeholder="/admissions">
                                    </div>
                                </div>
                                <p style="margin:0;color:var(--fe-text-m);font-size:11px;">
                                    Format example: <code>190 95% 55%</code>. Navbar links come from Navigation Menus. Hero animation comes from Page Heroes. Page content still comes from Homepage Blocks, Page Sections, and built-in feeds.
                                </p>
                            @endif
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

                {{-- Popup Banner --}}
                <div class="form-row-label" style="align-items:start;">
                    <label>Popup Banner</label>
                    <div class="theme-box">
                        <div class="theme-title">Admission / announcement popup</div>
                        <p style="margin:0 0 12px;color:var(--fe-text-m);font-size:12px;line-height:1.7;">
                            Use this for admissions, important notices, or campaign messages. It appears only on the public website when enabled.
                        </p>

                        <div style="display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;margin-bottom:14px;">
                            <div>
                                <label class="form-label">Status</label>
                                <div class="form-select-wrap">
                                    <select name="popup_enabled" class="form-control">
                                        <option value="disabled" {{ old('popup_enabled', $settings['popup_enabled'] ?? 'disabled') === 'disabled' ? 'selected' : '' }}>Hidden</option>
                                        <option value="enabled" {{ old('popup_enabled', $settings['popup_enabled'] ?? 'disabled') === 'enabled' ? 'selected' : '' }}>Visible</option>
                                    </select>
                                </div>
                            </div>
                            <div>
                                <label class="form-label">Visual Style</label>
                                <div class="form-select-wrap">
                                    <select name="popup_style" class="form-control">
                                        @php $popupDefaultStyle = $activeTemplate === 'template_2' ? 'aurora' : 'school'; @endphp
                                        @foreach(['school' => 'Template 1 school card', 'aurora' => 'Template 2 aurora glow', 'compact' => 'Compact notice'] as $value => $label)
                                            <option value="{{ $value }}" {{ old('popup_style', $settings['popup_style'] ?? $popupDefaultStyle) === $value ? 'selected' : '' }}>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div>
                                <label class="form-label">Frequency</label>
                                <div class="form-select-wrap">
                                    <select name="popup_frequency" class="form-control">
                                        @foreach(['once' => 'Once per visitor', 'session' => 'Once per browser session', 'always' => 'Every page load'] as $value => $label)
                                            <option value="{{ $value }}" {{ old('popup_frequency', $settings['popup_frequency'] ?? 'once') === $value ? 'selected' : '' }}>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div style="display:grid;grid-template-columns:150px 1fr 1fr;gap:12px;margin-bottom:14px;">
                            <div>
                                <label class="form-label">Delay Seconds</label>
                                <input type="number" name="popup_delay" class="form-control" min="0" max="30" value="{{ old('popup_delay', $settings['popup_delay'] ?? 1) }}">
                            </div>
                            <div>
                                <label class="form-label">Badge Text</label>
                                <input type="text" name="popup_badge" class="form-control" value="{{ old('popup_badge', $settings['popup_badge'] ?? 'Admissions Open') }}" placeholder="Admissions Open">
                            </div>
                            <div>
                                <label class="form-label">Feature Chips</label>
                                <input type="text" name="popup_features" class="form-control" value="{{ old('popup_features', $settings['popup_features'] ?? 'Grade 1 to +2|Expert Faculty|Boarding') }}" placeholder="Separate with |">
                            </div>
                        </div>

                        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:14px;">
                            <div>
                                <label class="form-label">Title</label>
                                <input type="text" name="popup_title" class="form-control" value="{{ old('popup_title', $settings['popup_title'] ?? 'Give Your Child the Gift of') }}" placeholder="Give Your Child the Gift of">
                            </div>
                            <div>
                                <label class="form-label">Highlighted Title</label>
                                <input type="text" name="popup_highlight" class="form-control" value="{{ old('popup_highlight', $settings['popup_highlight'] ?? 'Human Values') }}" placeholder="Human Values">
                            </div>
                        </div>

                        <div style="display:grid;gap:12px;margin-bottom:14px;">
                            <div>
                                <label class="form-label">Description</label>
                                <textarea name="popup_description" class="form-control" rows="3">{{ old('popup_description', $settings['popup_description'] ?? 'Enroll now for the new academic year. Limited seats available across all levels.') }}</textarea>
                            </div>
                        </div>

                        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:14px;">
                            <div>
                                <label class="form-label">Notice Label</label>
                                <input type="text" name="popup_notice_label" class="form-control" value="{{ old('popup_notice_label', $settings['popup_notice_label'] ?? 'Application Deadline') }}" placeholder="Application Deadline">
                            </div>
                            <div>
                                <label class="form-label">Notice Text</label>
                                <input type="text" name="popup_notice_text" class="form-control" value="{{ old('popup_notice_text', $settings['popup_notice_text'] ?? 'Limited seats available') }}" placeholder="Limited seats available">
                            </div>
                        </div>

                        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                            <div style="display:grid;grid-template-columns:180px 1fr;gap:10px;">
                                <input type="text" name="popup_primary_text" class="form-control" value="{{ old('popup_primary_text', $settings['popup_primary_text'] ?? 'Apply for Admission') }}" placeholder="Primary button">
                                <input type="text" name="popup_primary_url" class="form-control" value="{{ old('popup_primary_url', $settings['popup_primary_url'] ?? '/admissions') }}" placeholder="/admissions">
                            </div>
                            <div style="display:grid;grid-template-columns:180px 1fr;gap:10px;">
                                <input type="text" name="popup_secondary_text" class="form-control" value="{{ old('popup_secondary_text', $settings['popup_secondary_text'] ?? 'Learn More') }}" placeholder="Secondary button">
                                <input type="text" name="popup_secondary_url" class="form-control" value="{{ old('popup_secondary_url', $settings['popup_secondary_url'] ?? '/about') }}" placeholder="/about">
                            </div>
                        </div>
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

                @php
                    $footerDefaults = config('website_footer');
                @endphp

                {{-- Footer About Text --}}
                <div class="form-row-label">
                    <label>Footer About Text <span class="req">*</span></label>
                    <textarea name="footer_about_text" class="form-control" rows="4">{{ old('footer_about_text', $settings['footer_about_text'] ?? $footerDefaults['about_text']) }}</textarea>
                </div>

                <div class="form-row-label" style="align-items:start;">
                    <label>Dynamic Footer Content</label>
                    <div class="theme-box">
                        <div class="theme-title">Reusable on both templates</div>
                        <p style="margin:0 0 14px;color:var(--fe-text-m);font-size:12px;line-height:1.7;">
                            Add as much footer content as needed. Link groups use one line per column:
                            <code>Explore|About=/about|Admissions=/admissions</code>
                        </p>
                        <div style="display:grid;gap:12px;">
                            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                                <div>
                                    <label class="form-label">Small Badge</label>
                                    <input type="text" name="footer_badge_text" class="form-control"
                                           value="{{ old('footer_badge_text', $settings['footer_badge_text'] ?? $footerDefaults['badge_text']) }}"
                                           placeholder="Learning with purpose">
                                </div>
                                <div>
                                    <label class="form-label">CTA Button URL</label>
                                    <input type="text" name="footer_cta_url" class="form-control"
                                           value="{{ old('footer_cta_url', $settings['footer_cta_url'] ?? $footerDefaults['cta_url']) }}"
                                           placeholder="/admissions">
                                </div>
                            </div>
                            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                                <div>
                                    <label class="form-label">CTA Title</label>
                                    <input type="text" name="footer_cta_title" class="form-control"
                                           value="{{ old('footer_cta_title', $settings['footer_cta_title'] ?? $footerDefaults['cta_title']) }}"
                                           placeholder="Start the admission journey">
                                </div>
                                <div>
                                    <label class="form-label">CTA Button Label</label>
                                    <input type="text" name="footer_cta_label" class="form-control"
                                           value="{{ old('footer_cta_label', $settings['footer_cta_label'] ?? $footerDefaults['cta_label']) }}"
                                           placeholder="Apply Now">
                                </div>
                            </div>
                            <div>
                                <label class="form-label">CTA Text</label>
                                <textarea name="footer_cta_text" class="form-control" rows="2">{{ old('footer_cta_text', $settings['footer_cta_text'] ?? $footerDefaults['cta_text']) }}</textarea>
                            </div>
                            <div>
                                <label class="form-label">Footer Link Groups</label>
                                <textarea name="footer_link_groups" class="form-control" rows="5"
                                          placeholder="Explore|About=/about|Admissions=/admissions">{{ old('footer_link_groups', $settings['footer_link_groups'] ?? $footerDefaults['link_groups']) }}</textarea>
                                <small class="text-muted">One column per line. Start with the heading, then add <strong>Label=URL</strong> items separated by <strong>|</strong>.</small>
                            </div>
                            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                                <div>
                                    <label class="form-label">Footer Highlights</label>
                                    <textarea name="footer_highlights" class="form-control" rows="4"
                                              placeholder="Admissions open for 2026-27">{{ old('footer_highlights', $settings['footer_highlights'] ?? $footerDefaults['highlights']) }}</textarea>
                                    <small class="text-muted">One highlight per line.</small>
                                </div>
                                <div>
                                    <label class="form-label">Legal Links</label>
                                    <textarea name="footer_legal_links" class="form-control" rows="4"
                                              placeholder="Privacy Policy=/privacy-policy">{{ old('footer_legal_links', $settings['footer_legal_links'] ?? $footerDefaults['legal_links']) }}</textarea>
                                    <small class="text-muted">One <strong>Label=URL</strong> item per line.</small>
                                </div>
                            </div>
                        </div>
                    </div>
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

                {{-- ── Security & Legal ─────────────────────────────────────────── --}}
                {{-- Cookie Consent Enabled --}}
                <div class="form-row-label">
                    <label>Cookie Consent Banner</label>
                    <div>
                        <select name="cookie_consent_enabled" class="form-control" style="max-width:200px;">
                            <option value="disabled" @selected(($settings['cookie_consent_enabled'] ?? 'disabled') === 'disabled')>Disabled</option>
                            <option value="enabled" @selected(($settings['cookie_consent_enabled'] ?? '') === 'enabled')>Enabled</option>
                        </select>
                        <small class="text-muted d-block mt-1">Show a cookie consent banner on the public website.</small>
                    </div>
                </div>

                {{-- Cookie Consent Position --}}
                <div class="form-row-label">
                    <label>Banner Position</label>
                    <select name="cookie_consent_position" class="form-control" style="max-width:200px;">
                        <option value="bottom" @selected(($settings['cookie_consent_position'] ?? 'bottom') === 'bottom')>Bottom</option>
                        <option value="top" @selected(($settings['cookie_consent_position'] ?? '') === 'top')>Top</option>
                    </select>
                </div>

                {{-- Cookie Consent Style --}}
                <div class="form-row-label">
                    <label>Banner Style</label>
                    <select name="cookie_consent_style" class="form-control" style="max-width:200px;">
                        <option value="banner" @selected(($settings['cookie_consent_style'] ?? 'banner') === 'banner')>Banner (full-width bar)</option>
                        <option value="compact" @selected(($settings['cookie_consent_style'] ?? '') === 'compact')>Compact (small corner)</option>
                        <option value="modal" @selected(($settings['cookie_consent_style'] ?? '') === 'modal')>Modal (centered popup)</option>
                    </select>
                </div>

                {{-- Cookie Consent Title --}}
                <div class="form-row-label">
                    <label>Banner Title</label>
                    <input type="text" name="cookie_consent_title" class="form-control"
                           value="{{ old('cookie_consent_title', $settings['cookie_consent_title'] ?? 'We use cookies') }}"
                           placeholder="We use cookies" maxlength="120">
                </div>

                {{-- Cookie Consent Text --}}
                <div class="form-row-label">
                    <label>Banner Message</label>
                    <textarea name="cookie_consent_text" class="form-control" rows="3"
                              placeholder="We use cookies to improve your experience on our website. By accepting, you agree to our use of cookies.">{{ old('cookie_consent_text', $settings['cookie_consent_text'] ?? '') }}</textarea>
                </div>

                {{-- Accept button text --}}
                <div class="form-row-label">
                    <label>Accept Button Text</label>
                    <input type="text" name="cookie_consent_accept_text" class="form-control"
                           value="{{ old('cookie_consent_accept_text', $settings['cookie_consent_accept_text'] ?? 'Accept All') }}"
                           placeholder="Accept All" maxlength="60">
                </div>

                {{-- Show reject button --}}
                <div class="form-row-label">
                    <label>Show Reject Button</label>
                    <select name="cookie_consent_show_reject" class="form-control" style="max-width:200px;">
                        <option value="enabled" @selected(($settings['cookie_consent_show_reject'] ?? 'enabled') === 'enabled')>Yes</option>
                        <option value="disabled" @selected(($settings['cookie_consent_show_reject'] ?? '') === 'disabled')>No</option>
                    </select>
                </div>

                {{-- Reject button text --}}
                <div class="form-row-label">
                    <label>Reject Button Text</label>
                    <input type="text" name="cookie_consent_reject_text" class="form-control"
                           value="{{ old('cookie_consent_reject_text', $settings['cookie_consent_reject_text'] ?? 'Reject Non-Essential') }}"
                           placeholder="Reject Non-Essential" maxlength="60">
                </div>

                {{-- Privacy Policy URL --}}
                <div class="form-row-label">
                    <label>Privacy Policy URL</label>
                    <input type="text" name="privacy_policy_url" class="form-control"
                           value="{{ old('privacy_policy_url', $settings['privacy_policy_url'] ?? '/privacy') }}"
                           placeholder="/privacy" maxlength="300">
                    <small class="text-muted">Leave empty to hide the link in the banner.</small>
                </div>

                {{-- Terms URL --}}
                <div class="form-row-label">
                    <label>Terms & Conditions URL</label>
                    <input type="text" name="terms_url" class="form-control"
                           value="{{ old('terms_url', $settings['terms_url'] ?? '/terms') }}"
                           placeholder="/terms" maxlength="300">
                </div>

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
    const tabButtons = document.querySelectorAll('[data-settings-tab]');
    const notes = document.querySelectorAll('[data-settings-note]');
    const rows = document.querySelectorAll('.card-body > .form-row-label');
    const sectionMap = [
        ['student',   /Built-in Student Tools/i],
        ['admissions', /Admissions Form/i],
        // Theme tab: catches the template-aware label (either "Colors & Fonts" or "Aurora Style")
        ['theme',     /Colors & Fonts|Aurora Style/i],
        // Branding tab: logo, fav icon, announcement bar only (no theme controls)
        ['branding',  /Logo|Fav Icon|Announcement Bar/i],
        ['location',  /Google Map|Mobile No|^Email|Fax/i],
        ['popup',     /Popup Banner/i],
        ['footer',    /Footer About Text|Dynamic Footer Content|Copyright Text/i],
        ['social',    /Facebook|Twitter|Youtube|Google Plus|Linkedin|Pinterest|Instagram/i],
        ['analytics', /Google Analytics/i],
        ['security',  /Cookie Consent|Privacy Policy|Terms & Conditions|Banner Position|Banner Style|Banner Title|Banner Message|Accept Button|Reject Button/i],
    ];

    function rowSection(row) {
        const label = row.querySelector(':scope > label')?.textContent?.trim() || '';
        for (const [section, pattern] of sectionMap) {
            if (pattern.test(label)) return section;
        }
        return 'identity';
    }

    function activateSettingsTab(section) {
        tabButtons.forEach(btn => btn.classList.toggle('active', btn.dataset.settingsTab === section));
        notes.forEach(note => note.classList.toggle('active', note.dataset.settingsNote === section));
        rows.forEach(row => { row.style.display = rowSection(row) === section ? '' : 'none'; });
    }

    tabButtons.forEach(btn => btn.addEventListener('click', () => activateSettingsTab(btn.dataset.settingsTab)));
    activateSettingsTab('identity');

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
