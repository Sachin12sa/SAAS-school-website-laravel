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
            color: #fff;
        }

        html.dark .notif-title {
            color: var(--notif-ink);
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

        .notif-pref-table {
            width: 100%;
        }

        .notif-pref-row {
            display: grid;
            grid-template-columns: 1fr repeat(4, 54px);
            align-items: center;
            gap: 8px;
            padding: 10px 14px;
            border-bottom: 1px solid rgba(148, 163, 184, .18);
        }

        .notif-pref-row:last-child {
            border-bottom: 0;
        }

        .notif-pref-head {
            color: var(--notif-muted);
            font-size: .72rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .04em;
        }

        .notif-switch {
            display: flex;
            justify-content: center;
        }

        .notif-switch input {
            width: 18px;
            height: 18px;
            accent-color: #0d9488;
        }

        .notif-pref-label {
            font-size: .88rem;
            font-weight: 600;
        }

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
        }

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
                    <button type="button" class="notif-action" onclick="markNotificationCenterRead()">
                        <i class="bi bi-check2-all"></i>
                        Mark all read
                    </button>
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
                                <x-notifications.card :notification="$notification" mode="full" />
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
                        <div class="notif-pref-table">
                            <div class="notif-pref-row notif-pref-head">
                                <span>Type</span>
                                <span class="text-center">App</span>
                                <span class="text-center">Mail</span>
                                <span class="text-center">SMS</span>
                                <span class="text-center">Daily</span>
                            </div>
                            @foreach ($categories as $category => $label)
                                @php $pref = $preferences[$category]; @endphp
                                <div class="notif-pref-row">
                                    <span class="notif-pref-label">{{ $label }}</span>
                                    <label class="notif-switch" title="In-app"><input type="checkbox" name="preferences[{{ $category }}][database_enabled]" value="1" @checked($pref->database_enabled)></label>
                                    <label class="notif-switch" title="Email"><input type="checkbox" name="preferences[{{ $category }}][mail_enabled]" value="1" @checked($pref->mail_enabled)></label>
                                    <label class="notif-switch" title="SMS"><input type="checkbox" name="preferences[{{ $category }}][sms_enabled]" value="1" @checked($pref->sms_enabled)></label>
                                    <label class="notif-switch" title="Daily digest"><input type="checkbox" name="preferences[{{ $category }}][digest_enabled]" value="1" @checked($pref->digest_enabled)></label>
                                </div>
                            @endforeach
                        </div>
                        <div class="notif-pref-actions">
                            <button class="notif-save" type="submit"><i class="bi bi-check2-circle me-1"></i>Save Preferences</button>
                        </div>
                    </form>
                </div>
            </div>
        </section>
    </main>

    <script>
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
    </script>
@endsection
