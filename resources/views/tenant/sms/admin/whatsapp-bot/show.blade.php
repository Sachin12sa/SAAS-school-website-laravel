@php
    $pageTitle    = 'WhatsApp Bot — Conversation';
    $header_title = 'WhatsApp Bot';
    $active_menu  = 'whatsapp_bot';

    $history = $session->history ?? [];

    // Color pair for avatar (same hash logic as index)
    $colors = [
        ['#dcfce7','#16a34a'], ['#dbeafe','#2563eb'], ['#fce7f3','#db2777'],
        ['#fef3c7','#d97706'], ['#ede9fe','#7c3aed'], ['#ffedd5','#ea580c'],
    ];
    $colorPair = $colors[crc32($session->phone_number) % count($colors)];

    $botEnabled = (bool) \App\Models\SiteSetting::get('whatsapp_phone_number_id');
@endphp

@extends('tenant.sms.layouts.app')

@section('content')
<div class="container-fluid" style="max-width: 860px;">

    {{-- ── Flash messages ───────────────────────────────────────────────── --}}
    @if(session('success'))
    <div class="alert border-0 rounded-3 mb-3 d-flex align-items-center gap-2 py-2 px-3"
         style="background:#dcfce7;color:#166534;">
        <i class="bi bi-check-circle-fill"></i> {{ session('success') }}
    </div>
    @endif
    @if(session('error'))
    <div class="alert border-0 rounded-3 mb-3 d-flex align-items-center gap-2 py-2 px-3"
         style="background:#fee2e2;color:#991b1b;">
        <i class="bi bi-exclamation-circle-fill"></i> {{ session('error') }}
    </div>
    @endif

    {{-- ── Back button ──────────────────────────────────────────────────── --}}
    <div class="mb-3">
        <a href="{{ route('admin.whatsapp-bot.index') }}"
           class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-2"
           style="border-radius:10px;">
            <i class="bi bi-arrow-left"></i> All Conversations
        </a>
    </div>

    {{-- ── Chat card ────────────────────────────────────────────────────── --}}
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden"
         style="display: flex; flex-direction: column;">

        {{-- ── Chat header ──────────────────────────────────────────────── --}}
        <div class="d-flex align-items-center gap-3 px-4 py-3"
             style="background: linear-gradient(135deg,#075e54,#128c7e); flex-shrink: 0;">

            {{-- Avatar --}}
            <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0"
                 style="width:44px;height:44px;background:{{ $colorPair[0] }};
                        font-weight:700;font-size:.9rem;color:{{ $colorPair[1] }};
                        position:relative;">
                {{ $session->avatar_initials }}
                @if($session->is_active)
                <span style="position:absolute;bottom:1px;right:1px;width:10px;height:10px;
                             background:#25d366;border-radius:50%;border:2px solid #075e54;"></span>
                @endif
            </div>

            {{-- Info --}}
            <div class="flex-grow-1 min-width-0">
                <div class="fw-semibold text-white" style="font-size:.95rem;">
                    {{ $session->display_name }}
                </div>
                <div style="font-size:.75rem;color:rgba(255,255,255,.72);">
                    {{ $session->phone_number }}
                    @if($session->parent_id && $session->parent)
                    &nbsp;·&nbsp;
                    <span class="badge rounded-pill"
                          style="background:rgba(255,255,255,.18);color:#fff;font-size:.65rem;padding:2px 8px;">
                        Linked Parent
                    </span>
                    @else
                    &nbsp;·&nbsp;
                    <span class="badge rounded-pill"
                          style="background:rgba(255,255,255,.12);color:rgba(255,255,255,.75);font-size:.65rem;padding:2px 8px;">
                        Unknown
                    </span>
                    @endif
                    @if($session->is_active)
                    &nbsp;·&nbsp;<span style="color:#4ade80;">● Online</span>
                    @elseif($session->last_message_at)
                    &nbsp;·&nbsp;last seen {{ $session->last_message_at->diffForHumans() }}
                    @endif
                </div>
            </div>

            {{-- Stats chip --}}
            <div class="text-center flex-shrink-0 d-none d-sm-block"
                 style="background:rgba(255,255,255,.12);border-radius:10px;padding:6px 12px;">
                <div class="text-white fw-bold" style="font-size:1rem;line-height:1.1;">{{ $session->message_count }}</div>
                <div style="font-size:.65rem;color:rgba(255,255,255,.7);">messages</div>
            </div>

            {{-- Action buttons --}}
            <div class="d-flex gap-2 flex-shrink-0">
                {{-- Clear history --}}
                <form method="POST" action="{{ route('admin.whatsapp-bot.clear', $session->id) }}"
                      onsubmit="return confirm('Clear all conversation history? This cannot be undone.')">
                    @csrf
                    <button type="submit" class="btn btn-sm"
                            style="background:rgba(255,255,255,.15);color:#fff;border:1px solid rgba(255,255,255,.25);
                                   border-radius:8px;" title="Clear history">
                        <i class="bi bi-trash3"></i>
                        <span class="d-none d-md-inline ms-1">Clear</span>
                    </button>
                </form>
                {{-- Delete session --}}
                <form method="POST" action="{{ route('admin.whatsapp-bot.destroy', $session->id) }}"
                      onsubmit="return confirm('Delete this session permanently?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-sm"
                            style="background:rgba(239,68,68,.25);color:#fca5a5;border:1px solid rgba(239,68,68,.35);
                                   border-radius:8px;" title="Delete session">
                        <i class="bi bi-x-circle"></i>
                        <span class="d-none d-md-inline ms-1">Delete</span>
                    </button>
                </form>
            </div>
        </div>

        {{-- ── Bot pause notice ─────────────────────────────────────────── --}}
        @if($session->is_bot_paused)
        <div class="d-flex align-items-center gap-2 px-4 py-2"
             style="background:#fef3c7;border-bottom:1px solid #fde68a;flex-shrink:0;font-size:.78rem;color:#92400e;">
            <i class="bi bi-pause-circle-fill" style="color:#d97706;font-size:1rem;"></i>
            <span>
                <strong>Bot paused</strong> — You are handling this conversation.
                Bot resumes {{ $session->bot_paused_until->diffForHumans() }}.
            </span>
        </div>
        @endif

        {{-- ── Parent info strip (if linked) ───────────────────────────── --}}
        @if($session->parent_id && $session->parent)
        <div class="d-flex align-items-center gap-2 px-4 py-2 border-bottom"
             style="background:#f0fdf4;font-size:.78rem;color:#166534;flex-shrink:0;">
            <i class="bi bi-person-check-fill" style="color:#16a34a;"></i>
            <strong>{{ $session->parent->name }}</strong>
            @if($session->parent->email)
            <span class="text-muted">·</span>
            <span>{{ $session->parent->email }}</span>
            @endif
            @if($session->parent->mobile_number)
            <span class="text-muted">·</span>
            <span>{{ $session->parent->mobile_number }}</span>
            @endif
        </div>
        @endif

        {{-- ── Messages area ────────────────────────────────────────────── --}}
        <div id="chatMessages"
             style="overflow-y: auto; padding: 20px 16px;
                    background: #e5ddd5 url('data:image/svg+xml,<svg xmlns=\"http://www.w3.org/2000/svg\" width=\"60\" height=\"60\" opacity=\"0.04\"><text y=\"40\" font-size=\"36\">💬</text></svg>') repeat;
                    min-height: 300px; max-height: 58vh;">

            @if(empty($history))
            <div class="text-center py-5">
                <div style="width:64px;height:64px;background:rgba(255,255,255,.6);border-radius:50%;
                            display:flex;align-items:center;justify-content:center;margin:0 auto 12px;">
                    <i class="bi bi-chat-dots" style="font-size:28px;color:#94a3b8;"></i>
                </div>
                <p class="mb-0 fw-semibold" style="color:#64748b;">No messages yet</p>
                <p class="small" style="color:#94a3b8;">The conversation history has been cleared or no messages were sent.</p>
            </div>
            @else

            @php $lastDate = null; @endphp

            @foreach($history as $turn)
            @php
                $role       = $turn['role'] ?? 'user';
                $content    = $turn['content'] ?? '';
                $senderType = $turn['sender'] ?? ($role === 'user' ? 'parent' : 'bot');
                $ts         = isset($turn['ts']) ? \Carbon\Carbon::parse($turn['ts']) : null;
                $dateLabel  = $ts ? $ts->format('d M Y') : null;
                $isUser     = $role === 'user';
                $isAdmin    = !$isUser && $senderType === 'admin';

                $showDate   = $dateLabel && $dateLabel !== $lastDate;
                if ($showDate) { $lastDate = $dateLabel; }
            @endphp

            {{-- Date separator --}}
            @if($showDate)
            <div class="d-flex align-items-center justify-content-center my-3">
                <span class="px-3 py-1 rounded-pill"
                      style="background:rgba(255,255,255,.75);font-size:.7rem;color:#64748b;
                             font-weight:600;letter-spacing:.03em;border:1px solid rgba(0,0,0,.07);">
                    {{ $ts ? ($ts->isToday() ? 'Today' : ($ts->isYesterday() ? 'Yesterday' : $dateLabel)) : $dateLabel }}
                </span>
            </div>
            @endif

            {{-- Message bubble --}}
            <div class="d-flex mb-2 {{ $isUser ? 'justify-content-end' : 'justify-content-start' }}">

                {{-- Left avatar (bot or admin) --}}
                @if(!$isUser)
                <div class="flex-shrink-0 me-2 align-self-end">
                    @if($isAdmin)
                    <div class="rounded-circle d-flex align-items-center justify-content-center"
                         style="width:28px;height:28px;background:linear-gradient(135deg,#3730a3,#7c3aed);">
                        <i class="bi bi-person-fill" style="font-size:.7rem;color:#fff;"></i>
                    </div>
                    @else
                    <div class="rounded-circle d-flex align-items-center justify-content-center"
                         style="width:28px;height:28px;background:linear-gradient(135deg,#25d366,#128c7e);">
                        <i class="bi bi-robot" style="font-size:.7rem;color:#fff;"></i>
                    </div>
                    @endif
                </div>
                @endif

                {{-- Bubble --}}
                <div style="max-width: 72%; position: relative;">
                    @php
                        if ($isUser) {
                            $bubbleBg    = '#dcf8c6';
                            $bubbleRadii = 'border-radius:18px 4px 18px 18px;';
                            $tailStyle   = 'right:-6px;border-left:7px solid #dcf8c6;border-top:6px solid transparent;border-bottom:6px solid transparent;';
                        } elseif ($isAdmin) {
                            $bubbleBg    = '#ede9fe';   // purple tint for admin
                            $bubbleRadii = 'border-radius:4px 18px 18px 18px;';
                            $tailStyle   = 'left:-6px;border-right:7px solid #ede9fe;border-top:6px solid transparent;border-bottom:6px solid transparent;';
                        } else {
                            $bubbleBg    = '#ffffff';
                            $bubbleRadii = 'border-radius:4px 18px 18px 18px;';
                            $tailStyle   = 'left:-6px;border-right:7px solid #ffffff;border-top:6px solid transparent;border-bottom:6px solid transparent;';
                        }
                    @endphp
                    <div class="px-3 py-2"
                         style="background:{{ $bubbleBg }};{{ $bubbleRadii }}
                                font-size:.85rem;color:#1e293b;line-height:1.5;
                                box-shadow:0 1px 2px rgba(0,0,0,.10);">

                        {{-- Sender label --}}
                        @if($isUser)
                        <div style="font-size:.65rem;font-weight:700;color:#075e54;margin-bottom:3px;">
                            {{ $session->parent?->name ?? 'Parent' }}
                        </div>
                        @elseif($isAdmin)
                        <div style="font-size:.65rem;font-weight:700;color:#5b21b6;margin-bottom:3px;">
                            <i class="bi bi-person-badge-fill me-1"></i>Admin
                        </div>
                        @else
                        <div style="font-size:.65rem;font-weight:700;color:#128c7e;margin-bottom:3px;">
                            <i class="bi bi-robot me-1"></i>Shikshara Bot
                        </div>
                        @endif

                        {{-- Message text — preserve newlines --}}
                        <div style="white-space:pre-wrap;word-break:break-word;">{{ $content }}</div>

                        {{-- Timestamp --}}
                        @if($ts)
                        <div class="text-end mt-1" style="font-size:.62rem;color:#94a3b8;">
                            {{ $ts->format('h:i A') }}
                            @if($isUser)
                            <i class="bi bi-check2-all" style="color:#53c4ee;font-size:.65rem;"></i>
                            @endif
                        </div>
                        @endif
                    </div>
                    {{-- Bubble tail --}}
                    <div style="position:absolute;bottom:8px;{{ $tailStyle }}"></div>
                </div>

                {{-- Right avatar (parent) --}}
                @if($isUser)
                <div class="flex-shrink-0 ms-2 align-self-end">
                    <div class="rounded-circle d-flex align-items-center justify-content-center"
                         style="width:28px;height:28px;background:{{ $colorPair[0] }};
                                font-weight:700;font-size:.65rem;color:{{ $colorPair[1] }};">
                        {{ $session->avatar_initials }}
                    </div>
                </div>
                @endif
            </div>
            @endforeach

            @endif
        </div>

        {{-- ── Reply box ────────────────────────────────────────────────── --}}
        @if($botEnabled)
        <div style="background:#f0f4f8;border-top:1px solid #e2e8f0;padding:12px 16px;flex-shrink:0;">

            {{-- Bot status notice --}}
            @if($session->is_bot_paused)
            <div class="mb-2 d-flex align-items-center gap-2" style="font-size:.72rem;color:#7c3aed;">
                <i class="bi bi-person-badge-fill"></i>
                <span>You are in control — bot is paused. Your reply goes directly to the parent's WhatsApp.</span>
            </div>
            @else
            <div class="mb-2 d-flex align-items-center gap-2" style="font-size:.72rem;color:#64748b;">
                <i class="bi bi-info-circle"></i>
                <span>Sending a reply will <strong>pause the bot for 2 hours</strong> so you can handle this conversation directly.</span>
            </div>
            @endif

            <form id="replyForm" method="POST" action="{{ route('admin.whatsapp-bot.reply', $session->id) }}">
                @csrf
                <div class="d-flex gap-2 align-items-end">
                    <textarea id="replyInput" name="message"
                              placeholder="Type a reply to send via WhatsApp…"
                              rows="1"
                              style="flex:1;border-radius:22px;border:1px solid #cbd5e1;
                                     padding:10px 16px;font-size:.88rem;resize:none;
                                     max-height:120px;outline:none;background:#fff;
                                     line-height:1.5;transition:border-color .15s;"
                              onfocus="this.style.borderColor='#25d366'"
                              onblur="this.style.borderColor='#cbd5e1'"
                              onkeydown="handleReplyKey(event)"></textarea>
                    <button type="submit" id="replyBtn"
                            class="btn d-flex align-items-center justify-content-center flex-shrink-0"
                            style="width:44px;height:44px;border-radius:50%;
                                   background:linear-gradient(135deg,#25d366,#128c7e);
                                   border:none;color:#fff;transition:transform .1s,opacity .15s;"
                            title="Send via WhatsApp">
                        <i class="bi bi-send-fill" style="font-size:.9rem;"></i>
                    </button>
                </div>
                @error('message')
                <div class="mt-1" style="font-size:.72rem;color:#dc2626;">{{ $message }}</div>
                @enderror
            </form>
        </div>
        @else
        <div class="px-4 py-3 text-center border-top"
             style="background:#f8fafc;font-size:.8rem;color:#94a3b8;">
            <i class="bi bi-whatsapp me-1"></i>
            WhatsApp not connected.
            <a href="{{ route('admin.settings') }}#whatsapp" style="color:#25d366;">Connect WhatsApp</a>
            to reply.
        </div>
        @endif

        {{-- ── Footer info bar ──────────────────────────────────────────── --}}
        <div class="px-4 py-2 border-top d-flex align-items-center justify-content-between flex-wrap gap-2"
             style="background:#f8fafc;flex-shrink:0;">
            <div class="d-flex align-items-center gap-3" style="font-size:.75rem;color:#64748b;">
                <span>
                    <i class="bi bi-chat-square-dots me-1"></i>
                    {{ $session->message_count }} messages
                    ({{ $session->exchange_count }} exchanges)
                </span>
                @if($session->last_message_at)
                <span>
                    <i class="bi bi-clock me-1"></i>
                    Last: {{ $session->last_message_at->format('d M Y, h:i A') }}
                </span>
                @endif
            </div>
            <div style="font-size:.72rem;color:#94a3b8;">
                Session #{{ $session->id }} · Started {{ $session->created_at->format('d M Y') }}
            </div>
        </div>

    </div>{{-- /card --}}

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // Auto-scroll to bottom
    const chat = document.getElementById('chatMessages');
    if (chat) chat.scrollTop = chat.scrollHeight;

    // Auto-resize textarea
    const ta = document.getElementById('replyInput');
    if (ta) {
        ta.addEventListener('input', function () {
            this.style.height = 'auto';
            this.style.height = Math.min(this.scrollHeight, 120) + 'px';
        });
    }
});

// Ctrl+Enter or Cmd+Enter to submit; plain Enter adds newline
function handleReplyKey(e) {
    if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') {
        e.preventDefault();
        const btn = document.getElementById('replyBtn');
        if (btn) {
            btn.style.transform = 'scale(.9)';
            setTimeout(() => { btn.style.transform = ''; }, 120);
        }
        document.getElementById('replyForm').submit();
    }
}

// Visual feedback on submit
const form = document.getElementById('replyForm');
if (form) {
    form.addEventListener('submit', function () {
        const btn = document.getElementById('replyBtn');
        const ta  = document.getElementById('replyInput');
        if (btn) btn.style.opacity = '.5';
        if (ta)  ta.disabled = true;
    });
}
</script>
@endsection
