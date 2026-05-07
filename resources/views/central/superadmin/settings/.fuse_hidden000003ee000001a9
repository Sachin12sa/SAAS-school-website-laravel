@extends('central.superadmin.layouts.app')
@section('heading', 'Platform Settings')
@section('subheading', 'Global configuration for VidyaSetu SaaS')

@section('content')
    <div class="max-w-3xl">
        <form method="POST" action="{{ route('superadmin.settings.update') }}">
            @csrf

            {{-- General --}}
            <div class="rounded-xl p-6 mb-5" style="background:#111118;border:1px solid rgba(255,255,255,.07)">
                <h2 class="font-head text-sm font-semibold mb-5 pb-4"
                    style="color:#e8e8f0;border-bottom:1px solid rgba(255,255,255,.07)">General Settings</h2>
                <div class="space-y-4">
                    @foreach ([['auto_approve_subscription', 'Automatic Subscription Approval', ['yes' => 'Yes', 'no' => 'No']], ['google_captcha_status', 'Google Captcha Status', ['enable' => 'Enable', 'disable' => 'Disable']]] as [$key, $label, $opts])
                        <div class="grid grid-cols-2 gap-5 items-center">
                            <label class="font-mono text-[10px] uppercase tracking-widest"
                                style="color:#6b6b80">{{ $label }} <span style="color:#ff4d4d">*</span></label>
                            <select name="{{ $key }}" class="w-full px-4 py-2.5 rounded-xl text-sm outline-none"
                                style="background:#0a0a0f;border:1px solid rgba(255,255,255,.1);color:#e8e8f0"
                                onfocus="this.style.borderColor='rgba(0,212,160,.4)'"
                                onblur="this.style.borderColor='rgba(255,255,255,.1)'">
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
            <div class="rounded-xl p-6 mb-5" style="background:#111118;border:1px solid rgba(255,255,255,.07)">
                <h2 class="font-head text-sm font-semibold mb-5 pb-4"
                    style="color:#e8e8f0;border-bottom:1px solid rgba(255,255,255,.07)">Offline Payments Setting</h2>
                <div class="grid grid-cols-2 gap-5 items-center">
                    <label class="font-mono text-[10px] uppercase tracking-widest" style="color:#6b6b80">Offline Payments
                        <span style="color:#ff4d4d">*</span></label>
                    <select name="offline_payments" class="w-full px-4 py-2.5 rounded-xl text-sm outline-none"
                        style="background:#0a0a0f;border:1px solid rgba(255,255,255,.1);color:#e8e8f0"
                        onfocus="this.style.borderColor='rgba(0,212,160,.4)'"
                        onblur="this.style.borderColor='rgba(255,255,255,.1)'">
                        <option value="enabled"
                            {{ ($settings['offline_payments'] ?? '') === 'enabled' ? 'selected' : '' }}>Enabled</option>
                        <option value="disabled"
                            {{ ($settings['offline_payments'] ?? '') === 'disabled' ? 'selected' : '' }}>Disabled</option>
                    </select>
                </div>
            </div>

            {{-- Dashboard Alert --}}
            <div class="rounded-xl p-6 mb-5" style="background:#111118;border:1px solid rgba(255,255,255,.07)">
                <h2 class="font-head text-sm font-semibold mb-5 pb-4"
                    style="color:#e8e8f0;border-bottom:1px solid rgba(255,255,255,.07)">Dashboard Alert Settings</h2>
                <div class="space-y-4">
                    <div class="grid grid-cols-2 gap-5 items-center">
                        <label class="font-mono text-[10px] uppercase tracking-widest" style="color:#6b6b80">Expired Alert
                            <span style="color:#ff4d4d">*</span></label>
                        <select name="expired_alert" class="w-full px-4 py-2.5 rounded-xl text-sm outline-none"
                            style="background:#0a0a0f;border:1px solid rgba(255,255,255,.1);color:#e8e8f0"
                            onfocus="this.style.borderColor='rgba(0,212,160,.4)'"
                            onblur="this.style.borderColor='rgba(255,255,255,.1)'">
                            <option value="yes" {{ ($settings['expired_alert'] ?? '') === 'yes' ? 'selected' : '' }}>Yes
                            </option>
                            <option value="no" {{ ($settings['expired_alert'] ?? '') === 'no' ? 'selected' : '' }}>No
                            </option>
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-5 items-center">
                        <label class="font-mono text-[10px] uppercase tracking-widest" style="color:#6b6b80">Expired Alert
                            Days <span style="color:#ff4d4d">*</span></label>
                        <input type="number" name="expired_alert_days" value="{{ $settings['expired_alert_days'] ?? 7 }}"
                            min="1" class="w-full px-4 py-2.5 rounded-xl text-sm outline-none"
                            style="background:#0a0a0f;border:1px solid rgba(255,255,255,.1);color:#e8e8f0"
                            onfocus="this.style.borderColor='rgba(0,212,160,.4)'"
                            onblur="this.style.borderColor='rgba(255,255,255,.1)'">
                    </div>
                    @foreach ([['expired_reminder_message', 'Expired Reminder Message', 'Your school subscription will expire in {days} days.'], ['expired_message', 'Expired Message', 'Your school subscription has already expired. Please renew.']] as [$key, $label, $placeholder])
                        <div>
                            <label class="block font-mono text-[10px] uppercase tracking-widest mb-2"
                                style="color:#6b6b80">{{ $label }} <span style="color:#ff4d4d">*</span></label>
                            <textarea name="{{ $key }}" rows="2" placeholder="{{ $placeholder }}"
                                class="w-full px-4 py-2.5 rounded-xl text-sm outline-none resize-none"
                                style="background:#0a0a0f;border:1px solid rgba(255,255,255,.1);color:#e8e8f0"
                                onfocus="this.style.borderColor='rgba(0,212,160,.4)'" onblur="this.style.borderColor='rgba(255,255,255,.1)'">{{ $settings[$key] ?? $placeholder }}</textarea>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- SEO --}}
            <div class="rounded-xl p-6 mb-5" style="background:#111118;border:1px solid rgba(255,255,255,.07)">
                <h2 class="font-head text-sm font-semibold mb-5 pb-4"
                    style="color:#e8e8f0;border-bottom:1px solid rgba(255,255,255,.07)">SEO</h2>
                <div class="space-y-4">
                    <div>
                        <label class="block font-mono text-[10px] uppercase tracking-widest mb-2" style="color:#6b6b80">Site
                            Title <span style="color:#ff4d4d">*</span></label>
                        <input type="text" name="site_title" value="{{ $settings['site_title'] ?? '' }}"
                            class="w-full px-4 py-2.5 rounded-xl text-sm outline-none"
                            style="background:#0a0a0f;border:1px solid rgba(255,255,255,.1);color:#e8e8f0"
                            onfocus="this.style.borderColor='rgba(0,212,160,.4)'"
                            onblur="this.style.borderColor='rgba(255,255,255,.1)'">
                    </div>
                    <div>
                        <label class="block font-mono text-[10px] uppercase tracking-widest mb-2" style="color:#6b6b80">Meta
                            Keywords</label>
                        <input type="text" name="meta_keywords" value="{{ $settings['meta_keywords'] ?? '' }}"
                            class="w-full px-4 py-2.5 rounded-xl text-sm outline-none"
                            style="background:#0a0a0f;border:1px solid rgba(255,255,255,.1);color:#e8e8f0"
                            onfocus="this.style.borderColor='rgba(0,212,160,.4)'"
                            onblur="this.style.borderColor='rgba(255,255,255,.1)'">
                    </div>
                    <div>
                        <label class="block font-mono text-[10px] uppercase tracking-widest mb-2" style="color:#6b6b80">Meta
                            Description</label>
                        <textarea name="meta_description" rows="2" class="w-full px-4 py-2.5 rounded-xl text-sm outline-none resize-none"
                            style="background:#0a0a0f;border:1px solid rgba(255,255,255,.1);color:#e8e8f0"
                            onfocus="this.style.borderColor='rgba(0,212,160,.4)'" onblur="this.style.borderColor='rgba(255,255,255,.1)'">{{ $settings['meta_description'] ?? '' }}</textarea>
                    </div>
                </div>
            </div>

            {{-- Google Analytics --}}
            <div class="rounded-xl p-6 mb-6" style="background:#111118;border:1px solid rgba(255,255,255,.07)">
                <h2 class="font-head text-sm font-semibold mb-5 pb-4"
                    style="color:#e8e8f0;border-bottom:1px solid rgba(255,255,255,.07)">Google Analytics</h2>
                <textarea name="google_analytics" rows="3" placeholder="Paste your GA4 script or Measurement ID here..."
                    class="w-full px-4 py-2.5 rounded-xl text-sm outline-none resize-none font-mono"
                    style="background:#0a0a0f;border:1px solid rgba(255,255,255,.1);color:#e8e8f0"
                    onfocus="this.style.borderColor='rgba(0,212,160,.4)'" onblur="this.style.borderColor='rgba(255,255,255,.1)'">{{ $settings['google_analytics'] ?? '' }}</textarea>
            </div>

            <div class="flex justify-end">
                <button type="submit" class="px-8 py-2.5 rounded-xl text-xs font-semibold"
                    style="background:#00d4a0;color:#0a0a0f" onmouseover="this.style.opacity='.9'"
                    onmouseout="this.style.opacity='1'">
                    Save Settings
                </button>
            </div>
        </form>
    </div>
@endsection
