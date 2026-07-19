@extends('tenant.sms.layouts.app')

@section('content')
    <main class="app-main">
        <div class="app-content-header">
            <div class="container-fluid">
                <h4 class="mb-3 fw-semibold text-dark">
                    <i class="bi bi-hourglass-split text-danger me-2"></i>Exam Schedule
                </h4>

                {{-- K-12 / HE Tab Toggle --}}
                @if(!empty($heEnabled))
                <ul class="nav nav-tabs border-0 mb-0" style="gap:.25rem">
                    <li class="nav-item">
                        <a href="{{ request()->fullUrlWithQuery(['tab' => 'k12']) }}"
                           class="nav-link fw-semibold px-4 {{ request('tab', 'k12') !== 'he' ? 'active' : '' }}"
                           style="{{ request('tab', 'k12') !== 'he' ? 'background:#fff;border-color:#dee2e6 #dee2e6 #fff;color:#dc3545' : 'color:#6c757d' }}">
                            <i class="bi bi-building me-1"></i>K-12 Classes
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ request()->fullUrlWithQuery(['tab' => 'he']) }}"
                           class="nav-link fw-semibold px-4 {{ request('tab') === 'he' ? 'active' : '' }}"
                           style="{{ request('tab') === 'he' ? 'background:#fff;border-color:#dee2e6 #dee2e6 #fff;color:#8b5cf6' : 'color:#6c757d' }}">
                            <i class="bi bi-mortarboard me-1"></i>Higher Education
                        </a>
                    </li>
                </ul>
                @endif
            </div>
        </div>

        <div class="app-content">
            <div class="container-fluid">
                <x-alert />

                {{-- ── K-12 Tab ──────────────────────────────────────────────────── --}}
                @if(request('tab') !== 'he' || empty($heEnabled))
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header border-bottom py-3"><strong>Filter by Class</strong></div>
                    <div class="card-body">
                        <form method="GET" class="row g-3 align-items-end">
                            <input type="hidden" name="tab" value="k12">
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold text-secondary">Class</label>
                                {{-- Plain class select — the top tab already switches K-12 / Higher Education,
                                     so no second mode toggle is needed here. --}}
                                <select name="class_id" id="schedule_class_id" class="form-select">
                                    <option value="">— All Classes —</option>
                                    @foreach($getClass as $class)
                                        <option value="{{ $class->id }}" {{ request('class_id') == $class->id ? 'selected' : '' }}>{{ $class->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold text-secondary">Section</label>
                                <select name="section_id" id="schedule_section_id" class="form-select">
                                    <option value="">All Sections</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <button class="btn btn-danger w-100">
                                    <i class="bi bi-funnel-fill me-1"></i>Filter
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
                <div class="card border-0 shadow-sm">
                    <div class="card-header border-bottom py-3 d-flex justify-content-between align-items-center gap-2">
                        <strong><i class="bi bi-clock me-1"></i>K-12 Schedule List</strong>
                        <div class="d-flex align-items-center gap-2">
                            @if(request('class_id') && ($getRecord ?? collect())->total())
                                <form method="POST" action="{{ route('admin.examination.schedule.notify-all') }}" class="m-0"
                                      onsubmit="return confirm('Notify this class\'s students and parents about ALL its exam routine(s)?')">
                                    @csrf
                                    <input type="hidden" name="class_id" value="{{ request('class_id') }}">
                                    <input type="hidden" name="section_id" value="{{ request('section_id') }}">
                                    <button class="btn btn-sm btn-outline-success"><i class="bi bi-bell-fill me-1"></i>Notify all</button>
                                </form>
                            @endif
                            <a href="{{ route('admin.examination.schedule') }}" class="btn btn-sm btn-danger">
                                <i class="bi bi-plus-circle me-1"></i>Add Schedule
                            </a>
                        </div>
                    </div>
                    <div class="card-body">
                        @forelse($getRecord as $row)
                            @php
                                $details  = ($scheduleDetails ?? collect())->get($row->exam_id.'-'.$row->class_id, collect());
                                $className = optional($getClass->firstWhere('id', $row->class_id))->name ?? ('Class '.$row->class_id);
                            @endphp
                            <div class="border rounded-3 mb-3 overflow-hidden">
                                <div class="d-flex flex-wrap align-items-center gap-2 px-3 py-2 bg-light border-bottom">
                                    <div class="fw-semibold text-dark">
                                        <i class="bi bi-journal-text me-1 text-danger"></i>{{ $row->exam_name }}
                                    </div>
                                    <span class="badge bg-info bg-opacity-10 text-info">{{ $className }}</span>
                                    <span class="badge bg-primary bg-opacity-10 text-primary">{{ $details->count() }} subject(s)</span>
                                    <div class="ms-auto d-flex align-items-center gap-1">
                                        <a class="btn btn-sm btn-outline-primary"
                                           href="{{ route('admin.examination.schedule', ['exam_id' => $row->exam_id, 'class_id' => $row->class_id]) }}"
                                           title="Edit schedule"><i class="bi bi-pencil"></i></a>
                                        <form method="POST" action="{{ route('admin.examination.schedule.notify') }}" class="m-0"
                                              onsubmit="return confirm('Send the exam-schedule notification to {{ $className }} students and their parents?')">
                                            @csrf
                                            <input type="hidden" name="exam_id" value="{{ $row->exam_id }}">
                                            <input type="hidden" name="class_id" value="{{ $row->class_id }}">
                                            <input type="hidden" name="section_id" value="{{ request('section_id') }}">
                                            <button class="btn btn-sm btn-outline-success" title="Notify students &amp; parents">
                                                <i class="bi bi-bell me-1"></i>Notify
                                            </button>
                                        </form>
                                    </div>
                                </div>
                                <div class="table-responsive">
                                    <table class="table table-sm align-middle mb-0">
                                        <thead>
                                            <tr class="text-uppercase text-secondary" style="font-size:.7rem;">
                                                <th class="ps-3">Subject</th>
                                                <th>Date</th>
                                                <th>Time</th>
                                                <th>Hall</th>
                                                <th class="text-center">Th FM/PM</th>
                                                <th class="text-center">Pr FM/PM</th>
                                                <th class="text-center pe-3">Total FM/PM</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse($details as $d)
                                                @php $fmt = fn ($v) => $v === null ? '—' : rtrim(rtrim(number_format((float) $v, 2), '0'), '.'); @endphp
                                                <tr>
                                                    <td class="ps-3 fw-semibold small">{{ $d->subject_name }}</td>
                                                    <td class="small">{{ $d->exam_date ? \Carbon\Carbon::parse($d->exam_date)->format('D, d M Y') : '—' }}</td>
                                                    <td class="small text-muted">
                                                        {{ $d->start_time ? \Carbon\Carbon::parse($d->start_time)->format('h:i A') : '' }}{{ $d->end_time ? ' – '.\Carbon\Carbon::parse($d->end_time)->format('h:i A') : '' }}
                                                    </td>
                                                    <td class="small">{{ $d->room_number ?: '—' }}</td>
                                                    <td class="small text-center" title="Theory full / pass marks">{{ $fmt($d->theory_full_marks) }} / {{ $fmt($d->theory_pass_marks) }}</td>
                                                    <td class="small text-center" title="Practical-Internal full / pass marks">{{ $fmt($d->practical_full_marks) }} / {{ $fmt($d->practical_pass_marks) }}</td>
                                                    <td class="small text-center fw-semibold pe-3" title="Total full / pass marks">{{ $fmt($d->full_mark) }} / {{ $fmt($d->passing_mark) }}</td>
                                                </tr>
                                            @empty
                                                <tr><td colspan="7" class="text-center text-muted small py-3">No subjects scheduled.</td></tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        @empty
                            <div class="text-center text-muted py-5">
                                @if(request('class_id'))
                                    No exam schedules for this class/section yet. Use <strong>Add Schedule</strong> to create one.
                                @else
                                    No exam schedules created yet. Use <strong>Add Schedule</strong> to create one.
                                @endif
                            </div>
                        @endforelse

                        @if($getRecord->hasPages())
                            <div class="mt-3 d-flex justify-content-center">{{ $getRecord->links() }}</div>
                        @endif
                    </div>
                </div>
                @endif

                {{-- ── HE Tab ────────────────────────────────────────────────────── --}}
                @if(request('tab') === 'he' && !empty($heEnabled))

                @if(($programs ?? collect())->isEmpty())
                    {{-- No programs set up yet — show a helpful prompt --}}
                    <div class="card border-0 shadow-sm">
                        <div class="card-body text-center py-5">
                            <i class="bi bi-mortarboard d-block mb-3" style="font-size:3rem;opacity:.25;color:#8b5cf6"></i>
                            <h6 class="fw-semibold text-dark mb-1">No Higher Education Programs Found</h6>
                            <p class="text-muted small mb-3">
                                You need to set up at least one program with levels before you can schedule HE exams.
                            </p>
                            <a href="{{ route('admin.higher-ed.programs.create') }}"
                               class="btn btn-sm fw-semibold"
                               style="background:rgba(139,92,246,.1);border:1px solid rgba(139,92,246,.3);color:#8b5cf6">
                                <i class="bi bi-plus-circle me-1"></i>Create a Program
                            </a>
                        </div>
                    </div>
                @else

                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header border-bottom py-3 d-flex align-items-center gap-2">
                        <i class="bi bi-funnel-fill" style="color:#8b5cf6"></i>
                        <strong>Filter by Program &amp; Level</strong>
                    </div>
                    <div class="card-body bg-light bg-opacity-50">
                        <form method="GET" class="row g-3 align-items-end" id="heScheduleFilter">
                            <input type="hidden" name="tab" value="he">
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold text-secondary">
                                    <i class="bi bi-mortarboard me-1" style="color:#8b5cf6"></i>Program
                                </label>
                                <select name="program_id" id="sl_he_prog" class="form-select">
                                    <option value="">— Select Program —</option>
                                    @foreach($programs ?? collect() as $prog)
                                        <option value="{{ $prog->id }}" {{ request('program_id') == $prog->id ? 'selected' : '' }}>
                                            {{ $prog->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold text-secondary">
                                    <i class="bi bi-layers me-1"></i>Level
                                </label>
                                <select name="level_id" id="sl_he_level" class="form-select"
                                        {{ empty(request('program_id')) ? 'disabled' : '' }}>
                                    <option value="">— Select Level —</option>
                                    @if(request()->filled('program_id'))
                                        @foreach(\App\Models\HigherEd\ProgramLevel::forProgram((int)request('program_id')) as $lv)
                                            <option value="{{ $lv->id }}" {{ request('level_id') == $lv->id ? 'selected' : '' }}>
                                                {{ $lv->label }}
                                            </option>
                                        @endforeach
                                    @endif
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold text-secondary">
                                    <i class="bi bi-calendar3 me-1"></i>Batch (optional)
                                </label>
                                <select name="batch_id" id="sl_he_batch" class="form-select"
                                        {{ empty(request('program_id')) ? 'disabled' : '' }}>
                                    <option value="">— All Batches —</option>
                                    @foreach($heBatches ?? collect() as $batch)
                                        <option value="{{ $batch->id }}" {{ request('batch_id') == $batch->id ? 'selected' : '' }}>
                                            {{ $batch->name ?? $batch->start_year }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2">
                                <button class="btn btn-primary w-100">
                                    <i class="bi bi-funnel-fill me-1"></i>Filter
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="card border-0 shadow-sm">
                    <div class="card-header border-bottom py-3 d-flex justify-content-between align-items-center">
                        <strong><i class="bi bi-mortarboard me-1" style="color:#8b5cf6"></i>HE Exam Schedules</strong>
                        <a href="{{ url('admin/examination/he_exam_schedule') . (request()->filled('program_id') ? '?' . http_build_query(request()->only(['program_id', 'level_id', 'batch_id'])) : '') }}"
                           class="btn btn-sm fw-semibold"
                           style="background:rgba(139,92,246,.1);border:1px solid rgba(139,92,246,.3);color:#8b5cf6">
                            <i class="bi bi-plus-circle me-1"></i>Manage HE Schedule
                        </a>
                    </div>
                    <div class="card-body">
                        @if(!request()->filled('level_id'))
                            <div class="text-center py-5 text-muted">
                                <i class="bi bi-mortarboard d-block mb-2" style="font-size:2rem;opacity:.3;color:#8b5cf6"></i>
                                <p class="mb-0">Select a <strong>Program</strong> and <strong>Level</strong> to see HE exam schedules.</p>
                                <p class="small mb-0 mt-1">Or click <em>Manage HE Schedule</em> to create a new one.</p>
                            </div>
                        @else
                            @php
                                $heSchedules = \App\Models\ExamScheduleModel::query()
                                    ->selectRaw('MIN(exam_schedules.id) as id, exam_schedules.exam_id, exam_schedules.program_level_id, exam_schedules.batch_id, exams.name as exam_name, COUNT(*) as subject_count')
                                    ->join('exams', 'exams.id', '=', 'exam_schedules.exam_id')
                                    ->where('exam_schedules.program_level_id', (int) request('level_id'))
                                    ->when(request()->filled('batch_id'), fn ($q) => $q->where('exam_schedules.batch_id', (int) request('batch_id')))
                                    ->groupBy('exam_schedules.exam_id', 'exam_schedules.program_level_id', 'exam_schedules.batch_id', 'exams.name')
                                    ->orderByDesc('id')
                                    ->get();
                            @endphp
                            @if($heSchedules->isEmpty())
                                <div class="text-center py-5 text-muted">
                                    <i class="bi bi-calendar-x d-block mb-2" style="font-size:2rem;opacity:.3"></i>
                                    <p class="mb-1">No HE exam schedules found for this level.</p>
                                    <a href="{{ url('admin/examination/he_exam_schedule?' . http_build_query(request()->only(['program_id','level_id','batch_id']))) }}"
                                       class="btn btn-sm mt-1"
                                       style="background:rgba(139,92,246,.1);border:1px solid rgba(139,92,246,.3);color:#8b5cf6">
                                        <i class="bi bi-plus-circle me-1"></i>Create First Schedule
                                    </a>
                                </div>
                            @else
                                <div class="table-responsive">
                                    <table class="table table-hover align-middle mb-0">
                                        <thead>
                                            <tr class="table-light text-uppercase text-secondary small">
                                                <th class="ps-4">#</th>
                                                <th>Exam Name</th>
                                                <th>Subjects Scheduled</th>
                                                <th class="text-center pe-4">Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($heSchedules as $row)
                                            <tr>
                                                <td class="ps-4">{{ $loop->iteration }}</td>
                                                <td class="fw-semibold text-dark">{{ $row->exam_name }}</td>
                                                <td>
                                                    <span class="badge bg-primary bg-opacity-10 text-primary">
                                                        {{ $row->subject_count }} subject(s)
                                                    </span>
                                                </td>
                                                <td class="text-center pe-4">
                                                    <div class="d-inline-flex align-items-center gap-1">
                                                        <a class="btn btn-sm btn-outline-primary"
                                                           href="{{ url('admin/examination/he_exam_schedule?' . http_build_query(['exam_id' => $row->exam_id, 'program_id' => request('program_id'), 'level_id' => $row->program_level_id, 'batch_id' => $row->batch_id])) }}"
                                                           title="Edit schedule">
                                                            <i class="bi bi-pencil-fill"></i>
                                                        </a>
                                                        <form method="POST" action="{{ route('admin.examination.schedule.notify-he') }}" class="m-0"
                                                              onsubmit="return confirm('Notify this programme/batch\'s students and parents about this exam schedule?')">
                                                            @csrf
                                                            <input type="hidden" name="exam_id" value="{{ $row->exam_id }}">
                                                            <input type="hidden" name="program_level_id" value="{{ $row->program_level_id }}">
                                                            <input type="hidden" name="batch_id" value="{{ $row->batch_id }}">
                                                            <button class="btn btn-sm btn-outline-success" title="Notify students &amp; parents">
                                                                <i class="bi bi-bell"></i>
                                                            </button>
                                                        </form>
                                                    </div>
                                                </td>
                                            </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @endif
                        @endif
                    </div>
                </div>
                @endif {{-- programs not empty --}}
                @endif {{-- HE tab --}}

            </div>
        </div>
    </main>
@endsection

@section('script')
<script>
    $('#schedule_class_id').on('change', function () {
        const classId = $(this).val();
        const $section = $('#schedule_section_id').html('<option value="">Loading…</option>');
        if (!classId) {
            $section.html('<option value="">All Sections</option>');
            return;
        }
        $.get('{{ route('admin.examination.ajax.sections') }}', { class_id: classId }, function (rows) {
            let html = '<option value="">All Sections</option>';
            rows.forEach(row => html += `<option value="${row.id}">Section ${row.name}</option>`);
            $section.html(html);
        });
    });

    // HE schedule list — load levels on program change
    $('#sl_he_prog').on('change', function () {
        const programId = $(this).val();
        const $level = $('#sl_he_level');
        const $batch = $('#sl_he_batch');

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

        $.get('{{ url('admin/higher-ed/api/batches-for-program') }}/' + programId, function (rows) {
            let html = '<option value="">— All Batches —</option>';
            rows.forEach(row => html += `<option value="${row.id}">${row.name || row.start_year}</option>`);
            $batch.html(html).prop('disabled', false);
        }).fail(function () {
            $batch.prop('disabled', false);
        });
    });
</script>
@endsection
