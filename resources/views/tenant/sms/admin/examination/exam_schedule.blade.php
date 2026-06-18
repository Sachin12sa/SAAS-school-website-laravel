@extends('tenant.sms.layouts.app')
@section('style')
    <style>
        .schedule-rule-card .card-header {
            border-bottom: 1px solid rgba(220, 53, 69, .9) !important;
            padding: 10px 12px !important;
        }

        .schedule-rule-card .rule-panel {
            border: 1px solid rgba(148, 163, 184, .35);
            padding: 10px;
        }

        .schedule-rule-card .rule-title,
        .schedule-rule-card .rule-table th {
            color: #f8fafc !important;
            font-size: .76rem;
            font-weight: 700;
        }

        .schedule-rule-card .rule-table th {
            background: rgba(255, 255, 255, .03);
            color: rgba(255, 255, 255, .58) !important;
            padding: 8px 6px;
        }

        .schedule-rule-card .rule-table td {
            padding: 6px;
            vertical-align: middle;
        }

        .schedule-rule-card .form-control,
        .schedule-rule-card .form-select {
            min-height: 30px;
            padding: 4px 8px;
        }

        .schedule-rule-card .input-group-text {
            padding: 4px 8px;
        }

        .schedule-rule-card .compact-subject {
            min-width: 135px;
        }

        .schedule-rule-card .compact-total {
            min-width: 86px;
        }

        .schedule-rule-card .quick-apply-btn,
        .schedule-rule-card .save-schedule-btn {
            min-height: 30px;
            padding: 4px 12px;
        }

        @media (max-width: 991.98px) {
            .schedule-rule-card .rule-table {
                min-width: 1560px;
            }
        }

        .schedule-rule-card .rule-table tr.row-conflict td {
            background: rgba(220, 53, 69, .14) !important;
            box-shadow: inset 3px 0 0 #dc3545;
        }
    </style>
@endsection
@section('content')
    <main class="app-main">

        <div class="app-content-header">
            <div class="container-fluid">

                <div class="d-flex align-items-center justify-content-between mb-3">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
                            style="width:46px;height:46px;font-size:1.4rem;background:rgba(13,110,253,.1);color:#0d6efd;">
                            <i class="bi bi-calendar3-week-fill"></i>
                        </div>
                        <div>
                            <h4 class="mb-0 fw-semibold text-dark">Exam Schedule</h4>
                            <span class="text-muted small">Select an exam &amp; class to view or edit the schedule</span>
                        </div>
                    </div>
                </div>

                {{-- K-12 / HE Tab Switch --}}
                @if($heEnabled ?? false)
                <ul class="nav nav-tabs border-0 mb-0" style="gap:.25rem">
                    <li class="nav-item">
                        <a href="{{ url('admin/examination/exam_schedule') }}"
                           class="nav-link fw-semibold px-4 active"
                           style="background:#fff;border-color:#dee2e6 #dee2e6 #fff;color:#dc3545">
                            <i class="bi bi-building me-1"></i>K-12 Classes
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ url('admin/examination/he_exam_schedule') }}"
                           class="nav-link fw-semibold px-4"
                           style="color:#6c757d">
                            <i class="bi bi-mortarboard me-1"></i>Higher Education
                        </a>
                    </li>
                </ul>
                @endif

                {{-- Filter --}}
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header border-bottom d-flex align-items-center gap-2 py-3">
                        <i class="bi bi-funnel-fill text-primary"></i>
                        <h6 class="mb-0 fw-semibold">Search Exam Schedule</h6>
                    </div>
                    <div class="card-body bg-light bg-opacity-50">
                        <form method="GET" action="{{ url('admin/examination/exam_schedule') }}">
                            <div class="row g-3 align-items-end">

                                <div class="col-md-4">
                                    <label class="form-label fw-semibold small text-secondary">
                                        <i class="bi bi-mortarboard me-1"></i>Exam Name <span class="text-danger">*</span>
                                    </label>
                                    <select name="exam_id" required class="form-select">
                                        <option value="">— Select Exam —</option>
                                        @foreach ($getExam as $exam)
                                            <option {{ request()->get('exam_id') == $exam->id ? 'selected' : '' }}
                                                value="{{ $exam->id }}">{{ $exam->name }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="col-md-3">
                                    <label class="form-label fw-semibold small text-secondary">
                                        <i class="bi bi-building me-1"></i>Class Name
                                    </label>
                                    <select name="class_id" id="tt_class_id" class="form-select getClass">
                                        <option value="">— Select Class —</option>
                                        @foreach ($getClass as $class)
                                            <option value="{{ $class->id }}"
                                                {{ request()->get('class_id') == $class->id ? 'selected' : '' }}>
                                                {{ $class->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                {{-- Section filter — optional, loads on class change --}}
                                <div class="col-md-3">
                                    <label class="form-label fw-semibold small text-secondary">
                                        <i class="bi bi-diagram-3 me-1" style="color:#7c3aed;"></i>Section
                                        <span class="text-muted" style="font-size:.7rem;">(optional)</span>
                                    </label>
                                    <select name="section_id" id="tt_section_id" class="form-select"
                                        {{ !request()->get('class_id') ? 'disabled' : '' }}>
                                        <option value="">— All Sections —</option>
                                        @if (request()->get('class_id'))
                                            @foreach (\App\Models\ClassSectionModel::getSectionsByClass(request()->get('class_id')) as $sec)
                                                <option value="{{ $sec->id }}"
                                                    {{ request()->get('section_id') == $sec->id ? 'selected' : '' }}>
                                                    Section {{ $sec->name }}
                                                </option>
                                            @endforeach
                                        @endif
                                    </select>
                                </div>

                                <div class="col-md-4 d-flex gap-2">
                                    <button type="submit" class="btn btn-primary flex-fill fw-semibold">
                                        <i class="bi bi-search me-1"></i>Search
                                    </button>
                                    <a href="{{ url('admin/examination/exam_schedule') }}"
                                        class="btn btn-outline-secondary flex-fill">
                                        <i class="bi bi-arrow-counterclockwise me-1"></i>Reset
                                    </a>
                                </div>

                            </div>
                        </form>
                    </div>
                </div>

            </div>
        </div>

        <div class="app-content">
            <div class="container-fluid">
                <x-alert />

                @php $selExamCat = $selectedExam->exam_category ?? null; @endphp

                @if (request()->get('exam_id') && $selExamCat === 'combined')
                    <div class="alert alert-info d-flex gap-2 align-items-start">
                        <i class="bi bi-diagram-3-fill mt-1"></i>
                        <div>
                            <div class="fw-semibold">Combined exams don't have their own subject schedule.</div>
                            <div class="small">
                                <strong>{{ $selectedExam->name }}</strong> is a Combined (Weighted) exam — its result is
                                computed from the weightages of its component exams. Build the schedule on each
                                <em>component</em> exam instead; this combined exam simply aggregates their marks.
                            </div>
                        </div>
                    </div>
                @elseif (!empty($getRecord))
                    <form action="{{ url('admin/examination/exam_schedule_insert') }}" method="post" id="scheduleForm">
                        @csrf
                        <input type="hidden" name="exam_id" value="{{ request()->get('exam_id') }}">
                        <input type="hidden" name="class_id" value="{{ request()->get('class_id') }}">
                        <input type="hidden" name="section_id" value="{{ request()->get('section_id') }}">

                        <div class="card border-0 shadow-sm schedule-rule-card">
                            <div class="card-header d-flex align-items-center justify-content-between">
                                <h6 class="mb-0 fw-semibold">
                                    <i class="bi bi-clock-history me-1 text-danger"></i>Add Schedule
                                </h6>
                                <div class="d-flex align-items-center gap-2">
                                    @if (request()->get('exam_id'))
                                        <span class="badge bg-primary bg-opacity-10 text-primary px-3">
                                            <i class="bi bi-mortarboard me-1"></i>
                                            {{ $getExam->firstWhere('id', request()->get('exam_id'))->name ?? '' }}
                                        </span>
                                    @endif
                                    @if (request()->get('class_id'))
                                        <span class="badge bg-info bg-opacity-10 text-info px-3">
                                            <i class="bi bi-building me-1"></i>
                                            {{ $getClass->firstWhere('id', request()->get('class_id'))->name ?? '' }}
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <div class="card-body">
                                <div class="rule-panel mb-4">
                                    <div class="rule-title mb-3">Set Parameters To Quickly Create Schedule</div>
                                    <div class="row g-2 align-items-end">
                                        <div class="col-md-2">
                                            <label class="form-label small mb-1">Starting Date <span class="text-danger">*</span></label>
                                            <input type="date" id="quick_exam_date" class="form-control form-control-sm" value="{{ now()->toDateString() }}">
                                        </div>
                                        <div class="col-md-2">
                                            <label class="form-label small mb-1">Starting Time <span class="text-danger">*</span></label>
                                            <div class="input-group input-group-sm">
                                                <span class="input-group-text"><i class="bi bi-clock"></i></span>
                                                <input type="time" id="quick_start_time" class="form-control" value="{{ now()->format('H:i') }}">
                                            </div>
                                        </div>
                                        <div class="col-md-2">
                                            <label class="form-label small mb-1">Exam Duration (Minutes) <span class="text-danger">*</span></label>
                                            <input type="number" id="quick_duration" class="form-control form-control-sm" min="1" placeholder="Duration">
                                        </div>
                                        <div class="col-md-2">
                                            <label class="form-label small mb-1">Hall Room <span class="text-danger">*</span></label>
                                            <select id="quick_room_number" class="form-select form-select-sm">
                                                <option value="">Not Selected</option>
                                                @foreach (($getHalls ?? collect()) as $hall)
                                                    <option value="{{ $hall->hall_no }}">{{ $hall->hall_no }} ({{ $hall->no_of_seats }})</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-md-2">
                                            <label class="form-label small mb-1" style="color:#2563eb;">Theory <span class="text-danger">*</span></label>
                                            <div class="row g-1">
                                                <div class="col-6"><input type="number" id="quick_theory_full" class="form-control form-control-sm" placeholder="Full Mark"></div>
                                                <div class="col-6"><input type="number" id="quick_theory_pass" class="form-control form-control-sm" placeholder="Pass Mark"></div>
                                            </div>
                                        </div>
                                        <div class="col-md-2">
                                            <label class="form-label small mb-1" style="color:#d97706;">Practical / Internal <span class="text-danger">*</span></label>
                                            <div class="row g-1">
                                                <div class="col-6"><input type="number" id="quick_practical_full" class="form-control form-control-sm" placeholder="Full Mark"></div>
                                                <div class="col-6"><input type="number" id="quick_practical_pass" class="form-control form-control-sm" placeholder="Pass Mark"></div>
                                            </div>
                                        </div>
                                        <div class="col-md-2">
                                            <label class="form-label small mb-1">Subjects / Day</label>
                                            <input type="number" id="quick_subjects_per_day" class="form-control form-control-sm" min="1" value="1">
                                        </div>
                                        <div class="col-md-2">
                                            <label class="form-label small mb-1">Gap (days)</label>
                                            <input type="number" id="quick_gap_days" class="form-control form-control-sm" min="0" value="0">
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-check mt-md-4">
                                                <input class="form-check-input" type="checkbox" id="quick_skip_saturday" checked>
                                                <label class="form-check-label small rule-title" for="quick_skip_saturday">
                                                    Skip Saturdays &amp; holidays
                                                </label>
                                            </div>
                                        </div>
                                        <div class="col-12 mt-2">
                                            <div class="small rule-title mb-2">
                                                <i class="bi bi-info-circle me-1"></i>
                                                Apply spreads subjects across days — e.g. 1 or 2 per day — skipping Saturdays and
                                                school holidays. The weekday shows under each date; holidays/Saturdays are flagged in red.
                                            </div>
                                        </div>
                                        <div class="col-12 text-end mt-2">
                                            <button type="button" id="quick_apply_schedule" class="btn btn-outline-light quick-apply-btn w-100">
                                                <i class="bi bi-magic me-1"></i>Apply &amp; Spread Across Days
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <div id="schedule-conflict-banner" class="alert alert-danger d-none">
                                    <div class="fw-semibold mb-1"><i class="bi bi-exclamation-triangle-fill me-1"></i>Hall clash detected</div>
                                    <ul class="mb-0 ps-3 small" id="schedule-conflict-list"></ul>
                                </div>

                                <div class="table-responsive">
                                    <table class="table table-bordered align-middle mb-0 rule-table">
                                        <thead>
                                            <tr>
                                                <th class="compact-subject">Subject <span class="text-danger">*</span></th>
                                                <th>Date <span class="text-danger">*</span></th>
                                                <th>Starting Time <span class="text-danger">*</span></th>
                                                <th>Ending Time <span class="text-danger">*</span></th>
                                                <th>Hall Room <span class="text-danger">*</span></th>
                                                @if($splitMarks)
                                                    <th colspan="2" class="text-center" style="color:#2563eb;">Theory <small class="d-block fw-normal text-muted" style="font-size:.62rem;">Full / Pass</small></th>
                                                    <th colspan="2" class="text-center" style="color:#d97706;">Practical / Internal <small class="d-block fw-normal text-muted" style="font-size:.62rem;">Full / Pass</small></th>
                                                @else
                                                    <th>Full Marks <span class="text-danger">*</span></th>
                                                    <th>Pass Marks <span class="text-danger">*</span></th>
                                                @endif
                                                <th class="compact-total">Total</th>
                                                <th class="text-center" width="70">Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @php $i = 1; @endphp
                                            @forelse($getRecord as $key => $value)
                                                <tr>
                                                    <td class="compact-subject">
                                                        <span class="small fw-semibold">{{ $value['subject_name'] }}</span>
                                                        <input type="hidden"
                                                            name="schedule[{{ $i }}][subject_id]"
                                                            value="{{ $value['subject_id'] }}">
                                                    </td>
                                                    <td>
                                                        <input type="date" id="date_{{ $i }}"
                                                            class="nepali-date form-control form-control-sm schedule-date"
                                                            name="schedule[{{ $i }}][exam_date]"
                                                            value="{{ $value['exam_date'] }}" style="min-width:150px;">
                                                        <div class="exam-weekday small mt-1" data-weekday-for="date_{{ $i }}"></div>
                                                    </td>
                                                    <td>
                                                        <div class="input-group input-group-sm" style="min-width:170px;">
                                                            <span class="input-group-text"><i class="bi bi-clock"></i></span>
                                                            <input type="time" class="form-control schedule-start-time"
                                                            name="schedule[{{ $i }}][start_time]"
                                                            value="{{ $value['start_time'] }}">
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <div class="input-group input-group-sm" style="min-width:170px;">
                                                            <span class="input-group-text"><i class="bi bi-clock"></i></span>
                                                            <input type="time" class="form-control schedule-end-time"
                                                            name="schedule[{{ $i }}][end_time]"
                                                            value="{{ $value['end_time'] }}">
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <select class="form-select form-select-sm"
                                                            name="schedule[{{ $i }}][room_number]"
                                                            style="min-width:110px;">
                                                            <option value="">Hall</option>
                                                            @foreach (($getHalls ?? collect()) as $hall)
                                                                <option value="{{ $hall->hall_no }}" @selected(($value['room_number'] ?? '') == $hall->hall_no)>
                                                                    {{ $hall->hall_no }} ({{ $hall->no_of_seats }})
                                                                </option>
                                                            @endforeach
                                                            @if (($getHalls ?? collect())->isEmpty() && !empty($value['room_number']))
                                                                <option value="{{ $value['room_number'] }}" selected>{{ $value['room_number'] }}</option>
                                                            @endif
                                                        </select>
                                                    </td>
                                                    @if($splitMarks)
                                                    <td>
                                                        <input type="number"
                                                            class="form-control form-control-sm neb-theory-full"
                                                            name="schedule[{{ $i }}][theory_full_marks]"
                                                            value="{{ $value['theory_full_marks'] ?? 75 }}"
                                                            min="0" placeholder="Theory Full" style="min-width:120px;">
                                                    </td>
                                                    <td>
                                                        <input type="number"
                                                            class="form-control form-control-sm neb-theory-pass"
                                                            name="schedule[{{ $i }}][theory_pass_marks]"
                                                            value="{{ $value['theory_pass_marks'] ?? round(($value['theory_full_marks'] ?? 75) * 0.35, 2) }}"
                                                            min="0" step="0.01" placeholder="Theory Pass"
                                                            style="min-width:120px;">
                                                    </td>
                                                    <td>
                                                        <input type="number"
                                                            class="form-control form-control-sm neb-practical-full"
                                                            name="schedule[{{ $i }}][practical_full_marks]"
                                                            value="{{ $value['practical_full_marks'] ?? 25 }}"
                                                            min="0" placeholder="Internal Full" style="min-width:120px;">
                                                    </td>
                                                    <td>
                                                        <input type="number"
                                                            class="form-control form-control-sm neb-practical-pass"
                                                            name="schedule[{{ $i }}][practical_pass_marks]"
                                                            value="{{ $value['practical_pass_marks'] ?? round(($value['practical_full_marks'] ?? 25) * 0.4, 2) }}"
                                                            min="0" step="0.01" placeholder="Internal Pass"
                                                            style="min-width:120px;">
                                                    </td>
                                                    @else
                                                    {{-- Single Full/Pass (non-NEB grading). Maps to theory_*; practical kept 0. --}}
                                                    @php
                                                        $singleFull = $value['full_mark'] ?? (($value['theory_full_marks'] ?? 75) + ($value['practical_full_marks'] ?? 25));
                                                        $singlePass = $value['passing_mark'] ?? round($singleFull * 0.4);
                                                    @endphp
                                                    <td>
                                                        <input type="number"
                                                            class="form-control form-control-sm neb-theory-full"
                                                            name="schedule[{{ $i }}][theory_full_marks]"
                                                            value="{{ $singleFull }}"
                                                            min="0" placeholder="Full Mark" style="min-width:120px;">
                                                        <input type="hidden" name="schedule[{{ $i }}][practical_full_marks]" value="0">
                                                    </td>
                                                    <td>
                                                        <input type="number"
                                                            class="form-control form-control-sm neb-theory-pass"
                                                            name="schedule[{{ $i }}][theory_pass_marks]"
                                                            value="{{ $singlePass }}"
                                                            min="0" step="0.01" placeholder="Pass Mark" style="min-width:120px;">
                                                        <input type="hidden" name="schedule[{{ $i }}][practical_pass_marks]" value="0">
                                                    </td>
                                                    @endif
                                                    <td>
                                                        <span class="badge bg-primary bg-opacity-10 text-primary neb-total-full">
                                                            {{ ($value['theory_full_marks'] ?? 75) + ($value['practical_full_marks'] ?? 25) }}
                                                        </span>
                                                        <div class="text-muted" style="font-size:.68rem;">
                                                            Combined pass
                                                            {{ ceil(($value['theory_pass_marks'] ?? ($value['theory_full_marks'] ?? 75) * 0.35) + ($value['practical_pass_marks'] ?? ($value['practical_full_marks'] ?? 25) * 0.4)) }}
                                                        </div>
                                                    </td>
                                                    <td class="text-center">
                                                        @if (!empty($value['id']))
                                                            <a href="{{ url('admin/examination/exam_schedule/delete/' . $value['id']) }}"
                                                                class="btn btn-sm btn-outline-danger px-2"
                                                                onclick="return confirm('Delete this schedule entry?')">
                                                                <i class="bi bi-trash3-fill"></i>
                                                            </a>
                                                        @else
                                                            <span class="text-muted small">—</span>
                                                        @endif
                                                    </td>
                                                </tr>
                                                @php $i++; @endphp
                                            @empty
                                                <tr>
                                                    <td colspan="11" class="text-center py-5">
                                                        <i class="bi bi-calendar-x d-block mb-2 text-muted"
                                                            style="font-size:2.5rem;opacity:.3;"></i>
                                                        <div class="fw-semibold small text-muted">No active result-calculated subjects found for
                                                            this class/section</div>
                                                        <div class="text-muted" style="font-size:.78rem;">Make sure
                                                            subjects are active, assigned, and Calculate marks in result is Yes.</div>
                                                    </td>
                                                </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            @if (count($getRecord) > 0)
                                <div class="card-footer border-top d-flex justify-content-end py-3">
                                    <button type="submit" class="btn btn-outline-light save-schedule-btn px-5 fw-semibold">
                                        <i class="bi bi-plus-circle-fill me-2"></i>Save
                                    </button>
                                </div>
                            @endif
                        </div>
                    </form>
                @endif

            </div>
        </div>

    </main>
@endsection

@section('script')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            var dateInputs = document.querySelectorAll('.nepali-date');
            dateInputs.forEach(function(input) {
                input.NepaliDatePicker({
                    ndpYear: true,
                    ndpMonth: true,
                    readOnlyInput: true
                });
            });
        });

        $(document).ready(function() {

            $('#tt_class_id').on('change', function() {
                const classId = $(this).val();
                const $section = $('#tt_section_id');
                $section.html('<option value="">Loading…</option>').prop('disabled', true);
                if (!classId) {
                    $section.html('<option value="">— All Sections —</option>').prop('disabled', true);
                    return;
                }
                $.get('{{ route('admin.examination.ajax.sections') }}', { class_id: classId }, function(rows) {
                    let html = '<option value="">— All Sections —</option>';
                    rows.forEach(row => html += `<option value="${row.id}">Section ${row.name}</option>`);
                    $section.html(html).prop('disabled', false);
                }).fail(function() {
                    $section.html('<option value="">Failed to load sections</option>').prop('disabled', false);
                });
            });

            const tidy = (number) => {
                const fixed = Number(number || 0).toFixed(2);
                return fixed.replace(/\.?0+$/, '');
            };

            function refreshNebTotals() {
                $('.neb-theory-full').each(function() {
                    const row = $(this).closest('tr');
                    const theory = parseFloat(row.find('.neb-theory-full').val() || 0);
                    const practical = parseFloat(row.find('.neb-practical-full').val() || 0);
                    if (!row.find('.neb-theory-pass').is(':focus')) {
                        row.find('.neb-theory-pass').val(tidy(theory * .35));
                    }
                    if (!row.find('.neb-practical-pass').is(':focus')) {
                        row.find('.neb-practical-pass').val(tidy(practical * .40));
                    }
                    const theoryPass = parseFloat(row.find('.neb-theory-pass').val() || 0);
                    const practicalPass = parseFloat(row.find('.neb-practical-pass').val() || 0);
                    row.find('.neb-total-full').text(tidy(theory + practical));
                    row.find('.neb-total-full').siblings('.text-muted').html(
                        'Combined pass ' + Math.ceil(theoryPass + practicalPass)
                    );
                });
            }

            $(document).on('input', '.neb-theory-full,.neb-practical-full,.neb-theory-pass,.neb-practical-pass',
                refreshNebTotals);

            function addMinutes(time, minutes) {
                if (!time || !minutes) return '';
                const parts = time.split(':').map(Number);
                const date = new Date();
                date.setHours(parts[0] || 0, parts[1] || 0, 0, 0);
                date.setMinutes(date.getMinutes() + Number(minutes || 0));
                return String(date.getHours()).padStart(2, '0') + ':' + String(date.getMinutes()).padStart(2, '0');
            }

            // ── Holidays + weekday display + spread-across-days scheduling ─────
            const HOLIDAYS = new Set(@json($holidays ?? []));
            const WD = ['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'];
            const pad = (n) => String(n).padStart(2, '0');
            const toISO = (d) => d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate());
            const parseISO = (s) => {
                if (!s) return null;
                const p = String(s).split('-').map(Number);
                return p.length === 3 ? new Date(p[0], p[1] - 1, p[2]) : null;
            };
            const addDays = (d, n) => { const x = new Date(d); x.setDate(x.getDate() + n); return x; };

            // A day is unavailable for exams if it's Saturday (when skipping) or a holiday.
            function isOff(d, skipSat) {
                if (skipSat && d.getDay() === 6) return true;   // 6 = Saturday (Nepal weekend)
                return HOLIDAYS.has(toISO(d));
            }
            function nextValidDay(d, skipSat) {
                let guard = 0;
                while (isOff(d, skipSat) && guard++ < 400) d = addDays(d, 1);
                return d;
            }

            function paintWeekday(input) {
                const $i = $(input);
                const label = $('[data-weekday-for="' + $i.attr('id') + '"]');
                if (!label.length) return;
                const d = parseISO($i.val());
                if (!d) { label.text('').removeClass('text-danger text-muted'); return; }
                const sat = d.getDay() === 6;
                const holiday = HOLIDAYS.has(toISO(d));
                let text = WD[d.getDay()];
                if (holiday) text += ' · Holiday';
                else if (sat) text += ' · Weekend';
                label.text(text)
                     .toggleClass('text-danger', sat || holiday)
                     .toggleClass('text-muted', !(sat || holiday));
            }
            function paintAllWeekdays() { $('.schedule-date').each(function() { paintWeekday(this); }); }

            $(document).on('change', '.schedule-date', function() { paintWeekday(this); });
            paintAllWeekdays();

            $('#quick_apply_schedule').on('click', function() {
                const start = $('#quick_start_time').val();
                const duration = $('#quick_duration').val();
                const end = addMinutes(start, duration);
                const room = $('#quick_room_number').val();
                const practicalFull = $('#quick_practical_full').val();
                const practicalPass = $('#quick_practical_pass').val();
                const theoryFull = $('#quick_theory_full').val();
                const theoryPass = $('#quick_theory_pass').val();

                const perDay  = Math.max(1, parseInt($('#quick_subjects_per_day').val() || '1', 10));
                const gap     = Math.max(0, parseInt($('#quick_gap_days').val() || '0', 10));
                const skipSat = $('#quick_skip_saturday').is(':checked');

                let cur = parseISO($('#quick_exam_date').val());
                if (!cur) { alert('Please choose a valid starting date.'); return; }
                cur = nextValidDay(cur, skipSat);   // start can't land on a holiday/Saturday

                let placedToday = 0;
                $('.rule-table tbody tr').each(function() {
                    const row = $(this);
                    if (!row.find('.schedule-date').length) return;   // skip the empty-state row

                    row.find('.schedule-date').val(toISO(cur));
                    if (start) row.find('.schedule-start-time').val(start);
                    if (end) row.find('.schedule-end-time').val(end);
                    if (room) row.find('select[name*="[room_number]"]').val(room);
                    if (practicalFull) row.find('.neb-practical-full').val(practicalFull);
                    if (practicalPass) row.find('.neb-practical-pass').val(practicalPass);
                    if (theoryFull) row.find('.neb-theory-full').val(theoryFull);
                    if (theoryPass) row.find('.neb-theory-pass').val(theoryPass);

                    if (++placedToday >= perDay) {        // day full → jump to next valid exam day
                        placedToday = 0;
                        cur = nextValidDay(addDays(cur, 1 + gap), skipSat);
                    }
                });

                paintAllWeekdays();
                refreshNebTotals();
                checkConflicts();
            });

            // ── Hall clash detection: same room + date + overlapping time ─────
            function timeOverlap(s1, e1, s2, e2) {
                return s1 && e1 && s2 && e2 && s1 < e2 && e1 > s2;
            }

            function checkConflicts() {
                const rows = [];
                $('.rule-table tbody tr').each(function() {
                    const $r = $(this);
                    if (!$r.find('.schedule-date').length) return;
                    rows.push({
                        $row: $r,
                        subject: ($r.find('.compact-subject .fw-semibold').text() || 'Subject').trim(),
                        room: ($r.find('select[name*="[room_number]"]').val() || '').trim(),
                        date: $r.find('.schedule-date').val(),
                        start: $r.find('.schedule-start-time').val(),
                        end: $r.find('.schedule-end-time').val(),
                    });
                });

                rows.forEach(r => r.$row.removeClass('row-conflict'));
                const messages = [];
                for (let i = 0; i < rows.length; i++) {
                    for (let j = i + 1; j < rows.length; j++) {
                        const a = rows[i], b = rows[j];
                        if (a.room && a.room === b.room && a.date && a.date === b.date
                            && timeOverlap(a.start, a.end, b.start, b.end)) {
                            a.$row.addClass('row-conflict');
                            b.$row.addClass('row-conflict');
                            messages.push('Room ' + a.room + ' on ' + a.date + ': ' + a.subject +
                                ' (' + a.start + '–' + a.end + ') clashes with ' + b.subject +
                                ' (' + b.start + '–' + b.end + ').');
                        }
                    }
                }

                const $banner = $('#schedule-conflict-banner');
                if (messages.length) {
                    $('#schedule-conflict-list').html(messages.map(m => '<li>' + m + '</li>').join(''));
                    $banner.removeClass('d-none');
                } else {
                    $banner.addClass('d-none');
                }
                return messages.length === 0;
            }

            $(document).on('change input',
                '.schedule-date,.schedule-start-time,.schedule-end-time,select[name*="[room_number]"]',
                checkConflicts);
            checkConflicts();

            $('#scheduleForm').on('submit', function(e) {
                if (!checkConflicts()) {
                    // Warn, but let the admin save anyway (some courses legitimately
                    // run 2 subjects a day). Confirm to proceed, then tell the server.
                    const proceed = confirm('Hall clash detected (highlighted in red). Some schedules legitimately do this — save anyway?');
                    if (!proceed) {
                        e.preventDefault();
                        document.getElementById('schedule-conflict-banner')
                            ?.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        return;
                    }
                    if (!document.getElementById('allow_conflicts_flag')) {
                        $('#scheduleForm').append('<input type="hidden" id="allow_conflicts_flag" name="allow_conflicts" value="1">');
                    }
                }
            });

        });
    </script>
@endsection
