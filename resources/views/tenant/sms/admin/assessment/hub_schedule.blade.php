@extends('tenant.sms.layouts.app')

@section('style')
<style>
    .hb-card { border:1px solid var(--as-border); border-radius:10px; background:var(--as-card); margin-bottom:.75rem; }
    .hb-head { padding:.55rem .9rem; border-bottom:1px solid var(--as-border-soft); font-size:.78rem;
               font-weight:700; letter-spacing:.02em; color:var(--as-info); background:var(--as-info-bg); }
    .hb-row  { font-size:.83rem; padding:.5rem .9rem; border-bottom:1px solid var(--as-sunken); }
    .hb-row:last-child { border-bottom:0; }
    .hb-meta { font-size:.7rem; color:var(--as-muted); }
    .hb-empty { font-size:.82rem; color:var(--as-muted); padding:1.5rem; text-align:center; }
</style>
@endsection

@section('content')
<main class="app-main">
    <div class="app-content-header">
        <div class="container-fluid">
            <div class="row align-items-center mb-4">
                <div class="col-sm-6">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-3 bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center flex-shrink-0"
                             style="width:46px;height:46px;font-size:1.4rem;">
                            <i class="bi bi-calendar-week-fill"></i>
                        </div>
                        <div>
                            <h4 class="mb-0 fw-semibold vs-page-title">Exam Schedule</h4>
                            <span class="text-muted small">Every upcoming sitting across all assessments, soonest first</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="app-content">
        <div class="container-fluid">

    {{-- Scheduling starts here: pick the exam and the class, land on that
         class's subjects with their dates. A coordinator builds Class 10's
         routine, not "the exam's" routine — the union of every class's papers
         is not a thing anybody schedules. --}}
    <x-exam.selector
        :action="route('admin.assessment.schedule.hub')"
        :assessments="$assessments"
        :classes="$classes"
        title="Build a Routine"
        load-text="Open Routine" />

    {{-- The work queue: exams with papers but no routine yet. --}}
    @if ($unscheduled->isNotEmpty())
        <div class="hb-card border-warning">
            <div class="hb-head" style="background:var(--as-warn-bg);color:var(--as-warn);">
                {{ $unscheduled->count() }} assessment(s) have subjects but no routine
            </div>
            @foreach ($unscheduled as $assessment)
                <div class="hb-row d-flex justify-content-between align-items-center gap-2">
                    <div>
                        <a href="{{ route('admin.assessment.show', $assessment->id) }}" class="text-decoration-none">{{ $assessment->name }}</a>
                        <div class="hb-meta">{{ $assessment->typeLabel() }} &middot; {{ $assessment->subjects_count }} subject(s)</div>
                    </div>
                    <a href="{{ route('admin.assessment.schedule', $assessment->id) }}"
                       class="btn btn-sm btn-outline-primary py-0">Build routine</a>
                </div>
            @endforeach
        </div>
    @endif

    @forelse ($days as $date => $sessions)
        <div class="hb-card">
            {{-- Nepali date: schools publish routines in B.S. --}}
            <div class="hb-head">@bsDate($date, 'd M Y') <span class="hb-meta">({{ \Carbon\Carbon::parse($date)->format('D, d M Y') }})</span></div>
            @foreach ($sessions as $session)
                <div class="hb-row d-flex justify-content-between align-items-center gap-2">
                    <div>
                        <span class="fw-semibold">
                            {{ $session->assessmentSubject->subject->name ?? 'Subject' }}
                        </span>
                        <div class="hb-meta">
                            <a href="{{ route('admin.assessment.show', $session->assessment_id) }}" class="text-decoration-none">
                                {{ $session->assessment->name ?? 'Assessment' }}
                            </a>
                            @if ($session->hall) &middot; {{ $session->hall->hall_no }} @endif
                            @if ($session->invigilator)
                                &middot; {{ trim($session->invigilator->name.' '.$session->invigilator->last_name) }}
                            @else
                                &middot; <span class="text-warning">no invigilator</span>
                            @endif
                        </div>
                    </div>
                    <div class="text-end">
                        <div class="fw-semibold">{{ substr($session->starts_at, 0, 5) }}–{{ substr($session->ends_at, 0, 5) }}</div>
                        <a href="{{ route('admin.assessment.schedule', $session->assessment_id) }}" class="hb-meta text-decoration-none">edit routine</a>
                    </div>
                </div>
            @endforeach
        </div>
    @empty
        <div class="hb-card"><div class="hb-empty">Nothing scheduled from today onwards.</div></div>
    @endforelse

        </div>
    </div>
</main>
@endsection
