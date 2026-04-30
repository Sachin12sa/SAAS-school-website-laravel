@extends('tenant.sms.layouts.app')

@section('page-title', 'Dashboard')

@section('style')
    <style>
        .admin-dashboard {
            --dash-ink: #132033;
            --dash-muted: #64748b;
            --dash-panel: rgba(255, 255, 255, .76);
            --dash-panel-strong: rgba(255, 255, 255, .92);
            --dash-border: rgba(255, 255, 255, .68);
            --dash-soft: rgba(226, 244, 245, .72);
            min-height: calc(100vh - var(--navbar-height, 60px));
            padding: 28px;
            color: var(--dash-ink);
        }

        html.dark .admin-dashboard {
            --dash-ink: #eef5ff;
            --dash-muted: #9fb0c8;
            --dash-panel: rgba(15, 23, 42, .78);
            --dash-panel-strong: rgba(15, 23, 42, .92);
            --dash-border: rgba(148, 163, 184, .18);
            --dash-soft: rgba(15, 23, 42, .62);
        }

        .dash-hero {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 18px;
            margin-bottom: 22px;
        }

        .dash-title-wrap {
            display: flex;
            align-items: center;
            gap: 16px;
            min-width: 0;
        }

        .dash-icon {
            width: 58px;
            height: 58px;
            border-radius: 16px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: rgba(255, 255, 255, .56);
            border: 1px solid var(--dash-border);
            box-shadow: 0 14px 34px rgba(15, 23, 42, .12);
            color: #0f766e;
            font-size: 1.45rem;
            flex: 0 0 auto;
        }

        html.dark .dash-icon {
            background: rgba(15, 23, 42, .62);
            color: #5eead4;
        }

        .dash-title {
            margin: 0;
            font-size: clamp(1.7rem, 2.3vw, 2.45rem);
            line-height: 1.05;
            font-weight: 800;
            letter-spacing: 0;
            color: #fff;
            text-shadow: 0 2px 18px rgba(15, 23, 42, .18);
        }

        html.dark .dash-title {
            color: var(--dash-ink);
            text-shadow: none;
        }

        .dash-subtitle {
            margin: 6px 0 0;
            color: rgba(255, 255, 255, .9);
            font-weight: 600;
        }

        html.dark .dash-subtitle {
            color: var(--dash-muted);
        }

        .dash-session-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 14px;
            border-radius: 999px;
            background: var(--dash-panel);
            border: 1px solid var(--dash-border);
            color: var(--dash-ink);
            font-weight: 700;
            box-shadow: 0 12px 30px rgba(15, 23, 42, .12);
            white-space: nowrap;
        }

        .dash-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 16px;
            margin-bottom: 22px;
        }

        .dash-stat,
        .dash-card {
            background: var(--dash-panel);
            border: 1px solid var(--dash-border);
            box-shadow: 0 18px 46px rgba(15, 23, 42, .14);
            backdrop-filter: blur(18px);
            -webkit-backdrop-filter: blur(18px);
        }

        .dash-stat {
            min-height: 118px;
            border-radius: 20px;
            padding: 18px;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .dash-stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 14px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: rgba(13, 148, 136, .12);
            color: #0d9488;
            font-size: 1.2rem;
            flex: 0 0 auto;
        }

        .dash-stat-label {
            color: var(--dash-muted);
            font-size: .86rem;
            font-weight: 700;
        }

        .dash-stat-value {
            margin-top: 3px;
            font-size: 1.75rem;
            line-height: 1;
            font-weight: 800;
            color: var(--dash-ink);
        }

        .dash-layout {
            display: grid;
            grid-template-columns: minmax(0, 1.6fr) minmax(360px, .8fr);
            gap: 18px;
        }

        .dash-card {
            border-radius: 20px;
            overflow: hidden;
        }

        .dash-card-head {
            min-height: 58px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 16px 18px;
            background: rgba(226, 244, 245, .7);
            border-bottom: 1px solid rgba(15, 23, 42, .08);
        }

        html.dark .dash-card-head {
            background: rgba(30, 41, 59, .7);
            border-bottom-color: rgba(148, 163, 184, .14);
        }

        .dash-card-title {
            display: inline-flex;
            align-items: center;
            gap: 9px;
            margin: 0;
            font-size: 1rem;
            font-weight: 800;
            color: var(--dash-ink);
        }

        .dash-card-body {
            padding: 18px;
        }

        .quick-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(130px, 1fr));
            gap: 12px;
        }

        .quick-action {
            display: flex;
            align-items: center;
            gap: 11px;
            min-height: 58px;
            padding: 12px;
            border-radius: 14px;
            text-decoration: none;
            color: var(--dash-ink);
            background: var(--dash-panel-strong);
            border: 1px solid rgba(13, 148, 136, .16);
            transition: transform .15s ease, box-shadow .15s ease, border-color .15s ease;
        }

        .quick-action:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 26px rgba(15, 23, 42, .12);
            border-color: rgba(13, 148, 136, .38);
            color: var(--dash-ink);
        }

        .quick-action i {
            width: 34px;
            height: 34px;
            border-radius: 10px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: rgba(13, 148, 136, .12);
            color: #0d9488;
            flex: 0 0 auto;
        }

        .quick-action span {
            font-weight: 800;
            line-height: 1.18;
            overflow-wrap: normal;
            word-break: normal;
        }

        .people-list {
            display: grid;
            gap: 10px;
        }

        .person-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 12px;
            border-radius: 14px;
            background: var(--dash-panel-strong);
            border: 1px solid rgba(148, 163, 184, .18);
        }

        .person-main {
            display: flex;
            align-items: center;
            gap: 11px;
            min-width: 0;
        }

        .person-avatar {
            width: 38px;
            height: 38px;
            border-radius: 12px;
            object-fit: cover;
            background: rgba(148, 163, 184, .16);
            flex: 0 0 auto;
        }

        .person-name {
            font-weight: 800;
            color: var(--dash-ink);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .person-meta {
            color: var(--dash-muted);
            font-size: .78rem;
            font-weight: 600;
        }

        .empty-state {
            padding: 26px;
            text-align: center;
            color: var(--dash-muted);
            font-weight: 700;
            background: var(--dash-panel-strong);
            border-radius: 14px;
        }

        .dashboard-calendar {
            margin-top: 18px;
        }

        .dashboard-calendar-list {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 12px;
        }

        .dashboard-calendar-event {
            display: grid;
            grid-template-columns: 42px minmax(0, 1fr);
            gap: 11px;
            padding: 13px;
            border-radius: 14px;
            background: var(--dash-panel-strong);
            border: 1px solid rgba(148, 163, 184, .18);
            text-decoration: none;
            color: var(--dash-ink);
            transition: transform .15s ease, border-color .15s ease;
        }

        .dashboard-calendar-event:hover {
            transform: translateY(-2px);
            border-color: rgba(13, 148, 136, .38);
            color: var(--dash-ink);
        }

        .dashboard-calendar-icon {
            width: 42px;
            height: 42px;
            border-radius: 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            flex: 0 0 auto;
        }

        .dashboard-calendar-title {
            font-weight: 800;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .dashboard-calendar-meta {
            margin-top: 3px;
            color: var(--dash-muted);
            font-size: .78rem;
            font-weight: 700;
        }

        @media (max-width: 1200px) {
            .dash-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .dash-layout {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            .admin-dashboard {
                padding: 18px;
            }

            .dash-hero {
                align-items: flex-start;
                flex-direction: column;
            }

            .dash-grid,
            .quick-grid,
            .dashboard-calendar-list {
                grid-template-columns: 1fr;
            }
        }
    </style>
@endsection

@section('content')
    @php
        $stats = $stats ?? [];
        $currentSessionName = $currentSession->name ?? 'No active session';
        $statCards = [
            ['label' => 'Students', 'value' => $stats['students'] ?? 0, 'icon' => 'bi-mortarboard-fill'],
            ['label' => 'Employees', 'value' => $stats['teachers'] ?? 0, 'icon' => 'bi-people-fill'],
            ['label' => 'Parents', 'value' => $stats['parents'] ?? 0, 'icon' => 'bi-house-heart-fill'],
            ['label' => 'Classes', 'value' => $stats['classes'] ?? 0, 'icon' => 'bi-building-fill'],
            ['label' => 'Sections', 'value' => $stats['sections'] ?? 0, 'icon' => 'bi-grid-3x3-gap-fill'],
            ['label' => 'Admins', 'value' => $stats['admins'] ?? 0, 'icon' => 'bi-person-badge-fill'],
            ['label' => 'Accountants', 'value' => $stats['accountants'] ?? 0, 'icon' => 'bi-cash-coin'],
            ['label' => 'Librarians', 'value' => $stats['librarians'] ?? 0, 'icon' => 'bi-book-fill'],
        ];

        $quickActions = [
            ['label' => 'Add Admin', 'icon' => 'bi-person-plus-fill', 'url' => route('admin.admins.create')],
            ['label' => 'Add Employee', 'icon' => 'bi-person-workspace', 'url' => route('admin.employees.create')],
            ['label' => 'Add Student', 'icon' => 'bi-mortarboard-fill', 'url' => route('admin.students.create')],
            ['label' => 'Add Parent', 'icon' => 'bi-house-add-fill', 'url' => route('admin.parents.create')],
            ['label' => 'Add Class', 'icon' => 'bi-building-add', 'url' => route('admin.sms.classes.create')],
            ['label' => 'Add Subject', 'icon' => 'bi-journal-plus', 'url' => route('admin.sms.subjects.create')],
            ['label' => 'Create Homework', 'icon' => 'bi-pencil-square', 'url' => route('admin.homework.create')],
            ['label' => 'Create Assignment', 'icon' => 'bi-clipboard2-check', 'url' => route('admin.assignments.create')],
            ['label' => 'Attendance', 'icon' => 'bi-calendar-check', 'url' => route('admin.attendance.student')],
            ['label' => 'Calendar', 'icon' => 'bi-calendar3-week-fill', 'url' => route('admin.calendar.index')],
            ['label' => 'Fee Collection', 'icon' => 'bi-receipt-cutoff', 'url' => url('admin/fee/list')],
            ['label' => 'Office Accounts', 'icon' => 'bi-bank', 'url' => route('admin.office-accounting.accounts')],
            ['label' => 'Inventory', 'icon' => 'bi-box-seam', 'url' => route('admin.inventory.dashboard')],
        ];
    @endphp

    <section class="admin-dashboard">
        <div class="dash-hero">
            <div class="dash-title-wrap">
                <div class="dash-icon">
                    <i class="bi bi-speedometer2"></i>
                </div>
                <div>
                    <h1 class="dash-title">Admin Dashboard</h1>
                    <p class="dash-subtitle">Manage students, academics, finance, operations, and communication from one clean place.</p>
                </div>
            </div>
            <div class="dash-session-pill">
                <i class="bi bi-mortarboard-fill text-success"></i>
                Session: {{ $currentSessionName }}
            </div>
        </div>

        <div class="dash-grid">
            @foreach ($statCards as $card)
                <article class="dash-stat">
                    <span class="dash-stat-icon"><i class="bi {{ $card['icon'] }}"></i></span>
                    <div>
                        <div class="dash-stat-label">{{ $card['label'] }}</div>
                        <div class="dash-stat-value">{{ number_format((int) $card['value']) }}</div>
                    </div>
                </article>
            @endforeach
        </div>

        <div class="dash-layout">
            <div class="dash-card">
                <div class="dash-card-head">
                    <h2 class="dash-card-title">
                        <i class="bi bi-lightning-charge-fill text-warning"></i>
                        Quick Actions
                    </h2>
                </div>
                <div class="dash-card-body">
                    <div class="quick-grid">
                        @foreach ($quickActions as $action)
                            <a class="quick-action" href="{{ $action['url'] }}">
                                <i class="bi {{ $action['icon'] }}"></i>
                                <span>{{ $action['label'] }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="dash-card">
                <div class="dash-card-head">
                    <h2 class="dash-card-title">
                        <i class="bi bi-person-lines-fill text-success"></i>
                        Recent People
                    </h2>
                </div>
                <div class="dash-card-body">
                    <div class="people-list">
                        @forelse (($recentStudents ?? collect())->take(3) as $student)
                            <div class="person-row">
                                <div class="person-main">
                                    <img class="person-avatar" src="{{ $student->profileUrl() }}" alt="{{ $student->name }}">
                                    <div class="min-width-0">
                                        <div class="person-name">{{ $student->name }} {{ $student->last_name }}</div>
                                        <div class="person-meta">Student</div>
                                    </div>
                                </div>
                                <i class="bi bi-mortarboard text-success"></i>
                            </div>
                        @empty
                            <div class="empty-state">No recent students yet.</div>
                        @endforelse

                        @foreach (($recentTeachers ?? collect())->take(2) as $teacher)
                            <div class="person-row">
                                <div class="person-main">
                                    <img class="person-avatar" src="{{ $teacher->profileUrl() }}" alt="{{ $teacher->name }}">
                                    <div class="min-width-0">
                                        <div class="person-name">{{ $teacher->name }} {{ $teacher->last_name }}</div>
                                        <div class="person-meta">Employee</div>
                                    </div>
                                </div>
                                <i class="bi bi-person-workspace text-success"></i>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        <div class="dash-card dashboard-calendar">
            <div class="dash-card-head">
                <h2 class="dash-card-title">
                    <i class="bi bi-calendar3-week-fill text-success"></i>
                    Calendar
                </h2>
                <a href="{{ route('admin.calendar.index') }}" class="btn btn-sm btn-success fw-bold">
                    Open Calendar
                </a>
            </div>
            <div class="dash-card-body">
                <div class="dashboard-calendar-list">
                    @forelse (($dashboardEvents ?? collect())->take(6) as $event)
                        <a href="{{ route('admin.calendar.index') }}" class="dashboard-calendar-event">
                            <span class="dashboard-calendar-icon" style="background: {{ $event['extendedProps']['color'] ?? '#0d9488' }}">
                                <i class="bi {{ $event['extendedProps']['category_icon'] ?? 'bi-calendar-event' }}"></i>
                            </span>
                            <span class="min-width-0">
                                <span class="dashboard-calendar-title">{{ $event['title'] ?? 'Calendar event' }}</span>
                                <span class="dashboard-calendar-meta d-block">
                                    {{ !empty($event['start']) ? \Carbon\Carbon::parse($event['start'])->format('d M Y, h:i A') : '' }}
                                    @if (!empty($event['extendedProps']['start_bs_date']))
                                        · {{ $event['extendedProps']['start_bs_date'] }} B.S.
                                    @endif
                                    @if (!empty($event['extendedProps']['recurrence_rule']))
                                        · {{ ucfirst($event['extendedProps']['recurrence_rule']) }}
                                    @endif
                                </span>
                            </span>
                        </a>
                    @empty
                        <div class="empty-state" style="grid-column:1/-1;">
                            <i class="bi bi-calendar-plus d-block mb-2" style="font-size:1.6rem;"></i>
                            No upcoming calendar events yet.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </section>
@endsection
