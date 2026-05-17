@extends('tenant.sms.layouts.app')

@section('page-title', 'Admin Dashboard')

@php
    $stats = $stats ?? [];
    $feeStats = $feeStats ?? [];
    $hour = now()->hour;
    $greeting = $hour < 12 ? 'Good Morning' : ($hour < 17 ? 'Good Afternoon' : 'Good Evening');
    $statCards = [
        ['label' => 'Students', 'value' => $stats['students'] ?? 0, 'icon' => 'bi-people-fill', 'tone' => 'blue', 'url' => route('admin.students.index')],
        ['label' => 'Staff', 'value' => $stats['teachers'] ?? 0, 'icon' => 'bi-person-workspace', 'tone' => 'green', 'url' => route('admin.employees.index')],
        ['label' => 'Parents', 'value' => $stats['parents'] ?? 0, 'icon' => 'bi-house-heart-fill', 'tone' => 'rose', 'url' => route('admin.parents.index')],
        ['label' => 'Classes', 'value' => $stats['classes'] ?? 0, 'icon' => 'bi-building-fill', 'tone' => 'cyan', 'url' => route('admin.sms.classes.index')],
        ['label' => 'Fee Collected', 'value' => 'Rs. '.number_format((float) ($feeStats['collected'] ?? 0), 0), 'icon' => 'bi-cash-coin', 'tone' => 'amber', 'url' => route('admin.fee.list')],
        ['label' => 'Overdue Fees', 'value' => $feeStats['overdue'] ?? 0, 'icon' => 'bi-exclamation-triangle-fill', 'tone' => 'violet', 'url' => route('admin.fee.list', ['status' => 'overdue'])],
    ];
    $quickActions = [
        ['label' => 'Add Student', 'icon' => 'bi-person-plus-fill', 'url' => route('admin.students.create')],
        ['label' => 'Attendance', 'icon' => 'bi-person-check-fill', 'url' => route('admin.attendance.student')],
        ['label' => 'Add Homework', 'icon' => 'bi-journal-plus', 'url' => route('admin.homework.create')],
        ['label' => 'Post Notice', 'icon' => 'bi-megaphone-fill', 'url' => route('admin.communicate.notice_board.add')],
        ['label' => 'Fee Collection', 'icon' => 'bi-receipt', 'url' => route('admin.fee.list')],
        ['label' => 'Exam Setup', 'icon' => 'bi-mortarboard-fill', 'url' => route('admin.examination.exam.list')],
    ];
@endphp

@section('style')
<style>
    .admin-dash {
        --dash-bg:transparent; --dash-surface:var(--vs-glass-bg); --dash-soft:rgba(255,255,255,.34); --dash-border:var(--vs-glass-border);
        --dash-text:#0f172a; --dash-muted:#52647b; --dash-track:rgba(255,255,255,.52);
        min-height:calc(100vh - var(--navbar-height, 60px)); padding:24px; color:var(--dash-text); background:var(--dash-bg);
    }
    html.dark .admin-dash {
        --dash-bg:transparent; --dash-surface:rgba(15,23,42,.76); --dash-soft:rgba(255,255,255,.06);
        --dash-border:rgba(255,255,255,.12); --dash-text:#f8fafc; --dash-muted:rgba(255,255,255,.67); --dash-track:rgba(255,255,255,.1);
    }
    .dash-head,.hero,.metric-grid,.main-grid,.lower-grid,.plan-grid { display:grid; gap:16px; }
    .dash-head { grid-template-columns:1fr auto; align-items:center; margin-bottom:18px; }
    .dash-head h1 { margin:0; font-size:1.6rem; font-weight:800; }
    .dash-muted { color:var(--dash-muted); }
    .hero { grid-template-columns:minmax(0,1fr) auto; align-items:center; padding:24px; border-radius:8px; color:#fff;
        background:linear-gradient(135deg,#155eef,#0f766e); box-shadow:0 14px 32px rgba(15,23,42,.18); margin-bottom:18px; }
    .hero h2 { margin:0 0 5px; font-size:1.4rem; font-weight:800; }
    .hero-actions,.quick-actions,.feature-list { display:flex; flex-wrap:wrap; gap:10px; }
    .hero a,.quick-actions a { text-decoration:none; }
    .hero-btn { min-height:38px; padding:0 14px; display:inline-flex; align-items:center; gap:8px; border-radius:7px; color:#fff; border:1px solid rgba(255,255,255,.35); background:rgba(255,255,255,.12); font-weight:700; }
    .hero-btn.light { background:#fff; color:#155eef; }
    .metric-grid { grid-template-columns:repeat(6,minmax(0,1fr)); margin-bottom:18px; }
    .card {
        background:var(--dash-surface);
        border:1px solid var(--dash-border);
        border-radius:8px;
        box-shadow:var(--vs-glass-shadow);
        backdrop-filter:blur(22px) saturate(180%);
        -webkit-backdrop-filter:blur(22px) saturate(180%);
        color:var(--dash-text);
    }
    .metric { padding:16px; display:grid; gap:12px; text-decoration:none; }
    .metric-top { display:flex; align-items:center; justify-content:space-between; gap:10px; }
    .metric-icon { width:42px; height:42px; border-radius:8px; display:grid; place-items:center; }
    .tone-blue .metric-icon{color:#2563eb;background:#dbeafe}.tone-green .metric-icon{color:#16a34a;background:#dcfce7}.tone-rose .metric-icon{color:#e11d48;background:#ffe4e6}.tone-cyan .metric-icon{color:#0891b2;background:#cffafe}.tone-amber .metric-icon{color:#d97706;background:#fef3c7}.tone-violet .metric-icon{color:#7c3aed;background:#ede9fe}
    .metric strong { display:block; font-size:1.45rem; color:var(--dash-text); }
    .metric span { color:var(--dash-muted); font-weight:700; }
    .main-grid { grid-template-columns:minmax(0,1.25fr) minmax(360px,.8fr); margin-bottom:18px; }
    .chart-grid { display:grid; grid-template-columns:minmax(0,1fr) minmax(280px,.7fr); }
    .card-head { display:flex; justify-content:space-between; align-items:center; gap:12px; padding:16px 18px; border-bottom:1px solid var(--dash-border); }
    .card-head h3 { margin:0; font-size:1rem; font-weight:800; }
    .card-body { padding:18px; }
    .quick-actions a { min-height:42px; padding:0 12px; color:#0891b2; background:rgba(255,255,255,.24); border:1px solid var(--dash-border); border-radius:7px; display:inline-flex; align-items:center; gap:8px; font-weight:700; }
    .plan-grid { grid-template-columns:repeat(3,minmax(0,1fr)); margin-top:16px; }
    .usage small { display:flex; justify-content:space-between; gap:8px; color:var(--dash-muted); font-weight:700; }
    .usage-track { height:8px; margin-top:8px; border-radius:999px; overflow:hidden; background:var(--dash-track); }
    .usage-fill { height:100%; background:#0f766e; }
    .feature-pill { padding:7px 10px; border-radius:999px; background:var(--dash-soft); border:1px solid var(--dash-border); font-size:.78rem; font-weight:700; }
    .lower-grid { grid-template-columns:minmax(0,1fr) minmax(0,1fr) minmax(280px,.72fr); }
    .list-row { display:grid; grid-template-columns:minmax(0,1fr) auto; gap:12px; padding:13px 18px; border-bottom:1px solid var(--dash-border); }
    .list-row:last-child { border-bottom:0; }
    .list-row strong { display:block; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
    .class-row { display:grid; grid-template-columns:minmax(0,1fr) auto; gap:12px; margin-bottom:14px; }
    .class-track { grid-column:1/-1; height:8px; background:var(--dash-track); border-radius:999px; overflow:hidden; }
    .class-fill { height:100%; background:#2563eb; }
    @media(max-width:1280px){.metric-grid{grid-template-columns:repeat(3,1fr)}.main-grid,.lower-grid{grid-template-columns:1fr}.chart-grid{grid-template-columns:1fr}}
    @media(max-width:768px){.admin-dash{padding:16px}.dash-head,.hero{grid-template-columns:1fr}.metric-grid,.plan-grid{grid-template-columns:1fr}}
</style>
@endsection

@section('content')
<section class="admin-dash">
    <div class="dash-head">
        <div>
            <h1>Admin Dashboard</h1>
            <div class="dash-muted">{{ now()->format('l, d F Y') }}@if($currentSession) · Academic session {{ $currentSession->name }}@endif</div>
        </div>
    </div>

    <div class="hero">
        <div>
            <h2>{{ $greeting }}, {{ auth()->user()->name ?? 'Admin' }}</h2>
            <div style="opacity:.82">Live school operations, finance, attendance, and plan coverage in one place.</div>
        </div>
        <div class="hero-actions">
            <a class="hero-btn light" href="{{ route('admin.attendance.student') }}"><i class="bi bi-person-check-fill"></i>Mark Attendance</a>
            <a class="hero-btn" href="{{ route('admin.communicate.notice_board.add') }}"><i class="bi bi-megaphone-fill"></i>Post Notice</a>
        </div>
    </div>

    <div class="metric-grid">
        @foreach($statCards as $card)
            <a href="{{ $card['url'] }}" class="card metric tone-{{ $card['tone'] }}">
                <div class="metric-top"><span>{{ $card['label'] }}</span><span class="metric-icon"><i class="bi {{ $card['icon'] }}"></i></span></div>
                <strong>{{ is_numeric($card['value']) ? number_format($card['value']) : $card['value'] }}</strong>
            </a>
        @endforeach
    </div>

    <div class="main-grid">
        <article class="card">
            <div class="card-head"><h3>School Trends</h3><span class="dash-muted">Real system data</span></div>
            <div class="card-body chart-grid">
                <div id="collectionsChart"></div>
                <div id="attendanceChart"></div>
            </div>
        </article>

        <article class="card">
            <div class="card-head">
                <h3>{{ $plan?->name ?? 'No Active Plan' }}</h3>
                @if($subscriptionBadge)
                    <span class="badge" style="background:{{ $subscriptionBadge['bg'] }};color:{{ $subscriptionBadge['color'] }}">{{ $subscriptionBadge['label'] }}</span>
                @endif
            </div>
            <div class="card-body">
                <div class="dash-muted">
                    @if($plan)
                        {{ $plan->periodLabel() }} · {{ count($plan->features ?? []) }} enabled modules
                        @if(tenant('subscription_expiry')) · expires {{ \Carbon\Carbon::parse(tenant('subscription_expiry'))->format('d M Y') }} @endif
                    @else
                        This school has no active plan assigned.
                    @endif
                </div>
                <div class="plan-grid">
                    @foreach($planUsage as $row)
                        @php $pct = $row['limit'] > 0 ? min(100, round(($row['used'] / $row['limit']) * 100)) : 0; @endphp
                        <div class="usage">
                            <small><span>{{ $row['label'] }}</span><span>{{ $row['used'] }}/{{ $row['limit'] ?: '∞' }}</span></small>
                            <div class="usage-track"><div class="usage-fill" style="width:{{ $row['limit'] ? $pct : 100 }}%"></div></div>
                        </div>
                    @endforeach
                </div>
                <div class="feature-list mt-4">
                    @forelse($planFeatures->take(12) as $feature)
                        <span class="feature-pill">{{ $feature['label'] }}</span>
                    @empty
                        <span class="dash-muted">No features enabled.</span>
                    @endforelse
                </div>
            </div>
        </article>
    </div>

    <div class="main-grid">
        <article class="card">
            <div class="card-head"><h3>Quick Actions</h3></div>
            <div class="card-body quick-actions">
                @foreach($quickActions as $action)
                    <a href="{{ $action['url'] }}"><i class="bi {{ $action['icon'] }}"></i>{{ $action['label'] }}</a>
                @endforeach
            </div>
        </article>
        <article class="card">
            <div class="card-head"><h3>Enrollment by Class</h3></div>
            <div class="card-body">
                @php $maxClass = max((int) ($classEnrollment->max('students_count') ?? 0), 1); @endphp
                @forelse($classEnrollment as $class)
                    <div class="class-row">
                        <strong>{{ $class->name }}</strong><span>{{ $class->students_count }}</span>
                        <div class="class-track"><div class="class-fill" style="width:{{ round(($class->students_count / $maxClass) * 100) }}%"></div></div>
                    </div>
                @empty
                    <span class="dash-muted">No class enrollment yet.</span>
                @endforelse
            </div>
        </article>
    </div>

    <div class="lower-grid">
        <article class="card">
            <div class="card-head"><h3>Recent Students</h3></div>
            @forelse($recentStudents as $student)
                <div class="list-row"><div><strong>{{ $student->name }} {{ $student->last_name }}</strong><span class="dash-muted">{{ $student->admission_number ?: 'No admission number' }}</span></div><span class="dash-muted">{{ $student->created_at?->format('d M') }}</span></div>
            @empty <div class="card-body dash-muted">No students added yet.</div> @endforelse
        </article>
        <article class="card">
            <div class="card-head"><h3>Recent Homework</h3></div>
            @forelse($recentHomework as $homework)
                <div class="list-row"><div><strong>{{ $homework->title }}</strong><span class="dash-muted">{{ $homework->classRoom->name ?? 'Class' }} · {{ $homework->subject->name ?? 'Subject' }}</span></div><span class="dash-muted">{{ $homework->submission_date?->format('d M') }}</span></div>
            @empty <div class="card-body dash-muted">No homework assigned yet.</div> @endforelse
        </article>
        <article class="card">
            <div class="card-head"><h3>Upcoming Events</h3></div>
            @forelse($dashboardEvents as $event)
                <div class="list-row"><div><strong>{{ $event['title'] ?? 'Event' }}</strong><span class="dash-muted">{{ $event['source_label'] ?? 'Calendar' }}</span></div><span class="dash-muted">{{ \Carbon\Carbon::parse($event['start'])->format('d M') }}</span></div>
            @empty <div class="card-body dash-muted">No upcoming events.</div> @endforelse
        </article>
    </div>
</section>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const chartTheme = () => {
        const dark = document.documentElement.classList.contains('dark');
        return {
            text: dark ? '#e5e7eb' : '#475467',
            grid: dark ? 'rgba(255,255,255,.1)' : '#e5e7eb',
        };
    };
    const theme = chartTheme();
    const collectionsChart = new ApexCharts(document.querySelector('#collectionsChart'), {
        chart:{type:'bar',height:260,toolbar:{show:false}},
        series:[{name:'Collected',data:@json($monthlyCollections->pluck('value'))}],
        xaxis:{categories:@json($monthlyCollections->pluck('label')),labels:{style:{colors:theme.text}}},
        yaxis:{labels:{style:{colors:theme.text}}},
        grid:{borderColor:theme.grid},
        colors:['#0f766e'],
        dataLabels:{enabled:false},
        tooltip:{y:{formatter:value => `Rs. ${Number(value).toLocaleString()}`}}
    });
    const attendanceChart = new ApexCharts(document.querySelector('#attendanceChart'), {
        chart:{type:'donut',height:260},
        series:@json($attendanceMix->pluck('value')),
        labels:@json($attendanceMix->pluck('label')),
        colors:['#16a34a','#e11d48','#d97706','#0891b2'],
        legend:{position:'bottom',labels:{colors:theme.text}},
        dataLabels:{enabled:false}
    });
    collectionsChart.render();
    attendanceChart.render();

    new MutationObserver(() => {
        const next = chartTheme();
        collectionsChart.updateOptions({
            xaxis:{labels:{style:{colors:next.text}}},
            yaxis:{labels:{style:{colors:next.text}}},
            grid:{borderColor:next.grid},
        }, false, false);
        attendanceChart.updateOptions({
            legend:{labels:{colors:next.text}},
        }, false, false);
    }).observe(document.documentElement, { attributes:true, attributeFilter:['class'] });
});
</script>
@endpush
