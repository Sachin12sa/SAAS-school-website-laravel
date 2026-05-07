@extends('tenant.sms.layouts.app')

@section('page-title', 'Admin Dashboard')

@php
    $stats = $stats ?? [];
    $feeStats = $feeStats ?? [];
    $totalUsers = max((int) ($stats['total_users'] ?? 0), 1);
    $hour = now()->hour;
    $greeting = $hour < 12 ? 'Good Morning' : ($hour < 17 ? 'Good Afternoon' : 'Good Evening');

    $statCards = [
        ['label' => 'Admins', 'value' => $stats['admins'] ?? 0, 'icon' => 'bi-person-badge-fill', 'color' => '#1d75f0', 'soft' => '#e8f0ff', 'url' => route('admin.admins.index')],
        ['label' => 'Teachers', 'value' => $stats['teachers'] ?? 0, 'icon' => 'bi-person-workspace', 'color' => '#168a4d', 'soft' => '#e8f6ee', 'url' => route('admin.employees.index')],
        ['label' => 'Students', 'value' => $stats['students'] ?? 0, 'icon' => 'bi-people-fill', 'color' => '#f5b300', 'soft' => '#fff7df', 'url' => route('admin.students.index')],
        ['label' => 'Parents', 'value' => $stats['parents'] ?? 0, 'icon' => 'bi-house-heart-fill', 'color' => '#dc3545', 'soft' => '#fde8ec', 'url' => route('admin.parents.index')],
        ['label' => 'Classes', 'value' => $stats['classes'] ?? 0, 'icon' => 'bi-building-fill', 'color' => '#18bdd6', 'soft' => '#e3f9fd', 'url' => route('admin.sms.classes.index')],
        ['label' => 'Homework', 'value' => $stats['homework'] ?? 0, 'icon' => 'bi-journal-text', 'color' => '#6c757d', 'soft' => '#f1f3f5', 'url' => route('admin.homework.index')],
    ];

    $overview = [
        ['label' => 'Admins', 'value' => $stats['admins'] ?? 0, 'color' => '#1d75f0', 'icon' => 'bi-person-badge-fill'],
        ['label' => 'Teachers', 'value' => $stats['teachers'] ?? 0, 'color' => '#168a4d', 'icon' => 'bi-person-workspace'],
        ['label' => 'Students', 'value' => $stats['students'] ?? 0, 'color' => '#f5b300', 'icon' => 'bi-people-fill'],
        ['label' => 'Parents', 'value' => $stats['parents'] ?? 0, 'color' => '#dc3545', 'icon' => 'bi-house-heart-fill'],
    ];

    $quickActions = [
        ['label' => 'Add Admin', 'icon' => 'bi-person-plus-fill', 'url' => route('admin.admins.create'), 'color' => '#1d75f0'],
        ['label' => 'Add Teacher', 'icon' => 'bi-person-workspace', 'url' => route('admin.employees.create'), 'color' => '#168a4d'],
        ['label' => 'Add Student', 'icon' => 'bi-people-fill', 'url' => route('admin.students.create'), 'color' => '#f5b300'],
        ['label' => 'Add Parent', 'icon' => 'bi-house-add-fill', 'url' => route('admin.parents.create'), 'color' => '#dc3545'],
        ['label' => 'Add Class', 'icon' => 'bi-building-add', 'url' => route('admin.sms.classes.create'), 'color' => '#18bdd6'],
        ['label' => 'Add Subject', 'icon' => 'bi-journal-plus', 'url' => route('admin.sms.subjects.create'), 'color' => '#6c757d'],
        ['label' => 'Add Homework', 'icon' => 'bi-pencil-square', 'url' => route('admin.homework.create'), 'color' => '#6c757d'],
        ['label' => 'Add Exam', 'icon' => 'bi-mortarboard-fill', 'url' => route('admin.examination.exam.add'), 'color' => '#7c3aed'],
        ['label' => 'Attendance', 'icon' => 'bi-person-check-fill', 'url' => route('admin.attendance.student'), 'color' => '#168a4d'],
        ['label' => 'Att. Report', 'icon' => 'bi-bar-chart-fill', 'url' => route('admin.attendance.student.report'), 'color' => '#18bdd6'],
        ['label' => 'Post Notice', 'icon' => 'bi-megaphone-fill', 'url' => route('admin.communicate.notice_board.add'), 'color' => '#f5b300'],
        ['label' => 'Send Email', 'icon' => 'bi-envelope-fill', 'url' => route('admin.communicate.send_email'), 'color' => '#1d75f0'],
    ];
@endphp

@section('style')
    <style>
        .school-dash {
            min-height: calc(100vh - var(--navbar-height, 60px));
            background: #f8fafc;
            padding: 24px;
            color: #212529;
        }

        .dash-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            margin-bottom: 20px;
        }

        .dash-title {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .dash-title i {
            color: #1d75f0;
            font-size: 1.35rem;
        }

        .dash-title h1 {
            margin: 0;
            font-size: 1.55rem;
            font-weight: 800;
            letter-spacing: 0;
        }

        .dash-date {
            color: #667085;
            font-weight: 700;
        }

        .admin-hero {
            position: relative;
            overflow: hidden;
            border-radius: 8px;
            background: linear-gradient(135deg, #1d75f0, #0848ad);
            color: #fff;
            padding: 28px;
            margin-bottom: 22px;
            box-shadow: 0 12px 28px rgba(29, 117, 240, .22);
        }

        .admin-hero::after {
            content: "";
            position: absolute;
            right: -70px;
            top: -80px;
            width: 260px;
            height: 260px;
            border-radius: 50%;
            background: rgba(255,255,255,.1);
        }

        .hero-content {
            position: relative;
            z-index: 1;
            max-width: 720px;
        }

        .admin-hero h2 {
            margin: 0;
            font-size: 1.45rem;
            font-weight: 800;
        }

        .admin-hero p {
            margin: 8px 0 18px;
            color: rgba(255,255,255,.82);
            font-weight: 600;
        }

        .hero-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }

        .hero-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            min-height: 38px;
            padding: 0 14px;
            border-radius: 5px;
            border: 1px solid rgba(255,255,255,.38);
            color: #fff;
            background: rgba(255,255,255,.12);
            text-decoration: none;
            font-weight: 800;
        }

        .hero-btn.light {
            background: #fff;
            color: #1d75f0;
        }

        .admin-hero-mark {
            position: absolute;
            right: 54px;
            top: 36px;
            z-index: 1;
            color: rgba(255,255,255,.26);
            font-size: 4.8rem;
        }

        .stat-grid {
            display: grid;
            grid-template-columns: repeat(6, minmax(0, 1fr));
            gap: 14px;
            margin-bottom: 18px;
        }

        .dash-card {
            border: 1px solid #e5e7eb;
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 8px 24px rgba(15, 23, 42, .06);
        }

        .stat-card {
            padding: 18px;
        }

        .stat-main {
            display: flex;
            align-items: center;
            gap: 14px;
            margin-bottom: 14px;
        }

        .stat-icon {
            width: 54px;
            height: 54px;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.35rem;
            flex: 0 0 auto;
        }

        .stat-value {
            font-size: 1.65rem;
            line-height: 1;
            font-weight: 800;
        }

        .stat-label {
            margin-top: 6px;
            color: #667085;
            font-weight: 700;
        }

        .stat-link {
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

        .main-grid {
            display: grid;
            grid-template-columns: minmax(0, .85fr) minmax(0, 1.2fr);
            gap: 18px;
            margin-bottom: 18px;
        }

        .card-head {
            min-height: 58px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 16px 18px;
            border-bottom: 1px solid #e5e7eb;
        }

        .card-title {
            display: inline-flex;
            align-items: center;
            gap: 9px;
            margin: 0;
            font-size: 1rem;
            font-weight: 800;
        }

        .card-body-pad {
            padding: 18px;
        }

        .overview-list {
            display: grid;
            gap: 16px;
        }

        .overview-meta {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            font-weight: 800;
            color: #344054;
        }

        .overview-label {
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .bar-track {
            margin-top: 8px;
            height: 8px;
            border-radius: 999px;
            background: #e5e7eb;
            overflow: hidden;
        }

        .bar-fill {
            height: 100%;
            border-radius: inherit;
        }

        .quick-grid {
            display: grid;
            grid-template-columns: repeat(6, minmax(0, 1fr));
            gap: 10px;
        }

        .quick-action {
            display: grid;
            place-items: center;
            gap: 9px;
            min-height: 94px;
            padding: 12px;
            border: 1px solid color-mix(in srgb, var(--qa-color) 26%, #d0d5dd);
            border-radius: 8px;
            background: #fff;
            color: #1f2937;
            text-decoration: none;
            text-align: center;
            font-weight: 800;
            transition: transform .15s ease, box-shadow .15s ease;
        }

        .quick-action:hover {
            color: #1f2937;
            transform: translateY(-2px);
            box-shadow: 0 12px 24px rgba(15, 23, 42, .09);
        }

        .quick-action i {
            width: 34px;
            height: 34px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 8px;
            color: var(--qa-color);
            background: color-mix(in srgb, var(--qa-color) 12%, #fff);
            font-size: 1.25rem;
        }

        .lower-grid {
            display: grid;
            grid-template-columns: minmax(0, 1fr) minmax(0, .8fr) minmax(280px, .55fr);
            gap: 18px;
        }

        .list-row {
            display: grid;
            grid-template-columns: 42px minmax(0, 1fr) auto;
            gap: 12px;
            align-items: center;
            padding: 12px;
            border-bottom: 1px solid #eef2f7;
        }

        .list-row:last-child {
            border-bottom: 0;
        }

        .list-icon {
            width: 42px;
            height: 42px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: var(--row-color);
            background: color-mix(in srgb, var(--row-color) 12%, #fff);
        }

        .list-title {
            font-weight: 800;
            color: #1f2937;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .list-meta {
            color: #667085;
            font-size: .82rem;
            font-weight: 600;
        }

        .mini-module {
            display: grid;
            gap: 12px;
        }

        .module-link {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 16px;
            color: #1f2937;
            text-decoration: none;
        }

        .module-link i {
            width: 44px;
            height: 44px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 8px;
            color: var(--module-color);
            background: color-mix(in srgb, var(--module-color) 12%, #fff);
            font-size: 1.35rem;
        }

        .empty-state {
            padding: 40px 16px;
            text-align: center;
            color: #98a2b3;
            font-weight: 800;
        }

        @media (max-width: 1400px) {
            .stat-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
            .quick-grid { grid-template-columns: repeat(4, minmax(0, 1fr)); }
            .lower-grid { grid-template-columns: 1fr 1fr; }
        }

        @media (max-width: 992px) {
            .main-grid,
            .lower-grid { grid-template-columns: 1fr; }
            .admin-hero-mark { display: none; }
        }

        @media (max-width: 768px) {
            .school-dash { padding: 16px; }
            .dash-top { align-items: flex-start; flex-direction: column; }
            .stat-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .quick-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }

        @media (max-width: 480px) {
            .stat-grid,
            .quick-grid { grid-template-columns: 1fr; }
        }
    </style>
@endsection

@section('content')
    <section class="school-dash">
        <div class="dash-top">
            <div class="dash-title">
                <i class="bi bi-speedometer2"></i>
                <h1>Admin Dashboard</h1>
            </div>
            <div class="dash-date">
                <i class="bi bi-calendar3 me-1"></i>{{ now()->format('l d F Y') }}
            </div>
        </div>

        <div class="admin-hero">
            <div class="hero-content">
                <h2>{{ $greeting }}, Admin!</h2>
                <p>Here is a live snapshot of your school today.</p>
                <div class="hero-actions">
                    <a href="{{ route('admin.attendance.student') }}" class="hero-btn">
                        <i class="bi bi-person-check-fill"></i>Mark Attendance
                    </a>
                    <a href="{{ route('admin.communicate.notice_board.add') }}" class="hero-btn light">
                        <i class="bi bi-megaphone-fill"></i>Post Notice
                    </a>
                </div>
            </div>
            <div class="admin-hero-mark"><i class="bi bi-mortarboard-fill"></i></div>
        </div>

        <div class="stat-grid">
            @foreach ($statCards as $card)
                <article class="dash-card stat-card">
                    <div class="stat-main">
                        <span class="stat-icon" style="background: {{ $card['soft'] }}; color: {{ $card['color'] }};">
                            <i class="bi {{ $card['icon'] }}"></i>
                        </span>
                        <div>
                            <div class="stat-value">{{ number_format((int) $card['value']) }}</div>
                            <div class="stat-label">{{ $card['label'] }}</div>
                        </div>
                    </div>
                    <a href="{{ $card['url'] }}" class="stat-link" style="background: {{ $card['color'] }};">
                        <i class="bi bi-arrow-right-circle"></i>View
                    </a>
                </article>
            @endforeach
        </div>

        <div class="main-grid">
            <div class="dash-card">
                <div class="card-head">
                    <h2 class="card-title"><i class="bi bi-bar-chart-fill text-primary"></i>Enrollment Overview</h2>
                    <span class="badge bg-primary-subtle text-primary">Live Data</span>
                </div>
                <div class="card-body-pad">
                    <div class="overview-list">
                        @foreach ($overview as $row)
                            @php
                                $pct = round(((int) $row['value'] / $totalUsers) * 100, 1);
                            @endphp
                            <div>
                                <div class="overview-meta">
                                    <span class="overview-label"><i class="bi {{ $row['icon'] }}" style="color: {{ $row['color'] }}"></i>{{ $row['label'] }}</span>
                                    <span>{{ number_format((int) $row['value']) }} · {{ $pct }}%</span>
                                </div>
                                <div class="bar-track">
                                    <div class="bar-fill" style="width: {{ $pct }}%; background: {{ $row['color'] }};"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <div class="d-flex justify-content-between align-items-center border-top pt-3 mt-4">
                        <span class="text-secondary fw-semibold">Total registered users</span>
                        <span class="fs-4 fw-bold text-primary">{{ number_format((int) ($stats['total_users'] ?? 0)) }}</span>
                    </div>
                </div>
            </div>

            <div class="dash-card">
                <div class="card-head">
                    <h2 class="card-title"><i class="bi bi-lightning-charge-fill text-warning"></i>Quick Actions</h2>
                </div>
                <div class="card-body-pad">
                    <div class="quick-grid">
                        @foreach ($quickActions as $action)
                            <a href="{{ $action['url'] }}" class="quick-action" style="--qa-color: {{ $action['color'] }};">
                                <i class="bi {{ $action['icon'] }}"></i>
                                <span>{{ $action['label'] }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        <div class="lower-grid">
            <div class="dash-card">
                <div class="card-head">
                    <h2 class="card-title"><i class="bi bi-journal-text text-secondary"></i>Recent Homework</h2>
                    <a href="{{ route('admin.homework.index') }}" class="btn btn-sm btn-outline-secondary fw-bold">View All <i class="bi bi-arrow-right"></i></a>
                </div>
                @forelse (($recentHomework ?? collect())->take(5) as $homework)
                    <div class="list-row" style="--row-color: #6c757d;">
                        <span class="list-icon"><i class="bi bi-journal-text"></i></span>
                        <span class="min-width-0">
                            <span class="list-title d-block">{{ $homework->title }}</span>
                            <span class="list-meta">{{ $homework->classRoom->name ?? 'Class' }} · {{ $homework->subject->name ?? 'Subject' }}</span>
                        </span>
                        <span class="list-meta">{{ optional($homework->submission_date)->format('d M') }}</span>
                    </div>
                @empty
                    <div class="empty-state">
                        <i class="bi bi-journal-text d-block mb-2 fs-2"></i>No homework assigned yet
                    </div>
                @endforelse
            </div>

            <div class="dash-card">
                <div class="card-head">
                    <h2 class="card-title"><i class="bi bi-megaphone-fill text-warning"></i>Recent Notices</h2>
                    <a href="{{ route('admin.communicate.notice_board') }}" class="btn btn-sm btn-outline-warning fw-bold">View All <i class="bi bi-arrow-right"></i></a>
                </div>
                @forelse (($recentNotices ?? collect())->take(5) as $notice)
                    <div class="list-row" style="--row-color: #f5b300;">
                        <span class="list-icon"><i class="bi bi-megaphone-fill"></i></span>
                        <span class="min-width-0">
                            <span class="list-title d-block">{{ \Illuminate\Support\Str::limit($notice->title, 34) }}</span>
                            <span class="list-meta">{{ $notice->publish_date ? \Carbon\Carbon::parse($notice->publish_date)->format('d M Y') : '' }}</span>
                        </span>
                        <span class="list-meta">{{ $notice->getMessage?->count() ?? 0 }} roles</span>
                    </div>
                @empty
                    <div class="empty-state">No notices posted yet</div>
                @endforelse
            </div>

            <div class="mini-module">
                <a class="dash-card module-link" href="{{ route('admin.examination.exam.list') }}" style="--module-color: #7c3aed;">
                    <i class="bi bi-mortarboard-fill"></i>
                    <span>
                        <span class="fw-bold d-block">Examination</span>
                        <span class="list-meta">Manage exams & marks</span>
                    </span>
                </a>
                <a class="dash-card module-link" href="{{ route('admin.attendance.student.report') }}" style="--module-color: #168a4d;">
                    <i class="bi bi-person-check-fill"></i>
                    <span>
                        <span class="fw-bold d-block">Attendance</span>
                        <span class="list-meta">Mark & view reports</span>
                    </span>
                </a>
                <a class="dash-card module-link" href="{{ route('admin.fee.list') }}" style="--module-color: #0ea5e9;">
                    <i class="bi bi-cash-coin"></i>
                    <span>
                        <span class="fw-bold d-block">Finance</span>
                        <span class="list-meta">Rs. {{ number_format((float) ($feeStats['collected'] ?? 0), 0) }} collected</span>
                    </span>
                </a>
                <a class="dash-card module-link" href="{{ route('admin.inventory.dashboard') }}" style="--module-color: #f59e0b;">
                    <i class="bi bi-box-seam"></i>
                    <span>
                        <span class="fw-bold d-block">Inventory</span>
                        <span class="list-meta">Stock and issue control</span>
                    </span>
                </a>
            </div>
        </div>
    </section>
@endsection
