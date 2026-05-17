@extends('tenant.sms.layouts.app')

@php $header_title = 'Substitution Management'; @endphp

@section('style')
    @include('tenant.sms.admin.smart_timetable._styles')
@endsection

@section('content')
<div class="container-fluid py-3 smart-tt">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h4 class="fw-bold mb-1"><i class="bi bi-person-plus-fill text-primary me-2"></i>Substitution Management</h4>
            <p class="text-muted small mb-0">Assign temporary teachers and add optional substitute pay into payroll workload.</p>
        </div>
        <a href="{{ route('admin.smart-timetable.setup') }}" class="btn btn-outline-secondary stable-action"><i class="bi bi-gear-fill me-1"></i>Setup</a>
    </div>

    <x-alert />

    <div class="smart-panel mb-3">
        <div class="panel-body">
            <form method="GET" action="{{ route('admin.smart-timetable.substitutions') }}" class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label">Date</label>
                    <input type="date" name="date" class="form-control" value="{{ $date }}">
                </div>
                <div class="col-md-4">
                    <button class="btn btn-primary stable-action"><i class="bi bi-funnel-fill me-1"></i>Load Day</button>
                </div>
            </form>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-xl-7">
            <div class="smart-panel">
                <div class="panel-head"><h6 class="panel-title"><i class="bi bi-calendar3-week-fill text-primary me-1"></i>Scheduled Periods</h6></div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light"><tr><th class="ps-3">Time</th><th>Class</th><th>Subject</th><th>Teacher</th><th class="text-end pe-3">Assign</th></tr></thead>
                        <tbody>
                        @forelse($slots as $slot)
                            <tr>
                                <td class="ps-3">{{ substr($slot->start_time, 0, 5) }} - {{ substr($slot->end_time, 0, 5) }}</td>
                                <td>{{ $slot->classRoom?->name ?? '-' }}{{ $slot->section?->name ? ' / '.$slot->section->name : '' }}</td>
                                <td>{{ $slot->subject?->name ?? '-' }}</td>
                                <td>{{ trim(($slot->teacher?->name ?? '').' '.($slot->teacher?->last_name ?? '')) ?: '-' }}</td>
                                <td class="text-end pe-3">
                                    <button type="button" class="btn btn-sm btn-outline-primary stable-action sub-btn"
                                        data-slot="{{ $slot->id }}"
                                        data-week="{{ $slot->week_id }}"
                                        data-start="{{ substr($slot->start_time, 0, 5) }}"
                                        data-end="{{ substr($slot->end_time, 0, 5) }}"
                                        data-subject="{{ $slot->subject_id }}"
                                        data-label="{{ e(($slot->subject?->name ?? 'Period').' '.substr($slot->start_time, 0, 5)) }}">
                                        <i class="bi bi-person-plus"></i>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">
                                    No scheduled periods found for this day. Create the class timetable first, then substitutions will appear here.
                                </td>
                            </tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-xl-5">
            <form method="POST" action="{{ route('admin.smart-timetable.substitutions.store') }}" class="smart-panel">
                @csrf
                <div class="panel-head"><h6 class="panel-title"><i class="bi bi-pencil-square text-success me-1"></i>Assign Substitute</h6></div>
                <div class="panel-body">
                    <input type="hidden" name="class_subject_timetable_id" id="subSlotId">
                    <input type="hidden" name="assignment_date" value="{{ $date }}">
                    <div class="mb-3">
                        <label class="form-label">Selected Period</label>
                        <input class="form-control" id="subSlotLabel" readonly placeholder="Choose a period from the table">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Free Teacher *</label>
                        <select name="substitute_teacher_id" id="freeTeacherSelect" class="form-select" required>
                            <option value="">Select a period first</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Substitute Pay</label>
                        <input name="pay_amount" type="number" min="0" step="0.01" class="form-control" placeholder="Optional amount for payroll">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Remarks</label>
                        <textarea name="remarks" class="form-control" rows="2"></textarea>
                    </div>
                    <button class="btn btn-success w-100 stable-action"><i class="bi bi-check2-circle me-1"></i>Save Substitution</button>
                </div>
            </form>

            <div class="smart-panel mt-3">
                <div class="panel-head"><h6 class="panel-title"><i class="bi bi-list-check text-primary me-1"></i>Today’s Substitutions</h6></div>
                <div class="panel-body">
                    @forelse($assignments as $assignment)
                        <div class="border-bottom pb-2 mb-2">
                            <div class="fw-semibold">{{ $assignment->teacher?->name }} {{ $assignment->teacher?->last_name }}</div>
                            <div class="text-muted small">{{ $assignment->classSlot?->subject?->name }} · Rs. {{ number_format($assignment->pay_amount, 2) }}</div>
                        </div>
                    @empty
                        <div class="text-muted small">No substitutions assigned yet.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.querySelectorAll('.sub-btn').forEach(button => {
    button.addEventListener('click', async () => {
        const select = document.getElementById('freeTeacherSelect');
        document.getElementById('subSlotId').value = button.dataset.slot;
        document.getElementById('subSlotLabel').value = button.dataset.label;
        select.innerHTML = '<option value="">Loading free teachers...</option>';

        const params = new URLSearchParams({
            week_id: button.dataset.week,
            start_time: button.dataset.start,
            end_time: button.dataset.end,
            subject_id: button.dataset.subject || ''
        });

        const response = await fetch(`{{ route('admin.smart-timetable.substitutions.free-teachers') }}?${params.toString()}`);
        const data = await response.json();
        select.innerHTML = '<option value="">Select teacher</option>';
        (data.teachers || []).forEach(teacher => {
            const option = document.createElement('option');
            option.value = teacher.id;
            option.textContent = teacher.name;
            select.appendChild(option);
        });
    });
});
</script>
@endpush
