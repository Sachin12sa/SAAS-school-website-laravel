@extends('tenant.sms.layouts.app')

@section('style')
<style>
.chat-page {
    --chat-bg: linear-gradient(135deg, rgba(212,206,184,.62), rgba(176,224,226,.88) 52%, rgba(87,142,139,.62));
    --chat-shell: rgba(255,255,255,.88);
    --chat-panel: rgba(248,250,252,.92);
    --chat-panel-strong: #ffffff;
    --chat-border: rgba(15,118,110,.14);
    --chat-text: #14213d;
    --chat-muted: #64748b;
    --chat-soft: rgba(224,242,241,.72);
    --chat-accent: #159477;
    --chat-accent-strong: #198754;
    --chat-incoming: #ffffff;
    --chat-shadow: 0 18px 48px rgba(15,23,42,.16);
}

html.dark .chat-page {
    --chat-bg: linear-gradient(135deg, #07111f, #10253a 48%, #073935);
    --chat-shell: rgba(15,23,42,.88);
    --chat-panel: rgba(17,24,39,.92);
    --chat-panel-strong: rgba(15,23,42,.95);
    --chat-border: rgba(125,211,252,.16);
    --chat-text: #f8fafc;
    --chat-muted: #cbd5e1;
    --chat-soft: rgba(20,184,166,.14);
    --chat-accent: #2dd4bf;
    --chat-accent-strong: #22c55e;
    --chat-incoming: rgba(30,41,59,.96);
    --chat-shadow: 0 18px 52px rgba(0,0,0,.28);
}

/* ── Layout ──────────────────────────────────────────────────────────── */
.chat-wrap {
    height: calc(100vh - 115px);
    display: flex;
    background: var(--chat-shell);
    border: 1px solid var(--chat-border);
    border-radius: 18px;
    box-shadow: var(--chat-shadow);
    overflow: hidden;
    color: var(--chat-text);
}

/* ── Sidebar ─────────────────────────────────────────────────────────── */
.chat-sidebar {
    width: 300px;
    min-width: 260px;
    flex-shrink: 0;
    display: flex;
    flex-direction: column;
    border-right: 1px solid var(--chat-border);
    background: var(--chat-panel);
}
.chat-sidebar-header {
    padding: 16px 14px 12px;
    border-bottom: 1px solid var(--chat-border);
    background: var(--chat-panel-strong);
}
.sidebar-search {
    border-radius: 10px;
    border: 1px solid var(--chat-border);
    padding: 8px 12px;
    font-size: .84rem;
    background: var(--chat-soft);
    color: var(--chat-text);
    width: 100%;
    outline: none;
    transition: border-color .2s, box-shadow .2s;
}
.sidebar-search:focus {
    border-color: var(--chat-accent);
    box-shadow: 0 0 0 3px rgba(25,135,84,.12);
    background: var(--chat-panel-strong);
}
.sidebar-search::placeholder,
.chat-input::placeholder { color: var(--chat-muted); }
.chat-contacts { flex: 1; overflow-y: auto; }
.chat-contacts::-webkit-scrollbar { width: 4px; }
.chat-contacts::-webkit-scrollbar-thumb { background: rgba(148,163,184,.55); border-radius: 10px; }

/* Contact row */
.chat-contact {
    display: flex;
    align-items: center;
    padding: 11px 14px;
    border-bottom: 1px solid var(--chat-border);
    text-decoration: none;
    color: var(--chat-text);
    gap: 11px;
    transition: background .15s;
}
.chat-contact:hover { background: var(--chat-soft); }
.chat-contact.active { background: var(--chat-accent-strong); color: #fff; }
.chat-contact.active .contact-name,
.chat-contact.active .contact-meta,
.chat-contact.active .contact-time { color: rgba(255,255,255,.85) !important; }
.chat-contact.active .badge { background: rgba(255,255,255,.25) !important; }

.contact-avatar { width: 44px; height: 44px; border-radius: 50%; object-fit: cover; border: 2px solid var(--chat-panel-strong); box-shadow: 0 1px 4px rgba(0,0,0,.1); flex-shrink: 0; }
.contact-info { flex: 1; min-width: 0; }
.contact-name { font-size: .86rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; color: var(--chat-text); display: block; }
.contact-meta { font-size: .76rem; color: var(--chat-muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; margin-top: 2px; display: block; }
.contact-time { font-size: .7rem; color: var(--chat-muted); white-space: nowrap; flex-shrink: 0; }

.unread-badge {
    position: absolute; bottom: -2px; right: -2px;
    background: #ef4444; color: #fff; font-size: .6rem; font-weight: 700;
    min-width: 16px; height: 16px; border-radius: 8px;
    display: flex; align-items: center; justify-content: center;
    border: 2px solid #fff; padding: 0 3px;
}

/* ── Main area ───────────────────────────────────────────────────────── */
.chat-main { flex: 1; display: flex; flex-direction: column; min-width: 0; }

.chat-header {
    padding: 12px 18px;
    border-bottom: 1px solid var(--chat-border);
    display: flex;
    align-items: center;
    gap: 12px;
    background: var(--chat-panel-strong);
    box-shadow: 0 1px 4px rgba(0,0,0,.04);
    z-index: 1;
}
.chat-header-avatar { width: 42px; height: 42px; border-radius: 50%; object-fit: cover; border: 2px solid var(--chat-border); }
.online-dot { display: inline-block; width: 7px; height: 7px; background: #22c55e; border-radius: 50%; margin-right: 4px; }

/* ── Messages ────────────────────────────────────────────────────────── */
.chat-box {
    flex: 1;
    padding: 18px 20px;
    overflow-y: auto;
    background: var(--chat-bg);
}
.chat-box::-webkit-scrollbar { width: 4px; }
.chat-box::-webkit-scrollbar-thumb { background: rgba(148,163,184,.55); border-radius: 10px; }

/* Bubbles */
.bubble-body {
    display: inline-block;
    padding: 9px 13px;
    max-width: 480px;
    box-shadow: 0 1px 3px rgba(0,0,0,.06);
    font-size: .88rem;
}
.bubble-out .bubble-body,
.bubble-body.bubble-out {
    background: var(--chat-accent-strong);
    color: #fff;
    border-radius: 18px 18px 4px 18px;
}
.bubble-out .bubble-body p,
.bubble-body.bubble-out p { color: #fff !important; }
.bubble-in .bubble-body,
.bubble-body.bubble-in {
    background: var(--chat-incoming);
    border: 1px solid var(--chat-border);
    border-radius: 18px 18px 18px 4px;
    color: var(--chat-text);
}
.bubble-time { font-size: .68rem; color: var(--chat-muted); }

.btn-msg-delete {
    background: none; border: none; padding: 0; cursor: pointer;
    color: #fca5a5; opacity: 0; transition: opacity .2s;
    line-height: 1;
}
.bubble-wrap:hover .btn-msg-delete { opacity: 1; }
.btn-msg-delete:hover { color: #ef4444; }

/* ── Input area ──────────────────────────────────────────────────────── */
.chat-footer {
    padding: 12px 18px;
    border-top: 1px solid var(--chat-border);
    background: var(--chat-panel-strong);
}
.chat-input {
    flex: 1;
    border-radius: 22px;
    border: 1px solid var(--chat-border);
    padding: 9px 16px;
    font-size: .88rem;
    outline: none;
    transition: border-color .2s, box-shadow .2s;
    resize: none;
    background: var(--chat-soft);
    color: var(--chat-text);
    max-height: 120px;
    overflow-y: auto;
}
.chat-input:focus { border-color: var(--chat-accent); box-shadow: 0 0 0 3px rgba(25,135,84,.12); }
.btn-send {
    width: 42px; height: 42px; border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    flex-shrink: 0; transition: transform .15s;
    border: none;
}
.btn-send:hover { transform: scale(1.1); }
.btn-attach {
    width: 38px; height: 38px; border-radius: 50%; cursor: pointer; flex-shrink: 0;
    border: 1px solid var(--chat-border); background: var(--chat-soft); color: var(--chat-muted);
    display: flex; align-items: center; justify-content: center;
    transition: background .15s;
}
.btn-attach:hover { background: rgba(20,184,166,.18); }
#file-preview-badge {
    display: none; background: var(--chat-soft); border: 1px solid var(--chat-border);
    border-radius: 8px; padding: 4px 10px; font-size: .78rem; color: var(--chat-text);
    align-items: center; gap: 6px; margin-bottom: 8px;
}
#file-preview-badge .remove-file { cursor: pointer; color: #c62828; font-weight: bold; }

/* Typing indicator */
.typing-indicator { display: none; padding: 0 20px 10px; }
.typing-dots span {
    display: inline-block; width: 7px; height: 7px; border-radius: 50%;
    background: #9ca3af; margin: 0 2px;
    animation: bounce 1.2s infinite;
}
.typing-dots span:nth-child(2) { animation-delay: .2s; }
.typing-dots span:nth-child(3) { animation-delay: .4s; }
@keyframes bounce { 0%,60%,100% { transform: translateY(0); } 30% { transform: translateY(-6px); } }

/* Empty state */
.empty-state {
    flex: 1; display: flex; flex-direction: column;
    align-items: center; justify-content: center;
    text-align: center; padding: 40px; background: var(--chat-bg);
}
.empty-icon-wrap {
    width: 88px; height: 88px; border-radius: 50%;
    background: rgba(25,135,84,.1);
    display: flex; align-items: center; justify-content: center; margin-bottom: 18px;
}

.chat-quota {
    border: 1px solid var(--chat-border);
    background: var(--chat-soft);
    border-radius: 12px;
    padding: 10px 12px;
    color: var(--chat-text);
}
.chat-quota strong { color: var(--chat-text); }
.chat-quota small,
.chat-page .text-muted { color: var(--chat-muted) !important; }
.chat-page .text-dark,
.chat-page h5,
.chat-page h6 { color: var(--chat-text) !important; }
.chat-user-result {
    color: var(--chat-text);
    transition: background .15s;
}
.chat-user-result:hover { background: var(--chat-soft); }
.chat-user-result-name { color: var(--chat-text); }
.modal-content {
    background: var(--chat-panel-strong);
    color: var(--chat-text);
}

@media (max-width: 768px) {
    .chat-wrap { flex-direction: column; height: auto; }
    .chat-sidebar { width: 100%; min-width: unset; max-height: 240px; }
}
</style>
@endsection

@section('content')
<main class="app-main chat-page">
    <div class="app-content-header py-2">
        <div class="container-fluid">
            <h5 class="mb-0 fw-bold text-dark">
                <i class="bi bi-chat-dots-fill text-success me-2"></i>Messages
            </h5>
        </div>
    </div>

    <div class="app-content pt-0">
        <div class="container-fluid">
            <div class="chat-wrap">

                {{-- ── Sidebar ──────────────────────────────────────────────── --}}
                <div class="chat-sidebar">
                    <div class="chat-sidebar-header">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <h6 class="fw-bold mb-0" style="font-size:.92rem;">Conversations</h6>
                            <button class="btn btn-sm btn-success rounded-circle shadow-sm"
                                    data-bs-toggle="modal" data-bs-target="#newChatModal"
                                    style="width:30px;height:30px;display:flex;align-items:center;justify-content:center;"
                                    title="New chat">
                                <i class="bi bi-pencil-square" style="font-size:.8rem;"></i>
                            </button>
                        </div>
                        <div class="chat-quota mb-3" id="chatQuota"
                             data-unlimited="{{ $messageUsage['unlimited'] ? 1 : 0 }}"
                             data-remaining="{{ $messageUsage['remaining'] ?? '' }}"
                             data-limit="{{ $messageUsage['limit'] ?? '' }}">
                            <div class="d-flex align-items-center justify-content-between gap-2">
                                <div>
                                    <strong class="d-block" id="quotaLabel">{{ $messageUsage['label'] }}</strong>
                                    <small id="quotaSub">
                                        @if($messageUsage['unlimited'])
                                            Admin messaging is not capped.
                                        @else
                                            Used {{ $messageUsage['sent'] }} today.
                                        @endif
                                    </small>
                                </div>
                                <i class="bi bi-speedometer2 text-success"></i>
                            </div>
                        </div>
                        <input type="text" id="search_user" class="sidebar-search" placeholder="🔍 Search…">
                    </div>
                    <div class="chat-contacts" id="getSearchUserDynamic">
                        @include('tenant.sms.chat._user_list')
                    </div>
                </div>

                {{-- ── Main ────────────────────────────────────────────────── --}}
                <div class="chat-main">
                    @if(!empty($getReceiver))
                        {{-- Header --}}
                        <div class="chat-header">
                            <img src="{{ $getReceiver->getProfile() }}" class="chat-header-avatar" alt="">
                            <div class="flex-grow-1">
                                <div class="fw-bold d-flex align-items-center gap-2" style="font-size:.92rem;">
                                    {{ $getReceiver->name }} {{ $getReceiver->last_name }}
                                    <span class="badge bg-secondary" style="font-size:.58rem;font-weight:normal;">
                                        {{ match((int)$getReceiver->user_type) { 1=>'Admin', 2=>'Teacher', 3=>'Student', 4=>'Parent', 5=>'Accountant', 6=>'Librarian', default=>'User' } }}
                                    </span>
                                </div>
                                <small class="text-success"><span class="online-dot"></span>Online</small>
                            </div>
                            <div class="d-flex gap-2">
                                <button class="btn btn-sm btn-outline-secondary rounded-circle" title="Clear chat"
                                        onclick="if(confirm('Clear this conversation?')){location.href='?receiver_id={{ $receiver_id }}&clear=1';}" style="width:34px;height:34px;">
                                    <i class="bi bi-trash3" style="font-size:.8rem;"></i>
                                </button>
                            </div>
                        </div>

                        {{-- Messages --}}
                        <div class="chat-box" id="AppendMessage">
                            @include('tenant.sms.chat._messages')
                        </div>

                        {{-- Typing --}}
                        <div class="typing-indicator" id="typingIndicator">
                            <div class="typing-dots ms-2">
                                <span></span><span></span><span></span>
                            </div>
                        </div>

                        {{-- Footer --}}
                        <div class="chat-footer">
                            <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                                <span class="small text-muted" id="footerQuotaLabel">{{ $messageUsage['label'] }}</span>
                                @unless($messageUsage['unlimited'])
                                    <span class="badge {{ $messageUsage['remaining'] <= 2 ? 'bg-warning text-dark' : 'bg-success' }}" id="footerQuotaBadge">
                                        {{ $messageUsage['remaining'] }} left
                                    </span>
                                @endunless
                            </div>
                            <div id="file-preview-badge" class="d-inline-flex">
                                <i class="bi bi-paperclip"></i>
                                <span id="file-name-text"></span>
                                <span class="remove-file" onclick="clearFile()">✕</span>
                            </div>
                            <form id="submit_message" enctype="multipart/form-data">
                                @csrf
                                <input type="hidden" name="receiver_id" id="receiver_id" value="{{ $receiver_id }}">
                                <div class="d-flex align-items-end gap-2">
                                    <label for="chat_file" class="btn-attach mb-0" title="Attach file">
                                        <i class="bi bi-paperclip" style="font-size:.95rem;"></i>
                                    </label>
                                    <input type="file" id="chat_file" name="file_name" style="display:none;" onchange="showFilePreview(this)">

                                    <textarea id="clearMessage" name="message" class="chat-input"
                                              placeholder="Type a message… (Enter to send, Shift+Enter for newline)"
                                              rows="1" autocomplete="off" {{ !$messageUsage['unlimited'] && $messageUsage['remaining'] <= 0 ? 'disabled' : '' }}></textarea>

                                    <button type="submit" class="btn btn-success btn-send" id="btn_submit_message" title="Send"
                                        {{ !$messageUsage['unlimited'] && $messageUsage['remaining'] <= 0 ? 'disabled' : '' }}>
                                        <i class="bi bi-send-fill" style="font-size:.9rem;"></i>
                                    </button>
                                </div>
                            </form>
                        </div>

                    @else
                        <div class="empty-state">
                            <div class="empty-icon-wrap">
                                <i class="bi bi-chat-dots text-success" style="font-size:2.5rem;"></i>
                            </div>
                            <h5 class="fw-bold text-dark mb-2">Welcome to Messages</h5>
                            <p class="text-muted mb-4" style="max-width:300px;font-size:.88rem;">
                                Pick a conversation from the left, or start a new one.
                            </p>
                            <button class="btn btn-success btn-sm px-4" data-bs-toggle="modal" data-bs-target="#newChatModal">
                                <i class="bi bi-pencil-square me-2"></i>New Conversation
                            </button>
                        </div>
                    @endif
                </div>

            </div>{{-- .chat-wrap --}}
        </div>
    </div>

    {{-- New Chat Modal --}}
    <div class="modal fade" id="newChatModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" style="max-width:420px;">
            <div class="modal-content border-0 shadow-lg rounded-4">
                <div class="modal-header border-0 pb-1">
                    <h6 class="modal-title fw-bold"><i class="bi bi-search me-2 text-success"></i>Start New Conversation</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body pt-2">
                    <input type="text" id="modal_search_user" class="sidebar-search mb-3"
                           placeholder="🔍 Search by name or email…">
                    <div id="modal_user_results">
                        <p class="text-muted text-center small mt-4">Type a name to search</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>
@endsection

@section('script')
<script>
const CHAT_BASE  = '{{ url("admin/chat") }}';
const CSRF_TOKEN = '{{ csrf_token() }}';
let receiverId   = parseInt('{{ $receiver_id ?? 0 }}') || 0;
let lastMsgId    = {{ $getChat->last()?->id ?? 0 }};
let pollTimer    = null;
let typingTimer  = null;
let messageQuota = @json($messageUsage);

// ── Scroll ────────────────────────────────────────────────────────────────────
function scrollDown(animate = false) {
    const box = document.getElementById('AppendMessage');
    if (!box) return;
    animate ? $(box).animate({ scrollTop: box.scrollHeight }, 350) : (box.scrollTop = box.scrollHeight);
}

function isNearBottom() {
    const box = document.getElementById('AppendMessage');
    if (!box) return true;
    return box.scrollTop + box.clientHeight >= box.scrollHeight - 80;
}

// ── File preview ──────────────────────────────────────────────────────────────
function showFilePreview(input) {
    if (input.files && input.files[0]) {
        document.getElementById('file-name-text').textContent = input.files[0].name;
        document.getElementById('file-preview-badge').style.display = 'inline-flex';
    }
}
function clearFile() {
    document.getElementById('chat_file').value = '';
    document.getElementById('file-preview-badge').style.display = 'none';
    document.getElementById('file-name-text').textContent = '';
}

function updateQuota(quota) {
    if (!quota) return;
    messageQuota = quota;
    const label = quota.label || (quota.unlimited ? 'Unlimited messages today' : (quota.remaining + ' of ' + quota.limit + ' messages left today'));
    $('#quotaLabel').text(label);
    $('#footerQuotaLabel').text(label);
    $('#quotaSub').text(quota.unlimited ? 'Admin messaging is not capped.' : 'Used ' + quota.sent + ' today.');

    const $badge = $('#footerQuotaBadge');
    if (!quota.unlimited && $badge.length) {
        $badge.text(quota.remaining + ' left')
            .toggleClass('bg-warning text-dark', quota.remaining <= 2)
            .toggleClass('bg-success', quota.remaining > 2);
    }

    const locked = !quota.unlimited && quota.remaining <= 0;
    $('#clearMessage, #btn_submit_message').prop('disabled', locked);
    if (locked) {
        $('#clearMessage').attr('placeholder', 'Daily message limit reached. Try again tomorrow.');
    }
}

// ── Auto-grow textarea ────────────────────────────────────────────────────────
document.getElementById('clearMessage')?.addEventListener('input', function () {
    this.style.height = 'auto';
    this.style.height = Math.min(this.scrollHeight, 110) + 'px';
});

// ── Send message ──────────────────────────────────────────────────────────────
document.getElementById('submit_message')?.addEventListener('submit', function (e) {
    e.preventDefault();
    if (messageQuota && !messageQuota.unlimited && messageQuota.remaining <= 0) {
        alert('Daily message limit reached. You can send again tomorrow.');
        return;
    }
    const msg  = document.getElementById('clearMessage').value.trim();
    const file = document.getElementById('chat_file').files.length;
    if (!msg && !file) return;

    const $btn = $('#btn_submit_message');
    $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span>');

    const fd = new FormData(this);
    $.ajax({
        type: 'POST', url: CHAT_BASE + '/submit', data: fd,
        processData: false, contentType: false, dataType: 'json',
        headers: { 'X-CSRF-TOKEN': CSRF_TOKEN },
        success(res) {
            if (res.status) {
                $('#AppendMessage').append(res.success);
                document.getElementById('clearMessage').value = '';
                document.getElementById('clearMessage').style.height = 'auto';
                clearFile();
                scrollDown(true);
                lastMsgId = Math.max(lastMsgId, res.id || 0);
                updateQuota(res.quota);
            }
        },
        error(xhr) {
            updateQuota(xhr.responseJSON?.quota);
            alert(xhr.responseJSON?.message || 'Error sending message.');
        },
        complete() {
            const locked = messageQuota && !messageQuota.unlimited && messageQuota.remaining <= 0;
            $btn.prop('disabled', locked).html('<i class="bi bi-send-fill" style="font-size:.9rem;"></i>');
        }
    });
});

// ── Enter to send ─────────────────────────────────────────────────────────────
document.getElementById('clearMessage')?.addEventListener('keydown', function (e) {
    if (e.key === 'Enter' && !e.shiftKey) {
        e.preventDefault();
        document.getElementById('submit_message').dispatchEvent(new Event('submit'));
    }
});

// ── Delete message ────────────────────────────────────────────────────────────
function deleteMsg(id, btn) {
    if (!confirm('Delete this message?')) return;
    $.ajax({
        type: 'POST', url: CHAT_BASE + '/delete_message', dataType: 'json',
        data: { _token: CSRF_TOKEN, id },
        success(res) {
            if (res.status) {
                const wrap = btn.closest('.bubble-wrap');
                wrap.style.opacity = '0';
                wrap.style.transition = 'opacity .3s';
                setTimeout(() => wrap.remove(), 300);
            }
        }
    });
}

// ── Incremental poll ──────────────────────────────────────────────────────────
function pollNewMessages() {
    if (!receiverId) return;
    $.ajax({
        type: 'POST', url: CHAT_BASE + '/new_messages', dataType: 'json',
        data: { _token: CSRF_TOKEN, receiver_id: receiverId, after_id: lastMsgId },
        success(res) {
            if (res.status && res.has_new) {
                const atBottom = isNearBottom();
                $('#AppendMessage').append(res.success);
                lastMsgId = res.last_id;
                if (atBottom) scrollDown(false);
            }
        }
    });
}

// ── Sidebar search ────────────────────────────────────────────────────────────
let searchTimer;
$('#search_user').on('input', function () {
    clearTimeout(searchTimer);
    const search = this.value;
    searchTimer = setTimeout(() => {
        $.ajax({
            type: 'POST', url: CHAT_BASE + '/search_user', dataType: 'json',
            data: { _token: CSRF_TOKEN, search, receiver_id: receiverId },
            success(res) { if (res.status) $('#getSearchUserDynamic').html(res.success); }
        });
    }, 280);
});

// ── New chat modal search ─────────────────────────────────────────────────────
let modalTimer;
$('#modal_search_user').on('input', function () {
    clearTimeout(modalTimer);
    const search = this.value.trim();
    if (search.length < 1) {
        $('#modal_user_results').html('<p class="text-muted text-center small mt-4">Type a name to search</p>');
        return;
    }
    modalTimer = setTimeout(() => {
        $.ajax({
            type: 'POST', url: CHAT_BASE + '/search_all_users', dataType: 'json',
            data: { _token: CSRF_TOKEN, search },
            success(res) { if (res.status) $('#modal_user_results').html(res.success); }
        });
    }, 280);
});

// ── Typing indicator (visual only, no broadcast) ──────────────────────────────
$('#clearMessage').on('input', function () {
    clearTimeout(typingTimer);
    typingTimer = setTimeout(() => {}, 1500);
});

// ── Init ──────────────────────────────────────────────────────────────────────
$(document).ready(function () {
    scrollDown(false);
    if (receiverId) {
        pollTimer = setInterval(pollNewMessages, 4000);
    }
});
</script>
@endsection
