@extends('tenant.sms.layouts.app')

@section('style')
<style>
    .at-meta { font-size:.72rem; color:var(--as-muted); }
    .at-row { font-size:.85rem; }
    tr.is-absent td { background:var(--as-fail-bg); }
</style>
@endsection

@section('content')
<div class="container-fluid">

    @if (session('success')) <div class="alert alert-success py-2">{{ session('success') }}</div> @endif
    @if (session('error'))   <div class="alert alert-danger py-2">{{ session('error') }}</div>   @endif

    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h5 class="mb-0 fw-bold">Exam Attendance</h5>
            <div class="at-meta">
                {{ $assessment->name }} — {{ $session->assessmentSubject->subject->name ?? 'Subject' }}
                · {{ bs_date($session->session_date, 'd M Y') }}
                · separate from daily attendance
            </div>
        </div>
        <a href="{{ route('admin.assessment.schedule', $assessment->id) }}" class="btn btn-sm btn-outline-secondary">Back</a>
    </div>

    <form method="POST" action="{{ route('admin.assessment.schedule.attendance.store', [$assessment->id, $session->id]) }}">
        @csrf
        <div class="card mb-3">
            <table class="table table-sm align-middle mb-0 at-row">
                <thead class="table-light">
                    <tr><th>Roll</th><th>Student</th><th style="width:120px">Absent?</th></tr>
                </thead>
                <tbody>
                @forelse ($students as $student)
                    @php $isAbsent = ($marked[$student->id]->status ?? 'present') === 'absent'; @endphp
                    <tr class="{{ $isAbsent ? 'is-absent' : '' }}">
                        <td class="text-muted">{{ $student->roll_number ?? '—' }}</td>
                        <td>{{ trim($student->name.' '.($student->last_name ?? '')) }}</td>
                        <td>
                            <input type="checkbox" class="form-check-input" name="absent[]" value="{{ $student->id }}"
                                   @checked($isAbsent) @disabled(! $canAttend)>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="text-center text-muted py-4">No students in this assessment's classes.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

        @if ($canAttend && $students->isNotEmpty())
            <div class="d-flex gap-2">
                <button class="btn btn-primary btn-sm">Save attendance</button>
            </div>
        @endif
    </form>

    @if ($canAttend && $marked->where('status', 'absent')->isNotEmpty())
        <form method="POST" action="{{ route('admin.assessment.schedule.attendance.apply', [$assessment->id, $session->id]) }}" class="mt-2"
              onsubmit="return confirm('Record these absences in the marks grid? Absent students get absent entries for this subject — never zeros.');">
            @csrf
            <button class="btn btn-outline-warning btn-sm">Apply absences to the marks grid</button>
        </form>
    @endif
</div>
@endsection
