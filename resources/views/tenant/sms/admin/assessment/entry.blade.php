@extends('tenant.sms.layouts.app')

@section('style')
<style>
    .mk-grid { min-width: 640px; }
    .mk-grid thead th { background:#f8fafc; font-size:.72rem; text-transform:uppercase; letter-spacing:.03em; color:#475569; }
    .mk-grid td { vertical-align: middle; }
    .mk-grid input[type=number] { width: 90px; text-align:right; }
    .mk-name { min-width: 200px; }
    .mk-meta { font-size:.7rem; color:#94a3b8; }
    .mk-max  { font-size:.68rem; color:#94a3b8; font-weight:600; }
    .mk-sub-tabs .nav-link { font-size:.8rem; padding:.3rem .7rem; }
    .mk-progress { height:6px; }
    /* An absent row is visibly not a zero row. */
    tr.is-absent td { background:#fef2f2; }
    tr.is-absent input[type=number] { opacity:.35; pointer-events:none; }
</style>
@endsection

@section('content')
<div class="container-fluid">

    {{-- Same selector as the register, so moving between the two layouts does
         not mean learning a second way to choose a class. --}}
    <x-exam.selector
        :action="route('admin.assessment.entry', $assessment->id)"
        :classes="$classes"
        :sections="$sections"
        :class-id="$classId"
        :section-id="$sectionId"
        title="Search Marks Entry"
        load-text="Load Students"
        :hidden="['subject' => $subject->id]" />

    @if (session('success')) <div class="alert alert-success py-2">{{ session('success') }}</div> @endif
    @if (session('error'))   <div class="alert alert-danger py-2">{{ session('error') }}</div>   @endif

    <div class="d-flex flex-wrap justify-content-between align-items-start mb-3 gap-2">
        <div>
            <h5 class="mb-0 fw-bold">Marks Entry</h5>
            <div class="mk-meta">{{ $assessment->name }} &middot; {{ $assessment->type->label() }}</div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('admin.assessment.entry', $assessment->id) }}?all=1"
               class="btn btn-sm btn-outline-primary">All subjects</a>

            @if ($canEnter && ! $locked)
                {{-- Typing 1,200 marks from paper is the job this module exists
                     to shorten, so the offer belongs on the screen where that
                     typing happens, not buried in a setup menu. --}}
                <a href="{{ route('admin.assessment.import', ['assessment' => $assessment->id, 'subject' => $subject->id]) }}"
                   class="btn btn-sm btn-outline-success">
                    <i class="bi bi-upload me-1"></i>Import from file
                </a>
            @endif

            <a href="{{ route('admin.assessment.show', $assessment->id) }}" class="btn btn-sm btn-outline-secondary">
                Back to assessment
            </a>
        </div>
    </div>

    @if ($locked && $canRequestCorrection)
        {{-- Entry is closed, which is exactly when a wrong mark gets noticed.
             Without this the teacher who spotted it has no route at all except
             finding an administrator and telling them, which leaves no record
             of who saw it, what it was, or why anybody agreed. --}}
        <details class="card border-warning mb-3">
            <summary class="card-body py-2 small fw-semibold" style="cursor:pointer;">
                <i class="bi bi-pencil-square me-1"></i>Found a wrong mark? Request a correction
            </summary>
            <div class="card-body border-top py-2">
                <form method="POST" action="{{ route('admin.assessment.corrections.store', $assessment->id) }}"
                      class="row g-2 align-items-end">
                    @csrf
                    <input type="hidden" name="assessment_subject_id" value="{{ $subject->id }}">

                    <div class="col-md-3">
                        <label class="form-label small mb-1">Student</label>
                        <select name="student_id" class="form-select form-select-sm" required>
                            <option value="">— choose —</option>
                            @foreach ($students as $s)
                                <option value="{{ $s->id }}">
                                    {{ $s->roll_number ? $s->roll_number.'. ' : '' }}{{ trim($s->name.' '.($s->last_name ?? '')) }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    @if ($components->isNotEmpty())
                        <div class="col-md-2">
                            <label class="form-label small mb-1">Paper</label>
                            <select name="assessment_component_id" class="form-select form-select-sm">
                                @foreach ($components as $component)
                                    <option value="{{ $component->id }}">{{ $component->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <div class="col-md-2">
                        <label class="form-label small mb-1">Should be</label>
                        <select name="requested_status" class="form-select form-select-sm" required>
                            @foreach ($statuses as $value => $label)
                                <option value="{{ $value }}" @selected($value === 'entered')>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-2">
                        <label class="form-label small mb-1">Mark</label>
                        <input type="number" step="0.01" min="0" name="requested_marks"
                               class="form-control form-control-sm" placeholder="leave blank if absent">
                    </div>

                    <div class="col-md-3">
                        <label class="form-label small mb-1">Why <span class="text-danger">*</span></label>
                        <input type="text" name="reason" class="form-control form-control-sm"
                               placeholder="e.g. addition error on page 3" required minlength="5">
                    </div>

                    <div class="col-12">
                        <button class="btn btn-sm btn-outline-warning">Send for review</button>
                        <span class="mk-meta ms-2">Nothing changes until someone approves it.</span>
                    </div>
                </form>
            </div>
        </details>
    @endif

    @if ($locked)
        <div class="alert alert-warning py-2 small">
            @if ($assessment->entryIsLocked())
                <i class="bi bi-lock-fill me-1"></i>
                <strong>Mark entry was closed by the school.</strong>
                An administrator can reopen it from the assessment page.
            @else
                Results are <strong>{{ $assessment->status->label() }}</strong> — marks can no longer be edited.
                Use a correction on the assessment page instead.
            @endif
        </div>
    @endif

    {{-- Subject picker --}}
    <ul class="nav nav-pills mk-sub-tabs mb-3 gap-1">
        @foreach ($subjects as $s)
            <li class="nav-item">
                <a class="nav-link {{ $s->id === $subject->id ? 'active' : '' }}"
                   href="{{ route('admin.assessment.entry', ['assessment' => $assessment->id, 'subject' => $s->id]) }}">
                    {{ $s->subject->name ?? ('Subject #'.$s->subject_id) }}
                </a>
            </li>
        @endforeach
    </ul>

    {{-- Progress --}}
    <div class="card card-body py-2 mb-3">
        <div class="d-flex justify-content-between small mb-1">
            <span class="text-muted">Entry progress for this subject</span>
            <span class="fw-semibold">{{ $progress['complete'] }} / {{ $progress['expected'] }} done</span>
        </div>
        <div class="progress mk-progress">
            <div class="progress-bar bg-success" style="width: {{ $progress['percent'] }}%"></div>
        </div>
        @if ($progress['pending'] > 0)
            <div class="mk-meta mt-1">{{ $progress['pending'] }} still to enter.</div>
        @endif
    </div>

    <form method="POST" action="{{ route('admin.assessment.entry.store', $assessment->id) }}">
        @csrf
        <input type="hidden" name="subject_id" value="{{ $subject->id }}">

        <div class="card">
            <div class="table-responsive">
                <table class="table table-sm mk-grid mb-0">
                    <thead>
                        <tr>
                            <th style="width:60px">Roll</th>
                            <th class="mk-name">Student</th>
                            @forelse ($components as $component)
                                <th class="text-end">
                                    {{ $component->name }}
                                    <div class="mk-max">max {{ rtrim(rtrim(number_format((float) $component->full_marks, 2), '0'), '.') }}</div>
                                </th>
                            @empty
                                <th class="text-end">
                                    Marks
                                    <div class="mk-max">max {{ rtrim(rtrim(number_format($subject->effectiveFullMarks(), 2), '0'), '.') }}</div>
                                </th>
                            @endforelse
                            <th style="width:150px">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse ($students as $student)
                        @php
                            $rows      = $existing[$student->id] ?? collect();
                            $rowStatus = optional($rows->first())->status?->value ?? 'not_entered';
                        @endphp
                        <tr class="{{ in_array($rowStatus, ['absent','exempt','na'], true) ? 'is-absent' : '' }}">
                            <td class="text-muted">{{ $student->roll_number ?? '—' }}</td>
                            <td>
                                {{ trim($student->name.' '.($student->last_name ?? '')) }}
                                <div class="mk-meta">{{ $student->admission_number }}</div>
                            </td>

                            @forelse ($components as $component)
                                @php $entry = $rows[$component->id] ?? null; @endphp
                                <td class="text-end">
                                    <input type="number" step="0.01" min="0"
                                           class="form-control form-control-sm d-inline-block"
                                           name="rows[{{ $student->id }}][c{{ $component->id }}]"
                                           value="{{ $entry && $entry->obtained !== null ? rtrim(rtrim(number_format((float) $entry->obtained, 2), '0'), '.') : '' }}"
                                           @disabled($locked || ! $canEnter)>
                                </td>
                            @empty
                                @php $entry = $rows[0] ?? null; @endphp
                                <td class="text-end">
                                    <input type="number" step="0.01" min="0"
                                           class="form-control form-control-sm d-inline-block"
                                           name="rows[{{ $student->id }}][value]"
                                           value="{{ $entry && $entry->obtained !== null ? rtrim(rtrim(number_format((float) $entry->obtained, 2), '0'), '.') : '' }}"
                                           @disabled($locked || ! $canEnter)>
                                </td>
                            @endforelse

                            <td>
                                {{-- Blank is "not entered", which is not the same
                                     as a zero and not the same as absent. --}}
                                <select name="rows[{{ $student->id }}][status]"
                                        class="form-select form-select-sm"
                                        @disabled($locked || ! $canEnter)>
                                    @foreach ($statuses as $value => $label)
                                        <option value="{{ $value }}" @selected($rowStatus === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center text-muted py-4">
                                No students found for this assessment's classes.
                            </td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if (! $locked && $canEnter && $students->isNotEmpty())
            <div class="d-flex gap-2 mt-3">
                <button type="submit" class="btn btn-primary">Save marks</button>
                <a href="{{ route('admin.assessment.show', $assessment->id) }}" class="btn btn-outline-secondary">Done</a>
            </div>
            <div class="mk-meta mt-2">
                A blank cell means “not entered yet”. Use the status column to record a student as absent —
                never type 0 for an absence.
            </div>
        @endif
    </form>

        {{-- Paging is OUTSIDE the form on purpose: a pager link is a GET, and
             putting it inside would tempt a browser into submitting the grid.
             Marks on this page are saved by the button above; the warning below
             is what stops a half-typed page being lost to a page change. --}}
        @if ($students->hasPages())
            <div class="d-flex flex-wrap justify-content-between align-items-center mt-3 gap-2">
                <div class="mk-meta">
                    Showing {{ $students->firstItem() }}–{{ $students->lastItem() }}
                    of {{ $students->total() }} students.
                    <strong>Save this page before moving to the next.</strong>
                </div>
                {{ $students->links() }}
            </div>
        @endif
</div>
@endsection

@section('script')
<script>
// Paging away from typed-but-unsaved marks loses them without a word. The
// browser's own confirmation is the only thing that reliably interrupts a link
// click, and losing a page of hand-entered marks is worth interrupting for.
(function () {
    var form = document.querySelector('form[method="POST"]');
    if (!form) { return; }

    var dirty = false;
    form.addEventListener('input', function () { dirty = true; });
    form.addEventListener('submit', function () { dirty = false; });

    window.addEventListener('beforeunload', function (e) {
        if (!dirty) { return; }
        e.preventDefault();
        e.returnValue = '';
    });
})();

    // Absent/exempt rows grey out their inputs immediately, so the grid never
    // looks like it is storing a zero for a student who did not sit the paper.
    document.querySelectorAll('select[name$="[status]"]').forEach(function (select) {
        select.addEventListener('change', function () {
            var row = select.closest('tr');
            var off = ['absent', 'exempt', 'na'].indexOf(select.value) !== -1;
            row.classList.toggle('is-absent', off);
            if (off) {
                row.querySelectorAll('input[type=number]').forEach(function (input) { input.value = ''; });
            }
        });
    });
</script>
@endsection
