@php
    $pageTitle      = 'AI Copilot';
    $header_title   = 'AI Copilot';
    $active_menu    = 'ai_copilot';
    $unlimited      = $snapshot['unlimited'] ?? false;
    $dailyUsed      = $snapshot['daily_used'] ?? 0;
    $dailyBudget    = $snapshot['daily_budget'] ?? 0;
    $dailyPct       = $snapshot['daily_pct'] ?? 0;
    $weeklyUsed     = $snapshot['weekly_used'] ?? 0;
    $weeklyBudget   = $snapshot['weekly_budget'] ?? 0;
    $weeklyPct      = $snapshot['weekly_pct'] ?? 0;
    $weeklyReset    = $snapshot['weekly_reset'] ?? 'Monday';
    $dailyRemaining = max(0, $dailyBudget - $dailyUsed);
@endphp

@extends('tenant.sms.layouts.app')

@section('content')
<div class="container-fluid py-4" style="max-width: 1060px;">

    {{-- Header --}}
    <div class="d-flex align-items-center justify-content-between mb-3">
        <div>
            <h4 class="mb-0 fw-bold">
                <i class="bi bi-robot text-primary me-2"></i>AI Copilot
            </h4>
            <p class="text-muted mb-0 small mt-1">
                Ask anything about your school — attendance, fees, student data, operations.
            </p>
        </div>
        @if(count($history) > 0)
        <form method="POST" action="{{ route('admin.ai.copilot.clear') }}"
              onsubmit="return confirm('Clear conversation history?')">
            @csrf
            <button type="submit" class="btn btn-sm btn-outline-secondary">
                <i class="bi bi-trash3 me-1"></i>Clear Chat
            </button>
        </form>
        @endif
    </div>

    <div class="row g-3">

        {{-- LEFT: Chat area --}}
        <div class="col-lg-8">

            {{-- Quality tier selector --}}
            <div class="mb-3">
                <div class="d-flex gap-2 flex-wrap" id="tier-selector">
                    @foreach($tiers as $key => $tier)
                    <button type="button"
                            class="tier-pill {{ $selectedTier === $key ? 'active' : '' }}"
                            data-tier="{{ $key }}"
                            data-cost="{{ $tier['credit_cost'] }}"
                            title="{{ $tier['description'] }}"
                            {{ empty($tier['available']) ? 'disabled' : '' }}>
                        <span class="tier-icon">{{ $tier['icon'] }}</span>
                        <span class="tier-name">{{ $tier['label'] }}</span>
                        <span class="tier-cost">{{ $tier['credit_cost'] }} cr</span>
                    </button>
                    @endforeach
                </div>
                <p class="text-muted mt-1 mb-0" style="font-size:11px;">
                    <i class="bi bi-info-circle me-1"></i>
                    Standard = fastest &middot; Enhanced = smarter &middot; Deep Think = best quality
                </p>
            </div>

            {{-- Chat card --}}
            <div class="card border-0 shadow-sm">
                <div class="card-body p-0 d-flex flex-column" style="height:62vh;">

                    {{-- Message feed --}}
                    <div id="chat-feed" class="flex-grow-1 overflow-auto p-3 p-md-4"
                         style="background:#f8f9fb;">

                        @if(count($history) === 0)
                        <div class="text-center py-5 text-muted" id="welcome-msg">
                            <i class="bi bi-robot display-4 text-primary mb-3 d-block"></i>
                            <p class="fw-semibold mb-1">Hello! I am your AI School Copilot.</p>
                            <p class="small">Ask me about attendance, fees, student data, or school operations.</p>
                            <div class="mt-3 d-flex flex-wrap justify-content-center gap-2">
                                @foreach(["What's today's attendance rate?","How much are outstanding fees?","How many students do we have?","Give me a quick school summary."] as $s)
                                <button class="btn btn-sm btn-outline-primary rounded-pill suggest-btn" data-text="{{ $s }}">{{ $s }}</button>
                                @endforeach
                            </div>
                        </div>
                        @endif

                        @foreach($history as $turn)
                            @if($turn['role'] === 'user')
                            <div class="d-flex justify-content-end mb-2">
                                <div class="p-3 rounded-3 bg-primary text-white"
                                     style="max-width:78%;white-space:pre-wrap;font-size:.9rem;line-height:1.6;">{{ $turn['content'] }}</div>
                            </div>
                            @else
                            <div class="d-flex justify-content-start mb-3 gap-2">
                                <div class="flex-shrink-0 mt-1">
                                    <div class="rounded-circle bg-primary d-flex align-items-center justify-content-center" style="width:30px;height:30px;">
                                        <i class="bi bi-robot text-white" style="font-size:13px;"></i>
                                    </div>
                                </div>
                                <div class="p-3 rounded-3 bg-white border"
                                     style="max-width:78%;white-space:pre-wrap;font-size:.9rem;line-height:1.6;">{{ $turn['content'] }}</div>
                            </div>
                            @endif
                        @endforeach

                        <div id="typing-indicator" class="d-flex justify-content-start mb-3 gap-2 d-none">
                            <div class="flex-shrink-0 mt-1">
                                <div class="rounded-circle bg-primary d-flex align-items-center justify-content-center" style="width:30px;height:30px;">
                                    <i class="bi bi-robot text-white" style="font-size:13px;"></i>
                                </div>
                            </div>
                            <div class="p-3 rounded-3 bg-white border">
                                <span class="typing-dots"><span></span><span></span><span></span></span>
                            </div>
                        </div>
                    </div>

                    {{-- Input bar --}}
                    <div class="border-top p-3 bg-white">
                        @if(session('info'))
                        <div class="alert alert-info alert-dismissible fade show py-2 mb-2 small">
                            {{ session('info') }}
                            <button type="button" class="btn-close btn-sm" data-bs-dismiss="alert"></button>
                        </div>
                        @endif

                        <div class="d-flex align-items-center gap-2 mb-2">
                            <span class="text-muted" style="font-size:11px;">Mode:</span>
                            <span id="active-tier-badge" class="badge rounded-pill px-2 py-1"
                                  style="font-size:11px;background:#f1f5f9;color:#475569;">
                                {{ $tiers[$selectedTier]['icon'] }} {{ $tiers[$selectedTier]['label'] }}
                                &mdash; {{ $tiers[$selectedTier]['credit_cost'] }} credit{{ $tiers[$selectedTier]['credit_cost'] > 1 ? 's' : '' }} per message
                            </span>
                        </div>

                        <form id="chat-form" class="d-flex gap-2">
                            @csrf
                            <input type="text" id="chat-input" class="form-control"
                                   placeholder="Ask me anything about your school..."
                                   autocomplete="off" maxlength="1000" required>
                            <button type="submit" class="btn btn-primary px-4" id="send-btn">
                                <i class="bi bi-send-fill"></i>
                            </button>
                        </form>
                        <p class="text-muted mt-2 mb-0" style="font-size:11px;">
                            <i class="bi bi-shield-check me-1"></i>Responses are based on your school's live data.
                            AI can make mistakes &mdash; verify critical decisions independently.
                        </p>
                    </div>
                </div>
            </div>
        </div>

        {{-- RIGHT: Usage panel --}}
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-3">

                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <h6 class="mb-0 fw-semibold" style="font-size:.82rem;color:#374151;">
                            <i class="bi bi-lightning-charge-fill text-warning me-1"></i>AI Credits
                        </h6>
                        <button id="refresh-usage-btn" class="btn btn-sm p-0 text-muted border-0" title="Refresh">
                            <i class="bi bi-arrow-clockwise" style="font-size:13px;"></i>
                        </button>
                    </div>

                    @if($unlimited)
                    <div class="text-center py-3">
                        <div class="mb-2" style="font-size:2rem;">&#x267E;&#xFE0F;</div>
                        <p class="fw-semibold mb-0" style="font-size:.85rem;color:#1e293b;">Unlimited Credits</p>
                        <p class="text-muted mb-0 small">Max plan &mdash; no daily cap</p>
                    </div>
                    @else

                    {{-- Daily --}}
                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-baseline mb-1">
                            <span style="font-size:.75rem;color:#64748b;font-weight:500;">Today</span>
                            <span id="daily-count" style="font-size:.78rem;font-weight:600;color:#1e293b;">
                                {{ $dailyUsed }} / {{ $dailyBudget }}
                            </span>
                        </div>
                        <div class="progress" style="height:6px;border-radius:4px;background:#e2e8f0;">
                            <div id="daily-bar"
                                 class="progress-bar {{ $dailyPct >= 90 ? 'bg-danger' : ($dailyPct >= 70 ? 'bg-warning' : 'bg-primary') }}"
                                 style="width:{{ $dailyPct }}%;border-radius:4px;transition:width .4s;"></div>
                        </div>
                        <p class="text-muted mb-0 mt-1" style="font-size:10px;">
                            Resets at midnight
                        </p>
                    </div>

                    {{-- Weekly --}}
                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-baseline mb-1">
                            <span style="font-size:.75rem;color:#64748b;font-weight:500;">This Week</span>
                            <span id="weekly-count" style="font-size:.78rem;font-weight:600;color:#1e293b;">
                                {{ $weeklyUsed }} / {{ $weeklyBudget }}
                            </span>
                        </div>
                        <div class="progress" style="height:6px;border-radius:4px;background:#e2e8f0;">
                            <div id="weekly-bar"
                                 class="progress-bar {{ $weeklyPct >= 90 ? 'bg-danger' : ($weeklyPct >= 70 ? 'bg-warning' : 'bg-success') }}"
                                 style="width:{{ $weeklyPct }}%;border-radius:4px;transition:width .4s;"></div>
                        </div>
                        <p class="text-muted mb-0 mt-1" style="font-size:10px;">
                            Resets {{ $weeklyReset }}
                        </p>
                    </div>

                    {{-- Remaining callout --}}
                    @php
                        $remPct   = $dailyPct;
                        $remColor = $remPct >= 90 ? '#dc2626' : ($remPct >= 70 ? '#d97706' : '#2563eb');
                        $remBg    = $remPct >= 90 ? '#fef2f2' : ($remPct >= 70 ? '#fffbeb' : '#eff6ff');
                        $remBorder= $remPct >= 90 ? '#fee2e2' : ($remPct >= 70 ? '#fef3c7' : '#dbeafe');
                    @endphp
                    <div id="credits-remaining-box" class="rounded-2 p-2 mb-3 text-center"
                         style="background:{{ $remBg }};border:1px solid {{ $remBorder }};">
                        <div id="credits-remaining-num"
                             style="font-size:1.5rem;font-weight:700;color:{{ $remColor }};">
                            {{ $dailyRemaining }}
                        </div>
                        <div style="font-size:.7rem;color:#64748b;">credits remaining today</div>
                    </div>
                    @endif

                    {{-- Credit cost table --}}
                    <div class="mb-3">
                        <p class="mb-2" style="font-size:.68rem;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:.06em;">
                            Cost Per Message
                        </p>
                        @foreach($tiers as $key => $tier)
                        <div class="d-flex align-items-center justify-content-between py-1"
                             style="border-bottom:1px solid #f1f5f9;">
                            <span style="font-size:.78rem;color:#374151;">
                                {{ $tier['icon'] }} {{ $tier['label'] }}
                            </span>
                            <span class="badge rounded-pill"
                                  style="font-size:.68rem;
                                  background:{{ $key==='standard' ? '#dcfce7' : ($key==='enhanced' ? '#fef9c3' : '#fee2e2') }};
                                  color:{{ $key==='standard' ? '#166534' : ($key==='enhanced' ? '#854d0e' : '#991b1b') }};">
                                {{ $tier['credit_cost'] }} cr / msg
                            </span>
                        </div>
                        @endforeach
                    </div>

                    @if(!$unlimited && $planBudget < 400)
                    <div class="text-center">
                        <a href="#" class="btn btn-sm btn-outline-primary w-100" style="font-size:.75rem;">
                            <i class="bi bi-arrow-up-circle me-1"></i>Upgrade for more credits
                        </a>
                    </div>
                    @endif

                </div>
            </div>
        </div>

    </div>
</div>
@endsection

@push('styles')
<style>
.tier-pill {
    display:inline-flex; align-items:center; gap:6px;
    padding:6px 14px 6px 10px;
    border:1.5px solid #e2e8f0; border-radius:999px;
    background:#fff; cursor:pointer; white-space:nowrap; line-height:1;
    transition:border-color .15s, box-shadow .15s, background .15s;
}
.tier-pill:hover:not(:disabled) { border-color:#93c5fd; background:#f0f9ff; }
.tier-pill.active {
    border-color:#3b82f6; background:#eff6ff;
    box-shadow:0 0 0 3px rgba(59,130,246,.12);
}
.tier-pill:disabled { opacity:.45; cursor:not-allowed; }
.tier-icon { font-size:.85rem; }
.tier-name { font-size:.82rem; font-weight:600; color:#1e293b; }
.tier-cost { font-size:.68rem; color:#94a3b8; background:#f1f5f9;
             padding:1px 6px; border-radius:99px; }

.typing-dots span {
    display:inline-block; width:7px; height:7px; margin:0 2px;
    background:#adb5bd; border-radius:50%;
    animation:typingPulse 1.2s infinite ease-in-out;
}
.typing-dots span:nth-child(2) { animation-delay:.2s; }
.typing-dots span:nth-child(3) { animation-delay:.4s; }
@keyframes typingPulse {
    0%,60%,100% { transform:translateY(0);opacity:.5; }
    30%          { transform:translateY(-5px);opacity:1; }
}
#chat-feed { scroll-behavior:smooth; }
</style>
@endpush

@push('scripts')
<script>
(function(){
    const feed       = document.getElementById('chat-feed');
    const form       = document.getElementById('chat-form');
    const input      = document.getElementById('chat-input');
    const sendBtn    = document.getElementById('send-btn');
    const typing     = document.getElementById('typing-indicator');
    const welcomeEl  = document.getElementById('welcome-msg');
    const tierBadge  = document.getElementById('active-tier-badge');
    const askUrl     = "{{ route('admin.ai.copilot.ask') }}";
    const usageUrl   = "{{ route('admin.ai.copilot.usage') }}";
    const csrf       = document.querySelector('meta[name="csrf-token"]')?.content || "{{ csrf_token() }}";
    const tiersData  = @json($tiers);
    let selectedTier = "{{ $selectedTier }}";

    // ── Tier selector ────────────────────────────────────────────
    document.querySelectorAll('.tier-pill:not([disabled])').forEach(btn => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('.tier-pill').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            selectedTier = btn.dataset.tier;
            const t = tiersData[selectedTier];
            if (t && tierBadge) {
                tierBadge.textContent = `${t.icon} ${t.label} — ${t.credit_cost} credit${t.credit_cost>1?'s':''} per message`;
            }
        });
    });

    // ── Suggestion pills ─────────────────────────────────────────
    document.querySelectorAll('.suggest-btn').forEach(btn => {
        btn.addEventListener('click', () => { input.value = btn.dataset.text; input.focus(); });
    });

    scrollBottom();

    // ── Refresh button ───────────────────────────────────────────
    const refreshBtn = document.getElementById('refresh-usage-btn');
    if (refreshBtn) refreshBtn.addEventListener('click', refreshUsage);

    // ── Submit ───────────────────────────────────────────────────
    form.addEventListener('submit', async e => {
        e.preventDefault();
        const message = input.value.trim();
        if (!message) return;

        if (welcomeEl) welcomeEl.style.display = 'none';
        appendBubble('user', message);
        input.value = '';
        sendBtn.disabled = true;
        typing.classList.remove('d-none');
        scrollBottom();

        try {
            const res  = await fetch(askUrl, {
                method: 'POST',
                headers: { 'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':csrf },
                body:   JSON.stringify({ message, quality_tier: selectedTier }),
            });
            const json = await res.json();
            typing.classList.add('d-none');

            if (json.success) {
                appendBubble('assistant', json.reply, json.quality_tier);
                if (json.usage) updateUsagePanel(json.usage);
            } else {
                appendBubble('error', json.error || 'Something went wrong. Please try again.');
            }
        } catch(err) {
            typing.classList.add('d-none');
            appendBubble('error', 'Network error — please check your connection and try again.');
        }

        sendBtn.disabled = false;
        input.focus();
        scrollBottom();
    });

    // ── Update usage panel ───────────────────────────────────────
    function updateUsagePanel(u) {
        if (u.unlimited) return;
        const dCount = document.getElementById('daily-count');
        const dBar   = document.getElementById('daily-bar');
        const wCount = document.getElementById('weekly-count');
        const wBar   = document.getElementById('weekly-bar');
        const rNum   = document.getElementById('credits-remaining-num');

        if (dCount) dCount.textContent = `${u.daily_used} / ${u.daily_budget}`;
        if (wCount) wCount.textContent = `${u.weekly_used} / ${u.weekly_budget}`;
        if (dBar) {
            dBar.style.width = u.daily_pct + '%';
            dBar.className   = 'progress-bar ' + barCol(u.daily_pct, 'primary');
        }
        if (wBar) {
            wBar.style.width = u.weekly_pct + '%';
            wBar.className   = 'progress-bar ' + barCol(u.weekly_pct, 'success');
        }
        const rem = Math.max(0, u.daily_budget - u.daily_used);
        if (rNum) {
            rNum.textContent = rem;
            rNum.style.color = u.daily_pct >= 90 ? '#dc2626' : (u.daily_pct >= 70 ? '#d97706' : '#2563eb');
        }
    }

    function barCol(pct, fallback) {
        return pct >= 90 ? 'bg-danger' : (pct >= 70 ? 'bg-warning' : `bg-${fallback}`);
    }

    async function refreshUsage() {
        try {
            const res  = await fetch(usageUrl, { headers: { 'Accept':'application/json','X-CSRF-TOKEN':csrf } });
            const json = await res.json();
            if (json.success && json.usage) updateUsagePanel(json.usage);
        } catch(_) {}
    }

    function appendBubble(role, text, tierKey) {
        const wrap = document.createElement('div');
        if (role === 'user') {
            wrap.className = 'd-flex justify-content-end mb-2';
            wrap.innerHTML = `<div class="p-3 rounded-3 bg-primary text-white"
                style="max-width:78%;white-space:pre-wrap;font-size:.9rem;line-height:1.6;">${escHtml(text)}</div>`;
        } else if (role === 'assistant') {
            const t = tiersData[tierKey] ?? {};
            const tag = t.label
                ? `<span style="font-size:10px;color:#94a3b8;display:block;margin-bottom:4px;">${escHtml(t.icon||'')} ${escHtml(t.label)} mode</span>`
                : '';
            wrap.className = 'd-flex justify-content-start mb-3 gap-2';
            wrap.innerHTML = `
                <div class="flex-shrink-0 mt-1">
                    <div class="rounded-circle bg-primary d-flex align-items-center justify-content-center" style="width:30px;height:30px;">
                        <i class="bi bi-robot text-white" style="font-size:13px;"></i>
                    </div>
                </div>
                <div class="p-3 rounded-3 bg-white border" style="max-width:78%;font-size:.9rem;line-height:1.6;">
                    ${tag}<span style="white-space:pre-wrap;">${escHtml(text)}</span>
                </div>`;
        } else {
            wrap.className = 'd-flex justify-content-start mb-3';
            wrap.innerHTML = `<div class="alert alert-danger py-2 mb-0 small">${escHtml(text)}</div>`;
        }
        feed.insertBefore(wrap, typing);
        scrollBottom();
    }

    function scrollBottom() { feed.scrollTop = feed.scrollHeight; }
    function escHtml(s) {
        return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }
})();
</script>
@endpush
