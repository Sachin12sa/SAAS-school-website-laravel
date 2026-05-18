@extends('tenant.sms.layouts.app')
@php $header_title = 'My Attendance'; @endphp

@section('style')
<style>
/* ══════════════════════════════════════════════════════════════════════════
   ATTENDANCE PORTAL — Light + Dark mode adaptive styles
   Dark mode: html.dark class on <html> (set by VidyaSetu theme toggle)
   ══════════════════════════════════════════════════════════════════════════ */

/* ── CSS custom properties (light defaults) ─────────────────────────────── */
:root {
    --att-none-bg:      rgba(0,0,0,.04);
    --att-none-border:  rgba(0,0,0,.1);
    --att-none-color:   #94a3b8;

    --att-present-bg:   rgba(25,135,84,.13);
    --att-present-brd:  rgba(25,135,84,.45);
    --att-present-clr:  #146c43;

    --att-absent-bg:    rgba(220,53,69,.11);
    --att-absent-brd:   rgba(220,53,69,.40);
    --att-absent-clr:   #b02a37;

    --att-late-bg:      rgba(255,193,7,.18);
    --att-late-brd:     rgba(255,193,7,.55);
    --att-late-clr:     #856404;

    --att-halfday-bg:   rgba(13,202,240,.13);
    --att-halfday-brd:  rgba(13,202,240,.42);
    --att-halfday-clr:  #087990;

    --att-dow-color:    #64748b;
    --att-bar-track:    rgba(0,0,0,.08);
    --att-divider:      rgba(0,0,0,.07);
    --att-badge-bg:     rgba(0,0,0,.05);
}

/* ── Dark mode overrides ────────────────────────────────────────────────── */
html.dark {
    --att-none-bg:      rgba(255,255,255,.06);
    --att-none-border:  rgba(255,255,255,.12);
    --att-none-color:   #475569;

    --att-present-bg:   rgba(25,135,84,.22);
    --att-present-brd:  rgba(25,135,84,.55);
    --att-present-clr:  #4ade80;

    --att-absent-bg:    rgba(220,53,69,.20);
    --att-absent-brd:   rgba(220,53,69,.50);
    --att-absent-clr:   #f87171;

    --att-late-bg:      rgba(255,193,7,.18);
    --att-late-brd:     rgba(255,193,7,.45);
    --att-late-clr:     #fde68a;

    --att-halfday-bg:   rgba(13,202,240,.18);
    --att-halfday-brd:  rgba(13,202,240,.42);
    --att-halfday-clr:  #67e8f9;

    --att-dow-color:    #94a3b8;
    --att-bar-track:    rgba(255,255,255,.08);
    --att-divider:      rgba(255,255,255,.08);
    --att-badge-bg:     rgba(255,255,255,.06);
}

/* ── Calendar grid ──────────────────────────────────────────────────────── */
.att-cal { display:grid; grid-template-columns:repeat(7,1fr); gap:5px; }

.att-cal-dow {
    text-align:center;
    font-size:.65rem;
    font-weight:700;
    letter-spacing:.05em;
    text-transform:uppercase;
    color: var(--att-dow-color);
    padding-bottom:4px;
}

.att-cal-day {
    aspect-ratio: 1;
    border-radius: 10px;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    font-size: .75rem;
    font-weight: 600;
    cursor: default;
    border: 2px solid transparent;
    transition: transform .15s, box-shadow .15s;
    position: relative;
    user-select: none;
}
.att-cal-day:hover:not(.empty) {
    transform: scale(1.08);
    z-index: 2;
    box-shadow: 0 4px 16px rgba(0,0,0,.15);
}
.att-cal-day.empty { background: transparent !important; border-color: transparent !important; }

/* Status-specific tile styles using CSS vars */
.att-cal-day.att-none    { background: var(--att-none-bg);     border-color: var(--att-none-border);  color: var(--att-none-color); }
.att-cal-day.att-present { background: var(--att-present-bg);  border-color: var(--att-present-brd);  color: var(--att-present-clr); }
.att-cal-day.att-absent  { background: var(--att-absent-bg);   border-color: var(--att-absent-brd);   color: var(--att-absent-clr); }
.att-cal-day.att-late    { background: var(--att-late-bg);      border-color: var(--att-late-brd);     color: var(--att-late-clr); }
.att-cal-day.att-halfday { background: var(--att-halfday-bg);   border-color: var(--att-halfday-brd);  color: var(--att-halfday-clr); }

/* Dot indicator */
.att-cal-day .att-dot { width:6px; height:6px; border-radius:50%; margin-top:2px; }
.att-cal-day.att-none    .att-dot { background: var(--att-none-border); }
.att-cal-day.att-present .att-dot { background: var(--att-present-clr); }
.att-cal-day.att-absent  .att-dot { background: var(--att-absent-clr); }
.att-cal-day.att-late    .att-dot { background: var(--att-late-clr); }
.att-cal-day.att-halfday .att-dot { background: var(--att-halfday-clr); }

/* ── Summary panel ──────────────────────────────────────────────────────── */
.att-ring { position:relative; width:120px; height:120px; }
.att-ring svg { transform:rotate(-90deg); }
.att-ring .ring-val {
    position:absolute; inset:0;
    display:flex; flex-direction:column; align-items:center; justify-content:center;
}

/* Divider in breakdown list */
.att-breakdown-row {
    display:flex; justify-content:space-between; align-items:center;
    padding:.45rem 0;
    border-bottom: 1px solid var(--att-divider);
    font-size:.83rem;
}
.att-breakdown-row:last-child { border-bottom:none; }

/* ── Subject rate bars ──────────────────────────────────────────────────── */
.subj-bar-wrap { height:8px; background: var(--att-bar-track); border-radius:10px; overflow:hidden; }
.subj-bar-fill { height:100%; border-radius:10px; }

/* ── Legend badges ──────────────────────────────────────────────────────── */
.att-legend-item {
    display:inline-flex; align-items:center; gap:.35rem;
    font-size:.7rem;
    color: var(--att-dow-color);
}

/* ── Month nav input ────────────────────────────────────────────────────── */
input[type="month"].btn {
    cursor:pointer;
    min-width:130px;
    text-align:center;
}
html.dark input[type="month"].btn {
    color-scheme: dark;
}
</style>
@endsection

@section('content')
<div class="container-fluid py-3">

    {{-- Header --}}
    <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
        <div class="d-flex align-items-center gap-3">
            <div class="rounded-3 bg-success bg-opacity-10 text-success d-flex align-items-center justify-content-center flex-shrink-0"
                 style="width:46px;height:46px;font-size:1.4rem;">
                <i class="bi bi-calendar3-fill"></i>
            </div>
            <div>
                <h4 class="mb-0 fw-semibold">Attendance Calendar</h4>
                <span class="text-muted small">Personal attendance history &amp; monthly summary</span>
            </div>
        </div>

        <div class="d-flex gap-2 flex-wrap align-items-center">
            {{-- Parent: student picker --}}
            @if(auth()->user()->user_type === 4 && $students->count())
            <form method="GET" action="{{ route('admin.attendance.student-portal') }}" class="d-flex gap-2">
                <input type="hidden" name="month" value="{{ $month }}">
                <select name="student_id" class="form-select form-select-sm" onchange="this.form.submit()">
                    @foreach($students as $s)
                    <option value="{{ $s->id }}" {{ $studentId == $s->id ? 'selected' : '' }}>
                        {{ trim($s->name.' '.$s->last_name) }}
                    </option>
                    @endforeach
                </select>
            </form>
            @endif

            {{-- Month navigation --}}
            @php
                $prevMonth = \Carbon\Carbon::parse($month.'-01')->subMonth()->format('Y-m');
                $nextMonth = \Carbon\Carbon::parse($month.'-01')->addMonth()->format('Y-m');
            @endphp
            <div class="btn-group btn-group-sm">
                <a href="{{ route('admin.attendance.student-portal', ['month' => $prevMonth, 'student_id' => $studentId]) }}"
                   class="btn btn-outline-secondary"><i class="bi bi-chevron-left"></i></a>
                <input type="month" class="btn btn-outline-secondary" value="{{ $month }}"
                       onchange="window.location='{{ route('admin.attendance.student-portal') }}?month='+this.value+'&student_id={{ $studentId }}'">
                <a href="{{ route('admin.attendance.student-portal', ['month' => $nextMonth, 'student_id' => $studentId]) }}"
                   class="btn btn-outline-secondary"><i class="bi bi-chevron-right"></i></a>
            </div>
        </div>
    </div>

    <div class="row g-3">

        {{-- ── Summary card ──────────────────────────────────────────────────── --}}
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header border-bottom py-3">
                    <h6 class="mb-0 fw-semibold"><i class="bi bi-pie-chart-fill text-primary me-2"></i>Monthly Summary</h6>
                    <div class="text-muted small">{{ \Carbon\Carbon::parse($from)->format('F Y') }}</div>
                </div>
                <div class="card-body d-flex flex-column align-items-center gap-4 py-4">

                    {{-- Donut ring (track color adapts via JS on theme change) --}}
                    @php
                        $circumference = 2 * 3.1416 * 40;
                        $dashArr   = $rate > 0 ? round($circumference * $rate / 100, 1).' '.$circumference : '0 '.$circumference;
                        $ringColor = $rate >= 75 ? '#22c55e' : ($rate >= 50 ? '#f59e0b' : '#ef4444');
                    @endphp
                    <div class="att-ring">
                        <svg width="120" height="120" viewBox="0 0 120 120">
                            <circle id="ring-track" cx="60" cy="60" r="40" fill="none"
                                    stroke-width="14" stroke="currentColor"
                                    style="color:var(--att-bar-track);opacity:1;"/>
                            <circle cx="60" cy="60" r="40" fill="none"
                                    stroke="{{ $ringColor }}" stroke-width="14"
                                    stroke-dasharray="{{ $dashArr }}"
                                    stroke-linecap="round"/>
                        </svg>
                        <div class="ring-val">
                            <span class="fw-bold" style="font-size:1.5rem;color:{{ $ringColor }};">{{ $rate }}%</span>
                            <span class="text-muted" style="font-size:.65rem;letter-spacing:.04em;">attendance</span>
                        </div>
                    </div>

                    {{-- Type breakdown using theme-aware classes --}}
                    <div class="w-100 px-2">
                        @foreach(\App\Models\StudentAttendanceModel::TYPES as $key => $meta)
                        @php $count = $summary[$meta['label']] ?? 0; @endphp
                        <div class="att-breakdown-row">
                            <span class="d-flex align-items-center gap-2">
                                <i class="bi {{ $meta['icon'] }} text-{{ $meta['color'] }}"></i>
                                {{ $meta['label'] }}
                            </span>
                            <span class="badge bg-{{ $meta['color'] }} {{ $meta['color'] === 'warning' ? 'text-dark' : '' }}">
                                {{ $count }} days
                            </span>
                        </div>
                        @endforeach
                        <div class="att-breakdown-row" style="border-bottom:none;">
                            <span class="text-muted">Total Marked Days</span>
                            <span class="fw-bold">{{ $total }}</span>
                        </div>
                    </div>

                    {{-- Risk alert --}}
                    @if($rate < 75 && $total > 0)
                    <div class="alert alert-danger w-100 d-flex align-items-start gap-2 py-2 mb-0" style="font-size:.8rem;">
                        <i class="bi bi-exclamation-triangle-fill flex-shrink-0 mt-1"></i>
                        <div>
                            <strong>Attendance below 75%.</strong><br>
                            You need {{ ceil(($total * 0.75) - $attended) }} more attended days to meet the minimum.
                        </div>
                    </div>
                    @elseif($rate >= 75)
                    <div class="alert alert-success w-100 d-flex align-items-center gap-2 py-2 mb-0" style="font-size:.8rem;">
                        <i class="bi bi-check-circle-fill"></i>
                        Above 75% threshold. Keep it up!
                    </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- ── Calendar view ─────────────────────────────────────────────────── --}}
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="card-header border-bottom py-3 d-flex align-items-center gap-2 flex-wrap">
                    <h6 class="mb-0 fw-semibold">
                        <i class="bi bi-calendar3 text-success me-1"></i>
                        {{ \Carbon\Carbon::parse($from)->format('F Y') }} Calendar
                    </h6>
                    {{-- Legend --}}
                    <div class="ms-auto d-flex gap-3 flex-wrap">
                        @foreach(\App\Models\StudentAttendanceModel::TYPES as $key => $meta)
                        <span class="att-legend-item">
                            <i class="bi {{ $meta['icon'] }} text-{{ $meta['color'] }}"></i>
                            {{ $meta['label'] }}
                        </span>
                        @endforeach
                        <span class="att-legend-item">
                            <span class="att-cal-day att-none"
                                  style="width:13px;height:13px;border-radius:3px;font-size:0;display:inline-block;flex:none;"></span>
                            No Record
                        </span>
                    </div>
                </div>
                <div class="card-body">
                    {{-- Day-of-week headers --}}
                    <div class="att-cal mb-1">
                        @foreach(['Sun','Mon','Tue','Wed','Thu','Fri','Sat'] as $d)
                            <div class="att-cal-dow">{{ $d }}</div>
                        @endforeach
                    </div>

                    @php
                        use Carbon\Carbon;
                        $calStart  = Carbon::parse($from);
                        $firstDow  = $calStart->dayOfWeek;
                        $daysInMon = $calStart->daysInMonth;
                    @endphp

                    <div class="att-cal">
                        {{-- Blank offset cells --}}
                        @for($i = 0; $i < $firstDow; $i++)
                            <div class="att-cal-day empty"></div>
                        @endfor

                        @for($d = 0; $d < $daysInMon; $d++)
                        @php
                            $dayStr   = $calStart->copy()->addDays($d)->format('Y-m-d');
                            $att      = $calendarRows[$dayStr] ?? null;
                            $cssClass = 'att-none';
                            $icon     = '';
                            if ($att) {
                                $cssClass = match($att['type']) {
                                    1 => 'att-present',
                                    2 => 'att-absent',
                                    3 => 'att-late',
                                    4 => 'att-halfday',
                                    default => 'att-none',
                                };
                                $icon = match($att['type']) {
                                    1 => 'bi-check-lg', 2 => 'bi-x-lg', 3 => 'bi-clock', 4 => 'bi-circle-half', default => ''
                                };
                            }
                            $tipText = $att
                                ? ($att['label'] . ($att['remarks'] ? ' — '.$att['remarks'] : ''))
                                : 'No record';
                        @endphp
                        <div class="att-cal-day {{ $cssClass }}"
                             data-bs-toggle="tooltip"
                             data-bs-placement="top"
                             title="{{ Carbon::parse($dayStr)->format('d M') }}: {{ $tipText }}">
                            <span>{{ $d + 1 }}</span>
                            @if($icon)
                                <i class="bi {{ $icon }} att-dot" style="font-size:.5rem;"></i>
                            @else
                                <div class="att-dot"></div>
                            @endif
                        </div>
                        @endfor
                    </div>
                </div>
            </div>

            {{-- ── HE Subject attendance rates ────────────────────────────── --}}
            @if($heEnabled ?? false)
            <div class="card border-0 shadow-sm mt-3" id="he-subjects-card">
                <div class="card-header border-bottom py-3 d-flex align-items-center gap-2">
                    <i class="bi bi-mortarboard-fill" style="color:#8b5cf6;"></i>
                    <h6 class="mb-0 fw-semibold">Subject-wise Attendance (HE)</h6>
                    <span class="badge ms-auto" style="background:rgba(139,92,246,.15);color:#7c3aed;font-size:.7rem;">75% rule</span>
                </div>
                <div class="card-body" id="he-subjects-body">
                    <div class="text-center text-muted py-3" style="font-size:.8rem;">
                        <span class="spinner-border spinner-border-sm me-1"></span> Loading subject attendance…
                    </div>
                </div>
            </div>
            @endif
        </div>
    </div>
</div>
@endsection

@section('script')
<script>
    // Tooltips
    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(el => new bootstrap.Tooltip(el, { trigger: 'hover' }));

    @if($heEnabled ?? false)
    // Load HE subject attendance rates
    fetch('{{ route('admin.attendance.he-subject.summary') }}?student_id={{ $studentId }}')
        .then(r => r.json())
        .then(data => {
            const body = document.getElementById('he-subjects-body');
            if (!data.subjects || data.subjects.length === 0) {
                body.innerHTML = '<div class="text-muted small text-center py-2">No HE subject attendance records found.</div>';
                return;
            }
            let html = '';
            data.subjects.forEach(s => {
                const color = s.rate >= 75 ? 'success' : (s.rate >= 50 ? 'warning' : 'danger');
                const riskBadge = s.at_risk
                    ? '<span class="badge bg-danger ms-2" style="font-size:.68rem;">At Risk</span>' : '';
                html += `
                <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="small fw-semibold">${s.subject_name}
                            ${s.subject_code ? '<span class="text-muted ms-1">('+s.subject_code+')</span>' : ''}
                            ${riskBadge}
                        </span>
                        <span class="small fw-bold text-${color}">${s.rate}%</span>
                    </div>
                    <div class="subj-bar-wrap">
                        <div class="subj-bar-fill bg-${color}" style="width:${s.rate}%"></div>
                    </div>
                    <div class="text-muted" style="font-size:.68rem;">${s.attended} / ${s.total} lectures attended</div>
                </div>`;
            });
            body.innerHTML = html;
        })
        .catch(() => {
            document.getElementById('he-subjects-body').innerHTML =
                '<div class="text-muted small text-center py-2">Could not load HE subject data.</div>';
        });
    @endif
</script>
@endsection
