@extends('tenant.sms.layouts.app')

@section('page-title', 'Dashboard')

@php
    use Illuminate\Support\Str;
    $hour = now()->hour;
    $greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
    $adminName = auth()->user()->name ?? 'Admin';
    $money = $money ?? [];
    $rs = fn ($v) => 'Rs. ' . number_format((float) $v, 0);

    $quickActions = [
        ['label' => 'Mark Attendance', 'url' => route('admin.attendance.student')],
        ['label' => 'Add Student',     'url' => route('admin.students.create')],
        ['label' => 'Collect Fee',     'url' => route('admin.fee.list')],
        ['label' => 'Post Notice',     'url' => route('admin.communicate.notice_board.add')],
    ];
@endphp

@section('style')
<style>
    .db { --card:#fff; --line:#e7ebf0; --ink:#0f172a; --muted:#64748b; --soft:#f8fafc; --accent:#1d4ed8; --accent-soft:rgba(29,78,216,.08);
          padding:22px; color:var(--ink); max-width:1440px; margin:0 auto; }
    html.dark .db { --card:rgba(255,255,255,.04); --line:rgba(255,255,255,.09); --ink:#f1f5f9; --muted:rgba(255,255,255,.58); --soft:rgba(255,255,255,.03); --accent:#60a5fa; --accent-soft:rgba(96,165,250,.12); }

    .db a { text-decoration:none; color:inherit; }
    .db-card { background:var(--card); border:1px solid var(--line); border-radius:14px; }

    /* Greeting */
    .db-hi { display:flex; justify-content:space-between; align-items:flex-end; flex-wrap:wrap; gap:12px; margin-bottom:16px; }
    .db-hi h1 { font-size:1.5rem; font-weight:700; margin:0; }
    .db-hi .sub { color:var(--muted); font-size:.9rem; margin-top:2px; }
    .db-qa { display:flex; flex-wrap:wrap; gap:10px; }
    .qa { padding:11px 16px; border:1px solid var(--line); border-radius:10px; font-weight:600; font-size:.88rem; background:var(--card); }
    .qa:hover { border-color:var(--accent); color:var(--accent); }

    /* Subscription */
    .db-sub { display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:20px; padding:16px 20px; margin-bottom:16px; }
    .db-sub .plan { font-size:1.1rem; font-weight:700; }
    .db-sub .meta { color:var(--muted); font-size:.85rem; margin-top:2px; }
    .db-sub .pill { font-size:.7rem; font-weight:800; padding:.2rem .7rem; border-radius:999px; vertical-align:middle; }
    .db-sub.warn { border-color:#f59e0b; background:rgba(245,158,11,.05); }
    .db-sub.danger { border-color:#dc2626; background:rgba(220,38,38,.05); }
    .db-sub-mid { display:flex; gap:22px; flex:1; justify-content:center; flex-wrap:wrap; }
    .db-usage { min-width:120px; }
    .db-usage .top { display:flex; justify-content:space-between; font-size:.78rem; margin-bottom:4px; }
    .db-usage .top b { font-variant-numeric:tabular-nums; }
    .db-usage .bar { height:6px; border-radius:999px; background:var(--soft); overflow:hidden; }
    .db-usage .bar > i { display:block; height:100%; background:var(--accent); border-radius:999px; }
    .db-days { font-size:2rem; font-weight:800; line-height:1; font-variant-numeric:tabular-nums; text-align:right; }
    .db-days small { font-size:.7rem; font-weight:700; color:var(--muted); display:block; text-transform:uppercase; letter-spacing:.04em; }

    /* Stat tiles */
    .db-stats { display:grid; grid-template-columns:repeat(auto-fit,minmax(160px,1fr)); gap:12px; margin-bottom:16px; }
    .db-stat { padding:15px 17px; }
    .db-stat .v { font-size:1.7rem; font-weight:800; font-variant-numeric:tabular-nums; line-height:1.05; }
    .db-stat .l { color:var(--muted); font-size:.82rem; margin-top:3px; }
    .db-stat .x { font-size:.74rem; margin-top:5px; }

    /* Masonry — fills both sides evenly regardless of card height */
    .db-masonry { column-count:3; column-gap:16px; }
    @media (max-width:1240px){ .db-masonry { column-count:2; } }
    @media (max-width:780px){ .db-masonry { column-count:1; } }
    .db-masonry > .db-card { break-inside:avoid; margin:0 0 16px; display:inline-block; width:100%; padding:16px 18px; }
    .db-sec-h { display:flex; justify-content:space-between; align-items:center; margin-bottom:12px; gap:8px; }
    .db-sec-h h2 { font-size:1rem; font-weight:700; margin:0; }
    .db-sec-h a, .db-sec-h .lnk { font-size:.78rem; color:var(--accent); font-weight:600; cursor:pointer; background:none; border:0; }

    /* Birthdays */
    .bday { display:flex; align-items:center; gap:10px; padding:9px 0; border-bottom:1px solid var(--line); }
    .bday:last-child { border-bottom:0; }
    .bday .av { width:40px; height:40px; border-radius:50%; object-fit:cover; flex-shrink:0; background:var(--accent-soft); display:flex; align-items:center; justify-content:center; font-weight:700; color:var(--accent); font-size:.9rem; }
    .bday .nm { font-weight:600; font-size:.9rem; }
    .bday .rl { color:var(--muted); font-size:.74rem; }
    .bday .right { margin-left:auto; text-align:right; display:flex; flex-direction:column; align-items:flex-end; gap:4px; }
    .bday .when { font-size:.74rem; color:var(--muted); }
    .bday .when b { color:var(--ink); font-size:.82rem; }
    .bday-today { background:linear-gradient(90deg,var(--accent-soft),transparent); border-radius:9px; padding-left:8px; margin-left:-8px; }
    .wish-btn { font-size:.72rem; font-weight:700; padding:.22rem .6rem; border-radius:7px; border:1px solid var(--accent); color:var(--accent); background:none; cursor:pointer; white-space:nowrap; }
    .wish-btn:hover { background:var(--accent); color:#fff; }
    .wish-btn.done { border-color:#16a34a; color:#16a34a; background:rgba(22,163,74,.08); cursor:default; }
    .cake { font-size:1.05rem; }

    /* Action items */
    .db-todo { display:grid; grid-template-columns:1fr 1fr; gap:10px; }
    .todo { display:block; padding:12px 14px; border:1px solid var(--line); border-radius:10px; background:var(--soft); }
    .todo:hover { border-color:var(--accent); }
    .todo .n { font-size:1.5rem; font-weight:800; font-variant-numeric:tabular-nums; line-height:1; }
    .todo .t { color:var(--muted); font-size:.79rem; margin-top:3px; }
    .todo.hot { border-color:#dc2626; background:rgba(220,38,38,.05); }
    .todo.hot .n { color:#dc2626; }
    .todo.zero { opacity:.6; }
    .todo.zero .n { color:#16a34a; }

    /* Mini stat pair (This month) */
    .db-pair { display:grid; grid-template-columns:1fr 1fr; gap:12px; }
    .db-pair .cell { background:var(--soft); border-radius:10px; padding:12px 14px; }
    .db-pair .cell .v { font-size:1.25rem; font-weight:800; font-variant-numeric:tabular-nums; }
    .db-pair .cell .k { color:var(--muted); font-size:.76rem; margin-top:2px; }

    /* Bars (class strength) */
    .db-rows .row2 { display:flex; align-items:center; gap:10px; padding:6px 0; }
    .db-rows .row2 .nm { font-size:.85rem; font-weight:600; min-width:88px; }
    .db-rows .row2 .tr { flex:1; height:9px; background:var(--soft); border-radius:999px; overflow:hidden; }
    .db-rows .row2 .tr > i { display:block; height:100%; background:linear-gradient(90deg,var(--accent),#22c55e); border-radius:999px; }
    .db-rows .row2 .ct { font-size:.82rem; font-weight:700; font-variant-numeric:tabular-nums; min-width:28px; text-align:right; color:var(--muted); }

    /* Lists */
    .db-list { margin:0; padding:0; }
    .db-list li { display:flex; align-items:center; gap:10px; padding:9px 0; border-bottom:1px solid var(--line); list-style:none; }
    .db-list li:last-child { border-bottom:0; }
    .db-list .main { font-weight:600; font-size:.87rem; }
    .db-list .side { margin-left:auto; color:var(--muted); font-size:.77rem; text-align:right; white-space:nowrap; }
    .db-empty { color:var(--muted); font-size:.85rem; padding:16px 0; text-align:center; }
    .db-dot { width:8px; height:8px; border-radius:50%; background:var(--accent); flex-shrink:0; }
</style>
@endsection

@section('content')
<div class="db" id="adminDash" data-wish-url="{{ route('admin.dashboard.birthday-wish') }}">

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
                    {{ $sub['expired'] ? 'Expired on' : 'Valid till' }} {{ bs_date($sub['expiry'], 'd M Y') }} ({{ $sub['expiry']->format('d M Y') }})
                @else
                    No expiry date set
                @endif
            </div>
        </div>

        @if(!empty($sub['usage']))
            <div class="db-sub-mid">
                @foreach($sub['usage'] as $u)
                    <div class="db-usage">
                        <div class="top"><span>{{ $u['label'] }}</span><b>{{ $u['used'] }}{{ $u['limit'] > 0 ? ' / '.$u['limit'] : '' }}</b></div>
                        <div class="bar"><i style="width:{{ $u['percent'] ?? 100 }}%; {{ ($u['percent'] ?? 0) >= 90 ? 'background:#dc2626' : '' }}"></i></div>
                    </div>
                @endforeach
            </div>
        @endif

        <div>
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
            <div class="v">{{ number_format($stats['students'] ?? 0) }}</div><div class="l">Students</div>
        </a>
        <a class="db-card db-stat" href="{{ route('admin.employees.index') }}">
            <div class="v">{{ number_format($stats['teachers'] ?? 0) }}</div><div class="l">Staff</div>
        </a>
        <a class="db-card db-stat" href="{{ route('admin.attendance.student') }}">
            @if($attendanceToday['taken'])
                <div class="v">{{ $attendanceToday['percent'] }}%</div><div class="l">Present today</div>
                <div class="x" style="color:var(--muted)">{{ $attendanceToday['present'] }}/{{ $attendanceToday['marked'] }} marked{{ $attendanceToday['absent'] ? ' · '.$attendanceToday['absent'].' absent' : '' }}</div>
            @else
                <div class="v" style="color:#f59e0b">—</div><div class="l">Attendance today</div>
                <div class="x" style="color:#f59e0b">Not taken yet</div>
            @endif
        </a>
        <a class="db-card db-stat" href="{{ route('admin.fee.list') }}">
            <div class="v">{{ $rs($money['collected_today'] ?? 0) }}</div><div class="l">Collected today</div>
            <div class="x" style="color:var(--muted)">{{ $rs($money['collected_month'] ?? 0) }} this month</div>
        </a>
        <a class="db-card db-stat" href="{{ route('admin.fee.list', ['status' => 'overdue']) }}">
            <div class="v" style="{{ ($money['overdue_count'] ?? 0) ? 'color:#dc2626' : '' }}">{{ number_format($money['overdue_count'] ?? 0) }}</div><div class="l">Overdue fees</div>
            @if(($money['overdue_amount'] ?? 0) > 0)<div class="x" style="color:#dc2626">{{ $rs($money['overdue_amount']) }} outstanding</div>@endif
        </a>
    </div>

    {{-- Masonry — everything below packs to fill both sides --}}
    <div class="db-masonry">

        {{-- Birthdays --}}
        <div class="db-card">
            <div class="db-sec-h">
                <h2><span class="cake">🎂</span> Birthdays</h2>
                @if($birthdays['today']->isNotEmpty())
                    <button class="lnk" id="wishAllBtn" onclick="wishAll(this)">Wish everyone today</button>
                @endif
            </div>
            @if($birthdays['today']->isEmpty() && $birthdays['upcoming']->isEmpty())
                <div class="db-empty">No birthdays in the next 7 days.</div>
            @else
                @foreach($birthdays['today'] as $b)
                    <div class="bday bday-today">
                        @if($b['photo'])<img class="av" src="{{ $b['photo'] }}" alt="">@else<span class="av">{{ strtoupper(substr($b['name'],0,1)) }}</span>@endif
                        <div>
                            <div class="nm">{{ $b['name'] }}</div>
                            <div class="rl">{{ $b['role'] }} · turns {{ $b['turning'] }}</div>
                        </div>
                        <div class="right">
                            <div class="when"><b>Today 🎉</b></div>
                            <button class="wish-btn" data-uid="{{ $b['id'] }}" onclick="wishOne(this)">Send wish</button>
                        </div>
                    </div>
                @endforeach
                @foreach($birthdays['upcoming'] as $b)
                    <div class="bday">
                        @if($b['photo'])<img class="av" src="{{ $b['photo'] }}" alt="">@else<span class="av">{{ strtoupper(substr($b['name'],0,1)) }}</span>@endif
                        <div>
                            <div class="nm">{{ $b['name'] }}</div>
                            <div class="rl">{{ $b['role'] }} · turns {{ $b['turning'] }}</div>
                        </div>
                        <div class="right"><div class="when"><b>{{ $b['date']->isTomorrow() ? 'Tomorrow' : $b['date']->format('D, d M') }}</b></div></div>
                    </div>
                @endforeach
            @endif
        </div>

        {{-- Needs attention --}}
        <div class="db-card">
            <div class="db-sec-h"><h2>Needs attention</h2></div>
            <div class="db-todo">
                <a class="todo {{ ($needsAttention['overdue_fees'] ?? 0) ? 'hot' : 'zero' }}" href="{{ route('admin.fee.list', ['status' => 'overdue']) }}">
                    <div class="n">{{ $needsAttention['overdue_fees'] ?? 0 }}</div><div class="t">Overdue fees</div>
                </a>
                <a class="todo {{ ($needsAttention['enquiries'] ?? 0) ? '' : 'zero' }}" href="{{ route('admin.reception.enquiries') }}">
                    <div class="n">{{ $needsAttention['enquiries'] ?? 0 }}</div><div class="t">Admission enquiries</div>
                </a>
                @if(Route::has('admin.payroll.leaves'))
                <a class="todo {{ ($needsAttention['leaves'] ?? 0) ? '' : 'zero' }}" href="{{ route('admin.payroll.leaves') }}">
                    <div class="n">{{ $needsAttention['leaves'] ?? 0 }}</div><div class="t">Pending leaves</div>
                </a>
                @endif
                <a class="todo {{ ($needsAttention['complaints'] ?? 0) ? '' : 'zero' }}" href="{{ route('admin.reception.complaints') }}">
                    <div class="n">{{ $needsAttention['complaints'] ?? 0 }}</div><div class="t">Open complaints</div>
                </a>
            </div>
        </div>

        {{-- This month --}}
        <div class="db-card">
            <div class="db-sec-h"><h2>This month</h2><a href="{{ route('admin.fee.list') }}">Fees</a></div>
            <div class="db-pair">
                <div class="cell"><div class="v" style="color:#16a34a">{{ $rs($monthSnapshot['collected']) }}</div><div class="k">Collected</div></div>
                <div class="cell"><div class="v" style="{{ $monthSnapshot['pending'] > 0 ? 'color:#dc2626' : '' }}">{{ $rs($monthSnapshot['pending']) }}</div><div class="k">Pending / due</div></div>
                <div class="cell"><div class="v">{{ $monthSnapshot['new_admissions'] }}</div><div class="k">New admissions</div></div>
                <div class="cell"><div class="v">{{ $monthSnapshot['attendance_avg'] !== null ? $monthSnapshot['attendance_avg'].'%' : '—' }}</div><div class="k">Avg attendance (30d)</div></div>
            </div>
        </div>

        {{-- Today's events --}}
        <div class="db-card">
            <div class="db-sec-h"><h2>Today</h2></div>
            @if($eventsToday->isEmpty())
                <div class="db-empty">Nothing scheduled today.</div>
            @else
                <ul class="db-list">
                    @foreach($eventsToday as $e)
                        <li><span class="db-dot" style="background:{{ $e['color'] ?? 'var(--accent)' }}"></span><span class="main">{{ $e['title'] ?? 'Event' }}</span></li>
                    @endforeach
                </ul>
            @endif
        </div>

        {{-- Class strength --}}
        @if($classStrength->isNotEmpty())
        <div class="db-card">
            <div class="db-sec-h"><h2>Class strength</h2><a href="{{ route('admin.students.index') }}">Students</a></div>
            @php $maxCls = max($classStrength->max('total'), 1); @endphp
            <div class="db-rows">
                @foreach($classStrength as $c)
                    <div class="row2">
                        <span class="nm">{{ Str::limit($c->name, 12) }}</span>
                        <span class="tr"><i style="width:{{ round(($c->total / $maxCls) * 100) }}%"></i></span>
                        <span class="ct">{{ $c->total }}</span>
                    </div>
                @endforeach
            </div>
        </div>
        @endif

        {{-- Coming up --}}
        <div class="db-card">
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

        {{-- Recent admissions --}}
        <div class="db-card">
            <div class="db-sec-h"><h2>Recent admissions</h2><a href="{{ route('admin.students.index') }}">All</a></div>
            <ul class="db-list">
                @forelse($recentStudents as $s)
                    <li><span class="db-dot"></span>
                        <span class="main">{{ trim($s->name.' '.($s->last_name ?? '')) }}</span>
                        <span class="side">{{ $s->myClass->name ?? '—' }} · {{ bs_date($s->created_at, 'd M') }}</span></li>
                @empty
                    <li class="db-empty">No new students yet.</li>
                @endforelse
            </ul>
        </div>

        {{-- Notices --}}
        <div class="db-card">
            <div class="db-sec-h"><h2>Latest notices</h2><a href="{{ route('admin.communicate.notice_board.add') }}">Post</a></div>
            <ul class="db-list">
                @forelse($recentNotices as $n)
                    <li><span class="db-dot" style="background:#f59e0b"></span>
                        <span class="main">{{ Str::limit($n->title ?? 'Notice', 38) }}</span>
                        <span class="side">{{ $n->created_at ? bs_date($n->created_at, 'd M') : '' }}</span></li>
                @empty
                    <li class="db-empty">No notices yet.</li>
                @endforelse
            </ul>
        </div>

    </div>
</div>
@endsection

@section('script')
<script>
(function () {
    const dash = document.getElementById('adminDash');
    const url  = dash?.dataset.wishUrl;
    const csrf = '{{ csrf_token() }}';

    // Small self-contained toast (no dependency on page-local helpers)
    function toast(msg, ok) {
        const t = document.createElement('div');
        t.textContent = msg;
        t.style.cssText = 'position:fixed;bottom:24px;left:50%;transform:translateX(-50%);z-index:9999;'
            + 'padding:11px 20px;border-radius:10px;font-weight:600;font-size:.9rem;color:#fff;box-shadow:0 8px 24px rgba(0,0,0,.2);'
            + 'background:' + (ok ? '#16a34a' : '#dc2626') + ';opacity:0;transition:opacity .2s,transform .2s;';
        document.body.appendChild(t);
        requestAnimationFrame(() => { t.style.opacity = '1'; t.style.transform = 'translateX(-50%) translateY(-4px)'; });
        setTimeout(() => { t.style.opacity = '0'; setTimeout(() => t.remove(), 250); }, 3200);
    }

    async function sendWish(payload) {
        const res = await fetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
            body: JSON.stringify(payload),
        });
        return res.json();
    }

    window.wishOne = async function (btn) {
        btn.disabled = true; btn.textContent = 'Sending…';
        try {
            const data = await sendWish({ user_id: btn.dataset.uid });
            btn.textContent = 'Wished ✓'; btn.classList.add('done');
            toast(data.message, true);
        } catch (e) {
            btn.disabled = false; btn.textContent = 'Send wish';
            toast("Could not send wish.", false);
        }
    };

    window.wishAll = async function (btn) {
        btn.disabled = true; btn.textContent = 'Sending…';
        try {
            const data = await sendWish({ all: true });
            document.querySelectorAll('.wish-btn').forEach(b => { b.textContent = 'Wished ✓'; b.classList.add('done'); b.disabled = true; });
            btn.textContent = 'All wished ✓';
            toast(data.message, true);
        } catch (e) {
            btn.disabled = false; btn.textContent = 'Wish everyone today';
            toast("Could not send wishes.", false);
        }
    };
})();
</script>
@endsection
