@php
    $pageTitle    = 'Shikshara Copilot';
    $header_title = 'Shikshara Copilot';
    $active_menu  = 'ai_copilot';

    // Token snapshot
    $weekUsed    = $snapshot['week_used']      ?? 0;
    $weekBudget  = $snapshot['week_budget']    ?? 30_000;
    $weekPct     = $snapshot['week_pct']       ?? 0;
    $weekUnlim   = $snapshot['week_unlimited'] ?? false;
    $weekReset   = $snapshot['week_reset']     ?? 'Monday';
    $dailyUsed   = $snapshot['daily_used']     ?? 0;
    $dailyBudget = $snapshot['daily_budget']   ?? 50_000;
    $dailyPct    = $snapshot['daily_pct']      ?? 0;
    $dailyReset  = $snapshot['daily_reset']    ?? 'midnight';

    $fmtT = fn(int $n) => $n >= 1_000_000
        ? number_format($n / 1_000_000, 1) . 'M'
        : ($n >= 1_000 ? number_format($n / 1_000, 1) . 'k' : (string) $n);

    $blocked = (!$weekUnlim && $weekPct >= 100) || ($dailyPct >= 100);

    $md = function(string $text): string {
        $html = e($text);
        $html = preg_replace('/\*\*([^*\n]+)\*\*/', '<strong>$1</strong>', $html);
        $html = preg_replace_callback(
            '/\[([^\]]+)\]\((https?:\/\/[^)\s]+)\)/',
            fn($m) => '<a href="'.$m[2].'" target="_blank" rel="noopener noreferrer" class="copilot-link">'
                    . $m[1].' <i class="bi bi-box-arrow-up-right" style="font-size:.6em;vertical-align:.1em;"></i></a>',
            $html
        );
        return $html;
    };

    $convId    = $conversation->id;
    $modelPref = $conversation->model_preference ?? 'quick';
    $convTitle = $conversation->title;
    $askUrl    = route('admin.ai.copilot.ask',     $convId);
    $modelUrl  = route('admin.ai.copilot.model',   $convId);
    $deleteUrl = route('admin.ai.copilot.destroy', $convId);
    $newUrl    = route('admin.ai.copilot.new');
@endphp

@extends('tenant.sms.layouts.app')

@section('content')

<div id="copilot-shell" class="d-flex"
     style="height:calc(100vh - 120px);min-height:500px;overflow:hidden;
            border-radius:16px;box-shadow:0 4px 24px rgba(0,0,0,.08);">

    {{-- ── SIDEBAR ─────────────────────────────────────────────────────────── --}}
    <div id="copilot-sidebar"
         class="d-flex flex-column flex-shrink-0"
         style="width:260px;background:#0f172a;color:#e2e8f0;transition:width .22s ease;overflow:hidden;">

        {{-- Brand header --}}
        <div class="px-3 py-3 d-flex align-items-center justify-content-between"
             style="border-bottom:1px solid #1e293b;flex-shrink:0;">
            <div class="d-flex align-items-center gap-2">
                <div style="width:28px;height:28px;border-radius:8px;
                            background:linear-gradient(135deg,#6366f1,#8b5cf6);
                            display:inline-flex;align-items:center;justify-content:center;flex-shrink:0;">
                    <i class="bi bi-robot text-white" style="font-size:12px;"></i>
                </div>
                <span class="sidebar-text fw-semibold" style="font-size:.84rem;white-space:nowrap;">Shikshara Copilot</span>
            </div>
            <button id="sidebar-toggle" class="btn btn-sm p-1 border-0" style="color:#64748b;" title="Collapse sidebar">
                <i class="bi bi-layout-sidebar"></i>
            </button>
        </div>

        {{-- New Chat button --}}
        <div class="px-2 pt-2 pb-1" style="flex-shrink:0;">
            <a href="{{ $newUrl }}"
               class="btn w-100 d-flex align-items-center gap-2 sidebar-text"
               style="background:#1e293b;color:#e2e8f0;border:1px solid #334155;
                      border-radius:10px;font-size:.82rem;padding:8px 12px;">
                <i class="bi bi-plus-lg flex-shrink-0"></i>
                <span class="sidebar-text">New Chat</span>
            </a>
        </div>

        {{-- Conversation list --}}
        <div class="flex-grow-1 overflow-auto px-2 pb-2"
             style="scrollbar-width:thin;scrollbar-color:#334155 transparent;">
            @php
                $grouped = $conversations->groupBy(function($c) {
                    $today = now()->startOfDay();
                    if ($c->updated_at->gte($today))                     return 'Today';
                    if ($c->updated_at->gte($today->copy()->subDay()))   return 'Yesterday';
                    if ($c->updated_at->gte($today->copy()->subDays(7))) return 'This Week';
                    return 'Older';
                });
            @endphp

            @foreach(['Today','Yesterday','This Week','Older'] as $group)
            @if($grouped->has($group))
            <div class="sidebar-text mt-3 mb-1 px-2"
                 style="font-size:.65rem;color:#475569;text-transform:uppercase;letter-spacing:.06em;">
                {{ $group }}
            </div>
            @foreach($grouped[$group] as $conv)
            <div class="conv-item position-relative d-flex align-items-center gap-2 px-2 py-2 rounded-2 mb-1"
                 style="cursor:pointer;transition:background .12s;
                        {{ $conv->id === $convId ? 'background:#1e293b;' : '' }}"
                 onclick="window.location='{{ route('admin.ai.copilot.show', $conv->id) }}'"
                 onmouseenter="this.style.background='#1e293b'"
                 onmouseleave="this.style.background='{{ $conv->id === $convId ? '#1e293b' : 'transparent' }}'">
                <i class="bi bi-chat-text flex-shrink-0 sidebar-text" style="font-size:.72rem;color:#475569;"></i>
                <span class="sidebar-text flex-grow-1 text-truncate"
                      style="font-size:.79rem;color:#cbd5e1;"
                      title="{{ $conv->title }}">{{ $conv->title }}</span>
                <button class="btn btn-sm p-0 sidebar-text delete-conv-btn"
                        style="color:#475569;font-size:.7rem;opacity:0;flex-shrink:0;line-height:1;"
                        data-id="{{ $conv->id }}"
                        data-url="{{ route('admin.ai.copilot.destroy', $conv->id) }}"
                        onclick="event.stopPropagation();deleteConv(this)"
                        title="Delete conversation">
                    <i class="bi bi-trash3"></i>
                </button>
            </div>
            @endforeach
            @endif
            @endforeach

            @if($conversations->isEmpty())
            <p class="sidebar-text text-center mt-4" style="color:#475569;font-size:.78rem;">No conversations yet</p>
            @endif
        </div>

        {{-- Token meter --}}
        <div class="px-3 py-3 sidebar-text" style="border-top:1px solid #1e293b;font-size:.7rem;flex-shrink:0;">
            @if($weekUnlim)
            <div style="color:#64748b;"><i class="bi bi-infinity me-1"></i>Unlimited tokens</div>
            @else
            <div class="d-flex justify-content-between mb-1" style="color:#64748b;">
                <span>Weekly tokens</span>
                <span>{{ $fmtT($weekUsed) }} / {{ $fmtT($weekBudget) }}</span>
            </div>
            <div style="height:3px;background:#1e293b;border-radius:2px;">
                <div style="height:3px;border-radius:2px;
                     width:{{ min(100,$weekPct) }}%;
                     background:{{ $weekPct>=90 ? '#ef4444' : ($weekPct>=70 ? '#f59e0b' : '#6366f1') }};
                     transition:width .4s;"></div>
            </div>
            @endif
            <div class="mt-2" style="color:#334155;">Daily: {{ $fmtT($dailyUsed) }} / 50k tokens</div>
        </div>
    </div>

    {{-- ── CHAT AREA ────────────────────────────────────────────────────────── --}}
    <div class="flex-grow-1 d-flex flex-column bg-white" style="min-width:0;">

        {{-- Chat header --}}
        <div class="d-flex align-items-center justify-content-between px-4 py-2 border-bottom"
             style="background:#fff;flex-shrink:0;min-height:52px;">
            <div class="d-flex align-items-center gap-3" style="min-width:0;">
                <button id="sidebar-open-btn"
                        class="btn btn-sm p-1 border-0 d-none"
                        style="color:#6366f1;" title="Show sidebar">
                    <i class="bi bi-layout-sidebar"></i>
                </button>
                <h6 id="conv-title" class="mb-0 fw-semibold text-truncate"
                    style="color:#1e293b;font-size:.92rem;max-width:340px;">
                    {{ $convTitle }}
                </h6>
            </div>
            <div class="d-flex align-items-center gap-2">
                {{-- Model switcher --}}
                <div class="model-switcher d-flex" style="background:#f1f5f9;border-radius:10px;padding:3px;gap:2px;">
                    <button class="model-btn {{ $modelPref==='quick' ? 'active' : '' }}"
                            data-model="quick" onclick="switchModel('quick')"
                            title="Groq llama-3.3-70b — free, instant">
                        ⚡ Quick
                    </button>
                    <button class="model-btn {{ $modelPref==='smart' ? 'active' : '' }}"
                            data-model="smart" onclick="switchModel('smart')"
                            title="Gemini 2.5-flash — deeper reasoning">
                        🧠 Smart
                    </button>
                </div>
                <span id="model-label" style="font-size:.7rem;color:#94a3b8;white-space:nowrap;">
                    {{ $modelPref==='smart' ? 'Gemini 2.5' : 'Groq 70b' }}
                </span>
            </div>
        </div>

        {{-- Messages feed --}}
        <div id="chat-feed" class="flex-grow-1 overflow-auto py-4"
             style="background:#f8f9fb;scroll-behavior:smooth;padding-left:5%;padding-right:5%;">

            @if(count($messages) === 0)
            <div class="text-center py-5" id="welcome-screen">
                <div class="mb-3 d-inline-flex align-items-center justify-content-center rounded-circle"
                     style="width:60px;height:60px;background:linear-gradient(135deg,#6366f1,#8b5cf6);">
                    <i class="bi bi-robot text-white" style="font-size:24px;"></i>
                </div>
                <p class="fw-semibold mb-1" style="color:#1e293b;font-size:1rem;">Hi! I'm Shikshara, your school AI assistant.</p>
                <p class="text-muted small mb-4">I have live access to your school's data. Ask me anything.</p>
                <div class="d-flex flex-wrap justify-content-center gap-2">
                    @foreach([
                        "What's today's attendance?",
                        "How much fee is outstanding?",
                        "Which students are frequently absent?",
                        "How many classes had attendance today?",
                        "Give me a quick school summary.",
                        "Which students have overdue fees?",
                    ] as $p)
                    <button class="suggest-chip" onclick="sendSuggestion(this.dataset.text)" data-text="{{ $p }}">{{ $p }}</button>
                    @endforeach
                </div>
            </div>
            @endif

            @foreach($messages as $turn)
            @if($turn['role'] === 'user')
            <div class="d-flex justify-content-end mb-4">
                <div class="d-flex flex-column align-items-end" style="max-width:75%;">
                    <div class="py-2 px-3 text-white"
                         style="white-space:pre-wrap;font-size:.9rem;line-height:1.65;word-break:break-word;
                                background:linear-gradient(135deg,#6366f1,#8b5cf6);
                                border-radius:18px 18px 4px 18px;">
                        {{ $turn['content'] }}
                    </div>
                    @if(!empty($turn['ts']))
                    <span style="font-size:.65rem;color:#94a3b8;margin-top:3px;">{{ $turn['ts'] }}</span>
                    @endif
                </div>
            </div>
            @else
            <div class="d-flex justify-content-start mb-4 gap-2">
                <div class="flex-shrink-0 mt-1">
                    <div class="rounded-circle d-flex align-items-center justify-content-center"
                         style="width:30px;height:30px;background:linear-gradient(135deg,#6366f1,#8b5cf6);">
                        <i class="bi bi-robot text-white" style="font-size:12px;"></i>
                    </div>
                </div>
                <div class="d-flex flex-column" style="max-width:80%;">
                    <div class="ai-bubble py-3 px-4 bg-white border"
                         style="white-space:pre-wrap;font-size:.9rem;line-height:1.7;word-break:break-word;
                                border-radius:4px 18px 18px 18px;border-color:#e2e8f0!important;">
                        {!! $md($turn['content']) !!}
                    </div>
                    <div class="d-flex align-items-center gap-2 mt-1">
                        @if(!empty($turn['ts']))
                        <span style="font-size:.65rem;color:#94a3b8;">{{ $turn['ts'] }}</span>
                        @endif
                        <button class="copy-btn btn btn-sm p-0"
                                style="color:#94a3b8;font-size:.7rem;line-height:1;"
                                data-text="{{ e($turn['content']) }}"
                                onclick="copyMsg(this)" title="Copy response">
                            <i class="bi bi-copy"></i>
                        </button>
                    </div>
                </div>
            </div>
            @endif
            @endforeach

            {{-- Typing indicator --}}
            <div id="typing-indicator" class="d-flex justify-content-start mb-4 gap-2 d-none">
                <div class="flex-shrink-0 mt-1">
                    <div class="rounded-circle d-flex align-items-center justify-content-center"
                         style="width:30px;height:30px;background:linear-gradient(135deg,#6366f1,#8b5cf6);">
                        <i class="bi bi-robot text-white" style="font-size:12px;"></i>
                    </div>
                </div>
                <div class="py-2 px-4 bg-white border d-flex align-items-center gap-1"
                     style="border-radius:4px 18px 18px 18px;border-color:#e2e8f0!important;">
                    <span class="typing-dots"><span></span><span></span><span></span></span>
                </div>
            </div>
        </div>

        {{-- Follow-up chips --}}
        <div id="followup-bar" class="px-4 py-2 d-none" style="background:#f8f9fb;flex-shrink:0;border-top:1px solid #f1f5f9;">
            <div id="followup-chips" class="d-flex flex-wrap gap-2"></div>
        </div>

        {{-- Input bar --}}
        <div class="border-top bg-white px-4 py-3" style="flex-shrink:0;">
            @if($dailyPct >= 100)
            <div class="d-flex align-items-center gap-2 mb-2 small text-danger">
                <i class="bi bi-x-circle-fill" style="font-size:11px;"></i>
                Daily token limit reached. Shikshara will be back at {{ $dailyReset }}.
            </div>
            @elseif($dailyPct >= 80)
            <div class="d-flex align-items-center gap-2 mb-2 small" style="color:#92400e;">
                <i class="bi bi-exclamation-triangle-fill text-warning" style="font-size:11px;"></i>
                {{ $fmtT(max(0,$dailyBudget-$dailyUsed)) }} tokens remaining today.
            </div>
            @endif

            <div class="d-flex gap-2 align-items-end">
                <textarea id="chat-input" rows="1"
                          placeholder="Ask anything about your school…"
                          class="form-control"
                          style="border-radius:14px;font-size:.9rem;resize:none;max-height:130px;
                                 padding:.6rem 1rem;line-height:1.5;border-color:#e2e8f0;"
                          {{ $blocked ? 'disabled' : '' }}
                          onkeydown="handleKey(event)"
                          oninput="autoResize(this)"></textarea>
                <button id="send-btn" onclick="sendMessage()"
                        class="btn d-flex align-items-center justify-content-center flex-shrink-0"
                        style="width:42px;height:42px;border-radius:12px;
                               background:linear-gradient(135deg,#6366f1,#8b5cf6);border:none;"
                        {{ $blocked ? 'disabled' : '' }}>
                    <i class="bi bi-send-fill text-white" style="font-size:14px;"></i>
                </button>
            </div>
            <div class="mt-2 d-flex justify-content-between">
                <span style="font-size:.68rem;color:#94a3b8;">
                    <i class="bi bi-shield-check me-1"></i>Based on your school's live data.
                </span>
                <span style="font-size:.68rem;color:#94a3b8;">Enter to send · Shift+Enter for new line</span>
            </div>
        </div>
    </div>
</div>

{{-- Copy toast --}}
<div id="copy-toast"
     style="position:fixed;bottom:24px;right:24px;background:#1e293b;color:#fff;
            padding:8px 18px;border-radius:8px;font-size:.82rem;
            opacity:0;transition:opacity .3s;pointer-events:none;z-index:9999;">
    Copied ✓
</div>

@endsection

@push('styles')
<style>
/* Sidebar collapse */
#copilot-sidebar.collapsed { width: 0 !important; padding: 0; }
#copilot-sidebar.collapsed .sidebar-text { display: none !important; }
#copilot-sidebar.collapsed { border: none; }

/* Hover shows delete btn */
.conv-item:hover .delete-conv-btn { opacity: 1 !important; }

/* Model switcher */
.model-btn {
    background: transparent; border: none; border-radius: 7px;
    padding: 4px 11px; font-size: .77rem; color: #64748b;
    cursor: pointer; transition: background .15s, color .15s; white-space: nowrap;
}
.model-btn.active {
    background: #fff; color: #6366f1; font-weight: 600;
    box-shadow: 0 1px 3px rgba(0,0,0,.1);
}
.model-btn:hover:not(.active) { background: rgba(255,255,255,.5); }

/* Suggestion chips (welcome screen) */
.suggest-chip {
    background: #fff; border: 1px solid #e2e8f0; border-radius: 20px;
    padding: 5px 14px; font-size: .81rem; color: #475569; cursor: pointer;
    transition: border-color .15s, color .15s;
}
.suggest-chip:hover { border-color: #6366f1; color: #6366f1; }

/* Follow-up chips */
.followup-chip {
    background: #fff; border: 1px solid #e2e8f0; border-radius: 20px;
    padding: 4px 14px; font-size: .79rem; color: #475569; cursor: pointer;
    transition: border-color .15s, color .15s; white-space: nowrap;
}
.followup-chip:hover { border-color: #6366f1; color: #6366f1; }

/* Copilot link */
.copilot-link {
    color: #6366f1; text-decoration: underline; text-underline-offset: 2px;
}

/* Typing dots */
.typing-dots span {
    display: inline-block; width: 7px; height: 7px; border-radius: 50%;
    background: #6366f1; animation: blink 1.2s infinite both;
    margin: 0 1px;
}
.typing-dots span:nth-child(2) { animation-delay: .2s; }
.typing-dots span:nth-child(3) { animation-delay: .4s; }
@keyframes blink {
    0%, 80%, 100% { opacity: .15; transform: scale(.9); }
    40%           { opacity: 1;   transform: scale(1);  }
}

/* Textarea no-resize */
#chat-input { overflow-y: hidden; }

/* Chat scrollbar */
#chat-feed::-webkit-scrollbar { width: 4px; }
#chat-feed::-webkit-scrollbar-thumb { background: #e2e8f0; border-radius: 4px; }
</style>
@endpush

@push('scripts')
<script>
(function () {
    const ASK_URL    = @json($askUrl);
    const MODEL_URL  = @json($modelUrl);
    const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
    let   modelPref  = @json($modelPref);
    let   busy       = false;

    // ── Auto-resize textarea ──────────────────────────────────────────────────
    window.autoResize = function (el) {
        el.style.height = 'auto';
        el.style.height = Math.min(el.scrollHeight, 130) + 'px';
    };

    // ── Enter = send, Shift+Enter = newline ───────────────────────────────────
    window.handleKey = function (e) {
        if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); sendMessage(); }
    };

    // ── Welcome chip click ────────────────────────────────────────────────────
    window.sendSuggestion = function (text) {
        const inp = document.getElementById('chat-input');
        inp.value = text;
        sendMessage();
    };

    // ── Model switcher ────────────────────────────────────────────────────────
    window.switchModel = function (model) {
        modelPref = model;
        document.querySelectorAll('.model-btn').forEach(b => {
            b.classList.toggle('active', b.dataset.model === model);
        });
        document.getElementById('model-label').textContent =
            model === 'smart' ? 'Gemini 2.5' : 'Groq 70b';

        fetch(MODEL_URL, {
            method:  'PATCH',
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Content-Type': 'application/json', 'Accept': 'application/json' },
            body:    JSON.stringify({ model }),
        }).catch(() => {});
    };

    // ── Sidebar collapse ──────────────────────────────────────────────────────
    const sidebar   = document.getElementById('copilot-sidebar');
    const openBtn   = document.getElementById('sidebar-open-btn');
    const toggleBtn = document.getElementById('sidebar-toggle');
    toggleBtn?.addEventListener('click', () => {
        sidebar.classList.add('collapsed');
        openBtn?.classList.remove('d-none');
    });
    openBtn?.addEventListener('click', () => {
        sidebar.classList.remove('collapsed');
        openBtn?.classList.add('d-none');
    });

    // ── Copy message ──────────────────────────────────────────────────────────
    window.copyMsg = function (btn) {
        const text = btn.dataset.text;
        navigator.clipboard?.writeText(text).then(() => {
            btn.innerHTML = '<i class="bi bi-check2 text-success"></i>';
            showToast('Copied ✓');
            setTimeout(() => { btn.innerHTML = '<i class="bi bi-copy"></i>'; }, 2000);
        });
    };

    function showToast(msg) {
        const t = document.getElementById('copy-toast');
        t.textContent = msg;
        t.style.opacity = '1';
        setTimeout(() => { t.style.opacity = '0'; }, 2000);
    }

    // ── Delete conversation ───────────────────────────────────────────────────
    window.deleteConv = function (btn) {
        if (!confirm('Delete this conversation?')) return;
        fetch(btn.dataset.url, {
            method:  'DELETE',
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
        }).then(r => r.json()).then(d => {
            if (!d.success) return;
            const item = btn.closest('.conv-item');
            // If we're deleting the currently open conversation, go to new chat
            if (item && item.querySelector('.text-truncate')?.textContent?.trim()
                === document.getElementById('conv-title')?.textContent?.trim()) {
                window.location = @json(route('admin.ai.copilot'));
            } else {
                item?.remove();
            }
        });
    };

    // ── Follow-up chips ───────────────────────────────────────────────────────
    function showFollowUps(followUps) {
        const bar   = document.getElementById('followup-bar');
        const chips = document.getElementById('followup-chips');
        if (!followUps?.length) { bar.classList.add('d-none'); return; }

        chips.innerHTML = followUps.map(q =>
            `<button class="followup-chip" onclick="sendSuggestion(${JSON.stringify(q)})">${esc(q)}</button>`
        ).join('');
        bar.classList.remove('d-none');
    }

    // ── Bubble builders ───────────────────────────────────────────────────────
    function appendUserBubble(text) {
        document.getElementById('welcome-screen')?.remove();
        document.getElementById('followup-bar')?.classList.add('d-none');

        feed().insertAdjacentHTML('beforeend', `
            <div class="d-flex justify-content-end mb-4">
              <div class="d-flex flex-column align-items-end" style="max-width:75%;">
                <div class="py-2 px-3 text-white"
                     style="white-space:pre-wrap;font-size:.9rem;line-height:1.65;word-break:break-word;
                            background:linear-gradient(135deg,#6366f1,#8b5cf6);
                            border-radius:18px 18px 4px 18px;">
                    ${esc(text)}
                </div>
                <span style="font-size:.65rem;color:#94a3b8;margin-top:3px;">just now</span>
              </div>
            </div>`);
        scrollFeed();
    }

    function appendAIBubble(content) {
        feed().insertAdjacentHTML('beforeend', `
            <div class="d-flex justify-content-start mb-4 gap-2">
              <div class="flex-shrink-0 mt-1">
                <div class="rounded-circle d-flex align-items-center justify-content-center"
                     style="width:30px;height:30px;background:linear-gradient(135deg,#6366f1,#8b5cf6);">
                    <i class="bi bi-robot text-white" style="font-size:12px;"></i>
                </div>
              </div>
              <div class="d-flex flex-column" style="max-width:80%;">
                <div class="ai-bubble py-3 px-4 bg-white border"
                     style="white-space:pre-wrap;font-size:.9rem;line-height:1.7;word-break:break-word;
                            border-radius:4px 18px 18px 18px;border-color:#e2e8f0!important;">
                    ${renderMd(content)}
                </div>
                <div class="d-flex align-items-center gap-2 mt-1">
                    <span style="font-size:.65rem;color:#94a3b8;">just now</span>
                    <button class="copy-btn btn btn-sm p-0" style="color:#94a3b8;font-size:.7rem;line-height:1;"
                            data-text="${escAttr(content)}" onclick="copyMsg(this)" title="Copy">
                        <i class="bi bi-copy"></i>
                    </button>
                </div>
              </div>
            </div>`);
        scrollFeed();
    }

    function appendErrorBubble(msg) {
        feed().insertAdjacentHTML('beforeend', `
            <div class="d-flex justify-content-start mb-4 gap-2">
              <div class="flex-shrink-0 mt-1">
                <div class="rounded-circle d-flex align-items-center justify-content-center"
                     style="width:30px;height:30px;background:#ef4444;">
                    <i class="bi bi-exclamation-triangle text-white" style="font-size:12px;"></i>
                </div>
              </div>
              <div class="py-2 px-3 bg-white border border-danger rounded-3"
                   style="font-size:.88rem;color:#dc2626;max-width:78%;">${esc(msg)}</div>
            </div>`);
        scrollFeed();
    }

    // ── Main send ─────────────────────────────────────────────────────────────
    window.sendMessage = async function () {
        if (busy) return;
        const inp = document.getElementById('chat-input');
        const msg = inp.value.trim();
        if (!msg) return;

        busy = true;
        inp.value = '';
        inp.style.height = 'auto';
        document.getElementById('send-btn').disabled = true;

        appendUserBubble(msg);
        document.getElementById('typing-indicator').classList.remove('d-none');
        scrollFeed();

        try {
            const res = await fetch(ASK_URL, {
                method:  'POST',
                headers: {
                    'X-CSRF-TOKEN':  CSRF_TOKEN,
                    'Content-Type':  'application/json',
                    'Accept':        'application/json',
                },
                body: JSON.stringify({ message: msg, model: modelPref }),
            });
            const data = await res.json();
            document.getElementById('typing-indicator').classList.add('d-none');

            if (data.success) {
                appendAIBubble(data.reply);

                if (data.title && data.title !== 'New Conversation') {
                    document.getElementById('conv-title').textContent = data.title;
                    const activeSidebar = document.querySelector('.conv-item.active .text-truncate');
                    if (activeSidebar) activeSidebar.textContent = data.title;
                }

                if (data.followUps) showFollowUps(data.followUps);

            } else {
                appendErrorBubble(data.error || 'Something went wrong. Please try again.');
            }

        } catch (_e) {
            document.getElementById('typing-indicator').classList.add('d-none');
            appendErrorBubble('Network error. Please check your connection.');
        }

        busy = false;
        document.getElementById('send-btn').disabled = false;
        inp.focus();
    };

    // ── Utilities ─────────────────────────────────────────────────────────────
    function feed()       { return document.getElementById('chat-feed'); }
    function scrollFeed() { const f = feed(); f.scrollTop = f.scrollHeight; }

    function esc(s) {
        return String(s)
            .replace(/&/g,'&amp;').replace(/</g,'&lt;')
            .replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }
    function escAttr(s) {
        return String(s).replace(/"/g,'&quot;').replace(/'/g,'&#39;');
    }
    function renderMd(text) {
        let h = esc(text);
        h = h.replace(/\*\*([^*\n]+)\*\*/g, '<strong>$1</strong>');
        h = h.replace(/\[([^\]]+)\]\((https?:\/\/[^)\s]+)\)/g,
            '<a href="$2" target="_blank" rel="noopener" class="copilot-link">' +
            '$1 <i class="bi bi-box-arrow-up-right" style="font-size:.6em;"></i></a>');
        return h;
    }

    // Scroll to bottom on page load
    document.addEventListener('DOMContentLoaded', () => {
        scrollFeed();
        document.getElementById('chat-input')?.focus();
    });
})();
</script>
@endpush
