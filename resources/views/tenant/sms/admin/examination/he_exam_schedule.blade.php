@extends('tenant.sms.layouts.app')

@section('style')
<style>
    .he-schedule-card .card-header {
        border-bottom: 1px solid rgba(139,92,246,.6) !important;
        padding: 10px 12px !important;
    }
    .he-schedule-card .rule-panel {
        border: 1px solid rgba(148,163,184,.35);
        padding: 10px;
    }
    .he-schedule-card .rule-title,
    .he-schedule-card .rule-table th {
        color: #f8fafc !important;
        font-size: .76rem;
        font-weight: 700;
    }
    .he-schedule-card .rule-table th {
        background: rgba(255,255,255,.03);
        color: rgba(255,255,255,.58) !important;
        padding: 8px 6px;
    }
    .he-schedule-card .rule-table td {
        padding: 6px;
        vertical-align: middle;
    }
    .he-schedule-card .form-control,
    .he-schedule-card .form-select {
        min-height: 30px;
        padding: 4px 8px;
    }
    .he-schedule-card .input-group-text {
        padding: 4px 8px;
    }
    .he-schedule-card .compact-subject { min-width: 145px; }
    .he-schedule-card .compact-total  { min-width: 86px; }
    .he-schedule-card .quick-apply-btn,
    .he-schedule-card .save-schedule-btn {
        min-height: 30px;
        padding: 4px 12px;
    }
    @media (max-width: 991.98px) {
        .he-schedule-card .rule-table { min-width: 1600px; }
    }
</style>
@endsection

@section('content')
<main class="app-main">

    {{-- Header --}}
    <div class="app-content-header">
        <div class="container-fluid">

            <div class="d-flex align-items-center justify-content-between mb-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
                         style="width:46px;height:46px;font-size:1.4rem;background:rgba(139,92,246,.1);color:#8b5cf6;">
                        <i class="bi bi-calendar3-week-fill"></i>
                    </div>
                    <div>
                        <h4 class="mb-0 fw-semibold text-dark">Exam Schedule</h4>
                        <span class="text-muted small">Higher Education — select exam, program level &amp; batch to manage schedule</span>
                    </div>
                </div>
                <a href="{{ route('admin.examination.schedule.list') }}" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-arrow-left me-1"></i>Schedule List
                </a>
            </div>

            {{-- K-12 / HE Tab Switch --}}
            <ul class="nav nav-tabs border-0 mb-0" style="gap:.25rem">
                <li class="nav-item">
                    <a href="{{ url('admin/examination/exam_schedule') }}"
                       class="nav-link fw-semibold px-4"
                       style="color:#6c757d">
                        <i class="bi bi-building me-1"></i>K-12 Classes
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ url('admin/examination/he_exam_schedule') }}"
                       class="nav-link fw-semibold px-4 active"
                       style="background:#fff;border-color:#dee2e6 #dee2e6 #fff;color:#8b5cf6">
                        <i class="bi bi-mortarboard me-1"></i>Higher Education
                    </a>
                </li>
            </ul>

            {{-- Filter --}}
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header border-bottom d-flex align-items-center gap-2 py-3">
                    <i class="bi bi-funnel-fill" style="color:#8b5cf6"></i>
                    <h6 class="mb-0 fw-semibold">Search HE Exam Schedule</h6>
                </div>
                <div class="card-body bg-light bg-opacity-50">
                    <form method="GET" action="{{ url('admin/examination/he_exam_schedule') }}">
                        <div class="row g-3 align-items-end">

                            <div class="col-md-3">
                                <label class="form-label fw-semibold small text-secondary">
                                    <i class="bi bi-mortarboard me-1"></i>Exam <span class="text-danger">*</span>
                                </label>
                                <select name="exam_id" required class="form-select">
                                    <option value="">— Select Exam —</option>
                                    @foreach($getExam as $exam)
                                        <option value="{{ $exam->id }}" {{ request('exam_id') == $exam->id ? 'selected' : '' }}>
                                            {{ $exam->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label fw-semibold small text-secondary">
                                    <i class="bi bi-mortarboard-fill me-1" style="color:#8b5cf6"></i>Program <span class="text-danger">*</span>
                                </label>
                                <select name="program_id" id="he_prog_id" required class="form-select">
                                    <option value="">— Select Program —</option>
                                    @foreach($programs as $prog)
                                        <option value="{{ $prog->id }}" {{ request('program_id') == $prog->id ? 'selected' : '' }}>
                                            {{ $prog->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-2">
                                <label class="form-label fw-semibold small text-secondary">
                                    <i class="bi bi-layers me-1"></i>Level <span class="text-danger">*</span>
                                </label>
                                <select name="level_id" id="he_level_id" required class="form-select"
                                        {{ $levels->isEmpty() ? 'disabled' : '' }}>
                                    <option value="">— Select Level —</option>
                                    @foreach($levels as $level)
                                        <option value="{{ $level->id }}" {{ request('level_id') == $level->id ? 'selected' : '' }}>
                                            {{ $level->label }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-2">
                                <label class="form-label fw-semibold small text-secondary">
                                    <i class="bi bi-calendar3 me-1"></i>Batch
                                    <span class="text-muted" style="font-size:.7rem">(optional)</span>
                                </label>
                                <select name="batch_id" id="he_batch_id" class="form-select"
                                        {{ $batches->isEmpty() ? 'disabled' : '' }}>
                                    <option value="">— All Batches —</option>
                                    @foreach($batches as $batch)
                                        <option value="{{ $batch->id }}" {{ request('batch_id') == $batch->id ? 'selected' : '' }}>
                                            {{ $batch->name ?? $batch->start_year }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-2 d-flex gap-2">
                                <button type="submit" class="btn btn-primary flex-fill fw-semibold">
                                    <i class="bi bi-search me-1"></i>Load
                                </button>
                                <a href="{{ url('admin/examination/he_exam_schedule') }}"
                                   class="btn btn-outline-secondary flex-fill">
                                    <i class="bi bi-arrow-counterclockwise"></i>
                                </a>
                            </div>

                        </div>
                    </form>
                </div>
            </div>

        </div>
    </div>

    {{-- Schedule Table --}}
    <div class="app-content">
        <div class="container-fluid">
            <x-alert />

            @if(!empty($getRecord))
                <form action="{{ url('admin/examination/he_exam_schedule_insert') }}" method="POST">
                    @csrf
                    <input type="hidden" name="exam_id"   value="{{ request('exam_id') }}">
                    <input type="hidden" name="level_id"  value="{{ request('level_id') }}">
                    <input type="hidden" name="batch_id"  value="{{ request('batch_id') }}">

                    <div class="card border-0 shadow-sm he-schedule-card">
                        <div class="card-header d-flex align-items-center justify-content-between">
                            <h6 class="mb-0 fw-semibold">
                                <i class="bi bi-clock-history me-1 text-warning"></i>Schedule Subjects
                            </h6>
                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                @if(request('exam_id'))
                                    <span class="badge bg-primary bg-opacity-10 text-primary px-3">
                                        <i class="bi bi-journal me-1"></i>
                                        {{ $getExam->firstWhere('id', request('exam_id'))?->name ?? '' }}
                                    </span>
                                @endif
                                @if(request('level_id'))
                                    <span class="badge px-3" style="background:rgba(139,92,246,.15);color:#8b5cf6">
                                        <i class="bi bi-layers me-1"></i>
                                        {{ $levels->firstWhere('id', request('level_id'))?->label ?? '' }}
                                    </span>
                                @endif
                                @if(request('batch_id'))
                                    <span class="badge bg-info bg-opacity-10 text-info px-3">
                                        <i class="bi bi-calendar3 me-1"></i>
                                        {{ $batches->firstWhere('id', request('batch_id'))?->name ?? $batches->firstWhere('id', request('batch_id'))?->start_year ?? '' }}
                                    </span>
                                @endif
                            </div>
                        </div>

                        <div class="card-body">

                            {{-- Quick Apply Panel --}}
                            <div class="rule-panel mb-4">
                                <div class="rule-title mb-3">Quick Apply — Set Parameters for All Subjects</div>
                                <div class="row g-2 align-items-end">
                                    <div class="col-md-2">
                                        <label class="form-label small mb-1">Starting Date</label>
                                        <input type="date" id="he_quick_exam_date" class="form-control form-control-sm"
                                               value="{{ now()->toDateString() }}">
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label small mb-1">Starting Time</label>
                                        <div class="input-group input-group-sm">
                                            <span class="input-group-text"><i class="bi bi-clock"></i></span>
                                            <input type="time" id="he_quick_start" class="form-control"
                                                   value="{{ now()->format('H:i') }}">
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label small mb-1">Duration (min)</label>
                                        <input type="number" id="he_quick_duration" class="form-control form-control-sm"
                                               min="1" placeholder="e.g. 180">
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label small mb-1">Hall Room</label>
                                        <select id="he_quick_room" class="form-select form-select-sm">
                                            <option value="">Not Selected</option>
                                            @foreach(($getHalls ?? collect()) as $hall)
                                                <option value="{{ $hall->hall_no }}">{{ $hall->hall_no }} ({{ $hall->no_of_seats }})</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label small mb-1">Theory (Full / Pass)</label>
                                        <div class="row g-1">
                                            <div class="col-6">
                                                <input type="number" id="he_quick_theory_full" class="form-control form-control-sm"
                                                       placeholder="Full" min="0">
                                            </div>
                                            <div class="col-6">
                                                <input type="number" id="he_quick_theory_pass" class="form-control form-control-sm"
                                                       placeholder="Pass" min="0">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label small mb-1">Practical (Full / Pass)</label>
                                        <div class="row g-1">
                                            <div class="col-6">
                                                <input type="number" id="he_quick_prac_full" class="form-control form-control-sm"
                                                       placeholder="Full" min="0">
                                            </div>
                                            <div class="col-6">
                                                <input type="number" id="he_quick_prac_pass" class="form-control form-control-sm"
                                                       placeholder="Pass" min="0">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-12 text-end mt-3">
                                        <button type="button" id="he_quick_apply" class="btn btn-outline-light quick-apply-btn w-100">
                                            <i class="bi bi-plus-circle-fill me-1"></i>Apply to All
                                        </button>
                                    </div>
                                </div>
                            </div>

                            {{-- Schedule Table --}}
                            <div class="table-responsive">
                                <table class="table table-bordered align-middle mb-0 rule-table">
                                    <thead>
                                        <tr>
                                            <th class="compact-subject">Subject</th>
                                            <th style="min-width:55px">Credit</th>
                                            <th>Date <span class="text-danger">*</span></th>
                                            <th>Start Time</th>
                                            <th>End Time</th>
                                            <th>Hall Room</th>
                                            <th colspan="2">Theory (Full / Pass)</th>
                                            <th colspan="2">Practical (Full / Pass)</th>
                                            <th class="compact-total">Total</th>
                                            <th class="text-center" width="70">Del</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @php $i = 1; @endphp
                                        @forelse($getRecord as $value)
                                        <tr>
                                            <td class="compact-subject">
                                                <span class="small fw-semibold">{{ $value['subject_name'] }}</span>
                                                @if(!empty($value['subject_type']) && $value['subject_type'] !== 'core')
                                                    <span class="badge bg-info bg-opacity-10 text-info ms-1" style="font-size:.65rem">
                                                        {{ ucfirst($value['subject_type']) }}
                                                    </span>
                                                @endif
                                                <input type="hidden" name="schedule[{{ $i }}][subject_id]"
                                                       value="{{ $value['subject_id'] }}">
                                            </td>
                                            <td>
                                                <span class="badge bg-secondary bg-opacity-10 text-secondary">
                                                    {{ $value['credit_hour'] ?? '—' }}
                                                </span>
                                            </td>
                                            <td>
                                                <input type="date" id="he_date_{{ $i }}"
                                                       class="he-nepali-date form-control form-control-sm"
                                                       name="schedule[{{ $i }}][exam_date]"
                                                       value="{{ $value['exam_date'] ? (is_object($value['exam_date']) ? $value['exam_date']->format('Y-m-d') : $value['exam_date']) : '' }}"
                                                       style="min-width:150px;">
                                            </td>
                                            <td>
                                                <div class="input-group input-group-sm" style="min-width:150px;">
                                                    <span class="input-group-text"><i class="bi bi-clock"></i></span>
                                                    <input type="time" class="form-control he-start-time"
                                                           name="schedule[{{ $i }}][start_time]"
                                                           value="{{ $value['start_time'] }}">
                                                </div>
                                            </td>
                                            <td>
                                                <div class="input-group input-group-sm" style="min-width:150px;">
                                                    <span class="input-group-text"><i class="bi bi-clock"></i></span>
                                                    <input type="time" class="form-control he-end-time"
                                                           name="schedule[{{ $i }}][end_time]"
                                                           value="{{ $value['end_time'] }}">
                                                </div>
                                            </td>
                                            <td>
                                                <select class="form-select form-select-sm"
                                                        name="schedule[{{ $i }}][room_number]"
                                                        style="min-width:110px;">
                                                    <option value="">Hall</option>
                                                    @foreach(($getHalls ?? collect()) as $hall)
                                                        <option value="{{ $hall->hall_no }}"
                                                                @selected(($value['room_number'] ?? '') == $hall->hall_no)>
                                                            {{ $hall->hall_no }} ({{ $hall->no_of_seats }})
                                                        </option>
                                                    @endforeach
                                                    @if(($getHalls ?? collect())->isEmpty() && !empty($value['room_number']))
                                                        <option value="{{ $value['room_number'] }}" selected>{{ $value['room_number'] }}</option>
                                                    @endif
                                                </select>
                                            </td>
                                            <td>
                                                <input type="number"
                                                       class="form-control form-control-sm he-theory-full"
                                                       name="schedule[{{ $i }}][theory_full_marks]"
                                                       value="{{ $value['theory_full_marks'] ?? 60 }}"
                                                       min="0" placeholder="Full" style="min-width:90px;">
                                            </td>
                                            <td>
                                                <input type="number"
                                                       class="form-control form-control-sm he-theory-pass"
                                                       name="schedule[{{ $i }}][theory_pass_marks]"
                                                       value="{{ $value['theory_pass_marks'] ?? round(($value['theory_full_marks'] ?? 60) * 0.4, 2) }}"
                                                       min="0" step="0.01" placeholder="Pass" style="min-width:90px;">
                                            </td>
                                            <td>
                                                <input type="number"
                                                       class="form-control form-control-sm he-prac-full"
                                                       name="schedule[{{ $i }}][practical_full_marks]"
                                                       value="{{ $value['practical_full_marks'] ?? 40 }}"
                                                       min="0" placeholder="Full" style="min-width:90px;">
                                            </td>
                                            <td>
                                                <input type="number"
                                                       class="form-control form-control-sm he-prac-pass"
                                                       name="schedule[{{ $i }}][practical_pass_marks]"
                                                       value="{{ $value['practical_pass_marks'] ?? round(($value['practical_full_marks'] ?? 40) * 0.4, 2) }}"
                                                       min="0" step="0.01" placeholder="Pass" style="min-width:90px;">
                                            </td>
                                            <td>
                                                <span class="badge bg-primary bg-opacity-10 text-primary he-total-full">
                                                    {{ ($value['theory_full_marks'] ?? 60) + ($value['practical_full_marks'] ?? 40) }}
                                                </span>
                                                <div class="text-muted" style="font-size:.68rem">
                                                    Combined pass
                                                    {{ ceil(($value['theory_pass_marks'] ?? ($value['theory_full_marks'] ?? 60) * 0.4) + ($value['practical_pass_marks'] ?? ($value['practical_full_marks'] ?? 40) * 0.4)) }}
                                                </div>
                                            </td>
                                            <td class="text-center">
                                                @if(!empty($value['id']))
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
                                            <td colspan="12" class="text-center py-5">
                                                <i class="bi bi-calendar-x d-block mb-2 text-muted" style="font-size:2.5rem;opacity:.3"></i>
                                                <div class="fw-semibold small text-muted">No subjects found for this level.</div>
                                                <div class="text-muted" style="font-size:.78rem">
                                                    Assign subjects to this level first via
                                                    <a href="{{ route('admin.assign-subjects.he-manage', ['program_id' => request('program_id'), 'level_id' => request('level_id')]) }}">
                                                        Assign Subjects
                                                    </a>.
                                                </div>
                                            </td>
                                        </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        @if(count($getRecord) > 0)
                        <div class="card-footer border-top d-flex justify-content-end py-3">
                            <button type="submit" class="btn btn-outline-light save-schedule-btn px-5 fw-semibold">
                                <i class="bi bi-check-circle-fill me-2"></i>Save Schedule
                            </button>
                        </div>
                        @endif
                    </div>
                </form>
            @elseif(request()->filled('exam_id') || request()->filled('level_id'))
                <div class="card border-0 shadow-sm">
                    <div class="card-body text-center py-5">
                        <i class="bi bi-funnel text-muted" style="font-size:2.5rem;opacity:.3"></i>
                        <p class="text-muted mt-3 mb-0">Select an <strong>Exam</strong> and a <strong>Level</strong> to load the schedule.</p>
                    </div>
                </div>
            @endif

        </div>
    </div>

</main>
@endsection

@section('script')
<script>
$(document).ready(function () {

    // Load levels when program changes
    $('#he_prog_id').on('change', function () {
        const programId = $(this).val();
        const $level = $('#he_level_id');
        const $batch = $('#he_batch_id');

        $level.html('<option value="">Loading…</option>').prop('disabled', true);
        $batch.html('<option value="">— All Batches —</option>').prop('disabled', true);

        if (!programId) {
            $level.html('<option value="">— Select Level —</option>').prop('disabled', true);
            return;
        }

        $.get('{{ route('admin.assign-subjects.he-levels') }}', { program_id: programId }, function (rows) {
            let html = '<option value="">— Select Level —</option>';
            rows.forEach(row => html += `<option value="${row.id}">${row.label}</option>`);
            $level.html(html).prop('disabled', false);
        });

        // Also load batches
        $.get('{{ url('admin/higher-ed/api/batches-for-program') }}/' + programId, function (rows) {
            let html = '<option value="">— All Batches —</option>';
            rows.forEach(row => html += `<option value="${row.id}">${row.name || row.start_year}</option>`);
            $batch.html(html).prop('disabled', false);
        }).fail(function () {
            $batch.prop('disabled', false);
        });
    });

    // Nepali date picker
    document.addEventListener('DOMContentLoaded', function () {
        var dateInputs = document.querySelectorAll('.he-nepali-date');
        dateInputs.forEach(function (input) {
            if (typeof input.NepaliDatePicker === 'function') {
                input.NepaliDatePicker({ ndpYear: true, ndpMonth: true, readOnlyInput: true });
            }
        });
    });

    const tidy = (n) => {
        const f = Number(n || 0).toFixed(2);
        return f.replace(/\.?0+$/, '');
    };

    function refreshHeTotals() {
        $('.he-theory-full').each(function () {
            const row   = $(this).closest('tr');
            const th    = parseFloat(row.find('.he-theory-full').val() || 0);
            const pr    = parseFloat(row.find('.he-prac-full').val() || 0);
            const thP   = parseFloat(row.find('.he-theory-pass').val() || 0);
            const prP   = parseFloat(row.find('.he-prac-pass').val() || 0);
            row.find('.he-total-full').text(tidy(th + pr));
            row.find('.he-total-full').siblings('.text-muted').html('Combined pass ' + Math.ceil(thP + prP));
        });
    }

    $(document).on('input', '.he-theory-full,.he-prac-full', function () {
        const row = $(this).closest('tr');
        if (!row.find('.he-theory-pass').is(':focus')) {
            row.find('.he-theory-pass').val(tidy(parseFloat(row.find('.he-theory-full').val() || 0) * 0.40));
        }
        if (!row.find('.he-prac-pass').is(':focus')) {
            row.find('.he-prac-pass').val(tidy(parseFloat(row.find('.he-prac-full').val() || 0) * 0.40));
        }
        refreshHeTotals();
    });

    $(document).on('input', '.he-theory-pass,.he-prac-pass', refreshHeTotals);

    function addMinutes(time, mins) {
        if (!time || !mins) return '';
        const p    = time.split(':').map(Number);
        const d    = new Date();
        d.setHours(p[0] || 0, p[1] || 0, 0, 0);
        d.setMinutes(d.getMinutes() + Number(mins));
        return String(d.getHours()).padStart(2, '0') + ':' + String(d.getMinutes()).padStart(2, '0');
    }

    $('#he_quick_apply').on('click', function () {
        const date     = $('#he_quick_exam_date').val();
        const start    = $('#he_quick_start').val();
        const duration = $('#he_quick_duration').val();
        const end      = addMinutes(start, duration);
        const room     = $('#he_quick_room').val();
        const thF      = $('#he_quick_theory_full').val();
        const thP      = $('#he_quick_theory_pass').val();
        const prF      = $('#he_quick_prac_full').val();
        const prP      = $('#he_quick_prac_pass').val();

        $('.rule-table tbody tr').each(function () {
            const row = $(this);
            if (date)  row.find('.he-nepali-date').val(date);
            if (start) row.find('.he-start-time').val(start);
            if (end)   row.find('.he-end-time').val(end);
            if (room)  row.find('select[name*="[room_number]"]').val(room);
            if (thF)   row.find('.he-theory-full').val(thF);
            if (thP)   row.find('.he-theory-pass').val(thP);
            if (prF)   row.find('.he-prac-full').val(prF);
            if (prP)   row.find('.he-prac-pass').val(prP);
        });

        refreshHeTotals();
    });

});
</script>
@endsection
