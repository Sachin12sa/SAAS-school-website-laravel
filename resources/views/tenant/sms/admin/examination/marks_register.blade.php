@extends('tenant.sms.layouts.app')

@php
    $marksRegisterUrl = Auth::user()->user_type == 2
        ? url('sms/teacher/marks_register')
        : url('admin/examination/marks_register');
    $submitMarksRegisterUrl = Auth::user()->user_type == 2
        ? url('sms/teacher/submit_marks_register')
        : url('admin/examination/submit_marks_register');
@endphp

@section('style')
    <style>
        /* ── Marks Entry — advanced grid ───────────────────────────────────── */
        .me-wrap { --me-theory:#2563eb; --me-internal:#d97706; --me-pass:#16a34a; --me-fail:#dc2626; }

        .me-table { min-width: 980px; border-collapse: separate; border-spacing: 0; }
        .me-table thead th {
            position: sticky; top: 0; z-index: 5;
            background: #f8fafc; vertical-align: top;
        }
        .me-table th.me-stick, .me-table td.me-stick {
            position: sticky; left: 0; z-index: 4; background: #fff;
            box-shadow: 1px 0 0 rgba(0,0,0,.06);
        }
        .me-table thead th.me-stick { z-index: 6; background:#f8fafc; }

        .me-subhead { display:flex; gap:.3rem; justify-content:center; flex-wrap:wrap; margin-top:.35rem; }
        .me-chip {
            display:inline-flex; align-items:center; gap:.25rem; font-size:.6rem; font-weight:700;
            padding:.12rem .4rem; border-radius:999px; letter-spacing:.02em; line-height:1.4;
        }
        .me-chip small { font-weight:600; opacity:.85; }
        .me-chip-theory   { background:rgba(37,99,235,.12);  color:var(--me-theory); }
        .me-chip-internal { background:rgba(217,119,6,.14);  color:var(--me-internal); }

        .me-cell { vertical-align: top; }
        .me-grid { display:grid; grid-template-columns:1fr 1fr; gap:.4rem; }
        .me-grid.single-col { grid-template-columns:1fr; }

        .me-field-label {
            display:flex; align-items:center; justify-content:space-between;
            font-size:.64rem; font-weight:700; text-transform:uppercase; letter-spacing:.03em; margin-bottom:.1rem;
        }
        .me-field-label .me-th  { color:var(--me-theory); }
        .me-field-label .me-in  { color:var(--me-internal); }
        .me-field-label .me-need{ font-weight:600; color:#94a3b8; text-transform:none; }

        .me-input { text-align:center; font-weight:700; font-variant-numeric: tabular-nums; }
        .me-input.is-fail { border-color:var(--me-fail)!important; box-shadow:0 0 0 .12rem rgba(220,38,38,.16)!important; }
        .me-input.is-pass { border-color:var(--me-pass)!important; }
        .me-input.is-invalid {
            border-color:var(--me-fail)!important; background:rgba(220,38,38,.08);
            box-shadow:0 0 0 .18rem rgba(220,38,38,.28)!important;
        }
        html.dark .me-input.is-invalid { background:rgba(220,38,38,.16); }

        .me-flag {
            display:block; margin-top:.18rem; font-size:.6rem; font-weight:800; text-align:center;
            border-radius:6px; padding:.1rem .2rem; letter-spacing:.02em;
        }
        .me-flag-idle { background:#f1f5f9; color:#64748b; }
        .me-flag-pass { background:rgba(22,163,74,.13); color:var(--me-pass); }
        .me-flag-fail { background:rgba(220,38,38,.13); color:var(--me-fail); }

        .me-absent-row { font-size:.7rem; margin-top:.4rem; display:flex; align-items:center; gap:.3rem; color:#64748b; cursor:pointer; }

        .me-cellres {
            margin-top:.45rem; padding:.35rem .45rem; border-radius:8px; background:#f8fafc;
            border:1px solid #eef2f7; font-size:.7rem; display:flex; align-items:center; justify-content:space-between; gap:.4rem;
        }
        .me-cellres .me-ct { font-weight:800; font-variant-numeric:tabular-nums; }
        .me-gradepill { font-size:.64rem; font-weight:800; padding:.1rem .4rem; border-radius:999px; }
        .me-gradepill.g-pass { background:rgba(22,163,74,.14); color:var(--me-pass); }
        .me-gradepill.g-fail { background:rgba(220,38,38,.14); color:var(--me-fail); }
        .me-gradepill.g-idle { background:#eef2f7; color:#94a3b8; }

        .me-cell.is-absent .me-grid { opacity:.45; }

        /* Summary column */
        .me-sumcol { vertical-align: top; min-width:180px; }
        .me-sumrow { display:flex; justify-content:space-between; padding:.28rem 0; border-bottom:1px solid #eef2f7; font-size:.78rem; }
        .me-sumrow span { color:#64748b; }
        .me-sumrow strong { font-variant-numeric:tabular-nums; }
        .me-bar { height:6px; border-radius:999px; background:#eef2f7; overflow:hidden; margin:.5rem 0 .2rem; }
        .me-bar > i { display:block; height:100%; width:0; background:linear-gradient(90deg,#2563eb,#16a34a); transition:width .25s ease; }
        .me-resultbadge { display:inline-flex; align-items:center; gap:.3rem; font-weight:800; font-size:.7rem; padding:.25rem .7rem; border-radius:999px; }
        .me-resultbadge.r-pass { background:rgba(22,163,74,.14); color:var(--me-pass); }
        .me-resultbadge.r-fail { background:rgba(220,38,38,.14); color:var(--me-fail); }
        .me-resultbadge.r-warn { background:rgba(217,119,6,.14); color:var(--me-internal); }
        .me-resultbadge.r-idle { background:#eef2f7; color:#94a3b8; }

        /* Live stats strip */
        .me-stats { display:flex; flex-wrap:wrap; gap:.6rem; }
        .me-stat { flex:1; min-width:120px; background:#f8fafc; border:1px solid #eef2f7; border-radius:10px; padding:.55rem .7rem; }
        .me-stat .k { font-size:.62rem; text-transform:uppercase; letter-spacing:.04em; color:#94a3b8; font-weight:700; }
        .me-stat .v { font-size:1.15rem; font-weight:800; font-variant-numeric:tabular-nums; }

        /* ── Dark mode ─────────────────────────────────────────────────────── */
        html.dark .me-table thead th,
        html.dark .me-table thead th.me-stick { background:#16263b; color:rgba(255,255,255,.78); }
        html.dark .me-table td.me-stick { background:#0f1c2e; box-shadow:1px 0 0 rgba(255,255,255,.06); }
        html.dark .me-cellres { background:rgba(255,255,255,.04); border-color:rgba(255,255,255,.08); }
        html.dark .me-flag-idle { background:rgba(255,255,255,.06); color:rgba(255,255,255,.55); }
        html.dark .me-gradepill.g-idle, html.dark .me-resultbadge.r-idle { background:rgba(255,255,255,.06); color:rgba(255,255,255,.5); }
        html.dark .me-stat .v.text-success { color:#34d399!important; }
        html.dark .me-stat .v.text-danger  { color:#f87171!important; }
        html.dark .me-sumrow, html.dark .me-cellres { border-color:rgba(255,255,255,.08); }
        html.dark .me-bar { background:rgba(255,255,255,.08); }
        html.dark .me-stat { background:rgba(255,255,255,.04); border-color:rgba(255,255,255,.08); }
        html.dark .me-field-label .me-need { color:rgba(255,255,255,.45); }
    </style>
@endsection

@section('content')
    @php
        // Grade live against the exam's chosen grade scale + grading system.
        $nebGrader     = app(\App\Services\GradingService::class)->forScale($examGradeScaleId ?? null);
        $gradingSystem = $examGradingSystem ?? ($getExam->firstWhere('id', request('exam_id'))?->grading_system ?? null);
        $gradeScale    = $nebGrader->scaleForClient($gradingSystem);
        // Exam-level mark scheme — drives Theory/Internal full+pass for every subject.
        $scheme = $examScheme ?? [];
        // Real exam id (from the schedule) for the per-student Report Card link.
        $reportExamId = optional($getSubject->first())->exam_id ?? request('exam_id');
    @endphp
    <main class="app-main">

        <div class="app-content-header">
            <div class="container-fluid">

                <div class="row align-items-center mb-4">
                    <div class="col-sm-6">
                        <div class="d-flex align-items-center gap-3">
                            <div class="rounded-3 bg-danger bg-opacity-10 text-danger d-flex align-items-center justify-content-center flex-shrink-0"
                                style="width:46px;height:46px;font-size:1.4rem;">
                                <i class="bi bi-pencil-square"></i>
                            </div>
                            <div>
                                <h4 class="mb-0 fw-semibold text-dark">Marks Register</h4>
                                <span class="text-muted small">Select exam &amp; class to enter student marks</span>
                            </div>
                        </div>
                        @if(auth()->user()->tenant?->hasFeature('ai_exam_insight'))
                        <div class="ms-auto">
                            <a href="{{ route('admin.examination.ai-insight') }}"
                               class="btn btn-sm"
                               style="background:linear-gradient(135deg,#6366f1,#8b5cf6);color:#fff;font-weight:700;border:none;display:inline-flex;align-items:center;gap:.4rem;">
                                <i class="bi bi-stars"></i> AI Insight
                            </a>
                        </div>
                        @endif
                    </div>
                </div>

                {{-- Filter --}}
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header border-bottom d-flex align-items-center gap-2 py-3">
                        <i class="bi bi-funnel-fill text-danger"></i>
                        <h6 class="mb-0 fw-semibold">Search Marks Register</h6>
                    </div>
                    <div class="card-body bg-light bg-opacity-50">
                        <form method="GET" action="{{ $marksRegisterUrl }}">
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

                                {{-- K-12 Class / Higher Ed Program toggle ─── --}}
                                <div class="col-md-3">
                                    @include('tenant.sms.admin._partials.he_filter', [
                                        'heClasses'  => $getClass,
                                        'hePrograms' => $programs ?? collect(),
                                        'heBatches'  => $heBatches ?? collect(),
                                    ])
                                    <script>
                                    function heOnClassChange(classId) {
                                        const sec = document.getElementById('mr_section_id');
                                        if (!sec) return;
                                        sec.innerHTML = '<option value="">Loading…</option>';
                                        sec.disabled = !classId;
                                        if (!classId) { sec.innerHTML = '<option value="">— All Sections —</option>'; return; }
                                        fetch(`{{ route('admin.examination.ajax.sections') }}?class_id=${classId}`)
                                            .then(r => r.json())
                                            .then(data => {
                                                sec.innerHTML = '<option value="">— All Sections —</option>';
                                                (data || []).forEach(s => sec.innerHTML += `<option value="${s.id}">Section ${s.name}</option>`);
                                                sec.disabled = false;
                                            });
                                    }
                                    </script>
                                </div>

                                {{-- Section Filter (K-12 only) --}}
                                <div class="col-md-2 he-k12-field {{ request('he_mode') === 'higher_ed' ? 'd-none' : '' }}">
                                    <label class="form-label fw-semibold small text-secondary">
                                        <i class="bi bi-diagram-3 me-1" style="color:#7c3aed;"></i>Section
                                        <span class="text-muted" style="font-size:.7rem;">(optional)</span>
                                    </label>
                                    <select name="section_id" id="mr_section_id" class="form-select"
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
                                    <div class="form-text small text-muted">Select class first</div>
                                </div>

                                <div class="col-md-2 d-flex gap-2 align-self-end">
                                    <button type="submit" class="btn btn-danger flex-fill fw-semibold">
                                        <i class="bi bi-search me-1"></i>Search
                                    </button>
                                    <a href="{{ $marksRegisterUrl }}"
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

        {{-- AJAX message banner --}}
        <div id="ajax-response-message" class="alert mx-3" style="display:none;"></div>

        <div class="app-content">
            <div class="container-fluid me-wrap">
                <x-alert />

                @if (!empty($getSubject) && $getSubject->count() > 0)

                    <form action="{{ $submitMarksRegisterUrl }}" method="post" id="SubmitMarksForm">
                        @csrf

                        <div class="card border-0 shadow-sm">
                            <div class="card-header border-bottom d-flex align-items-center justify-content-between py-3 flex-wrap gap-2">
                                <h6 class="mb-0 fw-semibold">
                                    <i class="bi bi-pencil-square me-2 text-danger"></i>Marks Entry
                                </h6>
                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                    @if (request()->get('exam_id'))
                                        <span class="badge bg-danger bg-opacity-10 text-danger px-3">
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
                                    @if (request()->get('section_id'))
                                        @php $secName = \App\Models\ClassSectionModel::getSingle(request()->get('section_id')); @endphp
                                        <span class="badge px-3" style="background:#ede9fe;color:#7c3aed;">
                                            <i class="bi bi-diagram-3 me-1"></i>Section {{ $secName->name ?? '' }}
                                        </span>
                                    @endif
                                    @if (request()->get('exam_id') && request()->get('class_id'))
                                        <a href="{{ route('admin.examination.grade-sheet', ['exam_id' => request()->get('exam_id'), 'class_id' => request()->get('class_id'), 'section_id' => request()->get('section_id')]) }}"
                                            class="btn btn-sm btn-outline-dark">
                                            <i class="bi bi-file-earmark-spreadsheet me-1"></i>SEE Grade Sheet
                                        </a>
                                    @endif
                                    @if (($reportTemplates ?? collect())->isNotEmpty())
                                        <div class="d-flex align-items-center gap-1">
                                            <label for="rcTemplate" class="small text-muted mb-0 text-nowrap"><i class="bi bi-printer me-1"></i>Report card:</label>
                                            <select id="rcTemplate" class="form-select form-select-sm" style="width:auto;" title="Design used by the per-row Report Card button">
                                                <option value="">Default design</option>
                                                @foreach ($reportTemplates as $tpl)
                                                    <option value="{{ $tpl->id }}">{{ $tpl->name }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    @endif
                                </div>
                            </div>

                            {{-- Live stats strip --}}
                            <div class="card-body border-bottom py-3">
                                <div class="me-stats">
                                    <div class="me-stat">
                                        <div class="k"><i class="bi bi-ui-checks-grid me-1"></i>Entered</div>
                                        <div class="v"><span id="meEntered">0</span><span class="text-muted fs-6 fw-normal">/<span id="meTotalCells">0</span></span></div>
                                    </div>
                                    <div class="me-stat">
                                        <div class="k"><i class="bi bi-check-circle me-1 text-success"></i>Passed</div>
                                        <div class="v text-success" id="mePassed">0</div>
                                    </div>
                                    <div class="me-stat">
                                        <div class="k"><i class="bi bi-x-circle me-1 text-danger"></i>Not graded</div>
                                        <div class="v text-danger" id="meFailed">0</div>
                                    </div>
                                    <div class="me-stat">
                                        <div class="k"><i class="bi bi-graph-up me-1"></i>Class average</div>
                                        <div class="v" id="meAvg">0%</div>
                                    </div>
                                    <div class="me-stat d-flex align-items-center">
                                        <div class="small text-muted">
                                            <i class="bi bi-lightbulb me-1 text-warning"></i>
                                            Press <kbd>Enter</kbd> to jump to the next student in the same column.
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-bordered align-middle mb-0 me-table">
                                        <thead>
                                            <tr class="text-uppercase text-secondary" style="font-size:.7rem;letter-spacing:.05em;">
                                                <th class="ps-3 me-stick" style="min-width:170px;">Student</th>
                                                @foreach ($getSubject as $subject)
                                                    @php
                                                        $hT = (float) ($scheme['theory_full'] ?? ($subject->theory_full_marks ?? 75));
                                                        $hP = (float) ($scheme['practical_full'] ?? ($subject->practical_full_marks ?? 25));
                                                        $hTp = (float) ($scheme['theory_pass'] ?? ($subject->theory_pass_marks ?? round($hT * .35, 2)));
                                                        $hPp = (float) ($scheme['practical_pass'] ?? ($subject->practical_pass_marks ?? round($hP * .40, 2)));
                                                    @endphp
                                                    <th style="min-width:200px;" class="text-center">
                                                        <div class="fw-semibold text-dark small">{{ $subject->subject_name }}</div>
                                                        <div class="me-subhead">
                                                            @if ($hT > 0)
                                                                <span class="me-chip me-chip-theory">
                                                                    <i class="bi bi-book"></i>Theory {{ $hT }} <small>pass {{ rtrim(rtrim(number_format($hTp,2),'0'),'.') }}</small>
                                                                </span>
                                                            @endif
                                                            @if ($hP > 0)
                                                                <span class="me-chip me-chip-internal">
                                                                    <i class="bi bi-eyedropper"></i>Internal {{ $hP }} <small>pass {{ rtrim(rtrim(number_format($hPp,2),'0'),'.') }}</small>
                                                                </span>
                                                            @endif
                                                        </div>
                                                        <div class="mt-2">
                                                            <button type="button"
                                                                class="btn btn-xs btn-outline-primary save-single-column-btn"
                                                                data-schedule-id="{{ $subject->id }}"
                                                                style="font-size:.7rem;padding:2px 8px;">
                                                                <i class="bi bi-floppy me-1"></i>Save Col
                                                            </button>
                                                        </div>
                                                    </th>
                                                @endforeach
                                                <th class="text-center me-sumcol">Summary</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @if (!empty($getStudent) && $getStudent->count() > 0)
                                                @foreach ($getStudent as $student)
                                                    <tr class="me-row" data-row="{{ $student->id }}">
                                                        <td class="ps-3 me-stick">
                                                            <div class="d-flex align-items-center gap-2">
                                                                @if ($student->profile_pic)
                                                                    <img src="{{ url(Storage::url($student->profile_pic)) }}"
                                                                        class="rounded-circle flex-shrink-0"
                                                                        style="width:32px;height:32px;object-fit:cover;">
                                                                @else
                                                                    <div class="rounded-circle bg-danger text-white d-flex align-items-center justify-content-center fw-bold flex-shrink-0"
                                                                        style="width:32px;height:32px;font-size:.72rem;">
                                                                        {{ strtoupper(substr($student->name, 0, 1)) }}{{ strtoupper(substr($student->last_name ?? '', 0, 1)) }}
                                                                    </div>
                                                                @endif
                                                                <div>
                                                                    <div class="fw-semibold small text-dark">
                                                                        {{ $student->name }} {{ $student->last_name }}
                                                                    </div>
                                                                    @if (!empty($student->admission_number))
                                                                        <div class="text-muted" style="font-size:.66rem;">{{ $student->admission_number }}</div>
                                                                    @endif
                                                                </div>
                                                            </div>
                                                        </td>

                                                        @foreach ($getSubject as $subject)
                                                            @php
                                                                $idKey = $student->id . '_' . $subject->id;
                                                                $existing = $getMarks[$idKey] ?? null;

                                                                $theoryFull = (float) ($scheme['theory_full'] ?? ($subject->theory_full_marks ?? 75));
                                                                $practicalFull = (float) ($scheme['practical_full'] ?? ($subject->practical_full_marks ?? 25));
                                                                $theoryPass = (float) ($scheme['theory_pass'] ?? ($subject->theory_pass_marks ?? round($theoryFull * .35, 2)));
                                                                $practicalPass = (float) ($scheme['practical_pass'] ?? ($subject->practical_pass_marks ?? round($practicalFull * .40, 2)));
                                                                $creditHour = (($subject->theory_credit_hour ?? 0) + ($subject->practical_credit_hour ?? 0)) ?: ($subject->credit_hour ?? 4);
                                                                $theoryExisting = $existing->theory_obtained ?? ($existing->exam ?? null);
                                                                $practicalExisting = $existing->practical_obtained ?? ($existing->test_work ?? null);
                                                                $isAbsent = (bool) ($existing->is_absent ?? false);
                                                                $isLocked = (bool) ($existing->is_locked ?? false);
                                                            @endphp

                                                            <td class="me-cell neb-mark-cell"
                                                                data-theory-full="{{ $theoryFull }}"
                                                                data-practical-full="{{ $practicalFull }}"
                                                                data-theory-pass="{{ $theoryPass }}"
                                                                data-practical-pass="{{ $practicalPass }}"
                                                                data-credit="{{ $creditHour }}">

                                                                {{-- Hidden fields (names unchanged — backend depends on these) --}}
                                                                <input type="hidden" name="mark[{{ $idKey }}][student_id]" value="{{ $student->id }}">
                                                                <input type="hidden" name="mark[{{ $idKey }}][exam_schedule_id]" value="{{ $subject->id }}">
                                                                <input type="hidden" name="mark[{{ $idKey }}][exam_id]" value="{{ request()->get('exam_id') }}">
                                                                <input type="hidden" name="mark[{{ $idKey }}][class_id]" value="{{ $existing->class_id ?? request()->get('class_id') }}">
                                                                <input type="hidden" name="mark[{{ $idKey }}][theory_full_marks]" value="{{ $theoryFull }}">
                                                                <input type="hidden" name="mark[{{ $idKey }}][practical_full_marks]" value="{{ $practicalFull }}">
                                                                <input type="hidden" name="mark[{{ $idKey }}][theory_pass_marks]" value="{{ $theoryPass }}">
                                                                <input type="hidden" name="mark[{{ $idKey }}][practical_pass_marks]" value="{{ $practicalPass }}">

                                                                <div class="me-grid {{ ($theoryFull <= 0 || $practicalFull <= 0) ? 'single-col' : '' }}">
                                                                    @if ($theoryFull > 0)
                                                                        <div class="me-field" data-comp="theory">
                                                                            <div class="me-field-label">
                                                                                <span class="me-th"><i class="bi bi-book me-1"></i>Theory</span>
                                                                                <span class="me-need">≥{{ rtrim(rtrim(number_format($theoryPass,2),'0'),'.') }}</span>
                                                                            </div>
                                                                            <input type="number" min="0" step="0.01" max="{{ $theoryFull }}"
                                                                                class="form-control form-control-sm me-input mark-input neb-theory-mark"
                                                                                name="mark[{{ $idKey }}][theory_obtained]"
                                                                                value="{{ old("mark.$idKey.theory_obtained", $theoryExisting) }}"
                                                                                placeholder="0" {{ $isLocked ? 'readonly' : '' }}>
                                                                            <span class="me-flag me-flag-idle me-theory-flag">Pass ≥{{ rtrim(rtrim(number_format($theoryPass,2),'0'),'.') }}</span>
                                                                        </div>
                                                                    @else
                                                                        <input type="hidden" class="neb-theory-mark" name="mark[{{ $idKey }}][theory_obtained]" value="0">
                                                                    @endif

                                                                    @if ($practicalFull > 0)
                                                                        <div class="me-field" data-comp="internal">
                                                                            <div class="me-field-label">
                                                                                <span class="me-in"><i class="bi bi-eyedropper me-1"></i>Internal</span>
                                                                                <span class="me-need">≥{{ rtrim(rtrim(number_format($practicalPass,2),'0'),'.') }}</span>
                                                                            </div>
                                                                            <input type="number" min="0" step="0.01" max="{{ $practicalFull }}"
                                                                                class="form-control form-control-sm me-input mark-input neb-practical-mark"
                                                                                name="mark[{{ $idKey }}][practical_obtained]"
                                                                                value="{{ old("mark.$idKey.practical_obtained", $practicalExisting) }}"
                                                                                placeholder="0" {{ $isLocked ? 'readonly' : '' }}>
                                                                            <span class="me-flag me-flag-idle me-practical-flag">Pass ≥{{ rtrim(rtrim(number_format($practicalPass,2),'0'),'.') }}</span>
                                                                        </div>
                                                                    @else
                                                                        <input type="hidden" class="neb-practical-mark" name="mark[{{ $idKey }}][practical_obtained]" value="0">
                                                                    @endif
                                                                </div>

                                                                <label class="me-absent-row">
                                                                    <input type="checkbox" class="form-check-input neb-absent"
                                                                        name="mark[{{ $idKey }}][is_absent]" value="1"
                                                                        {{ $isAbsent ? 'checked' : '' }} {{ $isLocked ? 'disabled' : '' }}>
                                                                    Absent
                                                                    @if ($isLocked)
                                                                        <span class="badge bg-secondary bg-opacity-25 text-secondary ms-auto" style="font-size:.58rem;"><i class="bi bi-lock-fill"></i> Locked</span>
                                                                    @endif
                                                                </label>

                                                                <div class="me-cellres">
                                                                    <span><span class="text-muted">Total</span> <span class="me-ct">0</span><span class="text-muted">/{{ rtrim(rtrim(number_format($theoryFull + $practicalFull,2),'0'),'.') }}</span></span>
                                                                    <span class="me-gradepill g-idle">—</span>
                                                                </div>
                                                            </td>
                                                        @endforeach

                                                        {{-- Summary column --}}
                                                        <td class="me-sumcol text-center p-3">
                                                            <button type="button" class="btn btn-sm btn-outline-success single-save-row-btn w-100 mb-2">
                                                                <i class="bi bi-floppy-fill me-1"></i>Save Row
                                                            </button>
                                                            @if ($reportExamId)
                                                                <button type="button"
                                                                    class="btn btn-sm btn-outline-primary w-100 mb-3 rc-print-btn"
                                                                    data-base="{{ route('admin.report-card.print.student', ['exam_id' => $reportExamId, 'student_id' => $student->id]) }}"
                                                                    title="Open this student's report card in a new tab">
                                                                    <i class="bi bi-printer me-1"></i>Report Card
                                                                </button>
                                                            @endif
                                                            <div class="text-start">
                                                                <div class="me-sumrow"><span>Obtained</span><strong class="me-sum-obtained">0</strong></div>
                                                                <div class="me-sumrow"><span>Full Mark</span><strong class="me-sum-full">0</strong></div>
                                                                <div class="me-sumrow"><span>Pass Mark</span><strong class="me-sum-pass">0</strong></div>
                                                                <div class="me-sumrow"><span>Percentage</span><strong class="me-sum-pct">0%</strong></div>
                                                                <div class="me-sumrow"><span>GPA</span><strong class="me-sum-gpa">NG</strong></div>
                                                                <div class="me-bar"><i class="me-sum-bar"></i></div>
                                                                <div class="text-center mt-2">
                                                                    <span class="me-resultbadge r-idle me-sum-result"><i class="bi bi-dash-circle"></i> Pending</span>
                                                                </div>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            @endif
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <div class="card-footer border-top d-flex justify-content-between align-items-center py-3 flex-wrap gap-2">
                                <label class="form-check small fw-semibold mb-0">
                                    <input type="checkbox" name="lock_marks" value="1" class="form-check-input">
                                    Lock marks after saving
                                </label>
                                <div class="d-flex gap-2 flex-wrap">
                                    @if (Auth::user()->user_type != 2)
                                        <button type="button" id="casPrefillBtn" class="btn btn-outline-success fw-semibold"
                                            title="Optional: fill the Internal column from each student's CAS (निरन्तर मूल्याङ्कन) subject %. Review, adjust, then submit.">
                                            <i class="bi bi-magic me-1"></i>Pull CAS Internal
                                        </button>
                                    @endif
                                    <button type="submit" class="btn btn-danger px-5 fw-semibold">
                                        <i class="bi bi-floppy-fill me-2"></i>Submit All Marks
                                    </button>
                                </div>
                            </div>
                        </div>
                    </form>

                @elseif (request()->get('exam_id'))
                    <div class="card border-0 shadow-sm">
                        <div class="card-body text-center text-muted py-5">
                            <i class="bi bi-clipboard-x display-6 d-block mb-2 opacity-50"></i>
                            No subjects are scheduled for this exam &amp; class yet.
                            <div class="small mt-1">Set up the exam routine in <strong>Exam Schedule</strong> first.</div>
                        </div>
                    </div>
                @endif
            </div>
        </div>

    </main>
@endsection

@section('script')
    <script>
        const GRADE_SCALE = @json($gradeScale);

        function showAjaxMessage(message, type) {
            const $msg = $('#ajax-response-message');
            $msg.removeClass('alert-success alert-danger').addClass('alert alert-' + type)
                .html(message).stop(true, true).hide().fadeIn();
            setTimeout(() => $msg.fadeOut(), type === 'danger' ? 8000 : 4000);
        }

        // Build a rich error message from a 422 response (message + bullet list).
        function ajaxErrorMessage(xhr) {
            if (xhr.status === 422) {
                try {
                    const r = JSON.parse(xhr.responseText);
                    let m = r.message || 'Validation failed.';
                    if (Array.isArray(r.errors) && r.errors.length) {
                        m += '<ul class="mb-0 mt-1 ps-3">' + r.errors.map(e => '<li>' + e + '</li>').join('') + '</ul>';
                    }
                    return m;
                } catch (e) { return 'Validation failed.'; }
            }
            return 'A server error occurred. Please try again.';
        }

        // True if any mark input in `scope` is over the full mark / negative.
        function hasInvalid(scope) {
            return (scope || document).querySelector('.me-input.is-invalid') !== null;
        }
        const INVALID_MSG = 'Some marks are above the full mark or invalid (highlighted in red). Please fix them before saving.';

        // ── Live grading (mirrors App\Services\GradingService) ──────────────────
        function fmt(n) {
            return Number.isInteger(n) ? n : Math.round(n * 100) / 100;
        }
        function resolveBand(pct) {
            for (const b of GRADE_SCALE.bands) { if (pct >= b.min) return b; }
            return { name: 'NG', gp: 0, remark: 'Not Graded' };
        }
        function gradeCell(cell) {
            const tFull = parseFloat(cell.dataset.theoryFull) || 0;
            const pFull = parseFloat(cell.dataset.practicalFull) || 0;
            const tPass = parseFloat(cell.dataset.theoryPass) || 0;
            const pPass = parseFloat(cell.dataset.practicalPass) || 0;
            const credit = parseFloat(cell.dataset.credit) || 0;
            const absent = cell.querySelector('.neb-absent')?.checked || false;
            const tEl = cell.querySelector('.neb-theory-mark');
            const pEl = cell.querySelector('.neb-practical-mark');

            let theory = parseFloat(tEl?.value) || 0;
            let practical = parseFloat(pEl?.value) || 0;
            if (theory > tFull) theory = tFull;
            if (practical > pFull) practical = pFull;

            const hasEntry = absent ||
                (tEl && tEl.type === 'number' && tEl.value !== '') ||
                (pEl && pEl.type === 'number' && pEl.value !== '');

            const full = Math.max(tFull + pFull, 1);
            const total = absent ? 0 : theory + practical;
            const pct = Math.round((total / full) * 10000) / 100;
            const tOk = tFull <= 0 || theory >= tPass;
            const pOk = pFull <= 0 || practical >= pPass;

            let grade, gp, passed;
            if (absent) { grade = 'Abs'; gp = 0; passed = false; }
            else if (!tOk || !pOk || pct < GRADE_SCALE.failThreshold) { grade = 'NG'; gp = 0; passed = false; }
            else { const b = resolveBand(pct); grade = b.name; gp = b.gp; passed = true; }

            return { tFull, pFull, total, full: tFull + pFull, pct, tOk, pOk, credit, absent, grade, gp, passed, hasEntry, theoryEl: tEl, practicalEl: pEl };
        }

        function renderCell(cell) {
            const r = gradeCell(cell);
            cell.classList.toggle('is-absent', r.absent);

            // Per-component flag + border
            const paint = (input, flag, full, ok) => {
                if (!input || input.type !== 'number' || !flag) return;
                const raw = input.value;
                const entered = raw !== '';
                const num = parseFloat(raw);
                const invalid = entered && (isNaN(num) || num < 0 || num > full);
                input.classList.toggle('is-invalid', invalid && !r.absent);
                input.classList.toggle('is-fail', entered && !r.absent && !invalid && !ok);
                input.classList.toggle('is-pass', entered && !r.absent && !invalid && ok);
                input.disabled = r.absent;
                flag.classList.remove('me-flag-idle', 'me-flag-pass', 'me-flag-fail');
                if (r.absent) { flag.classList.add('me-flag-idle'); flag.textContent = 'Absent'; }
                else if (!entered) { flag.classList.add('me-flag-idle'); flag.textContent = 'Awaiting'; }
                else if (invalid) { flag.classList.add('me-flag-fail'); flag.textContent = (num < 0) ? '≥ 0 only' : 'Max ' + fmt(full); }
                else if (ok) { flag.classList.add('me-flag-pass'); flag.textContent = '✓ Pass'; }
                else { flag.classList.add('me-flag-fail'); flag.textContent = '✗ Fail'; }
            };
            paint(r.theoryEl, cell.querySelector('.me-theory-flag'), r.tFull, r.tOk);
            paint(r.practicalEl, cell.querySelector('.me-practical-flag'), r.pFull, r.pOk);

            // Cell result box
            const ct = cell.querySelector('.me-ct');
            if (ct) ct.textContent = fmt(r.total);
            const pill = cell.querySelector('.me-gradepill');
            if (pill) {
                pill.classList.remove('g-idle', 'g-pass', 'g-fail');
                if (!r.hasEntry) { pill.classList.add('g-idle'); pill.textContent = '—'; }
                else if (r.passed) { pill.classList.add('g-pass'); pill.textContent = r.grade; }
                else { pill.classList.add('g-fail'); pill.textContent = r.grade; }
            }
            return r;
        }

        function renderRow(row) {
            const cells = row.querySelectorAll('.neb-mark-cell');
            let obtained = 0, full = 0, pass = 0;
            let enteredCount = 0, anyNg = false;
            const results = [];
            cells.forEach(cell => {
                const r = renderCell(cell);
                obtained += r.total;
                full += r.full;
                // Pass mark total: ceil per subject, matching the saved passing_mark.
                pass += Math.ceil((parseFloat(cell.dataset.theoryPass) || 0) + (parseFloat(cell.dataset.practicalPass) || 0));
                if (r.hasEntry) { enteredCount++; if (!r.passed) anyNg = true; }
                results.push(r);
            });

            const totalCells = cells.length;
            const allEntered = totalCells > 0 && enteredCount === totalCells;
            const pct = full > 0 ? Math.round((obtained / full) * 100) : 0;
            const gpa = calcGpa(results.filter(r => r.hasEntry));

            const set = (sel, val) => { const el = row.querySelector(sel); if (el) el.textContent = val; };
            set('.me-sum-obtained', fmt(obtained));
            set('.me-sum-full', fmt(full));
            set('.me-sum-pass', fmt(pass));
            set('.me-sum-pct', pct + '%');
            // GPA is provisional until every subject is entered; "*" flags provisional.
            set('.me-sum-gpa', enteredCount === 0 ? 'NG'
                : (gpa.status === 'NG' ? 'NG' : gpa.gpa.toFixed(2)) + (allEntered ? '' : '*'));
            const bar = row.querySelector('.me-sum-bar');
            if (bar) bar.style.width = Math.min(pct, 100) + '%';

            const badge = row.querySelector('.me-sum-result');
            if (badge) {
                badge.classList.remove('r-idle', 'r-pass', 'r-fail', 'r-warn');
                if (enteredCount === 0) { badge.classList.add('r-idle'); badge.innerHTML = '<i class="bi bi-dash-circle"></i> Pending'; }
                else if (!allEntered) { badge.classList.add('r-warn'); badge.innerHTML = `<i class="bi bi-hourglass-split"></i> ${enteredCount}/${totalCells} entered`; }
                else if (anyNg) { badge.classList.add('r-fail'); badge.innerHTML = '<i class="bi bi-x-circle"></i> Not Graded'; }
                else { badge.classList.add('r-pass'); badge.innerHTML = '<i class="bi bi-check-circle"></i> Passed'; }
            }
            return { pct, enteredCount, anyNg };
        }

        function calcGpa(active) {
            if (!active.length) return { gpa: 0, status: 'NG' };
            const hasNg = active.some(r => !r.passed);
            const creditTotal = active.reduce((s, r) => s + (r.credit || 0), 0);
            if (hasNg || creditTotal <= 0) return { gpa: 0, status: 'NG' };
            const weighted = active.reduce((s, r) => s + (r.gp * (r.credit || 0)), 0);
            return { gpa: Math.round((weighted / creditTotal) * 100) / 100, status: 'Graded' };
        }

        function refreshStats() {
            const cells = document.querySelectorAll('.neb-mark-cell');
            let entered = 0;
            document.querySelectorAll('.me-row').forEach(renderRow);
            let passedCells = 0, failedCells = 0, pctSum = 0, pctCount = 0;
            cells.forEach(cell => {
                const r = gradeCell(cell);
                if (r.hasEntry) {
                    entered++;
                    if (r.passed) passedCells++; else failedCells++;
                    pctSum += r.pct; pctCount++;
                }
            });
            const $ = id => document.getElementById(id);
            if ($('meEntered')) $('meEntered').textContent = entered;
            if ($('meTotalCells')) $('meTotalCells').textContent = cells.length;
            if ($('mePassed')) $('mePassed').textContent = passedCells;
            if ($('meFailed')) $('meFailed').textContent = failedCells;
            if ($('meAvg')) $('meAvg').textContent = (pctCount ? Math.round(pctSum / pctCount) : 0) + '%';
        }

        $(document).ready(function() {

            // ── Section cascade for marks register filter ──
            $('#mr_class_id').on('change', function() {
                const class_id = $(this).val();
                const $sec = $('#mr_section_id');
                const $hint = $('#mr-section-hint');
                if (!class_id) {
                    $sec.html('<option value="">— All Sections —</option>').prop('disabled', true);
                    $hint.text('Select class first');
                    return;
                }
                $sec.html('<option value="">Loading…</option>').prop('disabled', true);
                $.get('{{ route('admin.examination.ajax.sections') }}', { class_id }, function(sections) {
                    let html = '<option value="">— All Sections —</option>';
                    if (sections.length) {
                        sections.forEach(s => { html += `<option value="${s.id}">Section ${s.name}</option>`; });
                        $hint.html('<i class="bi bi-diagram-3 me-1" style="color:#7c3aed;"></i>' + sections.length + ' section(s)');
                    } else {
                        $hint.text('No sections for this class');
                    }
                    $sec.html(html).prop('disabled', sections.length === 0);
                }).fail(function() {
                    $sec.html('<option value="">— Error —</option>').prop('disabled', false);
                });
            });

            // ── Live recompute on any mark change ──
            $(document).on('input change', '.neb-theory-mark,.neb-practical-mark,.neb-absent', function() {
                const row = this.closest('.me-row');
                if (row) renderRow(row);
                refreshStats();
            });

            // ── Keyboard: Enter / ↓ moves to same column in next row ──
            $(document).on('keydown', '.me-input', function(e) {
                if (e.key !== 'Enter' && e.key !== 'ArrowDown' && e.key !== 'ArrowUp') return;
                e.preventDefault();
                const inputs = Array.from(document.querySelectorAll('.me-input'));
                const cols = document.querySelectorAll('.me-row:first-child .me-input').length || 1;
                const idx = inputs.indexOf(this);
                const step = (e.key === 'ArrowUp') ? -cols : cols;
                const next = inputs[idx + step];
                if (next) { next.focus(); next.select(); }
            });

            // Initial paint
            refreshStats();

            // ── Submit All ──
            $('#SubmitMarksForm').on('submit', function(e) {
                e.preventDefault();
                if (hasInvalid()) { showAjaxMessage(INVALID_MSG, 'danger'); return; }
                const btn = $(this).find('button[type="submit"]');
                btn.prop('disabled', true).html('<i class="bi bi-hourglass-split me-2"></i>Saving…');
                $.ajax({
                    type: 'POST', url: $(this).attr('action'), data: $(this).serialize(), dataType: 'json',
                    success: function(data) {
                        btn.prop('disabled', false).html('<i class="bi bi-floppy-fill me-2"></i>Submit All Marks');
                        showAjaxMessage(data.message, 'success');
                    },
                    error: function(xhr) {
                        btn.prop('disabled', false).html('<i class="bi bi-floppy-fill me-2"></i>Submit All Marks');
                        showAjaxMessage(ajaxErrorMessage(xhr), 'danger');
                    }
                });
            });

            // ── Save Row ──
            $(document).on('click', '.single-save-row-btn', function() {
                const btn = $(this);
                const row = btn.closest('tr');
                if (hasInvalid(row[0])) { showAjaxMessage(INVALID_MSG, 'danger'); return; }
                const data = row.find('input').serialize() + '&_token={{ csrf_token() }}';
                btn.prop('disabled', true).html('<i class="bi bi-hourglass-split me-1"></i>Saving…');
                $.ajax({
                    type: 'POST', url: '{{ $submitMarksRegisterUrl }}', data: data, dataType: 'json',
                    success: function(res) {
                        btn.prop('disabled', false).html('<i class="bi bi-floppy-fill me-1"></i>Save Row');
                        showAjaxMessage(res.message, 'success');
                    },
                    error: function(xhr) {
                        btn.prop('disabled', false).html('<i class="bi bi-floppy-fill me-1"></i>Save Row');
                        showAjaxMessage(ajaxErrorMessage(xhr), 'danger');
                    }
                });
            });

            // ── Save Column ──
            $(document).on('click', '.save-single-column-btn', function() {
                const btn = $(this);
                const scheduleId = btn.data('schedule-id');
                const colInputs = $('input[name^="mark["][name*="_' + scheduleId + ']["]');
                if (!colInputs.length) { alert('No data found for this column.'); return; }
                if (colInputs.filter('.is-invalid').length) { showAjaxMessage(INVALID_MSG, 'danger'); return; }
                const data = colInputs.serialize() + '&_token={{ csrf_token() }}';
                btn.prop('disabled', true).html('<i class="bi bi-hourglass-split me-1"></i>Saving…');
                $.ajax({
                    type: 'POST', url: '{{ $submitMarksRegisterUrl }}', data: data, dataType: 'json',
                    success: function(res) {
                        btn.prop('disabled', false).html('<i class="bi bi-floppy me-1"></i>Save Col');
                        showAjaxMessage(res.message, 'success');
                    },
                    error: function(xhr) {
                        btn.prop('disabled', false).html('<i class="bi bi-floppy me-1"></i>Save Col');
                        showAjaxMessage(ajaxErrorMessage(xhr), 'danger');
                    }
                });
            });

            // ── Per-student Report Card (opens in new tab, uses chosen design) ──
            $(document).on('click', '.rc-print-btn', function() {
                let url = $(this).data('base');
                const tpl = $('#rcTemplate').length ? $('#rcTemplate').val() : '';
                if (tpl) url += (url.indexOf('?') !== -1 ? '&' : '?') + 'template_id=' + encodeURIComponent(tpl);
                window.open(url, '_blank', 'noopener');
            });

            // ── Optional: prefill Internal column from CAS (निरन्तर मूल्याङ्कन) ──
            $('#casPrefillBtn').on('click', function() {
                const btn = $(this);
                btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Pulling…');
                $.ajax({
                    type: 'POST',
                    url: '{{ url('admin/cas/exam-prefill') }}',
                    data: {
                        _token: '{{ csrf_token() }}',
                        exam_id: '{{ request('exam_id') }}',
                        class_id: '{{ request('class_id') }}',
                        section_id: '{{ request('section_id') }}',
                    },
                    dataType: 'json',
                    success: function(res) {
                        let filled = 0;
                        Object.entries(res.marks || {}).forEach(([key, val]) => {
                            const input = document.querySelector('input[name="mark[' + key + '][practical_obtained]"]');
                            if (input && !input.readOnly && input.type !== 'hidden') {
                                input.value = val;
                                input.dispatchEvent(new Event('input', { bubbles: true }));
                                filled++;
                            }
                        });
                        btn.prop('disabled', false).html('<i class="bi bi-magic me-1"></i>Pull CAS Internal');
                        showAjaxMessage('CAS internal marks filled for ' + filled + ' cell(s) across ' + (res.subjects || 0) + ' subject(s). Review and submit to save.', 'success');
                    },
                    error: function(xhr) {
                        btn.prop('disabled', false).html('<i class="bi bi-magic me-1"></i>Pull CAS Internal');
                        showAjaxMessage(ajaxErrorMessage(xhr), 'danger');
                    }
                });
            });

        });
    </script>
@endsection
