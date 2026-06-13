@extends('tenant.sms.layouts.app')
@section('content')
<main class="app-main">
    <div class="app-content-header">
        <div class="container-fluid">
            <div class="row align-items-center py-1">
                <div class="col-sm-6">
                    <h4 class="mb-0 fw-semibold">
                        <i class="bi bi-person-plus me-2 text-success"></i>Assign: {{ $discount->name }}
                    </h4>
                    <small class="text-muted">
                        @if($discount->value_type === 'percent')
                            {{ $discount->value }}% off
                        @else
                            Rs. {{ number_format($discount->value, 2) }} off
                        @endif
                        &bull; {{ ucfirst(str_replace('_', ' ', $discount->combination_rule)) }}
                        &bull; {{ $discount->category_label }}
                    </small>
                </div>
                <div class="col-sm-6 text-sm-end">
                    <a href="{{ route('admin.finance.discounts.index') }}" class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-arrow-left me-1"></i> Back to Discounts
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="app-content">
        <div class="container-fluid">
            @include('tenant.sms.admin.finance._alerts')

            <div class="row g-4">
                {{-- Left: Assign New Students --}}
                <div class="col-lg-7">
                    <div class="card border-0 shadow-sm rounded-3">
                        <div class="card-header bg-success bg-opacity-10 border-0">
                            <h6 class="mb-0 fw-semibold text-success">Assign to Students</h6>
                        </div>
                        <div class="card-body">
                            {{-- Class Filter --}}
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Filter by Class</label>
                                <select id="classFilter" class="form-select">
                                    <option value="">— Select a class to load students —</option>
                                    @foreach($classes as $class)
                                        <option value="{{ $class->id }}">{{ $class->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            {{-- Student Checklist (loaded via JS) --}}
                            <div id="studentListContainer" class="mb-3" style="display:none">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <label class="form-label fw-semibold mb-0">Select Students</label>
                                    <div>
                                        <button type="button" class="btn btn-sm btn-outline-secondary" id="selectAll">All</button>
                                        <button type="button" class="btn btn-sm btn-outline-secondary ms-1" id="selectNone">None</button>
                                    </div>
                                </div>
                                <div id="studentList" class="border rounded-2 p-2" style="max-height:320px;overflow-y:auto">
                                    <div class="text-center text-muted py-3">Loading...</div>
                                </div>
                            </div>

                            <form action="{{ route('admin.finance.discounts.assign.store', $discount) }}" method="POST" id="assignForm">
                                @csrf
                                <div id="hiddenStudentInputs"></div>
                                <div class="mb-3">
                                    <label class="form-label">Notes (optional)</label>
                                    <textarea name="notes" class="form-control" rows="2" placeholder="Reason for assignment..."></textarea>
                                </div>
                                <button type="submit" class="btn btn-success" id="assignBtn" disabled>
                                    <i class="bi bi-check-circle me-1"></i> Assign Selected Students
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

                {{-- Right: Currently Assigned --}}
                <div class="col-lg-5">
                    <div class="card border-0 shadow-sm rounded-3">
                        <div class="card-header bg-primary bg-opacity-10 border-0 d-flex justify-content-between align-items-center">
                            <h6 class="mb-0 fw-semibold text-primary">Currently Assigned Students</h6>
                            <span class="badge bg-primary">{{ count($assignedStudentIds) }}</span>
                        </div>
                        <div class="card-body p-0">
                            @php $assignments = $activeAssignments; @endphp

                            @if($assignments->isEmpty())
                                <div class="text-center text-muted py-4">
                                    <i class="bi bi-people fs-3 d-block mb-2"></i>
                                    No students assigned yet.
                                </div>
                            @else
                                <ul class="list-group list-group-flush">
                                    @foreach($assignments as $a)
                                    <li class="list-group-item d-flex justify-content-between align-items-center py-2 px-3">
                                        <div>
                                            <span class="fw-semibold">{{ $a->student?->name ?? 'Unknown' }}</span>
                                            @if($a->student?->admission_number)
                                                <small class="text-muted ms-1">({{ $a->student->admission_number }})</small>
                                            @endif
                                            <small class="text-muted d-block">Assigned {{ bs_date($a->assigned_at, 'd M Y') ?? \Carbon\Carbon::parse($a->created_at)->format('d M Y') }}</small>
                                        </div>
                                        <form action="{{ route('admin.finance.discounts.assignments.revoke', $a) }}" method="POST"
                                            onsubmit="return confirm('Revoke this discount from {{ $a->student?->name }}?')">
                                            @csrf
                                            <button class="btn btn-sm btn-outline-danger" title="Revoke">
                                                <i class="bi bi-x-lg"></i>
                                            </button>
                                        </form>
                                    </li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<script>
const alreadyAssigned = @json($assignedStudentIds);
const studentsUrl = '{{ route("admin.finance.discounts.students-by-class") }}';
const csrfToken = '{{ csrf_token() }}';

document.getElementById('classFilter').addEventListener('change', function () {
    const classId = this.value;
    const container = document.getElementById('studentListContainer');
    const list = document.getElementById('studentList');

    if (!classId) {
        container.style.display = 'none';
        return;
    }

    container.style.display = '';
    list.innerHTML = '<div class="text-center text-muted py-3"><div class="spinner-border spinner-border-sm"></div> Loading...</div>';

    fetch(studentsUrl + '?class_id=' + classId, {
        headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' }
    })
    .then(r => r.json())
    .then(students => {
        if (!students.length) {
            list.innerHTML = '<div class="text-center text-muted py-3">No students in this class.</div>';
            updateAssignBtn();
            return;
        }

        list.innerHTML = students.map(s => {
            const alreadyHas = alreadyAssigned.includes(s.id);
            return `<div class="form-check py-1 px-3">
                <input type="checkbox" class="form-check-input student-check" value="${s.id}"
                    id="s${s.id}" ${alreadyHas ? 'disabled checked' : ''}>
                <label class="form-check-label ${alreadyHas ? 'text-muted' : ''}" for="s${s.id}">
                    ${s.name}
                    ${s.admission_number ? `<small class="text-muted">(${s.admission_number})</small>` : ''}
                    ${alreadyHas ? '<span class="badge bg-success ms-1 small">Assigned</span>' : ''}
                </label>
            </div>`;
        }).join('');

        document.querySelectorAll('.student-check').forEach(cb => {
            cb.addEventListener('change', updateAssignBtn);
        });
        updateAssignBtn();
    });
});

document.getElementById('selectAll').addEventListener('click', () => {
    document.querySelectorAll('.student-check:not([disabled])').forEach(cb => cb.checked = true);
    updateAssignBtn();
});

document.getElementById('selectNone').addEventListener('click', () => {
    document.querySelectorAll('.student-check:not([disabled])').forEach(cb => cb.checked = false);
    updateAssignBtn();
});

function updateAssignBtn() {
    const checked = document.querySelectorAll('.student-check:not([disabled]):checked').length;
    const btn = document.getElementById('assignBtn');
    btn.disabled = checked === 0;
    btn.textContent = checked > 0 ? `Assign ${checked} Selected Student(s)` : 'Assign Selected Students';
}

document.getElementById('assignForm').addEventListener('submit', function () {
    const container = document.getElementById('hiddenStudentInputs');
    container.innerHTML = '';
    document.querySelectorAll('.student-check:not([disabled]):checked').forEach(cb => {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'student_ids[]';
        input.value = cb.value;
        container.appendChild(input);
    });
});
</script>
@endsection
