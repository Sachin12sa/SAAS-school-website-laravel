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
            <span class="ms-auto small text-muted">{{ now()->format('F Y') }}</span>
        </div>
        <div class="ai-card-body">

            @if ($isGroqDefault)
                {{-- Groq school — unlimited basic features, show generation count only --}}
                <div class="d-flex align-items-center gap-3 mb-3 p-3 rounded-3"
                     style="background:#f0fdf4;border:1px solid #bbf7d0;">
                    <div style="width:36px;height:36px;border-radius:50%;background:linear-gradient(135deg,#22c55e,#16a34a);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                        <i class="bi bi-infinity text-white"></i>
                    </div>
                    <div>
                        <div class="fw-semibold" style="color:#15803d;font-size:.88rem;">Unlimited Basic AI (Groq)</div>
                        <div class="small" style="color:#16a34a;">
                            Homework, notices, SMS &amp; report remarks — free, no monthly cap.
                        </div>
                    </div>
                </div>
                <div class="usage-row">
                    <div class="usage-stat">
                        <div class="stat-label">Generations This Month</div>
                        <div class="stat-value">{{ number_format($usage['generations']) }}</div>
                        <div class="stat-sub">No limit · Groq free tier</div>
                        <div class="ai-bar mt-2">
                            <div class="ai-bar-fill" style="width:{{ min($usage['generations'], 100) }}%;background:linear-gradient(90deg,#22c55e,#16a34a);"></div>
                        </div>
                    </div>
                    <div class="usage-stat">
                        <div class="stat-label">Cost This Month</div>
                        <div class="stat-value">$0.00</div>
                        <div class="stat-sub">Groq is completely free</div>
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
        $canClaude  = in_array('claude',  $allowedProviders);
        $canOpenAI  = in_array('openai',  $allowedProviders);
        $canGemini  = in_array('gemini',  $allowedProviders);
        // If saved provider is no longer allowed, fall back to groq
        $savedProvider = in_array($v('ai_provider','groq'), $allowedProviders)
            ? $v('ai_provider','groq')
            : 'groq';
    @endphp

    <div class="ai-card"
        x-data="{ provider: '{{ $savedProvider }}' }">

        <div class="ai-card-head">
            <div class="icon-wrap"><i class="bi bi-cpu-fill"></i></div>
            <h6>Preferred AI Provider</h6>
            <span class="ms-auto small text-muted">Used for basic generators (notices, SMS, homework…)</span>
        </div>
        <div class="ai-card-body">

            {{-- Explanation --}}
            <p class="small text-muted mb-3" style="line-height:1.6;">
                <strong>Groq is the default</strong> — it's free and handles all basic generators perfectly.
                Switch to Gemini, OpenAI, or Claude if you want higher-quality output for generators.
                Advanced features (insights, copilot) automatically use the best available paid provider regardless of this setting.
            </p>

            <div class="provider-tabs">

                {{-- Groq — always available --}}
                <div class="provider-tab" :class="{ active: provider === 'groq' }"
                    @click="provider = 'groq'" style="cursor:pointer;">
                    <div class="tab-name">Groq</div>
                    <div class="tab-badge free">FREE · Default</div>
                    <div class="tab-desc">Llama 3.3 70B · Fast</div>
                </div>

                {{-- Gemini — AI Starter, Pro, or Unlimited --}}
                @if ($canGemini)
                    <div class="provider-tab" :class="{ active: provider === 'gemini' }"
                        @click="provider = 'gemini'" style="cursor:pointer;">
                        <div class="tab-name">Gemini</div>
                        <div class="tab-badge" style="background:#e8f5e9;color:#2e7d32;">Google</div>
                        <div class="tab-desc">2.5 Flash · Free quota</div>
                    </div>
                @else
                    <div class="provider-tab provider-locked" title="Requires AI Starter add-on or Pro/Max plan">
                        <div class="tab-name" style="color:#94a3b8;">Gemini</div>
                        <div class="tab-badge" style="background:#f1f5f9;color:#94a3b8;">Google</div>
                        <div class="tab-desc" style="color:#cbd5e1;">
                            <i class="bi bi-lock-fill" style="font-size:.6rem;"></i>
                            AI Starter+ required
                        </div>
                    </div>
                @endif

                {{-- OpenAI — AI Pro or Unlimited --}}
                @if ($canOpenAI)
                    <div class="provider-tab" :class="{ active: provider === 'openai' }"
                        @click="provider = 'openai'" style="cursor:pointer;">
                        <div class="tab-name">OpenAI</div>
                        <div class="tab-badge paid">GPT-4o</div>
                        <div class="tab-desc">GPT-4o Mini · Smart</div>
                    </div>
                @else
                    <div class="provider-tab provider-locked" title="Requires AI Pro add-on">
                        <div class="tab-name" style="color:#94a3b8;">OpenAI</div>
                        <div class="tab-badge paid">GPT-4o</div>
                        <div class="tab-desc" style="color:#cbd5e1;">
                            <i class="bi bi-lock-fill" style="font-size:.6rem;"></i>
                            AI Pro+ required
                        </div>
                    </div>
                @endif

                {{-- Claude — AI Pro or Unlimited --}}
                @if ($canClaude)
                    <div class="provider-tab" :class="{ active: provider === 'claude' }"
                        @click="provider = 'claude'" style="cursor:pointer;">
                        <div class="tab-name">Claude</div>
                        <div class="tab-badge paid">Anthropic</div>
                        <div class="tab-desc">Haiku · Best quality</div>
                    </div>
                @else
                    <div class="provider-tab provider-locked" title="Requires AI Pro add-on">
                        <div class="tab-name" style="color:#94a3b8;">Claude</div>
                        <div class="tab-badge paid">Anthropic</div>
                        <div class="tab-desc" style="color:#cbd5e1;">
                            <i class="bi bi-lock-fill" style="font-size:.6rem;"></i>
                            AI Pro+ required
                        </div>
                    </div>
                @endif

            </div>

            <input type="hidden" name="ai_provider" :value="provider">

            {{-- Context-sensitive hint --}}
            <div class="mt-3 rounded-3 px-3 py-2" style="font-size:.8rem;line-height:1.5;"
                :style="provider === 'groq'
                    ? 'background:#f0fdf4;color:#166534;border:1px solid #bbf7d0;'
                    : 'background:#f5f3ff;color:#4338ca;border:1px solid #c7d2fe;'"
                x-cloak>
                <span x-show="provider === 'groq'">
                    <i class="bi bi-check-circle-fill me-1"></i>
                    <strong>Groq selected</strong> — all generators are completely free. No usage limits.
                </span>
                <span x-show="provider === 'gemini'">
                    <i class="bi bi-stars me-1"></i>
                    <strong>Gemini selected</strong> — generators use Gemini 2.0 Flash (Google's free-tier).
                    Advanced features (insights, copilot) still auto-select the best available provider.
                </span>
                <span x-show="provider === 'openai'">
                    <i class="bi bi-stars me-1"></i>
                    <strong>OpenAI selected</strong> — generators use GPT-4o Mini.
                    Switch back to Groq anytime to conserve your quota.
                </span>
                <span x-show="provider === 'claude'">
                    <i class="bi bi-stars me-1"></i>
                    <strong>Claude selected</strong> — generators use Claude Haiku (highest quality).
                    Switch back to Groq anytime to conserve your monthly token quota.
                </span>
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
@endsection
