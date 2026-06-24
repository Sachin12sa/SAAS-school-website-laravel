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
                        <x-form-input name="timezone" label="Timezone" :value="$v('timezone', config('app.timezone'))" />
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
                        ] as $key => [$title, $body])
                            <x-account.setting-toggle :name="$key" :title="$title" :description="$body"
                                :checked="$checked($key, in_array($key, ['allow_student_profile_edit', 'allow_parent_profile_edit', 'allow_employee_profile_edit'], true) ? 'true' : 'false')" />
                        @endforeach
                    </div>
            </x-account.panel>

            <x-account.panel title="Communication & Limits" icon="bi-chat-dots-fill" accent="#0d9488" class="mb-4">
                    <div class="setting-grid">
                        <x-form-input name="fee_due_reminder_days" label="Fee Reminder Days" type="number"
                            :value="$v('fee_due_reminder_days', 7)" />
                        <x-form-input name="maintenance_notice" label="Portal Notice" :value="$v('maintenance_notice')" />
                    </div>
            </x-account.panel>

            <x-account.panel title="Finance Defaults" icon="bi-cash-coin" accent="#0d9488" class="mb-4">
                    <div class="setting-grid">
                        <div class="form-text">
                            Finance settings — receipt/invoice prefixes, payment accounts, taxes —
                            are managed under <a href="{{ url('admin/finance/config') }}">Finance → Fee Configuration</a>.
                        </div>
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
                                   placeholder="{{ ($settings['whatsapp_access_token'] ?? '') ? '••••••••••••• (saved — enter new to change)' : 'EAAxxxxxx...' }}"
                                   value="">
                            {{-- SECURITY: never emit the token into the HTML value attribute --}}
                            <div class="form-text">Leave blank to keep current token. Permanent token from Meta Business Manager.</div>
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

            {{-- ══ ACADEMIC SETTINGS ══════════════════════════════════════════════ --}}
            <x-account.panel title="Academic Settings" icon="bi-mortarboard-fill" accent="#0d9488" class="mb-4">
                <div class="setting-grid">
                    <div>
                        <label class="form-label fw-semibold small text-secondary">Academic Year Start Month</label>
                        <select name="academic_year_start_month" class="form-select form-select-sm">
                            @foreach(['1'=>'January','2'=>'February','3'=>'March','4'=>'April','5'=>'May','6'=>'June','7'=>'July','8'=>'August','9'=>'September','10'=>'October','11'=>'November','12'=>'December'] as $m => $name)
                                <option value="{{ $m }}" {{ ($settings['academic_year_start_month'] ?? '4') == $m ? 'selected' : '' }}>{{ $name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="form-label fw-semibold small text-secondary">Default Grading System</label>
                        <select name="default_grading_system" class="form-select form-select-sm">
                            <option value="neb_marks_grade" {{ ($settings['default_grading_system'] ?? 'neb_marks_grade') === 'neb_marks_grade' ? 'selected' : '' }}>NEB Marks + Grade (Nepal)</option>
                            <option value="neb_gpa"         {{ ($settings['default_grading_system'] ?? '') === 'neb_gpa'         ? 'selected' : '' }}>NEB GPA Only</option>
                            <option value="percentage"      {{ ($settings['default_grading_system'] ?? '') === 'percentage'      ? 'selected' : '' }}>Percentage</option>
                            <option value="letter"          {{ ($settings['default_grading_system'] ?? '') === 'letter'          ? 'selected' : '' }}>Letter Grade (A/B/C)</option>
                        </select>
                    </div>
                    <div>
                        <label class="form-label fw-semibold small text-secondary">Default Pass Percentage (%)</label>
                        <input type="number" name="default_pass_percentage" class="form-control form-control-sm"
                            value="{{ $settings['default_pass_percentage'] ?? 40 }}" min="0" max="100" step="0.5">
                        <div class="form-text">Used when per-subject pass marks are not configured.</div>
                    </div>
                    <div>
                        <label class="form-label fw-semibold small text-secondary">Promotion Mode</label>
                        <select name="promotion_mode" class="form-select form-select-sm">
                            <option value="manual"     {{ ($settings['promotion_mode'] ?? 'manual') === 'manual'     ? 'selected' : '' }}>Manual (admin decides)</option>
                            <option value="exam_based" {{ ($settings['promotion_mode'] ?? '') === 'exam_based' ? 'selected' : '' }}>Exam-Based (auto from results)</option>
                        </select>
                    </div>
                    <div>
                        <label class="form-label fw-semibold small text-secondary">Result Publishing Policy</label>
                        <select name="result_publish_policy" class="form-select form-select-sm">
                            <option value="admin_only" {{ ($settings['result_publish_policy'] ?? 'admin_only') === 'admin_only' ? 'selected' : '' }}>Admin manually publishes</option>
                            <option value="auto"       {{ ($settings['result_publish_policy'] ?? '') === 'auto'       ? 'selected' : '' }}>Auto-publish when marks saved</option>
                        </select>
                    </div>
                </div>
            </x-account.panel>

            {{-- ══ ATTENDANCE SETTINGS ══════════════════════════════════════════════ --}}
            <x-account.panel title="Attendance Settings" icon="bi-person-check-fill" accent="#0d9488" class="mb-4">
                <div class="setting-grid">
                    <div>
                        <label class="form-label fw-semibold small text-secondary">Attendance Cut-off Time</label>
                        <input type="time" name="attendance_cutoff_time" class="form-control form-control-sm"
                            value="{{ $settings['attendance_cutoff_time'] ?? '10:00' }}">
                        <div class="form-text">Students arriving after this time are marked Late.</div>
                    </div>
                    <div>
                        <label class="form-label fw-semibold small text-secondary">Late Threshold (minutes after bell)</label>
                        <input type="number" name="attendance_late_threshold_min" class="form-control form-control-sm"
                            value="{{ $settings['attendance_late_threshold_min'] ?? 15 }}" min="0" max="120">
                    </div>
                    <div>
                        <label class="form-label fw-semibold small text-secondary">Notify Parents on Absence Via</label>
                        <select name="attendance_notify_channel" class="form-select form-select-sm">
                            <option value="none"  {{ ($settings['attendance_notify_channel'] ?? 'none') === 'none'  ? 'selected' : '' }}>No notification</option>
                            <option value="sms"   {{ ($settings['attendance_notify_channel'] ?? '') === 'sms'   ? 'selected' : '' }}>SMS</option>
                            <option value="email" {{ ($settings['attendance_notify_channel'] ?? '') === 'email' ? 'selected' : '' }}>Email</option>
                            <option value="both"  {{ ($settings['attendance_notify_channel'] ?? '') === 'both'  ? 'selected' : '' }}>SMS + Email</option>
                        </select>
                    </div>
                    <x-account.setting-toggle name="attendance_notify_parents" title="Auto-notify parents on absence"
                        description="Send notification when student is marked absent." :checked="($settings['attendance_notify_parents'] ?? 'false') === 'true'" />
                </div>
            </x-account.panel>

            {{-- ══ ADMISSION SETTINGS ══════════════════════════════════════════════ --}}
            <x-account.panel title="Admission Settings" icon="bi-pen-fill" accent="#0d9488" class="mb-4">
                <div class="setting-grid">
                    <div>
                        <label class="form-label fw-semibold small text-secondary">Admission Number Format</label>
                        <input type="text" name="admission_number_format" class="form-control form-control-sm"
                            value="{{ $settings['admission_number_format'] ?? 'ADM-{YEAR}-{SEQ}' }}"
                            placeholder="e.g. ADM-{YEAR}-{SEQ} or {YEAR}{SEQ4}">
                        <div class="form-text">Tokens: <code>{YEAR}</code> = academic year, <code>{SEQ}</code> = sequence, <code>{SEQ4}</code> = 4-digit sequence.</div>
                    </div>
                    <div>
                        <label class="form-label fw-semibold small text-secondary">Default Student Password</label>
                        <select name="admission_default_password" class="form-select form-select-sm">
                            <option value="dob"    {{ ($settings['admission_default_password'] ?? 'dob') === 'dob'    ? 'selected' : '' }}>Date of Birth (YYYY-MM-DD)</option>
                            <option value="mobile" {{ ($settings['admission_default_password'] ?? '') === 'mobile' ? 'selected' : '' }}>Mobile Number</option>
                            <option value="random" {{ ($settings['admission_default_password'] ?? '') === 'random' ? 'selected' : '' }}>Random 8-char</option>
                            <option value="custom" {{ ($settings['admission_default_password'] ?? '') === 'custom' ? 'selected' : '' }}>Custom fixed password</option>
                        </select>
                    </div>
                    <div>
                        <label class="form-label fw-semibold small text-secondary">Custom Default Password</label>
                        <input type="text" name="admission_custom_password" class="form-control form-control-sm"
                            value="{{ $settings['admission_custom_password'] ?? '' }}" placeholder="Only used if 'Custom' selected above">
                    </div>
                </div>
            </x-account.panel>

            {{-- ══ FINANCE & FEE SETTINGS ══════════════════════════════════════════ --}}
            <x-account.panel title="Finance & Fee Settings" icon="bi-cash-coin" accent="#0d9488" class="mb-4">
                <div class="setting-grid">
                    <div>
                        <label class="form-label fw-semibold small text-secondary">Fee Late Fine Per Day ({{ $settings['currency_symbol'] ?? 'Rs.' }})</label>
                        <input type="number" name="fee_late_fine_per_day" class="form-control form-control-sm"
                            value="{{ $settings['fee_late_fine_per_day'] ?? 0 }}" min="0" step="0.5">
                        <div class="form-text">Charged per day after the fee due date.</div>
                    </div>
                    <div>
                        <label class="form-label fw-semibold small text-secondary">VAT / Tax (%)</label>
                        <input type="number" name="fee_tax_percent" class="form-control form-control-sm"
                            value="{{ $settings['fee_tax_percent'] ?? 0 }}" min="0" max="100" step="0.1">
                    </div>
                    <div class="col-span-2">
                        <label class="form-label fw-semibold small text-secondary">Bank Details for Receipts</label>
                        <textarea name="fee_bank_details" class="form-control form-control-sm" rows="2"
                            placeholder="Bank name, account number, branch — printed on fee receipts">{{ $settings['fee_bank_details'] ?? '' }}</textarea>
                    </div>
                </div>
            </x-account.panel>

            {{-- ══ SECURITY SETTINGS ═══════════════════════════════════════════════ --}}
            <x-account.panel title="Security Settings" icon="bi-shield-lock-fill" accent="#dc2626" class="mb-4">
                <div class="setting-grid">
                    <div>
                        <label class="form-label fw-semibold small text-secondary">Max Login Attempts (before lockout)</label>
                        <input type="number" name="login_max_attempts" class="form-control form-control-sm"
                            value="{{ $settings['login_max_attempts'] ?? 5 }}" min="1" max="20">
                    </div>
                    <div>
                        <label class="form-label fw-semibold small text-secondary">Session Timeout (minutes)</label>
                        <input type="number" name="session_timeout_minutes" class="form-control form-control-sm"
                            value="{{ $settings['session_timeout_minutes'] ?? 120 }}" min="5" max="1440">
                        <div class="form-text">Admin is logged out after this idle period.</div>
                    </div>
                    <x-account.setting-toggle name="require_2fa_admin" title="Require 2FA for Admin accounts"
                        description="When enabled, school admins must set up TOTP to log in." :checked="($settings['require_2fa_admin'] ?? 'false') === 'true'" />
                    <div class="form-text mt-n2 mb-1">
                        <a href="{{ route('security.two-factor') }}">Set up or manage your own two-factor authentication →</a>
                    </div>
                    <div>
                        <label class="form-label fw-semibold small text-secondary">Password Minimum Length</label>
                        <input type="number" name="password_min_length" class="form-control form-control-sm"
                            value="{{ $settings['password_min_length'] ?? 8 }}" min="4" max="64">
                    </div>
                    <div>
                        <label class="form-label fw-semibold small text-secondary">Upload Max Size (MB)</label>
                        <input type="number" name="upload_max_mb" class="form-control form-control-sm"
                            value="{{ $settings['upload_max_mb'] ?? 5 }}" min="1" max="100">
                    </div>
                </div>
                <div class="mt-3 p-3 rounded-3" style="background:#fef2f2;border:1px solid #fecaca;">
                    <div class="small fw-semibold text-danger mb-1"><i class="bi bi-shield-check me-1"></i>Security Audit</div>
                    <div class="d-flex gap-3 flex-wrap small text-muted">
                        <a href="{{ route('admin.user-login-logs.index') }}" class="text-decoration-none">
                            <i class="bi bi-clock-history me-1"></i>View Login History
                        </a>
                        <a href="{{ route('admin.activity-logs.index') }}" class="text-decoration-none">
                            <i class="bi bi-shield-check me-1"></i>Download Audit Log
                        </a>
                    </div>
                </div>
            </x-account.panel>

            {{-- ══ SMS GATEWAY (Nepal) ═════════════════════════════════════════════ --}}
            <x-account.panel title="SMS Gateway (Nepal)" icon="bi-chat-dots-fill" accent="#0d9488" class="mb-4">
                <div class="setting-grid">
                    <div>
                        <label class="form-label fw-semibold small text-secondary">Gateway Provider</label>
                        <select name="sms_gateway_provider" class="form-select form-select-sm">
                            <option value="none"   {{ ($settings['sms_gateway_provider'] ?? 'none') === 'none'   ? 'selected' : '' }}>None (SMS disabled)</option>
                            <option value="sparrow"{{ ($settings['sms_gateway_provider'] ?? '') === 'sparrow'? 'selected' : '' }}>Sparrow SMS</option>
                            <option value="aakash" {{ ($settings['sms_gateway_provider'] ?? '') === 'aakash' ? 'selected' : '' }}>Aakash SMS</option>
                            <option value="ncell"  {{ ($settings['sms_gateway_provider'] ?? '') === 'ncell'  ? 'selected' : '' }}>Ncell Bulk SMS</option>
                        </select>
                    </div>
                    <div>
                        <label class="form-label fw-semibold small text-secondary">API Token / Key</label>
                        <input type="password" name="sms_gateway_token" class="form-control form-control-sm"
                            placeholder="{{ ($settings['sms_gateway_token'] ?? '') ? '••••• (saved)' : 'API token from provider' }}"
                            value="">
                        <div class="form-text">Leave blank to keep current token.</div>
                    </div>
                    <div>
                        <label class="form-label fw-semibold small text-secondary">Sender ID</label>
                        <input type="text" name="sms_gateway_sender_id" class="form-control form-control-sm"
                            value="{{ $settings['sms_gateway_sender_id'] ?? '' }}" placeholder="e.g. SCHOOL or 98XXXXXXXX">
                    </div>
                </div>
            </x-account.panel>

            <x-account.panel title="Late Fees" icon="bi-cash-stack" accent="#0d9488" class="mb-4">
                <div class="setting-grid">
                    <div>
                        <label class="form-label fw-semibold small text-secondary">Automatic Late Fees</label>
                        <div class="form-check form-switch mt-1">
                            <input type="checkbox" class="form-check-input" name="late_fee_enabled" value="true" id="late_fee_enabled"
                                {{ ($settings['late_fee_enabled'] ?? 'false') === 'true' ? 'checked' : '' }}>
                            <label class="form-check-label small" for="late_fee_enabled">Charge overdue invoices automatically</label>
                        </div>
                    </div>
                    <div>
                        <label class="form-label fw-semibold small text-secondary">Mode</label>
                        <select name="late_fee_mode" class="form-select form-select-sm">
                            <option value="flat"    {{ ($settings['late_fee_mode'] ?? 'flat') === 'flat'    ? 'selected' : '' }}>Flat amount (one-time)</option>
                            <option value="percent" {{ ($settings['late_fee_mode'] ?? '') === 'percent' ? 'selected' : '' }}>Percent of invoice</option>
                            <option value="per_day" {{ ($settings['late_fee_mode'] ?? '') === 'per_day' ? 'selected' : '' }}>Per day overdue</option>
                        </select>
                    </div>
                    <div>
                        <label class="form-label fw-semibold small text-secondary">Amount / Rate</label>
                        <input type="number" step="0.01" min="0" name="late_fee_amount" class="form-control form-control-sm"
                            value="{{ $settings['late_fee_amount'] ?? '' }}" placeholder="e.g. 100, or 5 for 5%">
                        <div class="form-text">Flat: amount · Percent: % of invoice · Per-day: amount × days overdue.</div>
                    </div>
                    <div>
                        <label class="form-label fw-semibold small text-secondary">Grace Days</label>
                        <input type="number" min="0" max="365" name="late_fee_grace_days" class="form-control form-control-sm"
                            value="{{ $settings['late_fee_grace_days'] ?? '0' }}" placeholder="0">
                        <div class="form-text">Days after the due date before a fee applies.</div>
                    </div>
                    <div>
                        <label class="form-label fw-semibold small text-secondary">Maximum Cap</label>
                        <input type="number" step="0.01" min="0" name="late_fee_max" class="form-control form-control-sm"
                            value="{{ $settings['late_fee_max'] ?? '' }}" placeholder="0 = no cap">
                    </div>
                </div>
            </x-account.panel>

            <div class="d-flex justify-content-end gap-2 pb-4">
                <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-secondary px-4">Cancel</a>
                <button type="submit" class="btn btn-success px-5 fw-bold">
                    <i class="bi bi-check2-circle me-1"></i>Save Settings
                </button>
            </div>
        </form>
    </x-account.shell>
@endsection
