@extends('tenant.sms.layouts.app')

@section('style')
<style>
    .mr-table { font-size:.82rem; }
    .mr-table th, .mr-table td { vertical-align:middle; padding:.35rem .4rem; }
    .mr-table thead th { font-size:.68rem; text-transform:uppercase; letter-spacing:.04em;
                         color:#64748b; background:#f8fafc; position:sticky; top:0; z-index:2; }
    .mr-table td.name, .mr-table th.name { position:sticky; left:0; background:#fff; z-index:1;
                                           min-width:190px; border-right:1px solid #e2e8f0; }
    .mr-table thead th.name { z-index:3; background:#f8fafc; }
    .mr-cell { width:74px; text-align:center; padding:.15rem .25rem; }
    .mr-meta { font-size:.7rem; color:#94a3b8; }
    .mr-full { font-weight:400; color:#94a3b8; }
</style>
@endsection

@section('content')
<div class="container-fluid">

    @if (session('success')) <div class="alert alert-success py-2">{{ session('success') }}</div> @endif
    @if (session('error'))   <div class="alert alert-danger py-2">{{ session('error') }}</div>   @endif

    <div class="d-flex flex-wrap justify-content-between align-items-start mb-3 gap-2">
        <div>
            <h5 class="mb-0 fw-bold">Marks Register</h5>
            <small class="text-muted">
                {{ $assessment->name }} — every subject on one grid, one row per student.
            </small>
        </div>
        <div class="d-flex gap-2">
            {{-- The per-subject grid is the right screen for a subject teacher;
                 this one is for whoever enters the whole class from paper. --}}
            {{-- Section filter (V1 parity). A 120-student class with three
                 sections is unusable as one list; this narrows the roster
                 without changing who is in the assessment. --}}
            @if ($sections->isNotEmpty())
                <form method="GET" class="d-flex align-items-center gap-2">
                    @foreach (request()->except(['section', 'page']) as $k => $v)
                        <input type="hidden" name="{{ $k }}" value="{{ is_array($v) ? '' : $v }}">
                    @endforeach
                    <label class="form-label small mb-0 text-muted">Section</label>
                    <select name="section" class="form-select form-select-sm" style="max-width:150px"
                            onchange="this.form.submit()">
                        <option value="">All sections</option>
                        @foreach ($sections as $s)
                            <option value="{{ $s->id }}" @selected((int) $sectionId === (int) $s->id)>{{ $s->name }}</option>
                        @endforeach
                    </select>
                </form>
            @endif
            <a href="{{ route('admin.assessment.entry', $assessment->id) }}"
               class="btn btn-sm btn-outline-secondary">One subject at a time</a>
            <a href="{{ route('admin.assessment.show', $assessment->id) }}"
               class="btn btn-sm btn-outline-secondary">Back</a>
        </div>
    </div>

    @if ($locked)
        <div class="alert alert-warning py-2">
            Entry is closed — these results have been verified. Changing a mark now needs an
            authorised correction.
        </div>
    @endif

    {{-- A theory+practical subject cannot be honestly shown as one cell, so it
         is linked out rather than flattened into a number that means nothing. --}}
    @if ($splitSubjects->isNotEmpty())
        <div class="alert alert-light border py-2 px-3" style="font-size:.8rem">
            <strong>{{ $splitSubjects->count() }} subject(s) are split into components</strong>
            and are entered on their own grid:
            @foreach ($splitSubjects as $s)
                <a href="{{ route('admin.assessment.entry', $assessment->id) }}?subject={{ $s->id }}"
                   class="text-decoration-none">{{ $s->subject->name ?? ('Subject #'.$s->subject_id) }}</a>{{ ! $loop->last ? ' · ' : '' }}
            @endforeach
        </div>
    @endif

    @if ($students->isEmpty())
        <div class="card"><div class="card-body text-center py-5 text-muted">
            No students in this assessment's classes.
        </div></div>
    @elseif ($subjects->isEmpty())
        <div class="card"><div class="card-body text-center py-5 text-muted">
            No single-column subjects to show here.
        </div></div>
    @else
        <form method="POST" action="{{ route('admin.assessment.entry.store-all', $assessment->id) }}">
            @csrf
            <div class="card">
                <div class="table-responsive" style="max-height:70vh">
                    <table class="table table-bordered table-hover mr-table mb-0">
                        <thead>
                            <tr>
                                <th class="name">Student</th>
                                @foreach ($subjects as $subject)
                                    <th class="text-center">
                                        {{ $subject->subject->name ?? ('Subject #'.$subject->subject_id) }}
                                        <div class="mr-full">
                                            / {{ rtrim(rtrim(number_format($subject->effectiveFullMarks(), 2), '0'), '.') }}
                                        </div>
                                    </th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($students as $student)
                                <tr>
                                    <td class="name">
                                        <div class="fw-semibold">{{ trim($student->name.' '.$student->last_name) }}</div>
                                        <div class="mr-meta">
                                            @if ($student->roll_number) Roll {{ $student->roll_number }} @endif
                                            @if ($student->admission_number) &middot; {{ $student->admission_number }} @endif
                                        </div>
                                    </td>
                                    @foreach ($subjects as $subject)
                                        @php
                                            $entry = $existing[$student->id][$subject->id] ?? null;
                                            $status = $entry?->status;
                                        @endphp
                                        <td class="text-center">
                                            {{-- Absent and exempt are statuses, not marks. Showing
                                                 a 0 here is the mistake the whole entry model
                                                 exists to prevent. --}}
                                            <input type="number" step="0.01" min="0"
                                                   name="cells[{{ $student->id }}][{{ $subject->id }}][value]"
                                                   value="{{ $entry && $entry->obtained !== null ? rtrim(rtrim(number_format((float) $entry->obtained, 2), '0'), '.') : '' }}"
                                                   class="form-control form-control-sm mr-cell"
                                                   {{ $locked || ! $canEnter ? 'disabled' : '' }}>
                                            <select name="cells[{{ $student->id }}][{{ $subject->id }}][status]"
                                                    class="form-select form-select-sm mr-cell mt-1"
                                                    style="font-size:.66rem"
                                                    {{ $locked || ! $canEnter ? 'disabled' : '' }}>
                                                @foreach ($statuses as $value => $label)
                                                    <option value="{{ $value }}" @selected($status && $status->value === $value)>
                                                        {{ $label }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($canEnter && ! $locked)
                    <div class="card-body border-top d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div class="mr-meta">
                            A blank cell stays "not entered" — it never becomes a zero. A mark above the
                            subject's maximum is refused on that cell alone; the rest of the register saves.
                        </div>
                        <button class="btn btn-sm btn-primary">Save register</button>
                    </div>
                @endif
            </div>
        </form>
    @endif

</div>
@endsection
