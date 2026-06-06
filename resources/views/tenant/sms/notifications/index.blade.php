@extends('tenant.sms.layouts.app')

@section('page-title', 'Notifications')

@section('style')
    <style>
        .notification-center {
            --notif-panel: rgba(255, 255, 255, .78);
            --notif-panel-strong: rgba(255, 255, 255, .94);
            --notif-border: rgba(255, 255, 255, .66);
            --notif-ink: #132033;
            --notif-muted: #64748b;
            min-height: calc(100vh - var(--navbar-height, 60px));
            padding: 28px;
            color: var(--notif-ink);
        }

        html.dark .notification-center {
            --notif-panel: rgba(15, 23, 42, .78);
            --notif-panel-strong: rgba(15, 23, 42, .92);
            --notif-border: rgba(148, 163, 184, .18);
            --notif-ink: #eef5ff;
            --notif-muted: #9fb0c8;
        }

        .notif-shell {
            max-width: 1180px;
            margin: 0 auto;
        }

        .notif-hero {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            margin-bottom: 20px;
        }

        .notif-title-wrap {
            display: flex;
            align-items: center;
            gap: 14px;
            min-width: 0;
        }

        .notif-hero-icon {
            width: 52px;
            height: 52px;
            border-radius: 14px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: var(--notif-panel-strong);
            border: 1px solid var(--notif-border);
            color: #0d9488;
            font-size: 1.35rem;
            flex: 0 0 auto;
        }

        .notif-title {
            margin: 0;
            font-size: clamp(1.55rem, 2vw, 2.1rem);
            font-weight: 700;
            letter-spacing: 0;
            color: var(--notif-ink);   /* FIX: was #fff — invisible on light mode */
        }

        .notif-subtitle {
            margin: 4px 0 0;
            color: rgba(255, 255, 255, .82);
            font-size: .94rem;
        }

        html.dark .notif-subtitle {
            color: var(--notif-muted);
        }

        .notif-action {
            border: 1px solid var(--notif-border);
            border-radius: 10px;
            background: var(--notif-panel-strong);
            color: var(--notif-ink);
            padding: 9px 13px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .notif-grid {
            display: grid;
            grid-template-columns: minmax(0, 1fr) 360px;
            gap: 18px;
        }

        .notif-panel {
            background: var(--notif-panel);
            border: 1px solid var(--notif-border);
            border-radius: 14px;
            box-shadow: 0 18px 45px rgba(15, 23, 42, .16);
            overflow: hidden;
        }

        .notif-panel-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 15px 18px;
            border-bottom: 1px solid var(--notif-border);
            background: rgba(255, 255, 255, .28);
        }

        html.dark .notif-panel-header {
            background: rgba(15, 23, 42, .34);
        }

        .notif-panel-title {
            margin: 0;
            font-size: .98rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .notif-list-full {
            padding: 10px;
        }

        .notif-list-full .school-notification-card {
            color: var(--notif-ink);
            background: rgba(255, 255, 255, .44);
            margin-bottom: 8px;
            border-color: rgba(148, 163, 184, .18);
        }

        html.dark .notif-list-full .school-notification-card {
            background: rgba(15, 23, 42, .42);
            color: var(--notif-ink);
        }

        /* ── Preferences table ──────────────────────────────────────────────── */
        .pref-table { width: 100%; }

        /* 5 channel columns × 40px + auto label column */
        .pref-row {
            display: grid;
            grid-template-columns: 1fr repeat(5, 40px);
            align-items: center;
            padding: 9px 14px;
            border-bottom: 1px solid var(--notif-border);
            gap: 0;
        }
        .pref-row:last-child { border-bottom: 0; }

        /* Header row */
        .pref-head-row {
            background: rgba(148,163,184,.06);
        }
        .pref-col-head {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 2px;
            font-size: .65rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .04em;
            color: var(--notif-muted);
            cursor: default;
        }
        .pref-col-head i { font-size: .78rem; }
        .pref-col-head span { line-height: 1; }

        /* Category label cell */
        .pref-label {
            display: flex;
            align-items: center;
            gap: 8px;
            min-width: 0;
            padding-right: 6px;
        }
        .pref-label-icon {
            width: 24px; height: 24px;
            border-radius: 6px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: .72rem;
            flex-shrink: 0;
        }
        .pref-label-text {
            font-size: .82rem;
            font-weight: 600;
            color: var(--notif-ink);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        /* Checkbox cell */
        .pref-cell {
            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* Custom checkbox */
        .pref-cb {
            appearance: none;
            -webkit-appearance: none;
            width: 17px; height: 17px;
            border: 2px solid rgba(148,163,184,.5);
            border-radius: 5px;
            cursor: pointer;
            transition: all .15s;
            background: transparent;
            flex-shrink: 0;
            position: relative;
        }
        .pref-cb:checked {
            background: #0d9488;
            border-color: #0d9488;
        }
        .pref-cb:checked::after {
            content: '';
            position: absolute;
            left: 3px; top: 0px;
            width: 5px; height: 9px;
            border: 2px solid #fff;
            border-top: none;
            border-left: none;
            transform: rotate(45deg);
        }
        .pref-cb:hover { border-color: #0d9488; }

        .notif-pref-actions {
            padding: 14px;
            border-top: 1px solid var(--notif-border);
        }
        .notif-save {
            width: 100%;
            border: 0;
            border-radius: 10px;
            padding: 10px 14px;
            background: #0d9488;
            color: #fff;
            font-weight: 700;
            font-size: .9rem;
            cursor: pointer;
            transition: opacity .15s;
        }
        .notif-save:hover { opacity: .9; }

        @media (max-width: 992px) {
            .notification-center {
                padding: 18px;
            }

            .notif-grid {
                grid-template-columns: 1fr;
            }

            .notif-hero {
                align-items: flex-start;
                flex-direction: column;
            }
        }
    </style>
@endsection

@section('content')
    <main class="app-main">
        <section class="notification-center">
            <div class="notif-shell">
                <div class="notif-hero">
                    <div class="notif-title-wrap">
                        <span class="notif-hero-icon"><i class="bi bi-bell"></i></span>
                        <div>
                            <h1 class="notif-title">Notifications</h1>
                            <p class="notif-subtitle">Track alerts, read receipts, and channel preferences in one place.</p>
                        </div>
                    </div>
                    <div class="d-flex gap-2 flex-wrap">
                        <button type="button" class="notif-action" id="testNotifBtn" onclick="sendTestNotification()">
                            <i class="bi bi-send-check"></i>
                            Send test
                        </button>
                        <button type="button" class="notif-action" onclick="markNotificationCenterRead()">
                            <i class="bi bi-check2-all"></i>
                            Mark all read
                        </button>
                    </div>
                </div>

                <x-alert />

                <div class="notif-grid">
                    <div class="notif-panel">
                        <div class="notif-panel-header">
                            <h2 class="notif-panel-title"><i class="bi bi-inbox"></i> Recent Alerts</h2>
                            <span class="small text-muted">{{ $notifications->total() }} total</span>
                        </div>
                        <div class="notif-list-full">
                            @forelse ($notifications as $notification)
                                <x-notifications.card :notification="$notification" mode="full" :modal="true" />
                            @empty
                                <div class="school-notification-empty">
                                    <span class="school-notification-empty-icon"><i class="bi bi-check2-circle"></i></span>
                                    <span>No notifications yet.</span>
                                </div>
                            @endforelse
                        </div>
                        @if ($notifications->hasPages())
                            <div class="px-3 pb-3">
                                {{ $notifications->links() }}
                            </div>
                        @endif
                    </div>

                    <form class="notif-panel" method="post" action="{{ route('admin.notifications.preferences.update') }}">
                        @csrf
                        @method('PATCH')

                        <div class="notif-panel-header">
                            <h2 class="notif-panel-title"><i class="bi bi-sliders"></i> Preferences</h2>
                        </div>

                        @php
                            $catMeta = [
                                'general'     => ['icon' => 'bi-bell-fill',               'color' => '#6366f1', 'bg' => 'rgba(99,102,241,.12)'],
                                'attendance'  => ['icon' => 'bi-person-check-fill',       'color' => '#0d9488', 'bg' => 'rgba(13,148,136,.12)'],
                                'homework'    => ['icon' => 'bi-book-fill',               'color' => '#f59e0b', 'bg' => 'rgba(245,158,11,.12)'],
                                'assignment'  => ['icon' => 'bi-clipboard2-check-fill',   'color' => '#3b82f6', 'bg' => 'rgba(59,130,246,.12)'],
                                'exam'        => ['icon' => 'bi-award-fill',              'color' => '#8b5cf6', 'bg' => 'rgba(139,92,246,.12)'],
                                'fee'         => ['icon' => 'bi-cash-coin',               'color' => '#10b981', 'bg' => 'rgba(16,185,129,.12)'],
                                'notice'      => ['icon' => 'bi-megaphone-fill',          'color' => '#06b6d4', 'bg' => 'rgba(6,182,212,.12)'],
                                'emergency'   => ['icon' => 'bi-exclamation-triangle-fill','color' => '#ef4444','bg' => 'rgba(239,68,68,.12)'],
                                'ai_briefing' => ['icon' => 'bi-sun-fill',                'color' => '#f59e0b', 'bg' => 'rgba(245,158,11,.12)'],
                            ];
                        @endphp

                        <div class="pref-table">

                            {{-- Header --}}
                            <div class="pref-row pref-head-row">
                                <div></div>
                                <div class="pref-col-head" title="In-app bell notifications">
                                    <i class="bi bi-bell-fill"></i>
                                    <span>App</span>
                                </div>
                                <div class="pref-col-head" title="Mobile & browser push">
                                    <i class="bi bi-phone-fill"></i>
                                    <span>Push</span>
                                </div>
                                <div class="pref-col-head" title="Email">
                                    <i class="bi bi-envelope-fill"></i>
                                    <span>Mail</span>
                                </div>
                                <div class="pref-col-head" title="SMS text message">
                                    <i class="bi bi-chat-dots-fill"></i>
                                    <span>SMS</span>
                                </div>
                                <div class="pref-col-head" title="Daily digest summary">
                                    <i class="bi bi-collection-fill"></i>
                                    <span>Digest</span>
                                </div>
                            </div>

                            {{-- Category rows --}}
                            @foreach ($categories as $category => $label)
                                @php
                                    $pref = $preferences[$category];
                                    $meta = $catMeta[$category] ?? ['icon' => 'bi-bell', 'color' => '#64748b', 'bg' => 'rgba(100,116,139,.1)'];
                                @endphp
                                <div class="pref-row">
                                    <div class="pref-label">
                                        <span class="pref-label-icon"
                                            style="background:{{ $meta['bg'] }};color:{{ $meta['color'] }};">
                                            <i class="bi {{ $meta['icon'] }}"></i>
                                        </span>
                                        <span class="pref-label-text" title="{{ $label }}">{{ $label }}</span>
                                    </div>
                                    <div class="pref-cell">
                                        <input class="pref-cb" type="checkbox"
                                            name="preferences[{{ $category }}][database_enabled]"
                                            value="1" @checked($pref->database_enabled)
                                            title="In-app bell">
                                    </div>
                                    <div class="pref-cell">
                                        <input class="pref-cb" type="checkbox"
                                            name="preferences[{{ $category }}][push_enabled]"
                                            value="1" @checked($pref->push_enabled)
                                            title="Push notification">
                                    </div>
                                    <div class="pref-cell">
                                        <input class="pref-cb" type="checkbox"
                                            name="preferences[{{ $category }}][mail_enabled]"
                                            value="1" @checked($pref->mail_enabled)
                                            title="Email">
                                    </div>
                                    <div class="pref-cell">
                                        <input class="pref-cb" type="checkbox"
                                            name="preferences[{{ $category }}][sms_enabled]"
                                            value="1" @checked($pref->sms_enabled)
                                            title="SMS">
                                    </div>
                                    <div class="pref-cell">
                                        <input class="pref-cb" type="checkbox"
                                            name="preferences[{{ $category }}][digest_enabled]"
                                            value="1" @checked($pref->digest_enabled)
                                            title="Daily digest">
                                    </div>
                                </div>
                            @endforeach

                        </div>{{-- .pref-table --}}

                        <div class="notif-pref-actions">
                            <button class="notif-save" type="submit">
                                <i class="bi bi-check2-circle me-1"></i> Save Preferences
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </section>
    </main>

    {{-- ── Notification Detail Modal ─────────────────────────────────────────── --}}
    <div id="notifDetailModal" class="notif-modal-overlay" onclick="closeNotifModal(event)" role="dialog" aria-modal="true" aria-labelledby="notifModalTitle" style="display:none;">
        <div class="notif-modal-box">

            {{-- Header --}}
            <div class="notif-modal-head" id="notifModalHead">
                <span class="notif-modal-icon" id="notifModalIcon"><i class="bi bi-bell-fill" id="notifModalIconI"></i></span>
                <div class="notif-modal-meta">
                    <span class="notif-modal-category" id="notifModalCategory"></span>
                    <span class="notif-modal-time" id="notifModalTime"><i class="bi bi-clock me-1"></i><span id="notifModalTimeText"></span></span>
                </div>
                <button class="notif-modal-close" onclick="closeNotifModal()" aria-label="Close">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>

            {{-- Title --}}
            <div class="notif-modal-title-wrap">
                <h3 class="notif-modal-title" id="notifModalTitle"></h3>
            </div>

            {{-- Body --}}
            <div class="notif-modal-body" id="notifModalBody"></div>

            {{-- Footer --}}
            <div class="notif-modal-footer">
                <a id="notifModalAction" href="#" target="_blank"
                    class="notif-modal-btn-action" style="display:none;">
                    <i class="bi bi-box-arrow-up-right me-1"></i> Open
                </a>
                <button type="button" class="notif-modal-btn-close" onclick="closeNotifModal()">
                    Close
                </button>
            </div>

        </div>
    </div>

    <style>
        /* ── Detail Modal ───────────────────────────────────────────────────── */
        .notif-modal-overlay {
            position: fixed;
            inset: 0;
            background: rgba(10, 18, 35, .55);
            backdrop-filter: blur(4px);
            -webkit-backdrop-filter: blur(4px);
            z-index: 9999;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            animation: nmOverlayIn .18s ease;
        }
        @keyframes nmOverlayIn { from { opacity:0; } to { opacity:1; } }

        .notif-modal-box {
            background: #fff;
            border-radius: 18px;
            width: 100%;
            max-width: 480px;
            box-shadow: 0 32px 80px rgba(10,18,35,.28);
            overflow: hidden;
            animation: nmBoxIn .22s cubic-bezier(.34,1.56,.64,1);
        }
        html.dark .notif-modal-box { background: #0f172a; color: #eef5ff; }

        @keyframes nmBoxIn {
            from { opacity:0; transform: scale(.92) translateY(12px); }
            to   { opacity:1; transform: scale(1)  translateY(0); }
        }

        .notif-modal-head {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 18px 20px 14px;
            border-bottom: 1px solid rgba(148,163,184,.15);
        }
        .notif-modal-icon {
            width: 40px; height: 40px;
            border-radius: 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.1rem;
            flex-shrink: 0;
        }
        .notif-modal-meta {
            flex: 1;
            min-width: 0;
            display: flex;
            flex-direction: column;
            gap: 2px;
        }
        .notif-modal-category {
            font-size: .7rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .08em;
            color: #64748b;
        }
        html.dark .notif-modal-category { color: #9fb0c8; }
        .notif-modal-time {
            font-size: .75rem;
            color: #94a3b8;
        }
        .notif-modal-close {
            background: rgba(148,163,184,.12);
            border: none;
            border-radius: 8px;
            width: 30px; height: 30px;
            display: flex; align-items: center; justify-content: center;
            cursor: pointer;
            color: #64748b;
            font-size: .85rem;
            flex-shrink: 0;
            transition: background .15s;
        }
        .notif-modal-close:hover { background: rgba(239,68,68,.1); color: #ef4444; }

        .notif-modal-title-wrap {
            padding: 16px 20px 0;
        }
        .notif-modal-title {
            margin: 0;
            font-size: 1.05rem;
            font-weight: 700;
            line-height: 1.4;
            color: #0f172a;
        }
        html.dark .notif-modal-title { color: #eef5ff; }

        .notif-modal-body {
            padding: 12px 20px 16px;
            font-size: .9rem;
            line-height: 1.7;
            color: #475569;
            white-space: pre-wrap;
            word-break: break-word;
            max-height: 260px;
            overflow-y: auto;
        }
        html.dark .notif-modal-body { color: #9fb0c8; }

        .notif-modal-footer {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 10px;
            padding: 14px 20px;
            border-top: 1px solid rgba(148,163,184,.15);
            background: rgba(248,250,252,.6);
        }
        html.dark .notif-modal-footer { background: rgba(15,23,42,.4); }

        .notif-modal-btn-action {
            padding: 8px 18px;
            border-radius: 10px;
            background: #0d9488;
            color: #fff;
            font-weight: 600;
            font-size: .85rem;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            transition: opacity .15s;
        }
        .notif-modal-btn-action:hover { opacity: .88; color: #fff; }

        .notif-modal-btn-close {
            padding: 8px 18px;
            border-radius: 10px;
            background: rgba(148,163,184,.15);
            color: #475569;
            font-weight: 600;
            font-size: .85rem;
            border: none;
            cursor: pointer;
            transition: background .15s;
        }
        html.dark .notif-modal-btn-close { color: #9fb0c8; }
        .notif-modal-btn-close:hover { background: rgba(148,163,184,.28); }

        /* Tone accent on modal header */
        .notif-modal-box.tone-success .notif-modal-head { border-bottom-color: rgba(13,148,136,.2); }
        .notif-modal-box.tone-warning .notif-modal-head { border-bottom-color: rgba(245,158,11,.2); }
        .notif-modal-box.tone-danger  .notif-modal-head { border-bottom-color: rgba(239,68,68,.2); }
    </style>

    <script>
        // ── Notification detail modal ─────────────────────────────────────────

        const CATEGORY_LABELS = {
            general: 'General', attendance: 'Attendance', homework: 'Homework',
            assignment: 'Assignments', exam: 'Exams & Results', fee: 'Fees',
            notice: 'Notices', emergency: 'Emergency', ai_briefing: 'AI Morning Briefing',
        };

        // Tone → icon background/color
        const TONE_STYLES = {
            success:   { bg: 'rgba(13,148,136,.12)',  color: '#0d9488' },
            warning:   { bg: 'rgba(245,158,11,.12)',  color: '#b45309' },
            danger:    { bg: 'rgba(239,68,68,.12)',   color: '#ef4444' },
            emergency: { bg: 'rgba(239,68,68,.12)',   color: '#ef4444' },
            info:      { bg: 'rgba(99,102,241,.12)',  color: '#6366f1' },
        };

        document.addEventListener('DOMContentLoaded', () => {
            document.querySelectorAll('.notif-modal-trigger').forEach(btn => {
                btn.addEventListener('click', () => {
                    const data = JSON.parse(btn.dataset.notif);
                    openNotifModal(data);
                });
            });

            // ESC to close
            document.addEventListener('keydown', e => {
                if (e.key === 'Escape') closeNotifModal();
            });
        });

        function openNotifModal(data) {
            const modal   = document.getElementById('notifDetailModal');
            const box     = modal.querySelector('.notif-modal-box');
            const style   = TONE_STYLES[data.tone] || TONE_STYLES.info;
            const catLabel = CATEGORY_LABELS[data.category] || data.category;

            // Icon
            const iconWrap = document.getElementById('notifModalIcon');
            iconWrap.style.background = style.bg;
            iconWrap.style.color = style.color;
            document.getElementById('notifModalIconI').className = 'bi ' + data.icon;

            // Meta
            document.getElementById('notifModalCategory').textContent = catLabel;
            document.getElementById('notifModalTimeText').textContent =
                data.timeExact + (data.timeAgo ? '  (' + data.timeAgo + ')' : '');

            // Title + body
            document.getElementById('notifModalTitle').textContent = data.title;
            const bodyEl = document.getElementById('notifModalBody');
            if (data.body) {
                bodyEl.textContent = data.body;
                bodyEl.style.display = '';
            } else {
                bodyEl.style.display = 'none';
            }

            // Action button
            const actionBtn = document.getElementById('notifModalAction');
            if (data.url) {
                actionBtn.href = data.url;
                actionBtn.style.display = '';
            } else {
                actionBtn.style.display = 'none';
            }

            // Tone class on box
            box.className = 'notif-modal-box tone-' + data.tone;

            // Show overlay
            modal.style.display = 'flex';
            document.body.style.overflow = 'hidden';

            // Mark as read silently if unread
            if (!data.read) {
                fetch(data.readRoute, {
                    method: 'GET',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                }).then(() => {
                    // Update dot on the card that was clicked
                    document.querySelectorAll('.notif-modal-trigger').forEach(btn => {
                        try {
                            const d = JSON.parse(btn.dataset.notif);
                            if (d.id === data.id) {
                                const dot = btn.querySelector('.school-notification-dot');
                                if (dot) dot.remove();
                                btn.classList.remove('is-unread');
                                btn.classList.add('is-read');
                                // Update stored JSON so next open shows read=true
                                d.read = true;
                                btn.dataset.notif = JSON.stringify(d);
                            }
                        } catch(e) {}
                    });
                }).catch(() => {});
            }
        }

        function closeNotifModal(event) {
            if (event && event.target !== document.getElementById('notifDetailModal')) return;
            const modal = document.getElementById('notifDetailModal');
            modal.style.display = 'none';
            document.body.style.overflow = '';
        }

        function markNotificationCenterRead() {
            fetch('{{ route('admin.notifications.mark_read') }}', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'X-Requested-With': 'XMLHttpRequest',
                    'Content-Type': 'application/json'
                }
            }).then(function () {
                window.location.reload();
            });
        }

        function sendTestNotification() {
            const btn = document.getElementById('testNotifBtn');
            const origHtml = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status"></span> Sending…';

            fetch('{{ route('admin.notifications.send_test') }}', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'X-Requested-With': 'XMLHttpRequest',
                    'Content-Type': 'application/json'
                }
            })
            .then(r => r.json())
            .then(data => {
                btn.innerHTML = '<i class="bi bi-check-circle-fill me-1"></i> Sent!';
                btn.style.background = '#0d9488';
                btn.style.color = '#fff';
                // Reload after a short pause so the bell count updates
                setTimeout(() => window.location.reload(), 1200);
            })
            .catch(() => {
                btn.innerHTML = origHtml;
                btn.disabled = false;
                alert('Could not send test notification. Check the browser console.');
            });
        }
    </script>
@endsection
