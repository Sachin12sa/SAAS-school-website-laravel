@extends('tenant.sms.layouts.app')

@section('page-title', 'Employee Dashboard')

@php
    $user = $dashboardUser ?? Auth::user();
    $meta = $roleMeta ?? ['label' => 'Employee', 'icon' => 'bi-person-badge-fill', 'accent' => '#2563eb', 'soft' => '#dbeafe'];
    $hour = now()->hour;
    $greeting = $hour < 12 ? 'Good Morning' : ($hour < 17 ? 'Good Afternoon' : 'Good Evening');
    $stats = collect($employeeStats ?? []);
    $actions = collect($employeeActions ?? [])->unique('label')->values();
    $overview = collect($employeeOverview ?? []);
    $primaryList = collect($employeePrimaryList ?? []);
    $secondaryList = collect($employeeSecondaryList ?? []);
@endphp

@section('style')
    <style>
        .staff-dash {
            --staff-bg: #f7f9fc;
            --staff-surface: #fff;
            --staff-border: #e5e7eb;
            --staff-soft: #eef2f7;
            --staff-text: #111827;
            --staff-muted: #667085;
            --staff-track: #e5e7eb;
            background: var(--staff-bg);
            color: var(--staff-text);
            min-height: calc(100vh - var(--navbar-height, 60px));
            padding: 24px;
        }

        html.dark .staff-dash {
            --staff-bg: transparent;
            --staff-surface: rgba(15, 23, 42, .72);
            --staff-border: rgba(255, 255, 255, .12);
            --staff-soft: rgba(255, 255, 255, .08);
            --staff-text: #f8fafc;
            --staff-muted: rgba(255, 255, 255, .64);
            --staff-track: rgba(255, 255, 255, .12);
        }

        .staff-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            margin-bottom: 22px;
        }

        .staff-title {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .staff-title-icon,
        .staff-hero-mark,
        .staff-stat-icon,
        .staff-list-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex: 0 0 auto;
        }

        .staff-title-icon {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            color: {{ $meta['accent'] }};
            background: {{ $meta['soft'] }};
            font-size: 1.1rem;
        }

        .staff-title h1 {
            margin: 0;
            font-size: 1.55rem;
            font-weight: 800;
            letter-spacing: 0;
        }

        .staff-date {
            color: var(--staff-muted);
            font-size: .9rem;
            font-weight: 700;
        }

        .staff-hero {
            position: relative;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 18px;
            padding: 28px;
            border-radius: 8px;
            background: linear-gradient(135deg, {{ $meta['accent'] }}, #1455d9);
            color: #fff;
            box-shadow: 0 12px 28px rgba(37, 99, 235, .22);
            margin-bottom: 22px;
        }

        .staff-hero h2 {
            margin: 0;
            font-size: 1.45rem;
            font-weight: 800;
            letter-spacing: 0;
        }

        .staff-hero p {
            margin: 8px 0 18px;
            color: rgba(255, 255, 255, .82);
            font-weight: 600;
        }

        .staff-hero-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }

        .staff-hero-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            min-height: 38px;
            padding: 0 14px;
            border-radius: 5px;
            color: #fff;
            border: 1px solid rgba(255,255,255,.38);
            text-decoration: none;
            font-weight: 800;
            background: rgba(255,255,255,.12);
        }

        .staff-hero-btn.light {
            color: {{ $meta['accent'] }};
            background: var(--staff-surface);
        }

        .staff-hero-mark {
            width: 160px;
            height: 160px;
            border-radius: 50%;
            background: rgba(255,255,255,.12);
            color: rgba(255,255,255,.36);
            font-size: 4.4rem;
        }

        .staff-stat-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 14px;
            margin-bottom: 18px;
        }

        .staff-card {
            border: 1px solid var(--staff-border);
            background: var(--staff-surface);
            border-radius: 8px;
            box-shadow: 0 8px 24px rgba(15, 23, 42, .06);
        }

        .staff-stat {
            padding: 18px;
        }

        .staff-stat-main {
            display: flex;
            align-items: center;
            gap: 14px;
            margin-bottom: 14px;
        }

        .staff-stat-icon {
            width: 54px;
            height: 54px;
            border-radius: 8px;
            font-size: 1.4rem;
        }

        .staff-stat-value {
            font-size: 1.65rem;
            line-height: 1;
            font-weight: 800;
        }

        .staff-stat-label {
            margin-top: 6px;
            color: var(--staff-muted);
            font-weight: 700;
        }

        .staff-stat-link {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            height: 34px;
            border-radius: 5px;
            color: #fff;
            text-decoration: none;
            font-weight: 800;
        }

        .staff-main-grid {
            display: grid;
            grid-template-columns: minmax(0, .9fr) minmax(0, 1.25fr);
            gap: 18px;
            margin-bottom: 18px;
        }

        .staff-card-head {
            min-height: 58px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 16px 18px;
            border-bottom: 1px solid var(--staff-border);
        }

        .staff-card-title {
            display: inline-flex;
            align-items: center;
            gap: 9px;
            margin: 0;
            font-size: 1rem;
            font-weight: 800;
        }

        .staff-card-body {
            padding: 18px;
        }

        .staff-bar-list {
            display: grid;
            gap: 16px;
        }

        .staff-bar-row {
            display: grid;
            gap: 7px;
        }

        .staff-bar-meta {
            display: flex;
            justify-content: space-between;
            color: var(--staff-text);
            font-weight: 800;
        }

        .staff-bar-track {
            height: 8px;
            border-radius: 999px;
            background: var(--staff-track);
            overflow: hidden;
        }

        .staff-bar-fill {
            height: 100%;
            border-radius: inherit;
        }

        .staff-action-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 10px;
        }

        .staff-action {
            display: grid;
            place-items: center;
            gap: 9px;
            min-height: 94px;
            padding: 12px;
            border: 1px solid color-mix(in srgb, var(--action-color) 25%, var(--staff-border));
            background: var(--staff-surface);
            border-radius: 8px;
            color: var(--staff-text);
            text-align: center;
            text-decoration: none;
            font-weight: 800;
            transition: transform .15s ease, box-shadow .15s ease;
        }

        .staff-action:hover {
            color: var(--staff-text);
            transform: translateY(-2px);
            box-shadow: 0 12px 24px rgba(15, 23, 42, .09);
        }

        .staff-action i {
            width: 34px;
            height: 34px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: var(--action-color);
            background: color-mix(in srgb, var(--action-color) 12%, var(--staff-surface));
            border-radius: 8px;
            font-size: 1.25rem;
        }

        .staff-lower-grid {
            display: grid;
            grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
            gap: 18px;
        }

        .staff-list {
            display: grid;
            gap: 10px;
        }

        .staff-list-row {
            display: grid;
            grid-template-columns: 42px minmax(0, 1fr) auto;
            gap: 12px;
            align-items: center;
            padding: 12px;
            border: 1px solid var(--staff-soft);
            border-radius: 8px;
            background: var(--staff-surface);
        }

        .staff-list-icon {
            width: 42px;
            height: 42px;
            border-radius: 8px;
            color: var(--row-color);
            background: color-mix(in srgb, var(--row-color) 12%, var(--staff-surface));
        }

        .staff-list-title {
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-weight: 800;
            color: var(--staff-text);
        }

        .staff-list-meta {
            color: var(--staff-muted);
            font-size: .82rem;
            font-weight: 600;
        }

        .staff-empty {
            padding: 34px 16px;
            text-align: center;
            color: #98a2b3;
            font-weight: 800;
        }

        @media (max-width: 1200px) {
            .staff-stat-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .staff-main-grid,
            .staff-lower-grid { grid-template-columns: 1fr; }
        }

        @media (max-width: 768px) {
            .staff-dash { padding: 16px; }
            .staff-top { align-items: flex-start; flex-direction: column; }
            .staff-hero { align-items: flex-start; flex-direction: column; }
            .staff-hero-mark { display: none; }
            .staff-action-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }

        @media (max-width: 480px) {
            .staff-stat-grid,
            .staff-action-grid { grid-template-columns: 1fr; }
        }
    </style>
@endsection

@section('content')
    <section class="staff-dash">
        <div class="staff-top">
            <div class="staff-title">
                <span class="staff-title-icon"><i class="bi {{ $meta['icon'] }}"></i></span>
                <h1>{{ $meta['label'] }} Dashboard</h1>
            </div>
            <div class="staff-date">
                <i class="bi bi-calendar3 me-1"></i>{{ now()->format('l d F Y') }}
            </div>
        </div>

        <div class="staff-hero">
            <div>
                <h2>{{ $greeting }}, {{ $user->name }}!</h2>
                <p>Here is your {{ strtolower($meta['label']) }} workspace for today.</p>
                <div class="staff-hero-actions">
                    @foreach ($actions->take(2) as $action)
                        <a href="{{ $action['url'] }}" class="staff-hero-btn {{ $loop->first ? '' : 'light' }}">
                            <i class="bi {{ $action['icon'] }}"></i>{{ $action['label'] }}
                        </a>
                    @endforeach
                </div>
            </div>
            <div class="staff-hero-mark">
                <i class="bi {{ $meta['icon'] }}"></i>
            </div>
        </div>

        <div class="staff-stat-grid">
            @foreach ($stats as $stat)
                <article class="staff-card staff-stat">
                    <div class="staff-stat-main">
                        <span class="staff-stat-icon" style="background: color-mix(in srgb, {{ $stat['color'] }} 12%, var(--staff-surface)); color: {{ $stat['color'] }};">
                            <i class="bi {{ $stat['icon'] }}"></i>
                        </span>
                        <div>
                            <div class="staff-stat-value">{{ $stat['value'] }}</div>
                            <div class="staff-stat-label">{{ $stat['label'] }}</div>
                        </div>
                    </div>
                    @if (!empty($stat['url']))
                        <a href="{{ $stat['url'] }}" class="staff-stat-link" style="background: {{ $stat['color'] }};">
                            <i class="bi bi-arrow-right-circle"></i>View
                        </a>
                    @endif
                </article>
            @endforeach
        </div>

        <div class="staff-main-grid">
            <div class="staff-card">
                <div class="staff-card-head">
                    <h2 class="staff-card-title"><i class="bi bi-bar-chart-fill" style="color: {{ $meta['accent'] }}"></i>Overview</h2>
                    <span class="badge" style="background: {{ $meta['soft'] }}; color: {{ $meta['accent'] }}">Live Data</span>
                </div>
                <div class="staff-card-body">
                    @if ($overview->isNotEmpty())
                        <div class="staff-bar-list">
                            @foreach ($overview as $item)
                                @php
                                    $max = max((float) ($item['max'] ?? 1), 1);
                                    $width = min(100, round(((float) ($item['value'] ?? 0) / $max) * 100));
                                @endphp
                                <div class="staff-bar-row">
                                    <div class="staff-bar-meta">
                                        <span>{{ $item['label'] }}</span>
                                        <span>{{ $item['value'] }}</span>
                                    </div>
                                    <div class="staff-bar-track">
                                        <div class="staff-bar-fill" style="width: {{ $width }}%; background: {{ $item['color'] }};"></div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="staff-empty">No overview data yet.</div>
                    @endif
                </div>
            </div>

            <div class="staff-card">
                <div class="staff-card-head">
                    <h2 class="staff-card-title"><i class="bi bi-lightning-charge-fill text-warning"></i>Quick Actions</h2>
                </div>
                <div class="staff-card-body">
                    <div class="staff-action-grid">
                        @foreach ($actions->take(12) as $action)
                            <a href="{{ $action['url'] }}" class="staff-action" style="--action-color: {{ $action['color'] }};">
                                <i class="bi {{ $action['icon'] }}"></i>
                                <span>{{ $action['label'] }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        <div class="staff-lower-grid">
            <div class="staff-card">
                <div class="staff-card-head">
                    <h2 class="staff-card-title"><i class="bi bi-clock-history" style="color: {{ $meta['accent'] }}"></i>Recent Work</h2>
                </div>
                <div class="staff-card-body">
                    <div class="staff-list">
                        @forelse ($primaryList as $row)
                            <div class="staff-list-row" style="--row-color: {{ $row['color'] }};">
                                <span class="staff-list-icon"><i class="bi {{ $row['icon'] }}"></i></span>
                                <span class="min-width-0">
                                    <span class="staff-list-title d-block">{{ $row['title'] }}</span>
                                    <span class="staff-list-meta">{{ $row['meta'] }}</span>
                                </span>
                                <span class="staff-list-meta">{{ $row['date'] }}</span>
                            </div>
                        @empty
                            <div class="staff-empty">No recent work yet.</div>
                        @endforelse
                    </div>
                </div>
            </div>

            <div class="staff-card">
                <div class="staff-card-head">
                    <h2 class="staff-card-title"><i class="bi bi-bell-fill text-warning"></i>Important Updates</h2>
                </div>
                <div class="staff-card-body">
                    <div class="staff-list">
                        @forelse ($secondaryList as $row)
                            <div class="staff-list-row" style="--row-color: {{ $row['color'] }};">
                                <span class="staff-list-icon"><i class="bi {{ $row['icon'] }}"></i></span>
                                <span class="min-width-0">
                                    <span class="staff-list-title d-block">{{ $row['title'] }}</span>
                                    <span class="staff-list-meta">{{ $row['meta'] }}</span>
                                </span>
                                <span class="staff-list-meta">{{ $row['date'] }}</span>
                            </div>
                        @empty
                            <div class="staff-empty">No important updates right now.</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
