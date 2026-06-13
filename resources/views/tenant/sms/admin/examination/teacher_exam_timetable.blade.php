@extends('tenant.sms.layouts.app')

@section('page-title', $header_title ?? 'My Exam Timetable')

@section('style')
<style>
    .texam-workspace {
        --texam-ink: #132033;
        --texam-muted: #64748b;
        --texam-panel: rgba(255,255,255,.82);
        --texam-border: rgba(148,163,184,.25);
    }
    html.dark .texam-workspace {
        --texam-ink: #eef5ff;
        --texam-muted: #94a3b8;
        --texam-panel: rgba(15,23,42,.82);
        --texam-border: rgba(148,163,184,.18);
    }
    .texam-class-card {
        background: var(--texam-panel);
        border: 1px solid var(--texam-border);
        border-radius: 18px;
        box-shadow: 0 6px 24px rgba(15,23,42,.09);
        backdrop-filter: blur(14px);
        -webkit-backdrop-filter: blur(14px);
        overflow: hidden;
        margin-bottom: 24px;
    }
    .texam-class-header {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 14px 20px;
        background: rgba(29,78,216,.06);
        border-bottom: 1px solid var(--texam-border);
    }
    html.dark .texam-class-header { background: rgba(29,78,216,.14); }
    .texam-class-name {
        font-size: .95rem;
        font-weight: 800;
        color: var(--texam-ink);
        margin: 0;
    }
    .texam-exam-block {
        border-bottom: 1px solid var(--texam-border);
    }
    .texam-exam-block:last-child { border-bottom: none; }
    .texam-exam-sub-header {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 10px 20px;
        background: rgba(13,148,136,.05);
        border-bottom: 1px solid var(--texam-border);
        font-size: .85rem;
        font-weight: 800;
        color: var(--texam-ink);
    }
    html.dark .texam-exam-sub-header { background: rgba(13,148,136,.10); }
    .texam-empty {
        border: 1px dashed var(--texam-border);
        border-radius: 14px;
        padding: 36px;
        text-align: center;
        color: var(--texam-muted);
        font-weight: 700;
        font-size: .88rem;
    }
    .texam-empty i { font-size: 2.2rem; display: block; margin-bottom: 10px; opacity: .3; }
</style>
@endsection

@section('content')
<main class="app-main texam-workspace">

    <div class="app-content-header">
        <div class="container-fluid">
            <div class="row align-items-center mb-4">
                <div class="col-sm-6">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-3 bg-primary bg-opacity-10 text-primary d-flex align-items-center
                             justify-content-center flex-shrink-0"
                             style="width:46px;height:46px;font-size:1.4rem;">
                            <i class="bi bi-calendar2-check-fill"></i>
                        </div>
                        <div>
                            <h4 class="mb-0 fw-semibold text-dark">{{ $header_title ?? 'My Exam Timetable' }}</h4>
                            <span class="text-muted small">Exam schedules for your assigned classes</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="app-content">
        <div class="container-fluid">
            <x-alert />

            @if (empty($getRecord))
                <div class="texam-empty">
                    <i class="bi bi-calendar3-week"></i>
                    No exam timetable has been scheduled for your classes yet.
                </div>
            @else
                @foreach ($getRecord as $classData)
                    <div class="texam-class-card">
                        {{-- Class header --}}
                        <div class="texam-class-header">
                            <div class="rounded-2 bg-primary bg-opacity-10 text-primary d-flex align-items-center
                                 justify-content-center flex-shrink-0"
                                 style="width:34px;height:34px;font-size:.95rem;">
                                <i class="bi bi-mortarboard-fill"></i>
                            </div>
                            <h5 class="texam-class-name">{{ $classData['class_name'] }}</h5>
                        </div>

                        @if (empty($classData['exams']))
                            <div class="p-4 text-center text-muted small fw-semibold">
                                No exams scheduled for this class.
                            </div>
                        @else
                            @foreach ($classData['exams'] as $exam)
                                <div class="texam-exam-block">
                                    {{-- Exam name sub-header --}}
                                    <div class="texam-exam-sub-header">
                                        <i class="bi bi-award-fill text-success"></i>
                                        {{ $exam['exam_name'] }}
                                        <span class="badge bg-success bg-opacity-10 text-success ms-auto"
                                              style="font-size:.72rem;">
                                            {{ count($exam['subject'] ?? []) }} subject(s)
                                        </span>
                                    </div>

                                    @if (empty($exam['subject']))
                                        <div class="px-4 py-3 text-muted small fw-semibold">
                                            No subjects scheduled for this exam.
                                        </div>
                                    @else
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
                                                    @foreach ($exam['subject'] as $subject)
                                                        @php
                                                            $examDate = \Carbon\Carbon::parse($subject['exam_date']);
                                                            $isPast   = $examDate->isPast();
                                                            $isToday  = $examDate->isToday();
                                                        @endphp
                                                        <tr class="{{ $isToday ? 'table-warning' : '' }}">
                                                            <td class="ps-4">
                                                                <div class="fw-semibold small text-dark">
                                                                    {{ $subject['subject_name'] }}
                                                                </div>
                                                            </td>
                                                            <td>
                                                                <span class="badge bg-secondary bg-opacity-10 text-secondary">
                                                                    {{ bs_date($examDate, 'd M Y') }}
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
                                                                {{ date('h:i A', strtotime($subject['start_time'])) }}
                                                                –
                                                                {{ date('h:i A', strtotime($subject['end_time'])) }}
                                                            </td>
                                                            <td>
                                                                <span class="badge bg-info bg-opacity-10 text-info px-2">
                                                                    {{ $subject['room_number'] ?: '—' }}
                                                                </span>
                                                            </td>
                                                            <td class="fw-semibold small text-dark">
                                                                {{ $subject['full_mark'] }}
                                                            </td>
                                                            <td class="pe-4 text-muted small">
                                                                {{ $subject['passing_mark'] }}
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    @endif
                                </div>{{-- end exam block --}}
                            @endforeach
                        @endif
                    </div>{{-- end class card --}}
                @endforeach
            @endif

        </div>
    </div>
</main>
@endsection
