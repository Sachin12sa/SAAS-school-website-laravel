@extends('tenant.sms.layouts.app')

@section('page-title', 'My Calendar')

@section('style')
<style>
    .tcal-workspace {
        --tcal-ink: #132033;
        --tcal-muted: #64748b;
        --tcal-panel: rgba(255,255,255,.80);
        --tcal-border: rgba(148,163,184,.25);
        --tcal-accent: #0d9488;
        --tcal-blue: #1d4ed8;
    }
    html.dark .tcal-workspace {
        --tcal-ink: #eef5ff;
        --tcal-muted: #94a3b8;
        --tcal-panel: rgba(15,23,42,.82);
        --tcal-border: rgba(148,163,184,.18);
    }
    .tcal-card {
        background: var(--tcal-panel);
        border: 1px solid var(--tcal-border);
        border-radius: 18px;
        box-shadow: 0 8px 32px rgba(15,23,42,.10);
        backdrop-filter: blur(14px);
        -webkit-backdrop-filter: blur(14px);
        overflow: hidden;
    }
    .tcal-card-header {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 16px 20px;
        border-bottom: 1px solid var(--tcal-border);
        background: rgba(13,148,136,.07);
    }
    html.dark .tcal-card-header { background: rgba(30,41,59,.60); }
    .tcal-card-title {
        margin: 0;
        font-size: .95rem;
        font-weight: 800;
        color: var(--tcal-ink);
    }
    /* Weekly timetable grid */
    .week-tabs .nav-link {
        border-radius: 10px;
        font-weight: 700;
        font-size: .82rem;
        color: var(--tcal-muted);
        border: 1px solid var(--tcal-border);
        padding: 6px 14px;
    }
    .week-tabs .nav-link.active {
        background: var(--tcal-accent);
        border-color: var(--tcal-accent);
        color: #fff;
    }
    .slot-card {
        border: 1px solid var(--tcal-border);
        border-radius: 14px;
        padding: 14px 16px;
        background: var(--tcal-panel);
        transition: box-shadow .2s;
    }
    .slot-card:hover { box-shadow: 0 4px 18px rgba(13,148,136,.14); }
    .slot-icon {
        width: 40px;
        height: 40px;
        border-radius: 12px;
        background: rgba(13,148,136,.12);
        color: var(--tcal-accent);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.1rem;
        flex-shrink: 0;
    }
    .slot-subject { font-weight: 800; font-size: .9rem; color: var(--tcal-ink); }
    .slot-meta    { font-size: .78rem; font-weight: 600; color: var(--tcal-muted); margin-top: 2px; }
    /* Exam timetable */
    .exam-block {
        border: 1px solid var(--tcal-border);
        border-radius: 14px;
        overflow: hidden;
        margin-bottom: 16px;
    }
    .exam-block-header {
        padding: 11px 16px;
        background: rgba(29,78,216,.07);
        font-weight: 800;
        font-size: .88rem;
        color: var(--tcal-ink);
        display: flex;
        align-items: center;
        gap: 8px;
    }
    html.dark .exam-block-header { background: rgba(29,78,216,.15); }
    .empty-box {
        border: 1px dashed var(--tcal-border);
        border-radius: 14px;
        padding: 32px;
        text-align: center;
        color: var(--tcal-muted);
        font-weight: 700;
        font-size: .88rem;
    }
    .empty-box i { font-size: 2rem; display: block; margin-bottom: 8px; opacity: .35; }
</style>
@endsection

@section('content')
<main class="app-main tcal-workspace">

    <div class="app-content-header">
        <div class="container-fluid">
            <div class="row align-items-center mb-4">
                <div class="col-sm-6">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-3 bg-success bg-opacity-10 text-success d-flex align-items-center
                             justify-content-center flex-shrink-0"
                             style="width:46px;height:46px;font-size:1.4rem;">
                            <i class="bi bi-calendar3-week-fill"></i>
                        </div>
                        <div>
                            <h4 class="mb-0 fw-semibold text-dark">My Calendar</h4>
                            <span class="text-muted small">Your weekly timetable &amp; upcoming exams</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="app-content">
        <div class="container-fluid">
            <x-alert />

            {{-- ═══════════════════════════════════════════════════
                 SECTION 1: Weekly Class Timetable
            ═══════════════════════════════════════════════════ --}}
            <div class="tcal-card mb-4">
                <div class="tcal-card-header">
                    <i class="bi bi-clock-history text-success" style="font-size:1.1rem;"></i>
                    <h2 class="tcal-card-title">Weekly Class Timetable</h2>
                </div>

                <div class="p-3 p-md-4">
                    @php
                        $days = [
                            'MO' => 'Monday', 'TU' => 'Tuesday', 'WE' => 'Wednesday',
                            'TH' => 'Thursday', 'FR' => 'Friday', 'SA' => 'Saturday', 'SU' => 'Sunday',
                        ];
                        $todayCode = strtoupper(now()->format('D'));  // MON→MO etc.
                        // Normalise to 2-char code
                        $todayCode = match(strtoupper(now()->format('D'))) {
                            'MON' => 'MO', 'TUE' => 'TU', 'WED' => 'WE',
                            'THU' => 'TH', 'FRI' => 'FR', 'SAT' => 'SA', 'SUN' => 'SU',
                            default => 'MO',
                        };

                        // Group timetable rows by fullcalender_day (e.g. "MO", "TU" …)
                        $byDay = collect($getClassTimetable)->groupBy('fullcalender_day');

                        // Which days exist? Use all 7 but show only active days first
                        $activeDays = array_filter(array_keys($days), fn($code) => $byDay->has($code));
                        if (empty($activeDays)) $activeDays = array_keys($days);
                        $firstDay = in_array($todayCode, $activeDays) ? $todayCode : array_key_first($days);
                    @endphp

                    @if ($getClassTimetable->isEmpty())
                        <div class="empty-box">
                            <i class="bi bi-calendar-x"></i>
                            No timetable has been assigned to you yet.
                        </div>
                    @else
                        {{-- Day tabs --}}
                        <ul class="nav week-tabs flex-wrap gap-2 mb-4" id="weekTabNav" role="tablist">
                            @foreach ($days as $code => $label)
                                @if ($byDay->has($code))
                                    <li class="nav-item" role="presentation">
                                        <button class="nav-link {{ $code === $firstDay ? 'active' : '' }}"
                                                id="tab-{{ $code }}"
                                                onclick="showWeekPanel('{{ $code }}')"
                                                type="button">
                                            @if ($code === $todayCode)
                                                <span class="badge bg-warning text-dark me-1" style="font-size:.6rem;">TODAY</span>
                                            @endif
                                            {{ $label }}
                                            <span class="badge ms-1"
                                                  style="font-size:.65rem;background:rgba(255,255,255,.22);">
                                                {{ $byDay->get($code)->count() }}
                                            </span>
                                        </button>
                                    </li>
                                @endif
                            @endforeach
                        </ul>

                        {{-- Day panels --}}
                        @foreach ($days as $code => $label)
                            @if ($byDay->has($code))
                                <div id="week-panel-{{ $code }}"
                                     class="week-panel"
                                     style="{{ $code === $firstDay ? '' : 'display:none;' }}">

                                    @if ($code === $todayCode)
                                        <div class="alert alert-warning border-0 d-flex align-items-center gap-2 mb-3 py-2">
                                            <i class="bi bi-sun-fill"></i>
                                            <span class="small fw-semibold">Today is {{ $label }}</span>
                                        </div>
                                    @endif

                                    <div class="row g-3">
                                        @foreach ($byDay->get($code)->sortBy('start_time') as $slot)
                                            <div class="col-md-4 col-sm-6">
                                                <div class="slot-card d-flex align-items-start gap-3">
                                                    <div class="slot-icon">
                                                        <i class="bi bi-book-fill"></i>
                                                    </div>
                                                    <div class="min-w-0">
                                                        <div class="slot-subject">{{ $slot->subject_name }}</div>
                                                        <div class="slot-meta">
                                                            <i class="bi bi-building me-1"></i>{{ $slot->class_name }}
                                                            @if ($slot->section_name)
                                                                · {{ $slot->section_name }}
                                                            @endif
                                                        </div>
                                                        <div class="slot-meta mt-1">
                                                            <i class="bi bi-clock me-1 text-success"></i>
                                                            {{ date('h:i A', strtotime($slot->start_time)) }}
                                                            –
                                                            {{ date('h:i A', strtotime($slot->end_time)) }}
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        @endforeach
                    @endif
                </div>
            </div>

            {{-- ═══════════════════════════════════════════════════
                 SECTION 2: Upcoming Exam Timetable
            ═══════════════════════════════════════════════════ --}}
            <div class="tcal-card">
                <div class="tcal-card-header">
                    <i class="bi bi-calendar2-check text-primary" style="font-size:1.1rem;"></i>
                    <h2 class="tcal-card-title">My Exam Timetable</h2>
                </div>

                <div class="p-3 p-md-4">
                    @if ($getExamTimetableTeacher->isEmpty())
                        <div class="empty-box">
                            <i class="bi bi-calendar3-week"></i>
                            No exam schedule has been assigned to your classes yet.
                        </div>
                    @else
                        {{-- Group by exam name then class --}}
                        @php
                            $byExam = $getExamTimetableTeacher->groupBy('exam_name');
                        @endphp

                        @foreach ($byExam as $examName => $rows)
                            @php $byClass = $rows->groupBy('class_name'); @endphp

                            <div class="mb-4">
                                <h6 class="fw-bold text-primary d-flex align-items-center gap-2 mb-3">
                                    <i class="bi bi-award-fill"></i> {{ $examName }}
                                </h6>

                                @foreach ($byClass as $className => $subjects)
                                    <div class="exam-block mb-3">
                                        <div class="exam-block-header">
                                            <i class="bi bi-mortarboard-fill text-primary"></i>
                                            {{ $className }}
                                            <span class="badge bg-primary bg-opacity-15 text-primary ms-auto"
                                                  style="font-size:.72rem;">
                                                {{ $subjects->count() }} subject(s)
                                            </span>
                                        </div>
                                        <div class="table-responsive">
                                            <table class="table table-hover align-middle mb-0">
                                                <thead>
                                                    <tr class="table-light text-uppercase text-secondary"
                                                        style="font-size:.72rem;letter-spacing:.05em;">
                                                        <th class="ps-4">Subject</th>
                                                        <th>Day</th>
                                                        <th>Exam Date</th>
                                                        <th>Time</th>
                                                        <th>Room</th>
                                                        <th>Full Mark</th>
                                                        <th class="pe-4">Pass Mark</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach ($subjects->sortBy('exam_date') as $row)
                                                        @php
                                                            $examDate = \Carbon\Carbon::parse($row->exam_date);
                                                            $isPast   = $examDate->isPast();
                                                            $isToday  = $examDate->isToday();
                                                        @endphp
                                                        <tr class="{{ $isToday ? 'table-warning' : '' }}">
                                                            <td class="ps-4">
                                                                <div class="fw-semibold small text-dark">
                                                                    {{ $row->subject_name }}
                                                                </div>
                                                            </td>
                                                            <td>
                                                                <span class="badge bg-secondary bg-opacity-10 text-secondary">
                                                                    {{ $examDate->format('l') }}
                                                                </span>
                                                            </td>
                                                            <td>
                                                                <div class="small text-dark fw-semibold">
                                                                    {{ bs_date($examDate, 'd M Y') }}
                                                                </div>
                                                                @if ($isToday)
                                                                    <span class="badge bg-warning text-dark"
                                                                          style="font-size:.6rem;">Today!</span>
                                                                @elseif ($isPast)
                                                                    <span class="badge bg-secondary bg-opacity-10 text-secondary"
                                                                          style="font-size:.6rem;">Completed</span>
                                                                @endif
                                                            </td>
                                                            <td class="small text-muted">
                                                                {{ date('h:i A', strtotime($row->start_time)) }}
                                                                –
                                                                {{ date('h:i A', strtotime($row->end_time)) }}
                                                            </td>
                                                            <td>
                                                                <span class="badge bg-info bg-opacity-10 text-info px-2">
                                                                    {{ $row->room_number ?: '—' }}
                                                                </span>
                                                            </td>
                                                            <td class="fw-semibold small text-dark">
                                                                {{ $row->full_mark }}
                                                            </td>
                                                            <td class="pe-4 text-muted small">
                                                                {{ $row->passing_mark }}
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endforeach
                    @endif
                </div>
            </div>

        </div>
    </div>
</main>
@endsection

@section('script')
<script>
function showWeekPanel(code) {
    document.querySelectorAll('.week-panel').forEach(el => el.style.display = 'none');
    document.querySelectorAll('#weekTabNav .nav-link').forEach(btn => btn.classList.remove('active'));
    const panel = document.getElementById('week-panel-' + code);
    const tab   = document.getElementById('tab-' + code);
    if (panel) panel.style.display = '';
    if (tab)   tab.classList.add('active');
}
</script>
@endsection
