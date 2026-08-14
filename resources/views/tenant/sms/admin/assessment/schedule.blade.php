@extends('tenant.sms.layouts.app')
@php $header_title = 'Exam Schedule'; @endphp

@section('style')
<style>
    .sch-table { font-size:.82rem; }
    .sch-table thead th { font-size:.68rem; text-transform:uppercase; letter-spacing:.04em;
                          color:#64748b; background:#f8fafc; vertical-align:middle; white-space:nowrap; }
    .sch-table td, .sch-table th { padding:.4rem .45rem; vertical-align:middle; }
    .sch-sub { min-width:170px; }
    .sch-num { width:78px; text-align:center; }
    .sch-time { width:112px; }
    .sch-total { width:70px; text-align:center; font-weight:700; }
    .sch-meta { font-size:.7rem; color:#94a3b8; }
    .sch-done { background:#f0fdf4; }
    html.dark .sch-table thead th { background:#16263b; color:rgba(255,255,255,.78); }
    html.dark .sch-done { background:rgba(34,197,94,.08); }
</style>
@endsection

@section('content')
<main class="app-main">
    <div class="app-content-header">
        <div class="container-fluid">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-3 bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center flex-shrink-0"
                         style="width:46px;height:46px;font-size:1.4rem;">
                        <i class="bi bi-calendar-week-fill"></i>
                    </div>
                    <div>
                        <h4 class="mb-0 fw-semibold">Exam Schedule</h4>
                        <span class="text-muted small">{{ $assessment->name }} — subject, date, time, hall and marks in one grid</span>
                    </div>
                </div>
                <a href="{{ route('admin.assessment.show', $assessment->id) }}" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-arrow-left me-1"></i>Back
                </a>
            </div>
        </div>
    </div>

    <div class="app-content">
        <div class="container-fluid">

            @if (session('success')) <div class="alert alert-success py-2">{{ session('success') }}</div> @endif
            @if (session('error'))   <div class="alert alert-danger py-2">{{ session('error') }}</div>   @endif

            {{-- (1) Selector — V1's shape: choose the class, then the grid appears. --}}
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header border-bottom d-flex align-items-center gap-2 py-3">
                    <i class="bi bi-funnel-fill text-primary"></i>
                    <h6 class="mb-0 fw-semibold">Select Class</h6>
                </div>
                <div class="card-body bg-light bg-opacity-50">
                    <form method="GET" class="row g-3 align-items-end">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small text-secondary">
                                <i class="bi bi-building me-1"></i>Class <span class="text-danger">*</span>
                            </label>
                            <select name="scope" class="form-select" onchange="this.form.submit()">
                                @forelse ($scopes as $option)
                                    <option value="{{ $option->id }}" @selected($scope && $scope->id === $option->id)>
                                        {{ $option->classRoom->name ?? ('Class #'.$option->class_id) }}@if ($option->section_id) — section @endif
                                    </option>
                                @empty
                                    <option value="">— no classes on this assessment —</option>
                                @endforelse
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small text-secondary">
                                <i class="bi bi-diagram-3 me-1" style="color:#7c3aed;"></i>Hall for all rows
                                <span class="text-muted" style="font-size:.7rem;">(quick fill)</span>
                            </label>
                            <select id="quickHall" class="form-select" onchange="applyHallToAll(this.value)">
                                <option value="">— set each row individually —</option>
                                @foreach ($halls as $hall)
                                    <option value="{{ $hall->id }}">{{ $hall->hall_no }} ({{ $hall->no_of_seats }} seats)</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4 sch-meta">
                            One save writes the whole routine. A subject left blank is simply not
                            scheduled yet; a clash is reported on its own row.
                        </div>
                    </form>
                </div>
            </div>

            @if ($scopes->isEmpty())
                <div class="alert alert-warning py-2">
                    This assessment has no classes yet — add one on the
                    <a href="{{ route('admin.assessment.show', $assessment->id) }}">assessment page</a> first.
                </div>
            @elseif ($canManage && $available->isNotEmpty())
                <div class="card border-primary mb-3">
                    <div class="card-body py-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div>
                            <span class="fw-semibold small">{{ $available->count() }} subject(s) from this class are not on the assessment yet.</span>
                            <div class="sch-meta">{{ $available->take(6)->pluck('subject_name')->implode(', ') }}@if ($available->count() > 6) …@endif</div>
                        </div>
                        <form method="POST" action="{{ route('admin.assessment.subjects.sync', $assessment->id) }}">
                            @csrf
                            <button class="btn btn-sm btn-primary">Add them all</button>
                        </form>
                    </div>
                </div>
            @endif

            {{-- (2) The grid — V1's columns, on V2 tables. --}}
            @if ($rows->isNotEmpty())
                <form method="POST" action="{{ route('admin.assessment.schedule.routine', $assessment->id) }}">
                    @csrf
                    <div class="card border-0 shadow-sm">
                        <div class="table-responsive">
                            <table class="table table-bordered table-hover sch-table mb-0">
                                <thead>
                                    <tr>
                                        <th class="sch-sub">Subject <span class="text-danger">*</span></th>
                                        <th style="min-width:180px">Date (B.S.) <span class="text-danger">*</span></th>
                                        <th class="sch-time">Start <span class="text-danger">*</span></th>
                                        <th class="sch-time">End <span class="text-danger">*</span></th>
                                        <th style="min-width:130px">Hall</th>
                                        <th colspan="2" class="text-center" style="color:#2563eb;">
                                            Theory <small class="d-block fw-normal text-muted" style="font-size:.62rem;">Full / Pass</small>
                                        </th>
                                        <th colspan="2" class="text-center" style="color:#d97706;">
                                            Practical <small class="d-block fw-normal text-muted" style="font-size:.62rem;">Full / Pass</small>
                                        </th>
                                        <th class="sch-total">Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($rows as $row)
                                        @php
                                            $s = $row['session'];
                                            $subject = $row['subject'];
                                            $theory    = $subject->components->firstWhere('component_type', 'theory');
                                            $practical = $subject->components->firstWhere('component_type', 'practical');
                                            $fmt = fn ($v) => $v === null ? '' : rtrim(rtrim(number_format((float) $v, 2), '0'), '.');
                                        @endphp
                                        <tr class="{{ $s ? 'sch-done' : '' }}" data-row>
                                            <td>
                                                <div class="fw-semibold">{{ $row['name'] }}</div>
                                                <div class="sch-meta">{{ $s ? 'scheduled' : 'not scheduled' }}</div>
                                            </td>
                                            <td>
                                                <x-bs-date-input :name="'rows['.$subject->id.'][session_date]'"
                                                                 :value="$s?->session_date?->toDateString()" compact />
                                            </td>
                                            <td>
                                                <input type="time" name="rows[{{ $subject->id }}][starts_at]"
                                                       value="{{ $s ? substr($s->starts_at, 0, 5) : '' }}"
                                                       class="form-control form-control-sm" {{ $canManage ? '' : 'disabled' }}>
                                            </td>
                                            <td>
                                                <input type="time" name="rows[{{ $subject->id }}][ends_at]"
                                                       value="{{ $s ? substr($s->ends_at, 0, 5) : '' }}"
                                                       class="form-control form-control-sm" {{ $canManage ? '' : 'disabled' }}>
                                            </td>
                                            <td>
                                                <select name="rows[{{ $subject->id }}][exam_hall_id]"
                                                        class="form-select form-select-sm row-hall" {{ $canManage ? '' : 'disabled' }}>
                                                    <option value="">—</option>
                                                    @foreach ($halls as $hall)
                                                        <option value="{{ $hall->id }}" @selected($s && (int) $s->exam_hall_id === (int) $hall->id)>
                                                            {{ $hall->hall_no }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </td>

                                            {{-- Marks sit on the same row as the date, exactly as V1
                                                 did. Setting when a paper is and what it is out of is
                                                 one job; splitting it across two screens is what made
                                                 this feel wrong. --}}
                                            <td><input type="number" step="0.01" min="0" class="form-control form-control-sm sch-num mk"
                                                       name="rows[{{ $subject->id }}][theory_full]"
                                                       value="{{ $fmt($theory?->full_marks) }}" {{ $canManage ? '' : 'disabled' }}></td>
                                            <td><input type="number" step="0.01" min="0" class="form-control form-control-sm sch-num"
                                                       name="rows[{{ $subject->id }}][theory_pass]"
                                                       value="{{ $fmt($theory?->pass_marks) }}" {{ $canManage ? '' : 'disabled' }}></td>
                                            <td><input type="number" step="0.01" min="0" class="form-control form-control-sm sch-num mk"
                                                       name="rows[{{ $subject->id }}][practical_full]"
                                                       value="{{ $fmt($practical?->full_marks) }}" {{ $canManage ? '' : 'disabled' }}></td>
                                            <td><input type="number" step="0.01" min="0" class="form-control form-control-sm sch-num"
                                                       name="rows[{{ $subject->id }}][practical_pass]"
                                                       value="{{ $fmt($practical?->pass_marks) }}" {{ $canManage ? '' : 'disabled' }}></td>
                                            <td class="sch-total" data-total>
                                                {{ rtrim(rtrim(number_format($subject->effectiveFullMarks(), 2), '0'), '.') }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        @if ($canManage)
                            <div class="card-body border-top d-flex justify-content-between align-items-center flex-wrap gap-2">
                                <div class="sch-meta">
                                    Clashing halls, invigilators and student cohorts are reported per row —
                                    one bad row never discards the rest of the routine.
                                </div>
                                <div class="d-flex gap-2">
                                    <a href="{{ route('admin.assessment.admit-card', $assessment->id) }}" target="_blank"
                                       class="btn btn-sm btn-outline-dark">Admit cards</a>
                                    <button class="btn btn-primary fw-semibold">
                                        <i class="bi bi-check2-circle me-1"></i>Save schedule
                                    </button>
                                </div>
                            </div>
                        @endif
                    </div>
                </form>
            @elseif ($scopes->isNotEmpty())
                <div class="card border-0 shadow-sm">
                    <div class="card-body text-center py-5">
                        <div class="fw-semibold small text-muted">No subjects on this assessment yet</div>
                        <div class="sch-meta">Add the class's subjects above, then set their dates here.</div>
                    </div>
                </div>
            @endif

            {{-- (3) What is scheduled, in date order — the sheet a coordinator prints. --}}
            @if ($sessions->isNotEmpty())
                <div class="card border-0 shadow-sm mt-3">
                    <div class="card-header py-2 d-flex justify-content-between align-items-center">
                        <span class="fw-semibold small">Full routine ({{ $sessions->count() }} sitting(s))</span>
                        @if ($canManage)
                            <form method="POST" action="{{ route('admin.assessment.schedule.notify', $assessment->id) }}"
                                  onsubmit="return confirm('Send the routine to students and their families?');">
                                @csrf
                                <button class="btn btn-sm btn-outline-primary py-0">Notify families</button>
                            </form>
                        @endif
                    </div>
                    <ul class="list-group list-group-flush">
                        @foreach ($sessions as $session)
                            <li class="list-group-item d-flex justify-content-between align-items-center py-2">
                                <div>
                                    <span class="fw-semibold small">{{ $session->assessmentSubject->subject->name ?? 'Subject' }}</span>
                                    <div class="sch-meta">
                                        @bsDate($session->session_date, 'd M Y')
                                        &middot; {{ substr($session->starts_at, 0, 5) }}–{{ substr($session->ends_at, 0, 5) }}
                                        @if ($session->hall) &middot; {{ $session->hall->hall_no }} @endif
                                    </div>
                                </div>
                                <div class="d-flex gap-2 align-items-center">
                                    <a href="{{ route('admin.assessment.schedule.seats', [$assessment->id, $session->id]) }}"
                                       class="sch-meta text-decoration-none">seats</a>
                                    @if ($canAttend)
                                        <a href="{{ route('admin.assessment.schedule.attendance', [$assessment->id, $session->id]) }}"
                                           class="sch-meta text-decoration-none">attendance</a>
                                    @endif
                                    @if ($canManage)
                                        <form method="POST" action="{{ route('admin.assessment.schedule.destroy', [$assessment->id, $session->id]) }}"
                                              onsubmit="return confirm('Remove this sitting, its seat plan and its attendance?');">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-sm btn-link text-danger p-0 sch-meta">remove</button>
                                        </form>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

        </div>
    </div>
</main>
@endsection

@section('script')
<script>
// Quick-fill, straight from V1: a school usually sits one class in one hall all
// exam week, and setting it ten times is ten chances to differ.
function applyHallToAll(hallId) {
    if (!hallId) { return; }
    document.querySelectorAll('.row-hall').forEach(sel => { sel.value = hallId; });
}

// Live total, so a mark scheme that does not add up is visible before saving
// rather than after the results are calculated.
document.addEventListener('input', function (e) {
    if (!e.target.classList.contains('mk')) { return; }
    const row = e.target.closest('[data-row]');
    if (!row) { return; }
    let sum = 0;
    row.querySelectorAll('.mk').forEach(i => sum += parseFloat(i.value || 0));
    const cell = row.querySelector('[data-total]');
    if (cell) { cell.textContent = sum ? String(+sum.toFixed(2)) : '—'; }
});
</script>
@endsection
