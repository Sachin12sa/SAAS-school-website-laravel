@extends('central.superadmin.layouts.app')
@section('heading', 'Platform Settings')
@section('subheading', 'Global configuration for Shikshara SaaS')

@section('content')
    <div class="max-w-3xl">
        <form method="POST" action="{{ route('superadmin.settings.update') }}">
            @csrf

            {{-- General --}}
            <div class="rounded-xl p-6 mb-5" style="background:#262723;border:1px solid rgba(241,239,232,.10)">
                <h2 class="font-head text-sm font-semibold mb-5 pb-4"
                    style="color:#F1EFE8;border-bottom:1px solid rgba(241,239,232,.10)">General Settings</h2>
                <div class="space-y-4">
                    @foreach ([['auto_approve_subscription', 'Automatic Subscription Approval', ['yes' => 'Yes', 'no' => 'No']], ['google_captcha_status', 'Google Captcha Status', ['enable' => 'Enable', 'disable' => 'Disable']]] as [$key, $label, $opts])
                        <div class="grid grid-cols-2 gap-5 items-center">
                            <label class="font-mono text-[10px] uppercase tracking-widest"
                                style="color:#A7A59D">{{ $label }} <span style="color:#ff4d4d">*</span></label>
                            <select name="{{ $key }}" class="w-full px-4 py-2.5 rounded-xl text-sm outline-none"
                                style="background:#1D1D1B;border:1px solid rgba(241,239,232,.12);color:#F1EFE8"
                                onfocus="this.style.borderColor='rgba(45,106,79,.55)'"
                                onblur="this.style.borderColor='rgba(241,239,232,.12)'">
                                @foreach ($opts as $v => $l)
                                    <option value="{{ $v }}"
                                        {{ ($settings[$key] ?? '') === $v ? 'selected' : '' }}>{{ $l }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Offline Payments --}}
            <div class="rounded-xl p-6 mb-5" style="background:#262723;border:1px solid rgba(241,239,232,.10)">
                <h2 class="font-head text-sm font-semibold mb-5 pb-4"
                    style="color:#F1EFE8;border-bottom:1px solid rgba(241,239,232,.10)">Offline Payments Setting</h2>
                <div class="grid grid-cols-2 gap-5 items-center">
                    <label class="font-mono text-[10px] uppercase tracking-widest" style="color:#A7A59D">Offline Payments
                        <span style="color:#ff4d4d">*</span></label>
                    <select name="offline_payments" class="w-full px-4 py-2.5 rounded-xl text-sm outline-none"
                        style="background:#1D1D1B;border:1px solid rgba(241,239,232,.12);color:#F1EFE8"
                        onfocus="this.style.borderColor='rgba(45,106,79,.55)'"
                        onblur="this.style.borderColor='rgba(241,239,232,.12)'">
                        <option value="enabled"
                            {{ ($settings['offline_payments'] ?? '') === 'enabled' ? 'selected' : '' }}>Enabled</option>
                        <option value="disabled"
                            {{ ($settings['offline_payments'] ?? '') === 'disabled' ? 'selected' : '' }}>Disabled</option>
                    </select>
                </div>
            </div>

            {{-- Dashboard Alert --}}
            <div class="rounded-xl p-6 mb-5" style="background:#262723;border:1px solid rgba(241,239,232,.10)">
                <h2 class="font-head text-sm font-semibold mb-5 pb-4"
                    style="color:#F1EFE8;border-bottom:1px solid rgba(241,239,232,.10)">Dashboard Alert Settings</h2>
                <div class="space-y-4">
                    <div class="grid grid-cols-2 gap-5 items-center">
                        <label class="font-mono text-[10px] uppercase tracking-widest" style="color:#A7A59D">Expired Alert
                            <span style="color:#ff4d4d">*</span></label>
                        <select name="expired_alert" class="w-full px-4 py-2.5 rounded-xl text-sm outline-none"
                            style="background:#1D1D1B;border:1px solid rgba(241,239,232,.12);color:#F1EFE8"
                            onfocus="this.style.borderColor='rgba(45,106,79,.55)'"
                            onblur="this.style.borderColor='rgba(241,239,232,.12)'">
                            <option value="yes" {{ ($settings['expired_alert'] ?? '') === 'yes' ? 'selected' : '' }}>Yes
                            </option>
                            <option value="no" {{ ($settings['expired_alert'] ?? '') === 'no' ? 'selected' : '' }}>No
                            </option>
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-5 items-center">
                        <label class="font-mono text-[10px] uppercase tracking-widest" style="color:#A7A59D">Expired Alert
                            Days <span style="color:#ff4d4d">*</span></label>
                        <input type="number" name="expired_alert_days" value="{{ $settings['expired_alert_days'] ?? 7 }}"
                            min="1" class="w-full px-4 py-2.5 rounded-xl text-sm outline-none"
                            style="background:#1D1D1B;border:1px solid rgba(241,239,232,.12);color:#F1EFE8"
                            onfocus="this.style.borderColor='rgba(45,106,79,.55)'"
                            onblur="this.style.borderColor='rgba(241,239,232,.12)'">
                    </div>
                    @foreach ([['expired_reminder_message', 'Expired Reminder Message', 'Your school subscription will expire in {days} days.'], ['expired_message', 'Expired Message', 'Your school subscription has already expired. Please renew.']] as [$key, $label, $placeholder])
                        <div>
                            <label class="block font-mono text-[10px] uppercase tracking-widest mb-2"
                                style="color:#A7A59D">{{ $label }} <span style="color:#ff4d4d">*</span></label>
                            <textarea name="{{ $key }}" rows="2" placeholder="{{ $placeholder }}"
                                class="w-full px-4 py-2.5 rounded-xl text-sm outline-none resize-none"
                                style="background:#1D1D1B;border:1px solid rgba(241,239,232,.12);color:#F1EFE8"
                                onfocus="this.style.borderColor='rgba(45,106,79,.55)'" onblur="this.style.borderColor='rgba(241,239,232,.12)'">{{ $settings[$key] ?? $placeholder }}</textarea>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- SEO --}}
            <div class="rounded-xl p-6 mb-5" style="background:#262723;border:1px solid rgba(241,239,232,.10)">
                <h2 class="font-head text-sm font-semibold mb-5 pb-4"
                    style="color:#F1EFE8;border-bottom:1px solid rgba(241,239,232,.10)">SEO</h2>
                <div class="space-y-4">
                    <div>
                        <label class="block font-mono text-[10px] uppercase tracking-widest mb-2" style="color:#A7A59D">Site
                            Title <span style="color:#ff4d4d">*</span></label>
                        <input type="text" name="site_title" value="{{ $settings['site_title'] ?? '' }}"
                            class="w-full px-4 py-2.5 rounded-xl text-sm outline-none"
                            style="background:#1D1D1B;border:1px solid rgba(241,239,232,.12);color:#F1EFE8"
                            onfocus="this.style.borderColor='rgba(45,106,79,.55)'"
                            onblur="this.style.borderColor='rgba(241,239,232,.12)'">
                    </div>
                    <div>
                        <label class="block font-mono text-[10px] uppercase tracking-widest mb-2" style="color:#A7A59D">Meta
                            Keywords</label>
                        <input type="text" name="meta_keywords" value="{{ $settings['meta_keywords'] ?? '' }}"
                            class="w-full px-4 py-2.5 rounded-xl text-sm outline-none"
                            style="background:#1D1D1B;border:1px solid rgba(241,239,232,.12);color:#F1EFE8"
                            onfocus="this.style.borderColor='rgba(45,106,79,.55)'"
                            onblur="this.style.borderColor='rgba(241,239,232,.12)'">
                    </div>
                    <div>
                        <label class="block font-mono text-[10px] uppercase tracking-widest mb-2" style="color:#A7A59D">Meta
                            Description</label>
                        <textarea name="meta_description" rows="2" class="w-full px-4 py-2.5 rounded-xl text-sm outline-none resize-none"
                            style="background:#1D1D1B;border:1px solid rgba(241,239,232,.12);color:#F1EFE8"
                            onfocus="this.style.borderColor='rgba(45,106,79,.55)'" onblur="this.style.borderColor='rgba(241,239,232,.12)'">{{ $settings['meta_description'] ?? '' }}</textarea>
                    </div>
                </div>
            </div>

            {{-- Admin Theme --}}
            <div class="rounded-xl p-6 mb-5" style="background:#262723;border:1px solid rgba(241,239,232,.10)">
                <h2 class="font-head text-sm font-semibold mb-2"
                    style="color:#F1EFE8">Admin Theme Colors</h2>
                <p class="font-mono text-[10px] mb-5" style="color:#A7A59D">
                    Controls the tenant admin sidebar, navbar accents, active states, and shared brand variables for light and dark mode.
                </p>

                @php
                    $themeFields = [
                        'Light Mode' => [
                            ['admin_theme_light_primary', 'Primary Green', '#2D6A4F'],
                            ['admin_theme_light_accent', 'Accent Marigold', '#F5A623'],
                            ['admin_theme_light_success', 'Success Teal', '#1D9E75'],
                            ['admin_theme_light_sidebar', 'Sidebar Base', '#1B5E3F'],
                            ['admin_theme_light_bg', 'Page Background', '#F1EFE8'],
                        ],
                        'Dark Mode' => [
                            ['admin_theme_dark_primary', 'Primary Green', '#2D6A4F'],
                            ['admin_theme_dark_accent', 'Accent Marigold', '#F5A623'],
                            ['admin_theme_dark_success', 'Success Teal', '#1D9E75'],
                            ['admin_theme_dark_sidebar', 'Sidebar Base', '#1D1D1B'],
                            ['admin_theme_dark_bg', 'Page Background', '#1D1D1B'],
                        ],
                    ];
                @endphp

                <div class="grid md:grid-cols-2 gap-5">
                    @foreach($themeFields as $modeLabel => $fields)
                        <div class="rounded-xl p-4" style="background:#1D1D1B;border:1px solid rgba(241,239,232,.10)">
                            <div class="font-mono text-[10px] uppercase tracking-widest mb-3" style="color:#A7A59D">{{ $modeLabel }}</div>
                            <div class="space-y-3">
                                @foreach($fields as [$key, $label, $fallback])
                                    @php $value = old($key, $settings[$key] ?? $fallback); @endphp
                                    <label class="grid grid-cols-[1fr_auto] gap-3 items-center">
                                        <span>
                                            <span class="block font-mono text-[10px] uppercase tracking-widest mb-1" style="color:#A7A59D">{{ $label }}</span>
                                            <input type="text" name="{{ $key }}" value="{{ $value }}" pattern="#[0-9A-Fa-f]{6}"
                                                class="w-full px-3 py-2 rounded-lg text-xs font-mono outline-none"
                                                style="background:#262723;border:1px solid rgba(241,239,232,.12);color:#F1EFE8"
                                                onfocus="this.style.borderColor='rgba(45,106,79,.55)'"
                                                onblur="this.style.borderColor='rgba(241,239,232,.12)'">
                                        </span>
                                        <input type="color" value="{{ $value }}"
                                            oninput="this.closest('label').querySelector('input[type=text]').value=this.value.toUpperCase()"
                                            class="h-10 w-12 rounded-lg border-0 bg-transparent cursor-pointer">
                                    </label>
                                    @error($key)<p class="text-xs text-red-400">{{ $message }}</p>@enderror
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Google Analytics --}}
            <div class="rounded-xl p-6 mb-6" style="background:#262723;border:1px solid rgba(241,239,232,.10)">
                <h2 class="font-head text-sm font-semibold mb-5 pb-4"
                    style="color:#F1EFE8;border-bottom:1px solid rgba(241,239,232,.10)">Google Analytics</h2>
                <textarea name="google_analytics" rows="3" placeholder="Paste your GA4 script or Measurement ID here..."
                    class="w-full px-4 py-2.5 rounded-xl text-sm outline-none resize-none font-mono"
                    style="background:#1D1D1B;border:1px solid rgba(241,239,232,.12);color:#F1EFE8"
                    onfocus="this.style.borderColor='rgba(45,106,79,.55)'" onblur="this.style.borderColor='rgba(241,239,232,.12)'">{{ $settings['google_analytics'] ?? '' }}</textarea>
            </div>

            <div class="flex justify-end">
                <button type="submit" class="px-8 py-2.5 rounded-xl text-xs font-semibold"
                    style="background:#2D6A4F;color:#F1EFE8" onmouseover="this.style.opacity='.9'"
                    onmouseout="this.style.opacity='1'">
                    Save Settings
                </button>
            </div>
        </form>
    </div>
@endsection
