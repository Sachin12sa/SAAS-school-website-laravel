@extends('tenant.sms.layouts.app')

@php
    $v = fn(string $key, mixed $default = '') => old($key, $settings[$key] ?? $default);
    $checked = fn(string $key, string $default = 'false') => $v($key, $default) === 'true';
    $loginBackgrounds = collect(json_decode($settings['login_background_images'] ?? '[]', true) ?: [])
        ->filter(fn ($path) => is_string($path) && $path !== '')
        ->values();
@endphp

@section('style')
    <style>
        .login-bg-toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            margin-bottom: 1rem;
        }

        .login-bg-note {
            max-width: 680px;
            color: #64748b;
            font-size: .9rem;
            margin: 0;
        }

        .login-bg-count {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 86px;
            border-radius: 999px;
            background: #ecfeff;
            color: #0e7490;
            font-weight: 700;
            padding: .42rem .8rem;
            white-space: nowrap;
        }

        .login-bg-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
            gap: .9rem;
            margin-bottom: 1rem;
        }

        .login-bg-thumb {
            position: relative;
            display: block;
            min-height: 112px;
            overflow: hidden;
            border: 1px solid #dbeafe;
            border-radius: 8px;
            background: #f8fafc;
        }

        .login-bg-thumb img {
            width: 100%;
            height: 132px;
            object-fit: cover;
            display: block;
        }

        .login-bg-remove {
            position: absolute;
            inset-inline: .55rem;
            bottom: .55rem;
            display: flex;
            align-items: center;
            gap: .45rem;
            border-radius: 7px;
            background: rgba(15, 23, 42, .78);
            color: #fff;
            font-size: .78rem;
            font-weight: 700;
            padding: .42rem .55rem;
            backdrop-filter: blur(10px);
        }

        .login-bg-empty {
            border: 1px dashed #bae6fd;
            border-radius: 8px;
            padding: 1.1rem;
            color: #64748b;
            background: linear-gradient(135deg, #f8fafc, #ecfeff);
            margin-bottom: 1rem;
        }

        @media (max-width: 575px) {
            .login-bg-toolbar { align-items: flex-start; flex-direction: column; }
            .login-bg-count { min-width: 0; }
        }
    </style>
@endsection

@section('content')
    <x-account.shell title="School Settings"
        subtitle="Configure school identity, account rules, communication limits, finance defaults, and portal behavior."
        icon="bi-gear-fill" accent="#0d9488" :back-url="route('admin.dashboard')">

        <form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data">
            @csrf

            <x-account.panel title="School Identity" icon="bi-bank2" accent="#0d9488" class="mb-4">
                    <div class="setting-grid">
                        <x-form-input name="school_name" label="School Name" :value="$v('school_name', tenant('name'))" required />
                        <x-form-input name="school_tagline" label="Tagline" :value="$v('school_tagline')" />
                        <x-form-input name="school_email" label="School Email" type="email" :value="$v('school_email')" />
                        <x-form-input name="school_phone" label="School Phone" :value="$v('school_phone')" />
                        <x-form-input name="school_address" label="School Address" :value="$v('school_address')" />
                        <x-form-select name="default_theme" label="Default Theme" :selected="$v('default_theme', 'system')"
                            :options="['system' => 'Follow Device', 'light' => 'Light', 'dark' => 'Dark']" />
                    </div>

                    <div class="row g-3 mt-1">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small text-secondary">Logo</label>
                            @if ($v('logo'))
                                <div class="mb-2"><img src="{{ url(Storage::url($v('logo'))) }}" alt="Logo"
                                        style="height:44px;max-width:160px;object-fit:contain;"></div>
                            @endif
                            <input type="file" name="logo" class="form-control" accept="image/*">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small text-secondary">Favicon</label>
                            @if ($v('favicon'))
                                <div class="mb-2"><img src="{{ url(Storage::url($v('favicon'))) }}" alt="Favicon"
                                        style="height:32px;width:32px;object-fit:contain;"></div>
                            @endif
                            <input type="file" name="favicon" class="form-control" accept="image/*">
                        </div>
                    </div>
            </x-account.panel>

            <x-account.panel title="Login Background Images" icon="bi-images" accent="#0d9488" class="mb-4">
                <div class="login-bg-toolbar">
                    <p class="login-bg-note">
                        Upload school, classroom, books, activity, or campus photos. One image is selected randomly on every login page load.
                    </p>
                    <span class="login-bg-count">{{ $loginBackgrounds->count() }} / 10 images</span>
                </div>

                @if ($loginBackgrounds->isNotEmpty())
                    <div class="login-bg-grid">
                        @foreach ($loginBackgrounds as $path)
                            <label class="login-bg-thumb">
                                <img src="{{ url(Storage::url($path)) }}" alt="Login background image">
                                <span class="login-bg-remove">
                                    <input type="checkbox" name="remove_login_background_images[]" value="{{ $path }}">
                                    Remove
                                </span>
                            </label>
                        @endforeach
                    </div>
                @else
                    <div class="login-bg-empty">
                        No login background images yet. The current animated background will stay active until images are uploaded.
                    </div>
                @endif

                <div class="row g-3 align-items-end">
                    <div class="col-lg-8">
                        <label class="form-label fw-semibold small text-secondary">Add Background Images</label>
                        <input type="file" name="login_background_images[]" class="form-control" accept="image/jpeg,image/png,image/webp" multiple>
                        <div class="form-text">
                            JPG, PNG, or WebP. Keep up to 10 images total. Wide photos look best on desktop and mobile.
                        </div>
                        @error('login_background_images')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                        @error('login_background_images.*')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-lg-4 text-lg-end">
                        <span class="text-secondary small">
                            You can add {{ max(0, 10 - $loginBackgrounds->count()) }} more before removing old images.
                        </span>
                    </div>
                </div>
            </x-account.panel>

            <x-account.panel title="System Defaults" icon="bi-sliders" accent="#0d9488" class="mb-4">
                    <div class="setting-grid">
                        <x-form-input name="default_locale" label="Default Locale" :value="$v('default_locale', 'en')" />
                        <x-form-input name="timezone" label="Timezone" :value="$v('timezone', config('app.timezone'))" />
                        <x-form-input name="date_format" label="Date Format" :value="$v('date_format', 'd M Y')" />
                        <x-form-select name="calendar_system" label="Calendar System" :selected="$v('calendar_system', 'both')"
                            :options="['ad' => 'AD Only', 'bs' => 'BS Only', 'both' => 'AD + BS']" />
                        <x-form-input name="currency_symbol" label="Currency Symbol" :value="$v('currency_symbol', 'Rs.')" />
                        <x-form-select name="currency_position" label="Currency Position" :selected="$v('currency_position', 'before')"
                            :options="['before' => 'Before Amount', 'after' => 'After Amount']" />
                    </div>
            </x-account.panel>

            <x-account.panel title="Account & Relative Rules" icon="bi-person-check-fill" accent="#0d9488" class="mb-4">
                    <div class="setting-grid">
                        @foreach ([
                            'allow_student_profile_edit' => ['Student profile edit', 'Students can update safe profile fields.'],
                            'allow_parent_profile_edit' => ['Parent profile edit', 'Parents can update contact and address fields.'],
                            'allow_employee_profile_edit' => ['Employee profile edit', 'Staff can update profile and bank details.'],
                            'require_profile_photo' => ['Require profile photo', 'Useful before ID card and certificate generation.'],
                            'allow_parent_child_switching' => ['Parent child switching', 'Parent portal can switch between assigned children.'],
                            'require_parent_email' => ['Require parent email', 'Parent account email becomes mandatory.'],
                            'show_student_fee_to_parent' => ['Show fees to parent', 'Parents can see child fee ledgers.'],
                            'show_student_attendance_to_parent' => ['Show attendance to parent', 'Parents can see child attendance.'],
                        ] as $key => [$title, $body])
                            <x-account.setting-toggle :name="$key" :title="$title" :description="$body"
                                :checked="$checked($key, in_array($key, ['allow_student_profile_edit', 'allow_parent_profile_edit', 'allow_employee_profile_edit', 'allow_parent_child_switching', 'show_student_fee_to_parent', 'show_student_attendance_to_parent'], true) ? 'true' : 'false')" />
                        @endforeach
                    </div>
            </x-account.panel>

            <x-account.panel title="Communication & Limits" icon="bi-chat-dots-fill" accent="#0d9488" class="mb-4">
                    <div class="setting-grid">
                        <x-form-input name="chat_student_daily_limit" label="Student Messages / Day" type="number"
                            :value="$v('chat_student_daily_limit', 10)" />
                        <x-form-input name="chat_parent_daily_limit" label="Parent Messages / Day" type="number"
                            :value="$v('chat_parent_daily_limit', 20)" />
                        <x-form-input name="chat_employee_daily_limit" label="Staff Messages / Day" type="number"
                            :value="$v('chat_employee_daily_limit', 100)" />
                        <x-form-input name="fee_due_reminder_days" label="Fee Reminder Days" type="number"
                            :value="$v('fee_due_reminder_days', 7)" />
                        <x-form-input name="maintenance_notice" label="Portal Notice" :value="$v('maintenance_notice')" />
                        <x-account.setting-toggle name="leave_auto_notify" title="Leave auto notify"
                            description="Notify staff when leave status changes." :checked="$checked('leave_auto_notify', 'true')" />
                    </div>
            </x-account.panel>

            <x-account.panel title="Finance Defaults" icon="bi-cash-coin" accent="#0d9488" class="mb-4">
                    <div class="setting-grid">
                        <x-form-input name="default_payment_account" label="Default Payment Account" :value="$v('default_payment_account')" />
                        <x-form-input name="receipt_prefix" label="Receipt Prefix" :value="$v('receipt_prefix', 'RCPT')" />
                        <x-form-input name="invoice_prefix" label="Invoice Prefix" :value="$v('invoice_prefix', 'INV')" />
                        <x-form-input name="payslip_prefix" label="Payslip Prefix" :value="$v('payslip_prefix', 'PS')" />
                    </div>
            </x-account.panel>

            <x-account.panel title="Security & Uploads" icon="bi-shield-lock-fill" accent="#0d9488" class="mb-4">
                    <div class="setting-grid">
                        <x-form-input name="password_min_length" label="Password Min Length" type="number"
                            :value="$v('password_min_length', 8)" />
                        <x-form-input name="upload_max_mb" label="Upload Max MB" type="number" :value="$v('upload_max_mb', 5)" />
                        <x-account.setting-toggle name="session_lock_enabled" title="Session lock"
                            description="Enable stricter session/security behavior." :checked="$checked('session_lock_enabled')" />
                    </div>
            </x-account.panel>

            {{-- AI Settings shortcut --}}
            <div class="alert d-flex align-items-center gap-3 mb-4"
                style="background:#f5f3ff;border:1.5px solid #e0e7ff;border-radius:10px;">
                <i class="bi bi-stars fs-4" style="color:#6366f1;"></i>
                <div class="flex-grow-1">
                    <strong style="color:#4338ca;">AI Features</strong>
                    <span class="d-block small text-muted">
                        Enable AI-powered notice drafts, SMS generators, homework creators, and report remarks.
                    </span>
                </div>
                <a href="{{ route('admin.settings.ai') }}"
                    class="btn btn-sm fw-semibold flex-shrink-0"
                    style="background:#6366f1;color:#fff;white-space:nowrap;">
                    <i class="bi bi-arrow-right-circle me-1"></i> AI Settings
                </a>
            </div>

            {{-- WhatsApp Integration (Max plan) --}}
            @canFeature('whatsapp_bot')
            <div class="card border-0 mb-4" style="background:#f0fdf4;border:1.5px solid #bbf7d0;border-radius:10px;">
                <div class="card-body py-3 px-4">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <span style="font-size:1.5rem;">📱</span>
                        <div>
                            <strong style="color:#15803d;">WhatsApp Integration</strong>
                            <span class="d-block small text-muted">
                                Let parents get instant answers via WhatsApp. Connect your Meta WhatsApp Business account.
                            </span>
                        </div>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small">Phone Number ID</label>
                            <input type="text" name="whatsapp_phone_number_id" class="form-control form-control-sm"
                                   placeholder="e.g. 123456789012345"
                                   value="{{ old('whatsapp_phone_number_id', $settings['whatsapp_phone_number_id'] ?? '') }}">
                            <div class="form-text">From Meta Developer Console → Your App → WhatsApp → Phone Numbers</div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small">Access Token</label>
                            <input type="password" name="whatsapp_access_token" class="form-control form-control-sm"
                                   placeholder="EAAxxxxxx..."
                                   value="{{ old('whatsapp_access_token', $settings['whatsapp_access_token'] ?? '') }}">
                            <div class="form-text">Permanent token from Meta Business Manager</div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small">Verify Token</label>
                            <input type="text" name="whatsapp_verify_token" class="form-control form-control-sm"
                                   placeholder="your-custom-token"
                                   value="{{ old('whatsapp_verify_token', $settings['whatsapp_verify_token'] ?? '') }}">
                            <div class="form-text">A secret string you choose — enter the same in Meta's webhook config</div>
                        </div>
                    </div>
                    <div class="mt-2 p-2 rounded" style="background:#dcfce7;font-size:.8rem;">
                        <strong>Webhook URL to register in Meta:</strong>
                        <code style="color:#15803d;">{{ url('whatsapp/webhook') }}</code>
                    </div>
                </div>
            </div>
            @endcanFeature

            <div class="d-flex justify-content-end gap-2 pb-4">
                <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-secondary px-4">Cancel</a>
                <button type="submit" class="btn btn-success px-5 fw-bold">
                    <i class="bi bi-check2-circle me-1"></i>Save Settings
                </button>
            </div>
        </form>
    </x-account.shell>
@endsection
