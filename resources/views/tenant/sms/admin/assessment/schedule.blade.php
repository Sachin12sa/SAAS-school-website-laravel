@extends('tenant.sms.layouts.app')

@section('style')
<style>
    .sc-row { font-size:.83rem; }
    .sc-meta { font-size:.7rem; color:#94a3b8; }
    .sc-form .form-label { font-size:.7rem; margin-bottom:.15rem; color:#475569; }
</style>
@endsection

@section('content')
<div class="container-fluid">

    @if (session('success')) <div class="alert alert-success py-2">{{ session('success') }}</div> @endif
    @if (session('error'))   <div class="alert alert-danger py-2">{{ session('error') }}</div>   @endif

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            <h5 class="mb-0 fw-bold">Exam Schedule</h5>
            <div class="sc-meta">{{ $assessment->name }} — one sitting per subject; clashing students, halls or invigilators are refused.</div>
        </div>
        <div class="d-flex gap-2">
            @if ($canManage && $sessions->isNotEmpty())
                <form method="POST" action="{{ route('admin.assessment.schedule.notify', $assessment->id) }}"
                      onsubmit="return confirm('Send the routine to every student in this assessment\'s classes?');">
                    @csrf
                    <button class="btn btn-sm btn-primary">Notify families</button>
                </form>
            @endif
            <a href="{{ route('admin.assessment.show', $assessment->id) }}" class="btn btn-sm btn-outline-secondary">Back</a>
        </div>
    </div>

    <div class="card mb-3">
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0 sc-row">
                <thead class="table-light">
                    <tr>
                        <th>Subject</th><th>Date</th><th>Time</th><th>Hall</th><th>Invigilator</th><th class="text-end">&nbsp;</th>
                    </tr>
                </thead>
                <tbody>
                @forelse ($sessions as $session)
                    <tr>
                        <td class="fw-semibold">{{ $session->assessmentSubject->subject->name ?? ('Subject #'.$session->assessmentSubject->subject_id) }}</td>
                        <td>{{ $session->session_date->format('d M Y') }}</td>
                        <td>{{ substr($session->starts_at, 0, 5) }}–{{ substr($session->ends_at, 0, 5) }}</td>
                        <td>{{ $session->hall->hall_no ?? '—' }}</td>
                        <td>{{ $session->invigilator ? trim($session->invigilator->name.' '.($session->invigilator->last_name ?? '')) : '—' }}</td>
                        <td class="text-end">
                            <div class="d-inline-flex gap-1">
                                @if ($canManage)
                                    <form method="POST" action="{{ route('admin.assessment.schedule.seats.allocate', [$assessment->id, $session->id]) }}">
                                        @csrf <button class="btn btn-sm btn-outline-secondary" title="Deal seats in roll order">Seats</button>
                                    </form>
                                @endif
                                @if ($canAttend)
                                    <a href="{{ route('admin.assessment.schedule.attendance', [$assessment->id, $session->id]) }}"
                                       class="btn btn-sm btn-outline-secondary">Attendance</a>
                                @endif
                                @if ($canManage)
                                    <form method="POST" action="{{ route('admin.assessment.schedule.destroy', [$assessment->id, $session->id]) }}"
                                          onsubmit="return confirm('Remove this session?');">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger">×</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">No sessions yet — schedule the first subject below.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($canManage && $unscheduled->isNotEmpty())
        <div class="card sc-form">
            <div class="card-header py-2 fw-semibold small">Schedule a sitting</div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.assessment.schedule.store', $assessment->id) }}">
                    @csrf
                    <div class="row g-2">
                        <div class="col-md-3">
                            <label class="form-label">Subject</label>
                            <select name="assessment_subject_id" class="form-select form-select-sm" required>
                                @foreach ($unscheduled as $subject)
                                    <option value="{{ $subject->id }}">{{ $subject->subject->name ?? ('Subject #'.$subject->subject_id) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Date</label>
                            <input type="date" name="session_date" value="{{ old('session_date') }}" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Starts</label>
                            <input type="time" name="starts_at" value="{{ old('starts_at', '10:00') }}" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Ends</label>
                            <input type="time" name="ends_at" value="{{ old('ends_at', '13:00') }}" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Hall</label>
                            <select name="exam_hall_id" class="form-select form-select-sm">
                                <option value="">— none —</option>
                                @foreach ($halls as $hall)
                                    <option value="{{ $hall->id }}" @selected(old('exam_hall_id') == $hall->id)>
                                        {{ $hall->hall_no }} ({{ $hall->no_of_seats }} seats)
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Invigilator</label>
                            <select name="invigilator_id" class="form-select form-select-sm">
                                <option value="">— none —</option>
                                @foreach ($invigilators as $staff)
                                    <option value="{{ $staff->id }}" @selected(old('invigilator_id') == $staff->id)>
                                        {{ trim($staff->name.' '.($staff->last_name ?? '')) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2 d-flex align-items-end">
                            <button class="btn btn-sm btn-primary w-100">Schedule</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    @elseif ($unscheduled->isEmpty() && $sessions->isNotEmpty())
        <div class="sc-meta">Every subject has its sitting. 🎉</div>
    @endif
</div>
@endsection
