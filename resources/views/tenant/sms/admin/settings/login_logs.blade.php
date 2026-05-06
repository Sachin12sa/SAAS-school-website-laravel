@extends('tenant.sms.layouts.app')

@section('content')
    <x-account.shell title="User Login Log"
        subtitle="Track who accessed the school portal, from where, and on which device."
        icon="bi-clock-history" accent="#0d9488" :back-url="route('admin.settings')" back-label="School Settings">

        <style>
            .login-log-toolbar {
                display: flex;
                align-items: end;
                justify-content: space-between;
                gap: 12px;
                flex-wrap: wrap;
            }

            .login-log-tabs {
                display: flex;
                gap: 8px;
                flex-wrap: wrap;
                margin-bottom: 16px;
            }

            .login-log-tab {
                display: inline-flex;
                align-items: center;
                gap: 8px;
                padding: 9px 13px;
                border-radius: 11px;
                border: 1px solid rgba(13, 148, 136, .18);
                color: #475569;
                background: rgba(255, 255, 255, .72);
                text-decoration: none;
                font-size: .83rem;
                font-weight: 700;
                transition: background .15s, color .15s, border-color .15s;
            }

            .login-log-tab.active,
            .login-log-tab:hover {
                color: #fff;
                border-color: rgba(13, 148, 136, .60);
                background: linear-gradient(135deg, #0d9488, #06b6d4);
            }

            .login-log-count {
                min-width: 24px;
                height: 22px;
                padding: 0 7px;
                border-radius: 999px;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                background: rgba(15, 23, 42, .08);
                font-size: .72rem;
            }

            .login-log-tab.active .login-log-count,
            .login-log-tab:hover .login-log-count {
                background: rgba(255, 255, 255, .22);
            }

            .login-log-filter {
                display: grid;
                grid-template-columns: minmax(220px, 1fr) minmax(150px, .45fr) repeat(2, minmax(150px, .45fr)) auto;
                gap: 10px;
                width: 100%;
            }

            .login-log-channel-row {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 12px;
                flex-wrap: wrap;
                margin-bottom: 16px;
            }

            .login-log-channel {
                display: inline-flex;
                align-items: center;
                gap: 7px;
                padding: 8px 11px;
                border-radius: 999px;
                border: 1px solid rgba(15, 23, 42, .10);
                background: rgba(255, 255, 255, .62);
                color: #475569;
                text-decoration: none;
                font-size: .76rem;
                font-weight: 800;
            }

            .login-log-channel.active,
            .login-log-channel:hover {
                background: #0f172a;
                color: #fff;
            }

            .login-log-table {
                margin: 0;
                color: #0f172a;
            }

            .login-log-table th {
                color: #64748b;
                font-size: .72rem;
                letter-spacing: .06em;
                text-transform: uppercase;
                white-space: nowrap;
                border-bottom-color: rgba(15, 23, 42, .10);
            }

            .login-log-table td {
                vertical-align: middle;
                border-color: rgba(15, 23, 42, .07);
            }

            .login-log-user {
                font-weight: 800;
                color: #0f172a;
            }

            .login-log-muted {
                color: #64748b;
                font-size: .78rem;
            }

            .login-log-role {
                display: inline-flex;
                align-items: center;
                padding: 4px 9px;
                border-radius: 999px;
                background: rgba(13, 148, 136, .10);
                color: #0f766e;
                font-size: .74rem;
                font-weight: 800;
            }

            .login-log-access {
                display: inline-flex;
                align-items: center;
                gap: 7px;
                padding: 6px 10px;
                border-radius: 999px;
                background: rgba(14, 165, 233, .10);
                color: #0369a1;
                font-size: .74rem;
                font-weight: 900;
                white-space: nowrap;
            }

            .login-log-device {
                color: #475569;
                font-size: .76rem;
                font-weight: 700;
                margin-top: 4px;
            }

            html.dark .login-log-tab {
                color: rgba(255, 255, 255, .78);
                background: rgba(255, 255, 255, .06);
                border-color: rgba(255, 255, 255, .10);
            }

            html.dark .login-log-count {
                background: rgba(255, 255, 255, .10);
            }

            html.dark .login-log-table,
            html.dark .login-log-user {
                color: rgba(255, 255, 255, .92);
            }

            html.dark .login-log-table th,
            html.dark .login-log-muted {
                color: rgba(255, 255, 255, .58);
            }

            html.dark .login-log-table td,
            html.dark .login-log-table th {
                border-color: rgba(255, 255, 255, .08);
            }

            html.dark .login-log-role {
                background: rgba(20, 184, 166, .14);
                color: #5eead4;
            }

            html.dark .login-log-channel {
                color: rgba(255, 255, 255, .76);
                background: rgba(255, 255, 255, .06);
                border-color: rgba(255, 255, 255, .10);
            }

            html.dark .login-log-channel.active,
            html.dark .login-log-channel:hover {
                background: rgba(255, 255, 255, .16);
            }

            html.dark .login-log-access {
                background: rgba(14, 165, 233, .16);
                color: #7dd3fc;
            }

            html.dark .login-log-device {
                color: rgba(255, 255, 255, .62);
            }

            @media (max-width: 991px) {
                .login-log-filter {
                    grid-template-columns: 1fr;
                }
            }
        </style>

        <x-account.panel title="Login Activity" icon="bi-shield-check" accent="#0d9488" class="mb-4">
            <div class="login-log-tabs">
                @foreach ($roles as $key => $label)
                    <a href="{{ route('admin.user-login-logs.index', array_merge(request()->except('page'), ['role' => $key])) }}"
                        class="login-log-tab {{ $activeRole === $key ? 'active' : '' }}">
                        {{ $label }}
                        <span class="login-log-count">{{ $counts[$key] ?? 0 }}</span>
                    </a>
                @endforeach
            </div>

            <div class="login-log-channel-row">
                <div class="d-flex gap-2 flex-wrap">
                    @foreach ($channels as $key => $label)
                        <a href="{{ route('admin.user-login-logs.index', array_merge(request()->except('page'), ['channel' => $key])) }}"
                            class="login-log-channel {{ $activeChannel === $key ? 'active' : '' }}">
                            <i class="bi {{ $key === 'mobile_app' ? 'bi-phone-fill' : ($key === 'mobile_web' ? 'bi-phone' : ($key === 'website' ? 'bi-globe2' : 'bi-grid')) }}"></i>
                            {{ $label }}
                            <span class="login-log-count">{{ $channelCounts[$key] ?? 0 }}</span>
                        </a>
                    @endforeach
                </div>
                <div class="login-log-muted">Mobile app logins are captured from the API login endpoint.</div>
            </div>

            <div class="login-log-toolbar mb-3">
                <form method="GET" action="{{ route('admin.user-login-logs.index') }}" class="login-log-filter">
                    <input type="hidden" name="role" value="{{ $activeRole }}">
                    <input type="search" name="search" class="form-control"
                        value="{{ request('search') }}" placeholder="Search user, email, IP, browser, platform...">
                    <select name="channel" class="form-select">
                        @foreach ($channels as $key => $label)
                            <option value="{{ $key }}" @selected($activeChannel === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <input type="date" name="date_from" class="form-control" value="{{ request('date_from') }}">
                    <input type="date" name="date_to" class="form-control" value="{{ request('date_to') }}">
                    <button type="submit" class="btn btn-dark fw-bold px-4">
                        <i class="bi bi-funnel-fill me-1"></i>Filter
                    </button>
                </form>

                <form method="POST" action="{{ route('admin.user-login-logs.clear') }}"
                    onsubmit="return confirm('Clear login logs for this tab?');">
                    @csrf
                    @method('DELETE')
                    <input type="hidden" name="role" value="{{ $activeRole }}">
                    <button type="submit" class="btn btn-outline-danger fw-bold">
                        <i class="bi bi-trash3 me-1"></i>Clear Log
                    </button>
                </form>
            </div>

            <div class="table-responsive">
                <table class="table login-log-table align-middle">
                    <thead>
                        <tr>
                            <th style="width:70px;">#</th>
                            <th>User</th>
                            <th>Role</th>
                            <th>IP Address</th>
                            <th>Browser</th>
                            <th>Access</th>
                            <th>Login Date Time</th>
                            <th>Platform</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($logs as $log)
                            <tr>
                                <td>{{ ($logs->firstItem() ?? 1) + $loop->index }}</td>
                                <td>
                                    <div class="login-log-user">{{ $log->user_name ?: 'Unknown User' }}</div>
                                    <div class="login-log-muted">{{ $log->email ?: ($log->username ?: 'No email / username') }}</div>
                                </td>
                                <td><span class="login-log-role">{{ $log->role_label ?: \App\Models\UserLoginLog::roleLabel((int) $log->user_type) }}</span></td>
                                <td>{{ $log->ip_address ?: '-' }}</td>
                                <td>{{ $log->browser ?: 'Unknown' }}</td>
                                <td>
                                    <span class="login-log-access">
                                        <i class="bi {{ $log->access_icon }}"></i>{{ $log->access_channel }}
                                    </span>
                                    <div class="login-log-device">{{ $log->device_type }}</div>
                                </td>
                                <td>{{ $log->login_at?->format('Y-m-d h:i:s A') }}</td>
                                <td>{{ $log->platform ?: 'Unknown' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center py-5">
                                    <i class="bi bi-clock-history d-block mb-2" style="font-size:2rem;color:#94a3b8;"></i>
                                    <div class="fw-bold">No login activity found</div>
                                    <div class="login-log-muted">New records appear here after users sign in.</div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-3">
                <div class="login-log-muted">
                    Showing {{ $logs->firstItem() ?? 0 }} to {{ $logs->lastItem() ?? 0 }} of {{ $logs->total() }} logins
                </div>
                {{ $logs->links() }}
            </div>
        </x-account.panel>
    </x-account.shell>
@endsection
