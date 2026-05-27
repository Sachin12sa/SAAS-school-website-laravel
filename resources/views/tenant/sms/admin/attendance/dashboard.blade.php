@extends('tenant.sms.layouts.app')
@php $header_title = 'Attendance Dashboard'; @endphp

@section('style')
<style>
/* ══════════════════════════════════════════════════════════════════════════
   ATTENDANCE DASHBOARD — Light + Dark mode adaptive
   ══════════════════════════════════════════════════════════════════════════ */
:root {
    --hm-0-bg:    rgba(0,0,0,.05);    --hm-0-clr:    #94a3b8;
    --hm-low-bg:  rgba(220,53,69,.16); --hm-low-clr:  #dc3545;
    --hm-mid-bg:  rgba(255,193,7,.20); --hm-mid-clr:  #856404;
    --hm-good-bg: rgba(25,135,84,.18); --hm-good-clr: #198754;
    --hm-full-bg: rgba(25,135,84,.38); --hm-full-clr: #146c43;
    --dash-bar-track: rgba(0,0,0,.08);
    --dash-dow-clr:   #64748b;
}
html.dark {
    --hm-0-bg:    rgba(255,255,255,.06); --hm-0-clr:    #475569;
    --hm-low-bg:  rgba(220,53,69,.25);   --hm-low-clr:  #f87171;
    --hm-mid-bg:  rgba(255,193,7,.20);   --hm-mid-clr:  #fde68a;
    --hm-good-bg: rgba(25,135,84,.25);   --hm-good-clr: #4ade80;
    --hm-full-bg: rgba(25,135,84,.42);   --hm-full-clr: #86efac;
    --dash-bar-track: rgba(255,255,255,.08);
    --dash-dow-clr:   #94a3b8;
}

/* ── Stat cards ─────────────────────────────────────────────────────────── */
.att-dash { --bs-gutter-x: 1rem; }
.att-stat { border-radius: 16px; border: none; overflow: hidden; position: relative; }
.att-stat .icon-wrap { width:52px;height:52px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:1.4rem; }
.att-stat .stat-val { font-size:2rem;font-weight:700;line-height:1; }

/* ── Heatmap ────────────────────────────────────────────────────────────── */
.heatmap-grid { display:grid; grid-template-columns:repeat(7,1fr); gap:4px; }
.heatmap-dow  { text-align:center; font-size:.6rem; font-weight:700; letter-spacing:.05em; color:var(--dash-dow-clr); padding-bottom:2px; }

.heatmap-day {
    aspect-ratio:1; border-radius:7px;
    display:flex; flex-direction:column; align-items:center; justify-content:center;
    font-size:.65rem; font-weight:600; cursor:default; transition:transform .12s;
}
.heatmap-day:hover:not(.empty) { transform:scale(1.12); z-index:2; }
.heatmap-day.empty { background:transparent !important; }

.hm-0    { background:var(--hm-0-bg);    color:var(--hm-0-clr); }
.hm-low  { background:var(--hm-low-bg);  color:var(--hm-low-clr); }
.hm-mid  { background:var(--hm-mid-bg);  color:var(--hm-mid-clr); }
.hm-good { background:var(--hm-good-bg); color:var(--hm-good-clr); }
.hm-full { background:var(--hm-full-bg); color:var(--hm-full-clr); }

/* Legend chips inside heatmap --*/
.hm-legend-chip {
    display:inline-block; width:13px; height:13px;
    border-radius:3px; vertical-align:middle;
}

/* ── Class bar chart ─────────────────────────────────────────────────────── */
.bar-wrap { height:10px; background:var(--dash-bar-track); border-radius:10px; overflow:hidden; }
.bar-fill { height:100%; border-radius:10px; transition:width .4s; }

/* ── Risk badge ──────────────────────────────────────────────────────────── */
.risk-badge { font-size:.75rem; padding:.35em .65em; }
</style>
@endsection

@section('content')
<div class="container-fluid py-3 att-dash">
    {{-- Page header --}}
    <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
        <div class="d-flex align-items-center gap-3">
            <div class="rounded-3 bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center flex-shrink-0"
                style="width:46px;height:46px;font-size:1.4rem;">
                <i class="bi bi-bar-chart-fill"></i>
            </div>
            <div>
                <h4 class="mb-0 fw-semibold">Attendance Dashboard</h4>
                <span class="text-muted small">Monthly overview · heatmap · at-risk alerts</span>
            </div>
        </div>
        <div class="d-flex gap-2 align-items-center flex-wrap">
            <form method="GET" action="{{ route('admin.attendance.dashboard') }}" class="d-flex gap-2 align-items-center">
                <input type="month" name="month" value="{{ $month }}" class="form-control form-control-sm" style="width:160px;">
                <input type="number" name="threshold" value="{{ $threshold }}" min="1" max="100"
                    class="form-control form-control-sm" style="width:100px;" placeholder="% threshold">
                <button class="btn btn-sm btn-primary"><i class="bi bi-funnel-fill me-1"></i>Apply</button>
            </form>
            <a href="{{ route('admin.attendance.at-risk', ['threshold' => $threshold, 'from' => $from, 'to' => $to]) }}"
               class="btn btn-sm btn-outline-danger">
                <i class="bi bi-exclamation-triangle-fill me-1"></i>Full At-Risk Report
            </a>
            @if(auth()->user()->tenant?->hasFeature('ai_attendance_insight'))
            <a href="{{ route('admin.attendance.ai-insight') }}"
               class="btn btn-sm"
               style="background:linear-gradient(135deg,#6366f1,#8b5cf6);color:#fff;font-weight:700;border:none;display:inline-flex;align-items:center;gap:.4rem;">
                <i class="bi bi-stars"></i> AI Insight
            </a>
            @endif
        </div>
    </div>

    <x-alert />

    {{-- ── Stat cards ──────────────────────────────────────────────────────── --}}
    <div class="row g-3 mb-3">
        @php
            $cards = [
                ['label' => 'Total Students',   'val' => $totalStudents,  'icon' => 'bi-people-fill',        'bg' => 'primary',  'text' => 'primary'],
                ['label' => 'Avg. Attendance',  'val' => $overallRate.'%','icon' => 'bi-percent',             'bg' => 'success',  'text' => 'success'],
                ['label' => 'Present Days',     'val' => $presentCount,   'icon' => 'bi-check-circle-fill',  'bg' => 'success',  'text' => 'success'],
                ['label' => 'Absent Records',   'val' => $absentCount,    'icon' => 'bi-x-circle-fill',      'bg' => 'danger',   'text' => 'danger'],
                ['label' => 'Late Records',     'val' => $lateCount,      'icon' => 'bi-clock-fill',         'bg' => 'warning',  'text' => 'warning'],
                ['label' => 'At-Risk Students', 'val' => $atRisk->count(),'icon' => 'bi-exclamation-triangle-fill','bg' => 'danger','text' => 'danger'],
            ];
        @endphp
        @foreach($cards as $c)
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card att-stat shadow-sm h-100 p-3">
                <div class="d-flex align-items-start justify-content-between mb-2">
                    <div class="icon-wrap bg-{{ $c['bg'] }} bg-opacity-10 text-{{ $c['text'] }}">
                        <i class="bi {{ $c['icon'] }}"></i>
                    </div>
                </div>
                <div class="stat-val text-{{ $c['text'] }}">{{ $c['val'] }}</div>
                <div class="text-muted small mt-1">{{ $c['label'] }}</div>
            </div>
        </div>
        @endforeach
    </div>

    <div class="row g-3">
        {{-- ── Heatmap ──────────────────────────────────────────────────────── --}}
        <div class="col-xl-7">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-header border-bottom d-flex align-items-center gap-2 py-3">
                    <i class="bi bi-calendar3-fill text-primary"></i>
                    <h6 class="mb-0 fw-semibold">Daily Attendance Heatmap</h6>
                    <span class="text-muted small ms-auto">
                        {{ \Carbon\Carbon::parse($from)->format('d M') }} – {{ \Carbon\Carbon::parse($to)->format('d M Y') }}
                    </span>
                </div>
                <div class="card-body">
                    {{-- Day-of-week headers --}}
                    <div class="heatmap-grid mb-1">
                        @foreach(['Sun','Mon','Tue','Wed','Thu','Fri','Sat'] as $d)
                            <div class="heatmap-dow">{{ $d }}</div>
                        @endforeach
                    </div>

                    @php
                        use Carbon\Carbon;
                        $startDay = Carbon::parse($from);
                        $endDay   = Carbon::parse($to);
                        $firstDow = $startDay->dayOfWeek; // 0=Sun
                    @endphp

                    <div class="heatmap-grid">
                        {{-- Empty cells before first day --}}
                        @for($i = 0; $i < $firstDow; $i++)
                            <div class="heatmap-day empty"></div>
                        @endfor

                        {{-- Day cells --}}
                        @for($d = 0; $d < $startDay->daysInMonth; $d++)
                            @php
                                $dayStr = $startDay->copy()->addDays($d)->format('Y-m-d');
                                $pct    = $dailyData[$dayStr] ?? null;
                                $hmClass = is_null($pct) ? 'hm-0'
                                         : ($pct >= 90 ? 'hm-full'
                                         : ($pct >= 75 ? 'hm-good'
                                         : ($pct >= 50 ? 'hm-mid' : 'hm-low')));
                                $label = is_null($pct) ? 'No data' : "{$pct}% present";
                            @endphp
                            <div class="heatmap-day {{ $hmClass }}"
                                 data-bs-toggle="tooltip"
                                 title="{{ \Carbon\Carbon::parse($dayStr)->format('d M') }}: {{ $label }}">
                                {{ $d + 1 }}
                            </div>
                        @endfor
                    </div>

                    {{-- Legend --}}
                    <div class="d-flex align-items-center gap-3 mt-3 flex-wrap" style="font-size:.72rem;">
                        <span class="text-muted fw-semibold">Legend:</span>
                        @foreach([['hm-0','No data'],['hm-low','<50%'],['hm-mid','50–74%'],['hm-good','75–89%'],['hm-full','≥90%']] as [$cls,$lbl])
                        <span class="d-flex align-items-center gap-1">
                            <span class="hm-legend-chip {{ $cls }}"></span>
                            <span class="text-muted">{!! $lbl !!}</span>
                        </span>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        {{-- ── Class-wise bar chart ─────────────────────────────────────────── --}}
        <div class="col-xl-5">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-header border-bottom d-flex align-items-center gap-2 py-3">
                    <i class="bi bi-diagram-3-fill text-success"></i>
                    <h6 class="mb-0 fw-semibold">Class-wise Attendance</h6>
                </div>
                <div class="card-body overflow-auto" style="max-height:380px;">
                    @forelse($classWise as $row)
                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="small fw-semibold text-body">{{ $row['class_name'] }}</span>
                            <span class="small text-{{ $row['rate'] >= 75 ? 'success' : ($row['rate'] >= 50 ? 'warning' : 'danger') }} fw-semibold">
                                {{ $row['rate'] }}%
                            </span>
                        </div>
                        <div class="bar-wrap">
                            <div class="bar-fill bg-{{ $row['rate'] >= 75 ? 'success' : ($row['rate'] >= 50 ? 'warning' : 'danger') }}"
                                 style="width:{{ $row['rate'] }}%"></div>
                        </div>
                        <div class="text-muted" style="font-size:.68rem;">{{ $row['attended'] }} / {{ $row['total'] }} records</div>
                    </div>
                    @empty
                        <div class="text-center text-muted py-4">No data for this period.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    {{-- ── At-risk students table ───────────────────────────────────────────── --}}
    @if($atRisk->count())
    <div class="card shadow-sm border-0 mt-3">
        <div class="card-header border-bottom d-flex align-items-center justify-content-between py-3">
            <div class="d-flex align-items-center gap-2">
                <i class="bi bi-exclamation-triangle-fill text-danger"></i>
                <h6 class="mb-0 fw-semibold">At-Risk Students <span class="badge bg-danger ms-1">{{ $atRisk->count() }}</span></h6>
                <span class="text-muted small">Below {{ $threshold }}% attendance</span>
            </div>
            <a href="{{ route('admin.attendance.at-risk', ['threshold' => $threshold, 'from' => $from, 'to' => $to]) }}"
               class="btn btn-sm btn-outline-danger">View All</a>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light" style="font-size:.73rem;">
                    <tr>
                        <th class="ps-3">Student</th>
                        <th>Class</th>
                        <th>Attended / Total Days</th>
                        <th class="text-center">Attendance %</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($atRisk->take(10) as $r)
                    <tr>
                        <td class="ps-3 fw-semibold">
                            {{ trim($r['student']->name.' '.$r['student']->last_name) }}
                        </td>
                        <td class="text-muted small">{{ $r['student']->myClass?->name ?? '—' }}</td>
                        <td>{{ $r['attended'] }} / {{ $r['total'] }}</td>
                        <td class="text-center">
                            <span class="badge risk-badge bg-{{ $r['rate'] >= 50 ? 'warning text-dark' : 'danger' }}">
                                {{ $r['rate'] }}%
                            </span>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif

</div>
@endsection

@section('script')
<script>
    // Bootstrap tooltips for heatmap
    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(el => {
        new bootstrap.Tooltip(el, { trigger: 'hover' });
    });
</script>
@endsection
