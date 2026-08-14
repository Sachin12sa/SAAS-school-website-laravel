@extends('tenant.sms.layouts.app')

@section('style')
<style>
    .rt-meta  { font-size:.72rem; color:#64748b; }
    .rt-null  { color:#cbd5e1; }
    .rt-table td, .rt-table th { vertical-align:middle; font-size:.83rem; }
    .rt-table th { font-size:.68rem; text-transform:uppercase; letter-spacing:.05em; color:#94a3b8; }
    .rt-table input, .rt-table select { font-size:.8rem; }
    .rt-scheduled { background:#f0fdf4; }
</style>
@endsection

@section('content')
<div class="container-fluid">

    @if (session('success')) <div class="alert alert-success py-2">{{ session('success') }}</div> @endif
    @if (session('error'))   <div class="alert alert-danger py-2">{{ session('error') }}</div>   @endif

    <div class="d-flex flex-wrap justify-content-between align-items-start mb-3 gap-2">
        <div>
            <h5 class="mb-0 fw-bold">Exam Routine</h5>
            <small class="text-muted">
                {{ $assessment->name }} — one row per subject. Fill the dates, save once.
            </small>
        </div>
        <a href="{{ route('admin.assessment.show', $assessment->id) }}" class="btn btn-sm btn-outline-secondary">Back</a>
    </div>

    {{-- Class picker. The routine is built per class, the way a school builds
         it — not per subject, which is where V2 went wrong. --}}
    @if ($scopes->isNotEmpty())
        <div class="card mb-3">
            <div class="card-body py-2 d-flex flex-wrap align-items-center gap-2">
                <span class="rt-meta">Class:</span>
                @foreach ($scopes as $option)
                    <a href="{{ route('admin.assessment.schedule', $assessment->id) }}?scope={{ $option->id }}"
                       class="btn btn-sm {{ $scope && $scope->id === $option->id ? 'btn-primary' : 'btn-outline-secondary' }} py-0">
                        {{ $option->classRoom->name ?? ('Class #'.$option->class_id) }}
                        @if ($option->section_id) <span class="rt-meta">· section</span> @endif
                    </a>
                @endforeach
            </div>
        </div>
    @else
        <div class="alert alert-warning py-2">
            This assessment has no classes yet. Add one on the
            <a href="{{ route('admin.assessment.show', $assessment->id) }}">assessment page</a> —
            without a class there are no subjects to schedule.
        </div>
    @endif

    {{-- The school already recorded which subjects this class studies. --}}
    @if ($canManage && $available->isNotEmpty())
        <div class="card border-primary mb-3">
            <div class="card-body py-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <span class="fw-semibold small">{{ $available->count() }} subject(s) from this assessment's classes are not on it yet.</span>
                    <div class="rt-meta">
                        {{ $available->take(6)->pluck('subject_name')->implode(', ') }}@if ($available->count() > 6) …@endif
                    </div>
                </div>
                <form method="POST" action="{{ route('admin.assessment.subjects.sync', $assessment->id) }}">
                    @csrf
                    <button class="btn btn-sm btn-primary">Add them all</button>
                </form>
            </div>
        </div>
    @endif

    @if ($rows->isEmpty())
        <div class="card">
            <div class="card-body text-center py-5">
                <div class="fw-semibold small text-muted">No subjects on this assessment yet</div>
                <div class="rt-meta">Add the class's subjects above, then set their dates here.</div>
            </div>
        </div>
    @else
        <form method="POST" action="{{ route('admin.assessment.schedule.routine', $assessment->id) }}">
            @csrf
            <div class="card">
                <div class="table-responsive">
                    <table class="table table-hover rt-table mb-0">
                        <thead>
                            <tr class="table-light">
                                <th class="ps-3">Subject</th>
                                <th style="min-width:190px">Date (B.S.)</th>
                                <th style="width:120px">Start</th>
                                <th style="width:120px">End</th>
                                <th style="min-width:130px">Hall</th>
                                <th style="min-width:160px">Invigilator</th>
                                <th class="text-end pe-3" style="width:90px"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($rows as $row)
                                @php $s = $row['session']; @endphp
                                <tr class="{{ $s ? 'rt-scheduled' : '' }}">
                                    <td class="ps-3">
                                        <div class="fw-semibold">{{ $row['name'] }}</div>
                                        <div class="rt-meta">
                                            max {{ rtrim(rtrim(number_format($row['subject']->effectiveFullMarks(), 2), '0'), '.') }}
                                            @if ($s)
                                                &middot; scheduled
                                            @endif
                                        </div>
                                    </td>
                                    <td>
                                        {{-- The school's own B.S. picker. It submits A.D. in the
                                             hidden field, so storage stays A.D. and every existing
                                             query, report and the mobile API keep working. --}}
                                        <x-bs-date-input :name="'rows['.$row['subject']->id.'][session_date]'"
                                                         :value="$s?->session_date?->toDateString()"
                                                         compact />
                                    </td>
                                    <td>
                                        <input type="time" name="rows[{{ $row['subject']->id }}][starts_at]"
                                               value="{{ $s ? substr($s->starts_at, 0, 5) : '' }}"
                                               class="form-control form-control-sm" {{ $canManage ? '' : 'disabled' }}>
                                    </td>
                                    <td>
                                        <input type="time" name="rows[{{ $row['subject']->id }}][ends_at]"
                                               value="{{ $s ? substr($s->ends_at, 0, 5) : '' }}"
                                               class="form-control form-control-sm" {{ $canManage ? '' : 'disabled' }}>
                                    </td>
                                    <td>
                                        <select name="rows[{{ $row['subject']->id }}][exam_hall_id]"
                                                class="form-select form-select-sm" {{ $canManage ? '' : 'disabled' }}>
                                            <option value="">—</option>
                                            @foreach ($halls as $hall)
                                                <option value="{{ $hall->id }}" @selected($s && (int) $s->exam_hall_id === (int) $hall->id)>
                                                    {{ $hall->hall_no }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td>
                                        <select name="rows[{{ $row['subject']->id }}][invigilator_id]"
                                                class="form-select form-select-sm" {{ $canManage ? '' : 'disabled' }}>
                                            <option value="">—</option>
                                            @foreach ($invigilators as $person)
                                                <option value="{{ $person->id }}" @selected($s && (int) $s->invigilator_id === (int) $person->id)>
                                                    {{ trim($person->name.' '.$person->last_name) }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td class="text-end pe-3">
                                        @if ($s)
                                            <a href="{{ route('admin.assessment.schedule.seats', [$assessment->id, $s->id]) }}"
                                               class="btn btn-sm btn-link p-0 rt-meta">seats</a>
                                            @if ($canAttend)
                                                <br>
                                                <a href="{{ route('admin.assessment.schedule.attendance', [$assessment->id, $s->id]) }}"
                                                   class="btn btn-sm btn-link p-0 rt-meta">attendance</a>
                                            @endif
                                        @else
                                            <span class="rt-null">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($canManage)
                    <div class="card-body border-top d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div class="rt-meta">
                            A subject left blank is simply not scheduled yet. Clashing halls,
                            invigilators and student cohorts are reported per row — one bad row
                            never discards the rest of the routine.
                        </div>
                        <button class="btn btn-sm btn-primary">Save routine</button>
                    </div>
                @endif
            </div>
        </form>
    @endif

    {{-- Everything scheduled, in date order — the view a coordinator prints. --}}
    @if ($sessions->isNotEmpty())
        <div class="card mt-3">
            <div class="card-header py-2 fw-semibold small d-flex justify-content-between align-items-center">
                <span>Full routine ({{ $sessions->count() }} sitting(s))</span>
                @if ($canManage)
                    <a href="{{ route('admin.assessment.admit-card', $assessment->id) }}" target="_blank"
                       class="btn btn-sm btn-outline-dark py-0 me-1">Admit cards</a>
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
                            <span class="fw-semibold small">
                                {{ $session->assessmentSubject->subject->name ?? 'Subject' }}
                            </span>
                            <div class="rt-meta">
                                @bsDate($session->session_date, 'd M Y')
                                &middot; {{ substr($session->starts_at, 0, 5) }}–{{ substr($session->ends_at, 0, 5) }}
                                @if ($session->hall) &middot; {{ $session->hall->hall_no }} @endif
                                @if ($session->invigilator)
                                    &middot; {{ trim($session->invigilator->name.' '.$session->invigilator->last_name) }}
                                @endif
                            </div>
                        </div>
                        @if ($canManage)
                            <form method="POST" action="{{ route('admin.assessment.schedule.destroy', [$assessment->id, $session->id]) }}"
                                  onsubmit="return confirm('Remove this sitting, its seat plan and its attendance?');">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-link text-danger p-0 rt-meta">remove</button>
                            </form>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

</div>
@endsection
