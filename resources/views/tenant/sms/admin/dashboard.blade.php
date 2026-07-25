@extends('tenant.sms.layouts.app')

@section('page-title', 'Dashboard')

@php
    use Illuminate\Support\Str;
    $hour = now()->hour;
    $greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
    $adminName = auth()->user()->name ?? 'Admin';
    $money = $money ?? [];
    $rs = fn ($v) => 'Rs. ' . number_format((float) $v, 0);

    // Quick actions — the things done every day
    $quickActions = [
        ['label' => 'Mark Attendance', 'url' => route('admin.attendance.student')],
        ['label' => 'Add Student',     'url' => route('admin.students.create')],
        ['label' => 'Collect Fee',     'url' => route('admin.fee.list')],
        ['label' => 'Post Notice',     'url' => route('admin.communicate.notice_board.add')],
    ];
@endphp

@section('style')
<style>
    .db { --card:#fff; --line:#e7ebf0; --ink:#0f172a; --muted:#64748b; --soft:#f8fafc; --accent:#1d4ed8;
          padding:22px; color:var(--ink); max-width:1320px; margin:0 auto; }
    html.dark .db { --card:rgba(255,255,255,.04); --line:rgba(255,255,255,.1); --ink:#f1f5f9; --muted:rgba(255,255,255,.6); --soft:rgba(255,255,255,.03); --accent:#60a5fa; }

    .db a { text-decoration:none; color:inherit; }
    .db-card { background:var(--card); border:1px solid var(--line); border-radius:14px; }
    .db-h { font-size:.72rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--muted); margin:0 0 .1rem; }

    /* Greeting */
    .db-hi { display:flex; justify-content:space-between; align-items:flex-end; flex-wrap:wrap; gap:12px; margin-bottom:18px; }
    .db-hi h1 { font-size:1.5rem; font-weight:700; margin:0; }
    .db-hi .sub { color:var(--muted); font-size:.9rem; margin-top:2px; }

    /* Subscription banner */
    .db-sub { display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px; padding:14px 18px; margin-bottom:18px; }
    .db-sub .plan { font-size:1.05rem; font-weight:700; }
    .db-sub .meta { color:var(--muted); font-size:.85rem; }
    .db-sub .pill { font-size:.72rem; font-weight:800; padding:.2rem .7rem; border-radius:999px; }
    .db-sub.warn { border-color:#f59e0b; background:rgba(245,158,11,.06); }
    .db-sub.danger { border-color:#dc2626; background:rgba(220,38,38,.06); }
    .db-days { font-size:1.9rem; font-weight:800; line-height:1; font-variant-numeric:tabular-nums; }
    .db-days small { font-size:.72rem; font-weight:700; color:var(--muted); display:block; text-transform:uppercase; letter-spacing:.04em; }

    /* Stat row */
    .db-stats { display:grid; grid-template-columns:repeat(auto-fit,minmax(150px,1fr)); gap:12px; margin-bottom:18px; }
    .db-stat { padding:14px 16px; }
    .db-stat .v { font-size:1.6rem; font-weight:800; font-variant-numeric:tabular-nums; line-height:1.1; }
    .db-stat .l { color:var(--muted); font-size:.8rem; margin-top:2px; }
    .db-stat .x { font-size:.74rem; margin-top:4px; }

    /* Two-column layout */
    .db-grid { display:grid; grid-template-columns:1.15fr .85fr; gap:16px; align-items:start; }
    @media (max-width:900px){ .db-grid { grid-template-columns:1fr; } }
    .db-sec { padding:16px 18px; margin-bottom:16px; }
    .db-sec-h { display:flex; justify-content:space-between; align-items:center; margin-bottom:12px; }
    .db-sec-h h2 { font-size:1rem; font-weight:700; margin:0; }
    .db-sec-h a { font-size:.78rem; color:var(--accent); font-weight:600; }

    /* Birthdays */
    .bday { display:flex; align-items:center; gap:10px; padding:8px 0; border-bottom:1px solid var(--line); }
    .bday:last-child { border-bottom:0; }
    .bday .av { width:38px; height:38px; border-radius:50%; object-fit:cover; flex-shrink:0; background:var(--soft); display:flex; align-items:center; justify-content:center; font-weight:700; color:var(--accent); font-size:.85rem; }
    .bday .nm { font-weight:600; font-size:.9rem; }
    .bday .rl { color:var(--muted); font-size:.75rem; }
    .bday .when { margin-left:auto; text-align:right; font-size:.75rem; color:var(--muted); }
    .bday .when b { color:var(--ink); font-size:.82rem; }
    .bday-today { background:linear-gradient(90deg, rgba(29,78,216,.06), transparent); border-radius:8px; padding-left:8px; }
    .cake { font-size:1.1rem; }

    /* Action items */
    .db-todo { display:grid; grid-template-columns:1fr 1fr; gap:10px; }
    @media (max-width:520px){ .db-todo { grid-template-columns:1fr; } }
    .todo { display:block; padding:12px 14px; border:1px solid var(--line); border-radius:10px; background:var(--soft); }
    .todo:hover { border-color:var(--accent); }
    .todo .n { font-size:1.5rem; font-weight:800; font-variant-numeric:tabular-nums; }
    .todo .t { color:var(--muted); font-size:.8rem; }
    .todo.hot { border-color:#dc2626; background:rgba(220,38,38,.05); }
    .todo.hot .n { color:#dc2626; }
    .todo.zero { opacity:.55; }
    .todo.zero .n { color:#16a34a; }

    /* Lists */
    .db-list { margin:0; padding:0; }
    .db-list li { display:flex; align-items:center; gap:10px; padding:9px 0; border-bottom:1px solid var(--line); list-style:none; }
    .db-list li:last-child { border-bottom:0; }
    .db-list .main { font-weight:600; font-size:.88rem; }
    .db-list .side { margin-left:auto; color:var(--muted); font-size:.78rem; text-align:right; }
    .db-empty { color:var(--muted); font-size:.85rem; padding:14px 0; text-align:center; }
    .db-dot { width:8px; height:8px; border-radius:50%; background:var(--accent); flex-shrink:0; }

    /* Quick actions */
    .db-qa { display:flex; flex-wrap:wrap; gap:10px; }
    .qa { padding:12px 16px; text-align:center; border:1px solid var(--line); border-radius:10px; font-weight:600; font-size:.88rem; background:var(--card); }
    .qa:hover { border-color:var(--accent); color:var(--accent); }
</style>
@endsection

@section('content')
<div class="db">

    {{-- Greeting + quick actions --}}
    <div class="db-hi">
        <div>
            <h1>{{ $greeting }}, {{ Str::of($adminName)->explode(' ')->first() }}</h1>
            <div class="sub">{{ bs_date(now(), 'd M Y') }} ({{ now()->format('D, d M Y') }}){{ $currentSession ? ' · Session '.$currentSession->name : '' }}</div>
        </div>
        <div class="db-qa">
            @foreach($quickActions as $qa)
                <a class="qa" href="{{ $qa['url'] }}">{{ $qa['label'] }}</a>
            @endforeach
        </div>
    </div>

    {{-- Subscription --}}
    @php $sub = $subscription; @endphp
    <div class="db-card db-sub {{ $sub['expired'] ? 'danger' : ($sub['expiring_soon'] ? 'warn' : '') }}">
        <div>
            <div class="plan">{{ $sub['plan_name'] }}
                <span class="pill" style="background:{{ $sub['badge']['bg'] }};color:{{ $sub['badge']['color'] }}">{{ $sub['badge']['label'] }}</span>
            </div>
            <div class="meta">
                @if($sub['expiry'])
                    {{ $sub['expired'] ? 'Expired on' : 'Renews / expires on' }} {{ bs_date($sub['expiry'], 'd M Y') }} ({{ $sub['expiry']->format('d M Y') }})
                @else
                    No expiry date set
                @endif
            </div>
        </div>
        <div style="text-align:right">
            @if($sub['days_left'] !== null)
                @if($sub['expired'])
                    <div class="db-days" style="color:#dc2626">{{ abs($sub['days_left']) }}<small>days overdue</small></div>
                @else
                    <div class="db-days" style="{{ $sub['expiring_soon'] ? 'color:#f59e0b' : '' }}">{{ $sub['days_left'] }}<small>days left</small></div>
                @endif
            @endif
        </div>
    </div>

    {{-- Today at a glance --}}
    <div class="db-stats">
        <a class="db-card db-stat" href="{{ route('admin.students.index') }}">
            <div class="v">{{ number_format($stats['students'] ?? 0) }}</div>
            <div class="l">Students</div>
        </a>
        <a class="db-card db-stat" href="{{ route('admin.employees.index') }}">
            <div class="v">{{ number_format($stats['teachers'] ?? 0) }}</div>
            <div class="l">Staff</div>
        </a>
        <a class="db-card db-stat" href="{{ route('admin.attendance.student') }}">
            @if($attendanceToday['taken'])
                <div class="v">{{ $attendanceToday['percent'] }}%</div>
                <div class="l">Present today</div>
                <div class="x" style="color:var(--muted)">{{ $attendanceToday['present'] }}/{{ $attendanceToday['marked'] }} marked{{ $attendanceToday['absent'] ? ' · '.$attendanceToday['absent'].' absent' : '' }}</div>
            @else
                <div class="v" style="color:#f59e0b">—</div>
                <div class="l">Attendance today</div>
                <div class="x" style="color:#f59e0b">Not taken yet</div>
            @endif
        </a>
        <a class="db-card db-stat" href="{{ route('admin.fee.list') }}">
            <div class="v">{{ $rs($money['collected_today'] ?? 0) }}</div>
            <div class="l">Collected today</div>
            <div class="x" style="color:var(--muted)">{{ $rs($money['collected_month'] ?? 0) }} this month</div>
        </a>
        <a class="db-card db-stat" href="{{ route('admin.fee.list', ['status' => 'overdue']) }}">
            <div class="v" style="{{ ($money['overdue_count'] ?? 0) ? 'color:#dc2626' : '' }}">{{ number_format($money['overdue_count'] ?? 0) }}</div>
            <div class="l">Overdue fees</div>
            @if(($money['overdue_amount'] ?? 0) > 0)<div class="x" style="color:#dc2626">{{ $rs($money['overdue_amount']) }} outstanding</div>@endif
        </a>
    </div>

    <div class="db-grid">
        {{-- LEFT column --}}
        <div>
            {{-- Birthdays --}}
            <div class="db-card db-sec">
                <div class="db-sec-h"><h2><span class="cake">🎂</span> Birthdays</h2></div>
                @if($birthdays['today']->isEmpty() && $birthdays['upcoming']->isEmpty())
                    <div class="db-empty">No birthdays in the next 7 days.</div>
                @else
                    @foreach($birthdays['today'] as $b)
                        <div class="bday bday-today">
                            @if($b['photo'])<img class="av" src="{{ $b['photo'] }}" alt="">@else<span class="av">{{ strtoupper(substr($b['name'],0,1)) }}</span>@endif
                            <div>
                                <div class="nm">{{ $b['name'] }}</div>
                                <div class="rl">{{ $b['role'] }}</div>
                            </div>
                            <div class="when"><b>Today 🎉</b><br>turns {{ $b['turning'] }}</div>
                        </div>
                    @endforeach
                    @foreach($birthdays['upcoming'] as $b)
                        <div class="bday">
                            @if($b['photo'])<img class="av" src="{{ $b['photo'] }}" alt="">@else<span class="av">{{ strtoupper(substr($b['name'],0,1)) }}</span>@endif
                            <div>
                                <div class="nm">{{ $b['name'] }}</div>
                                <div class="rl">{{ $b['role'] }}</div>
                            </div>
                            <div class="when"><b>{{ $b['date']->isTomorrow() ? 'Tomorrow' : $b['date']->format('D, d M') }}</b><br>turns {{ $b['turning'] }}</div>
                        </div>
                    @endforeach
                @endif
            </div>

            {{-- Needs attention --}}
            <div class="db-card db-sec">
                <div class="db-sec-h"><h2>Needs attention</h2></div>
                <div class="db-todo">
                    <a class="todo {{ ($needsAttention['overdue_fees'] ?? 0) ? 'hot' : 'zero' }}" href="{{ route('admin.fee.list', ['status' => 'overdue']) }}">
                        <div class="n">{{ $needsAttention['overdue_fees'] ?? 0 }}</div>
                        <div class="t">Overdue fees</div>
                    </a>
                    <a class="todo {{ ($needsAttention['enquiries'] ?? 0) ? '' : 'zero' }}" href="{{ route('admin.reception.enquiries') }}">
                        <div class="n">{{ $needsAttention['enquiries'] ?? 0 }}</div>
                        <div class="t">Admission enquiries</div>
                    </a>
                    @if(Route::has('admin.payroll.leaves'))
                    <a class="todo {{ ($needsAttention['leaves'] ?? 0) ? '' : 'zero' }}" href="{{ route('admin.payroll.leaves') }}">
                        <div class="n">{{ $needsAttention['leaves'] ?? 0 }}</div>
                        <div class="t">Pending leave requests</div>
                    </a>
                    @endif
                    <a class="todo {{ ($needsAttention['complaints'] ?? 0) ? '' : 'zero' }}" href="{{ route('admin.reception.complaints') }}">
                        <div class="n">{{ $needsAttention['complaints'] ?? 0 }}</div>
                        <div class="t">Open complaints</div>
                    </a>
                </div>
            </div>

            {{-- Recent admissions --}}
            <div class="db-card db-sec">
                <div class="db-sec-h"><h2>Recent admissions</h2><a href="{{ route('admin.students.index') }}">All students</a></div>
                <ul class="db-list">
                    @forelse($recentStudents as $s)
                        <li>
                            <span class="db-dot"></span>
                            <span class="main">{{ trim($s->name.' '.($s->last_name ?? '')) }}</span>
                            <span class="side">{{ $s->myClass->name ?? '—' }} · {{ bs_date($s->created_at, 'd M') }}</span>
                        </li>
                    @empty
                        <li class="db-empty">No new students yet.</li>
                    @endforelse
                </ul>
            </div>
        </div>

        {{-- RIGHT column --}}
        <div>
            {{-- Today's events --}}
            <div class="db-card db-sec">
                <div class="db-sec-h"><h2>Today</h2></div>
                @if($eventsToday->isEmpty())
                    <div class="db-empty">Nothing scheduled today.</div>
                @else
                    <ul class="db-list">
                        @foreach($eventsToday as $e)
                            <li><span class="db-dot" style="background:{{ $e['color'] ?? 'var(--accent)' }}"></span>
                                <span class="main">{{ $e['title'] ?? 'Event' }}</span></li>
                        @endforeach
                    </ul>
                @endif
            </div>

            {{-- Upcoming --}}
            <div class="db-card db-sec">
                <div class="db-sec-h"><h2>Coming up</h2></div>
                @if($eventsUpcoming->isEmpty())
                    <div class="db-empty">No upcoming events.</div>
                @else
                    <ul class="db-list">
                        @foreach($eventsUpcoming as $e)
                            <li><span class="db-dot" style="background:{{ $e['color'] ?? 'var(--accent)' }}"></span>
                                <span class="main">{{ $e['title'] ?? 'Event' }}</span>
                                <span class="side">{{ isset($e['start']) ? \Carbon\Carbon::parse($e['start'])->format('D, d M') : '' }}</span></li>
                        @endforeach
                    </ul>
                @endif
            </div>

            {{-- Notices --}}
            <div class="db-card db-sec">
                <div class="db-sec-h"><h2>Latest notices</h2><a href="{{ route('admin.communicate.notice_board.add') }}">Post</a></div>
                <ul class="db-list">
                    @forelse($recentNotices as $n)
                        <li><span class="db-dot" style="background:#f59e0b"></span>
                            <span class="main">{{ Str::limit($n->title ?? 'Notice', 40) }}</span>
                            <span class="side">{{ $n->created_at ? bs_date($n->created_at, 'd M') : '' }}</span></li>
                    @empty
                        <li class="db-empty">No notices yet.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
</div>
@endsection
