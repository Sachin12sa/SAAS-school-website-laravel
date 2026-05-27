@php
    $pageTitle      = 'AI Copilot';
    $header_title   = 'AI Copilot';
    $active_menu    = 'ai_copilot';
@endphp

@extends('tenant.sms.layouts.app')

@section('content')
<div class="container-fluid py-4" style="max-width: 900px;">

    {{-- ── Header row ─────────────────────────────────────────────────── --}}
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

    {{-- ── Model selector ─────────────────────────────────────────────── --}}
    <div class="mb-3">
        <div class="model-selector d-flex gap-2 flex-wrap" id="model-selector">
            @foreach($models as $key => $m)
            <button type="button"
                    class="model-pill {{ $selectedProvider === $key ? 'active' : '' }}"
                    data-provider="{{ $key }}">
                @if($m['badge'] === 'gemini')
                    <span class="model-dot" style="background: linear-gradient(135deg,#4285f4,#34a853,#fbbc04,#ea4335);"></span>
                @elseif($m['badge'] === 'groq')
                    <span class="model-dot" style="background: #f97316;"></span>
                @elseif($m['badge'] === 'openai')
                    <span class="model-dot" style="background: #10a37f;"></span>
                @else
                    <span class="model-dot" style="background: #8b5cf6;"></span>
                @endif
                <span class="model-name">{{ $m['label'] }}</span>
                <span class="model-sub">{{ $m['sub'] }}</span>
            </button>
            @endforeach
        </div>
    </div>

    {{-- ── Chat card ───────────────────────────────────────────────────── --}}
    <div class="card border-0 shadow-sm">
        <div class="card-body p-0 d-flex flex-column" style="height: 65vh;">

            {{-- Message feed --}}
            <div id="chat-feed"
                 class="flex-grow-1 overflow-auto p-3 p-md-4"
                 style="background: #f8f9fb;">

                @if(count($history) === 0)
                <div class="text-center py-5 text-muted" id="welcome-msg">
                    <i class="bi bi-robot display-4 text-primary mb-3 d-block"></i>
                    <p class="fw-semibold mb-1">Hello! I'm your AI School Copilot.</p>
                    <p class="small">Ask me about attendance, fees, student data, or school operations.</p>
                    <div class="mt-3 d-flex flex-wrap justify-content-center gap-2">
                        @foreach([
                            "What's today's attendance rate?",
                            "How much are outstanding fees?",
                            "How many students do we have?",
                            "Give me a quick school summary."
                        ] as $suggestion)
                        <button class="btn btn-sm btn-outline-primary rounded-pill suggest-btn"
                                data-text="{{ $suggestion }}">
                            {{ $suggestion }}
                        </button>
                        @endforeach
                    </div>
                </div>
                @endif

                {{-- Load existing history from session --}}
                @foreach($history as $turn)
                    @if($turn['role'] === 'user')
                    <div class="d-flex justify-content-end mb-2">
                        <div class="p-3 rounded-3 bg-primary text-white"
                             style="max-width:78%; white-space:pre-wrap; font-size:.9rem; line-height:1.6;">{{ $turn['content'] }}</div>
                    </div>
                    @else
                    <div class="d-flex justify-content-start mb-3 gap-2">
                        <div class="flex-shrink-0 mt-1">
                            <div class="rounded-circle bg-primary d-flex align-items-center justify-content-center"
                                 style="width:30px;height:30px;">
                                <i class="bi bi-robot text-white" style="font-size:13px;"></i>
                            </div>
                        </div>
                        <div class="p-3 rounded-3 bg-white border"
                             style="max-width:78%; white-space:pre-wrap; font-size:.9rem; line-height:1.6;">{{ $turn['content'] }}</div>
                    </div>
                    @endif
                @endforeach

                {{-- Typing indicator --}}
                <div id="typing-indicator" class="d-flex justify-content-start mb-3 gap-2 d-none">
                    <div class="flex-shrink-0 mt-1">
                        <div class="rounded-circle bg-primary d-flex align-items-center justify-content-center"
                             style="width:30px;height:30px;">
                            <i class="bi bi-robot text-white" style="font-size:13px;"></i>
                        </div>
                    </div>
                    <div class="p-3 rounded-3 bg-white border">
                        <span class="typing-dots">
                            <span></span><span></span><span></span>
                        </span>
                    </div>
                </div>
            </div>

            {{-- ── Input bar ──────────────────────────────────────────── --}}
            <div class="border-top p-3 bg-white">
                @if(session('info'))
                <div class="alert alert-info alert-dismissible fade show py-2 mb-2 small">
                    {{ session('info') }}
                    <button type="button" class="btn-close btn-sm" data-bs-dismiss="alert"></button>
                </div>
                @endif

                {{-- Active model badge --}}
                <div class="d-flex align-items-center gap-2 mb-2">
                    <span class="text-muted" style="font-size:11px;">Using:</span>
                    <span id="active-model-badge" class="badge rounded-pill px-2 py-1" style="font-size:11px; background:#f1f5f9; color:#475569;">
                        {{ $models[$selectedProvider]['label'] ?? 'AI' }}
                    </span>
                    <span class="text-muted" style="font-size:11px;" id="model-switch-hint">
                        — switch above to try a different model
                    </span>
                </div>

                <form id="chat-form" class="d-flex gap-2">
                    @csrf
                    <input type="text"
                           id="chat-input"
                           class="form-control"
                           placeholder="Ask me anything about your school…"
                           autocomplete="off"
                           maxlength="1000"
                           required>
                    <button type="submit" class="btn btn-primary px-4" id="send-btn">
                        <i class="bi bi-send-fill"></i>
                    </button>
                </form>
                <p class="text-muted mt-2 mb-0" style="font-size:11px;">
                    <i class="bi bi-shield-check me-1"></i>Responses are based on your school's live data.
                    AI can make mistakes — verify critical decisions independently.
                </p>
            </div>
        </div>
    </div>

</div>
@endsection

@push('styles')
<style>
/* ── Model selector pills ───────────────────────────────────────── */
.model-pill {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 7px 14px 7px 10px;
    border: 1.5px solid #e2e8f0;
    border-radius: 999px;
    background: #fff;
    cursor: pointer;
    transition: border-color .15s, box-shadow .15s, background .15s;
    white-space: nowrap;
}
.model-pill:hover {
    border-color: #93c5fd;
    background: #f0f9ff;
}
.model-pill.active {
    border-color: #3b82f6;
    background: #eff6ff;
    box-shadow: 0 0 0 3px rgba(59,130,246,.12);
}
.model-dot {
    width: 10px;
    height: 10px;
    border-radius: 50%;
    flex-shrink: 0;
}
.model-name {
    font-size: .82rem;
    font-weight: 600;
    color: #1e293b;
}
.model-sub {
    font-size: .7rem;
    color: #94a3b8;
    font-weight: 400;
}

/* ── Typing dots ──────────────────────────────────────────────────  */
.typing-dots span {
    display: inline-block;
    width: 7px; height: 7px;
    margin: 0 2px;
    background: #adb5bd;
    border-radius: 50%;
    animation: typingPulse 1.2s infinite ease-in-out;
}
.typing-dots span:nth-child(2) { animation-delay: .2s; }
.typing-dots span:nth-child(3) { animation-delay: .4s; }
@keyframes typingPulse {
    0%,60%,100% { transform:translateY(0); opacity:.5; }
    30%          { transform:translateY(-5px); opacity:1; }
}

#chat-feed { scroll-behavior: smooth; }
</style>
@endpush

@push('scripts')
<script>
(function () {
    const feed       = document.getElementById('chat-feed');
    const form       = document.getElementById('chat-form');
    const input      = document.getElementById('chat-input');
    const sendBtn    = document.getElementById('send-btn');
    const typing     = document.getElementById('typing-indicator');
    const welcomeEl  = document.getElementById('welcome-msg');
    const modelBadge = document.getElementById('active-model-badge');
    const askUrl     = "{{ route('admin.ai.copilot.ask') }}";
    const csrf       = document.querySelector('meta[name="csrf-token"]')?.content || "{{ csrf_token() }}";

    // Track selected provider
    let selectedProvider = "{{ $selectedProvider }}";

    // ── Model selector ─────────────────────────────────────────────
    const modelData = @json($models);

    document.querySelectorAll('.model-pill').forEach(btn => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('.model-pill').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            selectedProvider = btn.dataset.provider;

            // Update active badge
            const m = modelData[selectedProvider];
            if (m) modelBadge.textContent = m.label;
        });
    });

    // ── Suggestion pills ───────────────────────────────────────────
    document.querySelectorAll('.suggest-btn').forEach(btn => {
        btn.addEventListener('click', () => { input.value = btn.dataset.text; input.focus(); });
    });

    // ── Scroll to bottom on load ───────────────────────────────────
    scrollBottom();

    // ── Send message ───────────────────────────────────────────────
    form.addEventListener('submit', async (e) => {
        e.preventDefault();

        const message = input.value.trim();
        if (!message) return;

        if (welcomeEl) welcomeEl.style.display = 'none';

        appendBubble('user', message);
        input.value  = '';
        sendBtn.disabled = true;

        typing.classList.remove('d-none');
        scrollBottom();

        try {
            const res  = await fetch(askUrl, {
                method:  'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                body:    JSON.stringify({ message, provider: selectedProvider }),
            });
            const json = await res.json();

            typing.classList.add('d-none');

            if (json.success) {
                appendBubble('assistant', json.reply, json.model);
            } else {
                appendBubble('error', json.error || 'Something went wrong. Please try again.');
            }

        } catch (err) {
            typing.classList.add('d-none');
            appendBubble('error', 'Network error — please check your connection and try again.');
        }

        sendBtn.disabled = false;
        input.focus();
        scrollBottom();
    });

    // ── Helpers ────────────────────────────────────────────────────
    function appendBubble(role, text, modelLabel) {
        const wrap = document.createElement('div');

        if (role === 'user') {
            wrap.className = 'd-flex justify-content-end mb-2';
            wrap.innerHTML = `<div class="p-3 rounded-3 bg-primary text-white"
                style="max-width:78%;white-space:pre-wrap;font-size:.9rem;line-height:1.6;">${escHtml(text)}</div>`;

        } else if (role === 'assistant') {
            const modelTag = modelLabel
                ? `<span style="font-size:10px;color:#94a3b8;display:block;margin-bottom:4px;">${escHtml(modelLabel)}</span>`
                : '';
            wrap.className = 'd-flex justify-content-start mb-3 gap-2';
            wrap.innerHTML = `
                <div class="flex-shrink-0 mt-1">
                    <div class="rounded-circle bg-primary d-flex align-items-center justify-content-center"
                         style="width:30px;height:30px;">
                        <i class="bi bi-robot text-white" style="font-size:13px;"></i>
                    </div>
                </div>
                <div class="p-3 rounded-3 bg-white border"
                     style="max-width:78%;font-size:.9rem;line-height:1.6;">
                    ${modelTag}
                    <span style="white-space:pre-wrap;">${escHtml(text)}</span>
                </div>`;

        } else {
            wrap.className = 'd-flex justify-content-start mb-3';
            wrap.innerHTML = `<div class="alert alert-danger py-2 mb-0 small">${escHtml(text)}</div>`;
        }

        feed.insertBefore(wrap, typing);
        scrollBottom();
    }

    function scrollBottom() { feed.scrollTop = feed.scrollHeight; }

    function escHtml(str) {
        return String(str)
            .replace(/&/g,'&amp;').replace(/</g,'&lt;')
            .replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }
})();
</script>
@endpush
