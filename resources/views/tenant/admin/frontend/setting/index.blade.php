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

                {{-- Google Analytics --}}
                <div class="form-row-label">
                    <label>Google Analytics</label>
                    <textarea name="google_analytics" class="form-control" rows="3">{{ old('google_analytics', $settings['google_analytics'] ?? '') }}</textarea>
                </div>

                {{-- Theme --}}
                <div class="form-row-label" style="align-items:start;">
                    <label>Theme <span class="req">*</span></label>
                    <div class="theme-box">
                        <div class="theme-title">Theme Options</div>
                        <div style="display:grid;gap:10px;">
                            @php
                            $themeFields = [
                                ['primary_color',        'Primary Color'],
                                ['menu_bg_color',        'Menu BG Color'],
                                ['button_hover_color',   'Button Hover Color'],
                                ['text_color',           'Text Color'],
                                ['text_secondary_color', 'Text Secondary Color'],
                                ['footer_bg_color',      'Footer BG Color'],
                                ['footer_text_color',    'Footer Text Color'],
                                ['copyright_bg_color',   'Copyright BG Color'],
                                ['copyright_text_color', 'Copyright Text Color'],
                            ];
                            $defaults = [
                                'primary_color'=>'#ff685c','menu_bg_color'=>'#fff','button_hover_color'=>'#f04133',
                                'text_color'=>'#252525','text_secondary_color'=>'#383838','footer_bg_color'=>'#383838',
                                'footer_text_color'=>'#8d8d8d','copyright_bg_color'=>'#262626','copyright_text_color'=>'#8d8d8d',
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

                            {{-- Border Radius --}}
                            <div style="display:grid;grid-template-columns:200px 1fr;align-items:center;gap:10px;">
                                <label class="form-label" style="margin:0;">Border Radius <span class="req">*</span></label>
                                <input type="number" name="border_radius" class="form-control" style="max-width:180px;"
                                       value="{{ old('border_radius', $settings['border_radius'] ?? 0) }}" min="0" max="50">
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
</script>
@endpush
