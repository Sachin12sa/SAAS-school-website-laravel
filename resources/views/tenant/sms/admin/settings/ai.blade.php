@extends('tenant.sms.layouts.app')

@php
    $v       = fn(string $key, mixed $default = '') => old($key, $settings[$key] ?? $default);
    $checked = fn(string $key, string $default = 'false') => $v($key, $default) === 'true';
@endphp

@section('style')
<style>
    [x-cloak] { display: none !important; }

    .ai-page { max-width: 740px; }

    /* ── Section card ─────────────────────────────────────────── */
    .ai-card {
        background: #fff;
        border: 1px solid #e9ecef;
        border-radius: 12px;
        margin-bottom: 1.25rem;
        overflow: hidden;
    }
    .ai-card-head {
        display: flex;
        align-items: center;
        gap: .65rem;
        padding: 1rem 1.25rem;
        border-bottom: 1px solid #f1f3f5;
        background: #fafafa;
    }
    .ai-card-head .icon-wrap {
        width: 32px; height: 32px;
        border-radius: 8px;
        background: linear-gradient(135deg,#6366f1,#8b5cf6);
        display: flex; align-items: center; justify-content: center;
        color: #fff; font-size: .85rem; flex-shrink: 0;
    }
    .ai-card-head h6 { margin: 0; font-size: .9rem; font-weight: 600; color: #1e293b; }
    .ai-card-body { padding: 1.25rem; }

    /* ── Provider tabs ────────────────────────────────────────── */
    .provider-tabs { display: flex; gap: .5rem; flex-wrap: wrap; }
    .provider-tab {
        flex: 1; min-width: 120px;
        border: 1.5px solid #e2e8f0;
        border-radius: 10px;
        padding: .7rem .9rem;
        cursor: pointer;
        transition: all .15s;
        background: #fff;
        text-align: center;
    }
    .provider-tab:hover { border-color: #a5b4fc; background: #f5f3ff; }
    .provider-tab.active {
        border-color: #6366f1;
        background: #f5f3ff;
        box-shadow: 0 0 0 3px rgba(99,102,241,.1);
    }
    .provider-tab .tab-name { font-size: .9rem; font-weight: 700; color: #1e293b; }
    .provider-tab .tab-desc { font-size: .72rem; color: #94a3b8; margin-top: .25rem; }
    .provider-tab .tab-badge {
        display: inline-block;
        font-size: .63rem; font-weight: 700;
        padding: .1rem .45rem;
        border-radius: 999px;
        margin-top: .2rem;
    }
    .tab-badge.free  { background: #dcfce7; color: #15803d; }
    .tab-badge.paid  { background: #f1f5f9; color: #64748b; }
    .provider-locked {
        opacity: .5; cursor: not-allowed !important;
        background: #f8fafc !important;
    }
    .provider-locked:hover { border-color: #e2e8f0 !important; background: #f8fafc !important; }

    /* ── Usage bar ────────────────────────────────────────────── */
    .usage-row { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; }
    .usage-stat .stat-label { font-size: .75rem; color: #64748b; text-transform: uppercase; letter-spacing: .05em; }
    .usage-stat .stat-value { font-size: 1.3rem; font-weight: 700; color: #1e293b; line-height: 1.2; }
    .usage-stat .stat-sub   { font-size: .78rem; color: #94a3b8; }
    .ai-bar { height: 6px; background: #f1f5f9; border-radius: 999px; overflow: hidden; margin-top: .3rem; }
    .ai-bar-fill { height: 100%; border-radius: 999px; background: linear-gradient(90deg,#6366f1,#8b5cf6); transition: width .4s; }
    .ai-bar-fill.warn { background: linear-gradient(90deg,#f59e0b,#ef4444); }

    /* ── Consent toggle ───────────────────────────────────────── */
    .consent-row {
        display: flex; align-items: center; justify-content: space-between; gap: 1rem;
    }
    .consent-toggle {
        position: relative; width: 48px; height: 26px; flex-shrink: 0;
    }
    .consent-toggle input { opacity: 0; width: 0; height: 0; }
    .consent-slider {
        position: absolute; inset: 0; cursor: pointer;
        background: #cbd5e1; border-radius: 999px; transition: .2s;
    }
    .consent-slider::before {
        content: ''; position: absolute;
        width: 20px; height: 20px; left: 3px; bottom: 3px;
        background: #fff; border-radius: 50%; transition: .2s;
        box-shadow: 0 1px 3px rgba(0,0,0,.15);
    }
    .consent-toggle input:checked + .consent-slider { background: #6366f1; }
    .consent-toggle input:checked + .consent-slider::before { transform: translateX(22px); }

    /* ── No-AI banner ─────────────────────────────────────────── */
    .no-ai-banner {
        border: 1px solid #fde68a; border-radius: 10px;
        background: #fffbeb; padding: 1rem 1.1rem;
        display: flex; gap: .75rem; align-items: flex-start;
        font-size: .87rem; color: #78350f;
    }

    /* ── Save bar ─────────────────────────────────────────────── */
    .ai-save-bar {
        display: flex; justify-content: flex-end; gap: .6rem;
        padding-top: .5rem; padding-bottom: 2rem;
    }
</style>
@endsection

@section('content')
<div class="container-fluid px-4 py-3">
<div class="ai-page mx-auto">

    {{-- Page heading --}}
    <div class="d-flex align-items-center gap-2 mb-3">
        <a href="{{ route('admin.settings') }}" class="btn btn-sm btn-outline-secondary px-2 py-1">
            <i class="bi bi-arrow-left"></i>
        </a>
        <div>
            <h5 class="mb-0 fw-bold" style="color:#1e293b;">AI Settings</h5>
            <div class="small text-muted">Configure AI features for {{ $settings['school_name'] ?? 'your school' }}</div>
        </div>
    </div>

    @if (session('success'))
        <div class="alert alert-success border-0 rounded-3 py-2 px-3 mb-3 small">
            <i class="bi bi-check-circle me-1"></i> {{ session('success') }}
        </div>
    @endif

    <form method="POST" action="{{ route('admin.settings.ai.update') }}">
    @csrf

    {{-- ── 1. Usage this month ─────────────────────────────────────────────── --}}
    <div class="ai-card">
        <div class="ai-card-head">
            <div class="icon-wrap"><i class="bi bi-bar-chart-fill"></i></div>
            <h6>Usage This Month</h6>
            <span class="ms-auto small text-muted">{{ bs_date(now(), 'F Y') }}</span>
        </div>
        <div class="ai-card-body">

            @if ($isGroqDefault)
                {{-- Free provider (Groq default or Gemini) — show generation count, no quota bar --}}
                @php
                    $freeProviderLabel = $savedProvider === 'gemini' ? 'Gemini 2.5 Flash' : 'Groq Llama 3.3-70B (default)';
                    $freeProviderNote  = $savedProvider === 'gemini'
                        ? 'Gemini free-tier · 1,500 requests/day'
                        : 'No limit · Groq free tier';
                @endphp
                <div class="d-flex align-items-center gap-3 mb-3 p-3 rounded-3"
                     style="background:#f0fdf4;border:1px solid #bbf7d0;">
                    <div style="width:36px;height:36px;border-radius:50%;background:linear-gradient(135deg,#22c55e,#16a34a);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                        <i class="bi bi-infinity text-white"></i>
                    </div>
                    <div>
                        <div class="fw-semibold" style="color:#15803d;font-size:.88rem;">
                            Free AI · {{ $freeProviderLabel }}
                        </div>
                        <div class="small" style="color:#16a34a;">
                            Notices, SMS, homework &amp; report remarks — free, no monthly cap.
                        </div>
                    </div>
                </div>
                <div class="usage-row">
                    <div class="usage-stat">
                        <div class="stat-label">Generations This Month</div>
                        <div class="stat-value">{{ number_format($usage['generations']) }}</div>
                        <div class="stat-sub">{{ $freeProviderNote }}</div>
                        <div class="ai-bar mt-2">
                            <div class="ai-bar-fill" style="width:{{ min($usage['generations'], 100) }}%;background:linear-gradient(90deg,#22c55e,#16a34a);"></div>
                        </div>
                    </div>
                    <div class="usage-stat">
                        <div class="stat-label">Cost This Month</div>
                        <div class="stat-value">$0.00</div>
                        <div class="stat-sub">{{ $savedProvider === 'gemini' ? 'Gemini free-tier' : 'Groq is completely free (default)' }}</div>
                        <div class="ai-bar mt-2">
                            <div class="ai-bar-fill" style="width:0%;background:linear-gradient(90deg,#22c55e,#16a34a);"></div>
                        </div>
                    </div>
                </div>
            @else
                {{-- Paid provider — show quota progress bars --}}
                <div x-data="{
                    usage:  {{ json_encode($usage ?? ['generations' => 0, 'tokens' => 0, 'cost' => 0]) }},
                    limits: {{ json_encode($limits) }},
                    pct(used, max) { return max > 0 ? Math.min(Math.round((used/max)*100), 100) : 0; },
                    warn(used, max){ return max > 0 && (used/max) >= 0.85; },
                }">
                    <div class="usage-row">
                        <div class="usage-stat">
                            <div class="stat-label">Generations</div>
                            <div class="stat-value" x-text="usage.generations"></div>
                            <div class="stat-sub" x-text="`of ${limits.generations.toLocaleString()} this month`"></div>
                            <div class="ai-bar mt-2">
                                <div class="ai-bar-fill"
                                    :class="{ warn: warn(usage.generations, limits.generations) }"
                                    :style="`width:${pct(usage.generations, limits.generations)}%`"></div>
                            </div>
                        </div>
                        <div class="usage-stat">
                            <div class="stat-label">Tokens Used</div>
                            <div class="stat-value" x-text="usage.tokens.toLocaleString()"></div>
                            <div class="stat-sub" x-text="`of ${limits.tokens.toLocaleString()} this month`"></div>
                            <div class="ai-bar mt-2">
                                <div class="ai-bar-fill"
                                    :class="{ warn: warn(usage.tokens, limits.tokens) }"
                                    :style="`width:${pct(usage.tokens, limits.tokens)}%`"></div>
                            </div>
                        </div>
                    </div>
                    <div class="d-flex align-items-center justify-content-between mt-3 pt-2 border-top">
                        <span class="small text-muted">Estimated cost this month</span>
                        <span class="fw-semibold" style="color:#6366f1;">${{ number_format($usage['cost'] ?? 0, 4) }} USD</span>
                    </div>
                </div>
            @endif

        </div>
    </div>

    {{-- ── 2. Enable AI ────────────────────────────────────────────────────── --}}
    <div class="ai-card">
        <div class="ai-card-head">
            <div class="icon-wrap"><i class="bi bi-shield-check"></i></div>
            <h6>Enable AI Features</h6>
        </div>
        <div class="ai-card-body">

            <div class="consent-row"
                x-data="{ on: {{ $checked('ai_consent_given') ? 'true' : 'false' }} }">
                <div>
                    <div class="fw-semibold" style="font-size:.9rem;color:#1e293b;">Allow AI content generation</div>
                    <div class="small text-muted mt-1" style="max-width:520px;line-height:1.5;">
                        AI will draft notices, SMS messages, and report remarks on your behalf.
                        Text content is sent to the selected AI provider for processing —
                        no student personal data (names, IDs, contacts) is ever included.
                    </div>
                </div>
                <label class="consent-toggle flex-shrink-0">
                    <input type="checkbox" name="ai_consent_given" value="true"
                        x-model="on"
                        {{ $checked('ai_consent_given') ? 'checked' : '' }}>
                    <span class="consent-slider"></span>
                </label>
            </div>

        </div>
    </div>

    {{-- ── 3. AI Provider ─────────────────────────────────────────────────── --}}
    @php
        $canOpenAI = in_array('openai', $allowedProviders);
        $canClaude = in_array('claude', $allowedProviders);
        // Gemini is always free. Fall back to empty (= Groq default) if saved value is invalid.
        $savedProv = in_array($v('ai_provider', ''), ['gemini','openai','claude'])
            ? $v('ai_provider', '')
            : '';
        // Ensure paid providers are only pre-selected if still allowed
        if (in_array($savedProv, ['openai','claude']) && ! in_array($savedProv, $allowedProviders)) {
            $savedProv = '';
        }
    @endphp

    <div class="ai-card" x-data="{ provider: '{{ $savedProv }}' }">

        <div class="ai-card-head">
            <div class="icon-wrap"><i class="bi bi-cpu-fill"></i></div>
            <h6>Preferred AI Provider</h6>
            <span class="ms-auto small text-muted">For notices, SMS, homework &amp; report generators</span>
        </div>
        <div class="ai-card-body">

            {{-- Default note --}}
            <div class="d-flex align-items-center gap-2 mb-3 p-2 rounded-3"
                 style="background:#f8fafc;border:1px solid #e2e8f0;font-size:.8rem;color:#64748b;">
                <i class="bi bi-robot flex-shrink-0" style="color:#6366f1;"></i>
                <span>
                    <strong style="color:#334155;">Default: Groq (Llama 3.3-70B)</strong> is used automatically — fast &amp; free, no setup needed.
                    Select Gemini below for Google's free model, or upgrade for GPT-4o / Claude.
                </span>
            </div>

            <div class="provider-tabs">

                {{-- Gemini — always free --}}
                <div class="provider-tab" :class="{ active: provider === 'gemini' }"
                    @click="provider = 'gemini'">
                    <div class="tab-name">Gemini</div>
                    <div class="tab-badge free">FREE</div>
                    <div class="tab-desc">2.5 Flash · Google</div>
                </div>

                {{-- OpenAI — AI Pro add-on required --}}
                @if ($canOpenAI)
                    <div class="provider-tab" :class="{ active: provider === 'openai' }"
                        @click="provider = 'openai'">
                        <div class="tab-name">OpenAI</div>
                        <div class="tab-badge paid">GPT-4o Mini</div>
                        <div class="tab-desc">Smart reasoning</div>
                    </div>
                @else
                    <div class="provider-tab provider-locked"
                         title="Requires AI Pro add-on or Pro/Max plan">
                        <div class="tab-name" style="color:#94a3b8;">OpenAI</div>
                        <div class="tab-badge" style="background:#f1f5f9;color:#94a3b8;">GPT-4o Mini</div>
                        <div class="tab-desc" style="color:#cbd5e1;">
                            <i class="bi bi-lock-fill me-1" style="font-size:.6rem;"></i>AI Pro add-on
                        </div>
                    </div>
                @endif

                {{-- Claude — AI Pro add-on required --}}
                @if ($canClaude)
                    <div class="provider-tab" :class="{ active: provider === 'claude' }"
                        @click="provider = 'claude'">
                        <div class="tab-name">Claude</div>
                        <div class="tab-badge paid">Anthropic</div>
                        <div class="tab-desc">Haiku · Best quality</div>
                    </div>
                @else
                    <div class="provider-tab provider-locked"
                         title="Requires AI Pro add-on or Pro/Max plan">
                        <div class="tab-name" style="color:#94a3b8;">Claude</div>
                        <div class="tab-badge" style="background:#f1f5f9;color:#94a3b8;">Anthropic</div>
                        <div class="tab-desc" style="color:#cbd5e1;">
                            <i class="bi bi-lock-fill me-1" style="font-size:.6rem;"></i>AI Pro add-on
                        </div>
                    </div>
                @endif

            </div>

            <input type="hidden" name="ai_provider" :value="provider">

            {{-- Live status strip --}}
            <div class="mt-3 rounded-3 px-3 py-2 d-flex align-items-center justify-content-between"
                 style="font-size:.8rem;line-height:1.5;"
                 :style="provider === '' || provider === 'gemini'
                     ? 'background:#f0fdf4;color:#166534;border:1px solid #bbf7d0;'
                     : 'background:#f5f3ff;color:#4338ca;border:1px solid #c7d2fe;'"
                 x-cloak>
                <span>
                    <span x-show="provider === '' || provider === 'groq'">
                        <i class="bi bi-check-circle-fill me-1"></i>
                        <strong>Groq (default)</strong> — generators are free with no usage cap.
                    </span>
                    <span x-show="provider === 'gemini'">
                        <i class="bi bi-check-circle-fill me-1"></i>
                        <strong>Gemini selected</strong> — generators use Gemini 2.5 Flash (Google free-tier).
                    </span>
                    <span x-show="provider === 'openai'">
                        <i class="bi bi-stars me-1"></i>
                        <strong>OpenAI selected</strong> — generators use GPT-4o Mini.
                    </span>
                    <span x-show="provider === 'claude'">
                        <i class="bi bi-stars me-1"></i>
                        <strong>Claude selected</strong> — generators use Claude Haiku (best quality).
                    </span>
                </span>
                {{-- Reset link — shown when a non-default provider is active --}}
                <a href="#" x-show="provider !== ''" @click.prevent="provider = ''"
                   class="ms-3 flex-shrink-0 text-decoration-none"
                   style="font-size:.75rem;color:#94a3b8;">
                    Reset to default
                </a>
            </div>

        </div>
    </div>

    {{-- ── 4. Output preferences ───────────────────────────────────────────── --}}
    <div class="ai-card">
        <div class="ai-card-head">
            <div class="icon-wrap"><i class="bi bi-translate"></i></div>
            <h6>Output Preferences</h6>
        </div>
        <div class="ai-card-body">

            <div class="row g-3">
                <div class="col-sm-6">
                    <label class="small fw-semibold text-secondary d-block mb-1">Language</label>
                    <select name="ai_language" class="form-select form-select-sm">
                        @foreach ([
                            'English' => 'English',
                            'Nepali'  => 'Nepali (नेपाली)',
                            'Hindi'   => 'Hindi (हिन्दी)',
                        ] as $val => $label)
                            <option value="{{ $val }}" @selected($v('ai_language', 'English') === $val)>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-6">
                    <label class="small fw-semibold text-secondary d-block mb-1">Writing Tone</label>
                    <select name="ai_tone" class="form-select form-select-sm">
                        @foreach ([
                            'formal'   => 'Formal',
                            'friendly' => 'Friendly',
                            'simple'   => 'Simple',
                        ] as $val => $label)
                            <option value="{{ $val }}" @selected($v('ai_tone', 'formal') === $val)>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

        </div>
    </div>

    {{-- ── 5. Morning Briefing ─────────────────────────────────────────────── --}}
    @php
        $briefingEnabled   = ($settings['ai_briefing_enabled']   ?? '0') === '1';
        $briefingTime1     = $settings['ai_briefing_time_1']     ?? '07:00';
        $briefingTime2     = $settings['ai_briefing_time_2']     ?? '';
        $briefingTimezone  = $settings['ai_briefing_timezone']   ?? 'Asia/Kathmandu';
        $briefingRecipient = $settings['ai_briefing_recipient']  ?? 'admin';

        // Common school timezone list (user can still type any valid TZ)
        $tzGroups = [
            'Asia'   => ['Asia/Kathmandu', 'Asia/Kolkata', 'Asia/Dhaka', 'Asia/Colombo',
                         'Asia/Dubai', 'Asia/Singapore', 'Asia/Tokyo', 'Asia/Bangkok'],
            'Europe' => ['Europe/London', 'Europe/Paris', 'Europe/Berlin', 'Europe/Moscow'],
            'America'=> ['America/New_York', 'America/Chicago', 'America/Los_Angeles', 'America/Sao_Paulo'],
            'Pacific'=> ['Pacific/Auckland', 'Pacific/Sydney'],
        ];
    @endphp

    <div class="ai-card" x-data="{ briefing: {{ $briefingEnabled ? 'true' : 'false' }}, showSlot2: {{ $briefingTime2 ? 'true' : 'false' }} }">
        <div class="ai-card-head">
            <div class="icon-wrap" style="background:linear-gradient(135deg,#f59e0b,#f97316);">
                <i class="bi bi-sun-fill"></i>
            </div>
            <h6>Morning Briefing</h6>
            {{-- Live status chip --}}
            <span class="ms-2">
                <span x-show="briefing" class="badge rounded-pill"
                    style="background:#dcfce7;color:#15803d;font-size:.7rem;font-weight:600;">
                    <i class="bi bi-check-circle-fill me-1"></i>Active
                </span>
                <span x-show="!briefing" class="badge rounded-pill"
                    style="background:#f1f5f9;color:#94a3b8;font-size:.7rem;font-weight:600;">
                    Paused
                </span>
            </span>
            <span class="ms-auto small text-muted">Daily AI summary sent to your inbox</span>
        </div>
        <div class="ai-card-body">

            {{-- ── Schedule config (ALWAYS visible) ───────────────────────── --}}
            <div class="rounded-3 p-3 mb-3" style="background:#fffbeb;border:1px solid #fde68a;"
                :style="briefing ? '' : 'opacity:.65;'">

                <div class="small fw-semibold mb-3" style="color:#92400e;">
                    <i class="bi bi-calendar-clock me-1"></i>Delivery Schedule
                </div>

                {{-- Row: time / timezone / recipient --}}
                <div class="row g-3 align-items-end">
                    <div class="col-sm-4">
                        <label class="small fw-semibold text-secondary d-block mb-1">
                            <i class="bi bi-clock me-1" style="color:#f59e0b;"></i>Briefing Time
                        </label>
                        <input type="time" name="ai_briefing_time_1"
                            class="form-control form-control-sm"
                            value="{{ $briefingTime1 }}"
                            style="font-size:.88rem;">
                        <div class="small text-muted mt-1">When to send each morning</div>
                    </div>

                    <div class="col-sm-4">
                        <label class="small fw-semibold text-secondary d-block mb-1">
                            <i class="bi bi-globe me-1" style="color:#f59e0b;"></i>Timezone
                        </label>
                        <select name="ai_briefing_timezone" class="form-select form-select-sm"
                            style="font-size:.88rem;">
                            @foreach ($tzGroups as $groupLabel => $tzList)
                                <optgroup label="{{ $groupLabel }}">
                                    @foreach ($tzList as $tz)
                                        <option value="{{ $tz }}"
                                            {{ $briefingTimezone === $tz ? 'selected' : '' }}>
                                            {{ $tz }}
                                        </option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                        <div class="small text-muted mt-1">Your school's local timezone</div>
                    </div>

                    <div class="col-sm-4">
                        <label class="small fw-semibold text-secondary d-block mb-1">
                            <i class="bi bi-people me-1" style="color:#f59e0b;"></i>Send To
                        </label>
                        <select name="ai_briefing_recipient" class="form-select form-select-sm"
                            style="font-size:.88rem;">
                            <option value="admin"     {{ $briefingRecipient === 'admin'     ? 'selected' : '' }}>Admins / Principal only</option>
                            <option value="all_staff" {{ $briefingRecipient === 'all_staff' ? 'selected' : '' }}>All admins + teachers</option>
                        </select>
                        <div class="small text-muted mt-1">Who receives the briefing</div>
                    </div>
                </div>

                {{-- Second shift --}}
                <div class="mt-3">
                    <button type="button" class="btn btn-sm btn-outline-warning"
                        x-show="!showSlot2" @click="showSlot2 = true">
                        <i class="bi bi-plus-circle me-1"></i> Add a second shift time
                    </button>

                    <div x-show="showSlot2" x-transition
                        style="display:{{ $briefingTime2 ? 'block' : 'none' }};">
                        <div class="d-flex align-items-end gap-3 mt-2">
                            <div>
                                <label class="small fw-semibold text-secondary d-block mb-1">
                                    <i class="bi bi-clock me-1" style="color:#f97316;"></i>Second Shift Time
                                </label>
                                <input type="time" name="ai_briefing_time_2"
                                    class="form-control form-control-sm"
                                    value="{{ $briefingTime2 }}"
                                    style="font-size:.88rem;width:160px;">
                                <div class="small text-muted mt-1">e.g. 13:00 for an afternoon shift</div>
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-secondary mb-4"
                                @click="showSlot2 = false; document.querySelector('[name=ai_briefing_time_2]').value = ''">
                                <i class="bi bi-x-lg"></i> Remove
                            </button>
                        </div>
                    </div>
                </div>

            </div>

            {{-- ── Enable / disable row ─────────────────────────────────────── --}}
            <div class="consent-row">
                <div>
                    <div class="fw-semibold" style="font-size:.9rem;color:#1e293b;">
                        Activate morning briefing
                    </div>
                    <div class="small text-muted mt-1" style="max-width:480px;line-height:1.5;">
                        When active, Shikshara Copilot collects live school data — attendance, fees,
                        leave requests, upcoming exams, overdue library books — and sends a concise
                        AI summary to your notification inbox at the scheduled time above.
                    </div>
                    {{-- "paused" callout --}}
                    <div x-show="!briefing" x-transition class="mt-2 small"
                        style="color:#b45309;display:{{ $briefingEnabled ? 'none' : 'block' }};">
                        <i class="bi bi-pause-circle me-1"></i>
                        Briefing is paused — your schedule is saved. Flip the toggle to activate.
                    </div>
                    <div x-show="briefing" x-transition class="mt-2 small"
                        style="color:#15803d;display:{{ $briefingEnabled ? 'block' : 'none' }};">
                        <i class="bi bi-check-circle me-1"></i>
                        Briefing will be sent daily at <strong>{{ $briefingTime1 }}</strong>
                        ({{ $briefingTimezone }}).
                        {{ $briefingTime2 ? 'Second slot: ' . $briefingTime2 . '.' : '' }}
                    </div>
                </div>
                <label class="consent-toggle flex-shrink-0">
                    <input type="checkbox" name="ai_briefing_enabled" value="1"
                        x-model="briefing"
                        {{ $briefingEnabled ? 'checked' : '' }}>
                    <span class="consent-slider"
                        :style="briefing ? 'background:#f59e0b' : 'background:#cbd5e1'"></span>
                </label>
            </div>

            {{-- ── Send now + Preview accordion ─────────────────────────────── --}}
            <div class="mt-3 border-top pt-3 d-flex align-items-start justify-content-between gap-3 flex-wrap">
                <div x-data="{ open: false }">
                    <button type="button" class="btn btn-sm btn-link text-decoration-none px-0 py-0"
                        style="color:#f59e0b;font-size:.8rem;" @click="open = !open">
                        <i class="bi bi-eye me-1"></i>
                        <span x-text="open ? 'Hide example' : 'See what the briefing looks like'"></span>
                        <i class="bi" :class="open ? 'bi-chevron-up' : 'bi-chevron-down'" style="font-size:.65rem;"></i>
                    </button>
                    <div x-show="open" x-transition class="mt-2 p-3 rounded-3"
                        style="background:#fff7ed;border:1px solid #fed7aa;font-size:.8rem;line-height:1.8;">
                        <div style="color:#374151;font-family:monospace;">
                            🌅 <strong>Morning Briefing — {{ bs_date(now(), 'd M Y') }}</strong><br>
                            👥 Students: 342 present, 18 absent (95.0%)<br>
                            ⚠️ 2 teacher(s) absent today<br>
                            💰 Outstanding fees: NPR 45,000.00 (8 students)<br>
                            📋 3 leave request(s) need approval<br>
                            🔴 2 student(s) absent 3+ days in a row — contact parents<br>
                            📝 Terminal Exam in 5 day(s)<br>
                            <span style="color:#6b7280;">Have a great day! → Open Dashboard</span>
                        </div>
                    </div>
                </div>

                {{-- Send now button --}}
                <button type="button" id="briefingNowBtn"
                    onclick="sendBriefingNow()"
                    class="btn btn-sm flex-shrink-0"
                    style="background:#fff7ed;color:#b45309;border:1.5px solid #fed7aa;font-weight:600;font-size:.8rem;">
                    <i class="bi bi-send-fill me-1"></i> Send now
                </button>
            </div>

        </div>
    </div>

    {{-- ── Save ────────────────────────────────────────────────────────────── --}}
    <div class="ai-save-bar">
        <a href="{{ route('admin.settings') }}" class="btn btn-outline-secondary px-4">Cancel</a>
        <button type="submit" class="btn px-5 fw-semibold"
            style="background:linear-gradient(135deg,#6366f1,#8b5cf6);color:#fff;border:none;">
            <i class="bi bi-check2 me-1"></i> Save Settings
        </button>
    </div>

    </form>
</div>
</div>

@push('scripts')
<script>
function sendBriefingNow() {
    const btn = document.getElementById('briefingNowBtn');
    const orig = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status"></span> Generating…';

    fetch('{{ route('admin.settings.ai.briefing.now') }}', {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
        }
    })
    .then(r => r.json())
    .then(data => {
        if (data.status) {
            btn.innerHTML = '<i class="bi bi-check-circle-fill me-1"></i> Sent!';
            btn.style.background = '#dcfce7';
            btn.style.color = '#15803d';
            btn.style.borderColor = '#86efac';
            // Show toast/flash
            const flash = document.createElement('div');
            flash.className = 'alert alert-success alert-dismissible fade show mt-2';
            flash.style.fontSize = '.85rem';
            flash.innerHTML = '<i class="bi bi-sun-fill me-1"></i> Morning briefing sent! Check your notification bell. <button type="button" class="btn-close" data-bs-dismiss="alert"></button>';
            btn.closest('.ai-card-body').insertBefore(flash, btn.closest('.border-top').nextSibling);
        } else {
            btn.innerHTML = '<i class="bi bi-exclamation-circle me-1"></i> Failed';
            btn.style.background = '#fef2f2';
            btn.style.color = '#b91c1c';
            alert(data.message || 'Could not generate briefing.');
            setTimeout(() => { btn.innerHTML = orig; btn.disabled = false; btn.style = ''; }, 2000);
        }
    })
    .catch(() => {
        btn.innerHTML = orig;
        btn.disabled = false;
        alert('Network error — could not reach the server.');
    });
}
</script>
@endpush
@endsection
