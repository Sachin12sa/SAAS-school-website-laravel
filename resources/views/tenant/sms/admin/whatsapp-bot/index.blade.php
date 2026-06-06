@php
    $pageTitle    = 'WhatsApp Bot — Conversations';
    $header_title = 'WhatsApp Bot';
    $active_menu  = 'whatsapp_bot';
@endphp

@extends('tenant.sms.layouts.app')

@section('content')
<div class="container-fluid" style="max-width: 1080px;">

    {{-- ── Page header ─────────────────────────────────────────────────────── --}}
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-3">
        <div class="d-flex align-items-center gap-3">
            <div class="rounded-circle d-flex align-items-center justify-content-center"
                 style="width:46px;height:46px;background:linear-gradient(135deg,#25d366,#128c7e);flex-shrink:0;">
                <i class="bi bi-whatsapp text-white" style="font-size:20px;"></i>
            </div>
            <div>
                <h4 class="mb-0 fw-bold" style="color:#1e293b;">WhatsApp Bot</h4>
                <p class="mb-0 text-muted small">Parent conversations via your school's WhatsApp number</p>
            </div>
        </div>

        @if(!$botEnabled)
        <a href="{{ route('admin.settings') }}#whatsapp"
           class="btn btn-sm d-flex align-items-center gap-2"
           style="background:#25d366;color:#fff;border:none;border-radius:10px;padding:8px 16px;">
            <i class="bi bi-gear-fill"></i> Connect WhatsApp
        </a>
        @endif
    </div>

    {{-- ── Bot not connected warning ────────────────────────────────────────── --}}
    @if(!$botEnabled)
    <div class="alert border-0 rounded-3 mb-4 d-flex align-items-start gap-3"
         style="background:#fef3c7;color:#92400e;">
        <i class="bi bi-exclamation-triangle-fill mt-1" style="font-size:18px;flex-shrink:0;color:#d97706;"></i>
        <div>
            <strong>WhatsApp not connected</strong><br>
            <span class="small">Go to <a href="{{ route('admin.settings') }}#whatsapp" style="color:#92400e;">Settings → WhatsApp Integration</a>
            to connect your Meta WhatsApp Business account. Conversations will appear here once parents start messaging.</span>
        </div>
    </div>
    @endif

    {{-- ── Stats row ────────────────────────────────────────────────────────── --}}
    <div class="row g-3 mb-4">
        <div class="col-sm-4">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-body d-flex align-items-center gap-3 py-3">
                    <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0"
                         style="width:42px;height:42px;background:#dcfce7;">
                        <i class="bi bi-chat-dots-fill" style="color:#16a34a;font-size:18px;"></i>
                    </div>
                    <div>
                        <div class="fw-bold fs-4" style="line-height:1.1;color:#1e293b;">{{ $totalSessions }}</div>
                        <div class="text-muted small">Total Conversations</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-4">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-body d-flex align-items-center gap-3 py-3">
                    <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0"
                         style="width:42px;height:42px;background:#dbeafe;">
                        <i class="bi bi-person-fill-check" style="color:#2563eb;font-size:18px;"></i>
                    </div>
                    <div>
                        <div class="fw-bold fs-4" style="line-height:1.1;color:#1e293b;">{{ $linkedSessions }}</div>
                        <div class="text-muted small">Linked to Parent Account</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-4">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-body d-flex align-items-center gap-3 py-3">
                    <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0"
                         style="width:42px;height:42px;background:#f0fdf4;">
                        <i class="bi bi-circle-fill" style="color:#22c55e;font-size:12px;"></i>
                    </div>
                    <div>
                        <div class="fw-bold fs-4" style="line-height:1.1;color:#1e293b;">{{ $activeSessions }}</div>
                        <div class="text-muted small">Active (last 30 min)</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ── Search + list ─────────────────────────────────────────────────────── --}}
    <div class="card border-0 shadow-sm rounded-3">

        {{-- Card header with search --}}
        <div class="card-header bg-white border-bottom d-flex align-items-center justify-content-between py-3 px-4">
            <span class="fw-semibold" style="color:#1e293b;">
                All Conversations
                @if($sessions->total() > 0)
                <span class="badge rounded-pill ms-1" style="background:#25d366;font-size:.72rem;">
                    {{ $sessions->total() }}
                </span>
                @endif
            </span>
            <form method="GET" action="{{ route('admin.whatsapp-bot.index') }}" class="d-flex gap-2">
                <input type="text" name="search" value="{{ $search }}"
                       placeholder="Search by name or phone…"
                       class="form-control form-control-sm"
                       style="border-radius:8px;max-width:220px;font-size:.85rem;">
                <button class="btn btn-sm btn-outline-secondary" type="submit"
                        style="border-radius:8px;">
                    <i class="bi bi-search"></i>
                </button>
                @if($search)
                <a href="{{ route('admin.whatsapp-bot.index') }}" class="btn btn-sm btn-outline-danger"
                   style="border-radius:8px;" title="Clear search">
                    <i class="bi bi-x-lg"></i>
                </a>
                @endif
            </form>
        </div>

        {{-- Session list --}}
        @if($sessions->isEmpty())
        <div class="text-center py-5 text-muted">
            <i class="bi bi-chat-square-text" style="font-size:40px;color:#e2e8f0;"></i>
            <p class="mt-3 mb-1 fw-semibold" style="color:#94a3b8;">No conversations yet</p>
            <p class="small">When parents message your school's WhatsApp number, their conversations will appear here.</p>
        </div>
        @else
        <div class="list-group list-group-flush">
            @foreach($sessions as $session)
            @php
                $initials = $session->avatar_initials;
                $colors = [
                    ['#dcfce7','#16a34a'], ['#dbeafe','#2563eb'], ['#fce7f3','#db2777'],
                    ['#fef3c7','#d97706'], ['#ede9fe','#7c3aed'], ['#ffedd5','#ea580c'],
                ];
                $colorPair = $colors[crc32($session->phone_number) % count($colors)];
            @endphp
            <a href="{{ route('admin.whatsapp-bot.show', $session->id) }}"
               class="list-group-item list-group-item-action px-4 py-3 border-0 border-bottom"
               style="transition:background .12s;">
                <div class="d-flex align-items-center gap-3">

                    {{-- Avatar --}}
                    <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0"
                         style="width:48px;height:48px;background:{{ $colorPair[0] }};
                                font-weight:700;font-size:.9rem;color:{{ $colorPair[1] }};
                                position:relative;">
                        {{ $initials }}
                        @if($session->is_active)
                        <span style="position:absolute;bottom:1px;right:1px;width:11px;height:11px;
                                     background:#22c55e;border-radius:50%;border:2px solid #fff;"></span>
                        @endif
                    </div>

                    {{-- Info --}}
                    <div class="flex-grow-1 min-width-0">
                        <div class="d-flex align-items-center justify-content-between mb-1">
                            <div class="d-flex align-items-center gap-2">
                                <span class="fw-semibold text-truncate" style="color:#1e293b;font-size:.92rem;max-width:220px;">
                                    {{ $session->display_name }}
                                </span>
                                @if($session->parent_id)
                                <span class="badge rounded-pill"
                                      style="background:#dbeafe;color:#2563eb;font-size:.65rem;padding:2px 8px;">
                                    Linked
                                </span>
                                @else
                                <span class="badge rounded-pill"
                                      style="background:#f1f5f9;color:#64748b;font-size:.65rem;padding:2px 8px;">
                                    Unknown
                                </span>
                                @endif
                            </div>
                            <span style="font-size:.72rem;color:#94a3b8;flex-shrink:0;">
                                {{ $session->last_message_at ? $session->last_message_at->diffForHumans() : '—' }}
                            </span>
                        </div>
                        <div class="d-flex align-items-center justify-content-between">
                            <span class="text-truncate" style="font-size:.82rem;color:#64748b;max-width:340px;">
                                @if($session->last_message_role === 'user')
                                <span style="color:#94a3b8;font-size:.72rem;">Parent: </span>
                                @else
                                <span style="color:#94a3b8;font-size:.72rem;">Bot: </span>
                                @endif
                                {{ $session->last_message_preview }}
                            </span>
                            <span class="badge rounded-pill flex-shrink-0 ms-2"
                                  style="background:#f1f5f9;color:#64748b;font-size:.68rem;">
                                {{ $session->message_count }} msgs
                            </span>
                        </div>
                        @if($session->parent_id && $session->parent)
                        <div class="mt-1" style="font-size:.72rem;color:#94a3b8;">
                            <i class="bi bi-telephone me-1"></i>{{ $session->phone_number }}
                        </div>
                        @endif
                    </div>

                    <i class="bi bi-chevron-right text-muted flex-shrink-0" style="font-size:.8rem;"></i>
                </div>
            </a>
            @endforeach
        </div>

        {{-- Pagination --}}
        @if($sessions->hasPages())
        <div class="card-footer bg-white border-top py-3 px-4">
            {{ $sessions->links() }}
        </div>
        @endif
        @endif
    </div>

</div>
@endsection
