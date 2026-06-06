@extends('tenant.sms.layouts.app')
@php $header_title = 'Print Report Cards'; @endphp

@section('content')
<div class="container-fluid py-3" style="max-width:860px">

    <div class="d-flex align-items-center gap-3 mb-4">
        <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
            style="width:46px;height:46px;font-size:1.4rem;background:rgba(99,102,241,.12);color:#6366f1;">
            <i class="bi bi-file-earmark-richtext-fill"></i>
        </div>
        <div>
            <h4 class="mb-0 fw-bold">Print Report Cards</h4>
            <p class="text-muted small mb-0">Select a template, exam and class to generate printable report cards.</p>
        </div>
    </div>

    <x-alert />

    <form method="POST" action="{{ route('admin.report-card.print.generate') }}">
        @csrf

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header border-bottom py-3 fw-semibold">
                <i class="bi bi-layout-text-window-reverse me-2 text-primary"></i>Step 1 — Choose Template
            </div>
            <div class="card-body">
                @if($templates->isEmpty())
                    <div class="alert alert-warning mb-0">
                        No report card templates yet.
                        <a href="{{ route('admin.report-card.templates') }}">Create one first →</a>
                    </div>
                @else
                <div class="row g-3">
                    @foreach($templates as $tpl)
                    <div class="col-md-4">
                        <label class="d-block cursor-pointer">
                            <input type="radio" name="template_id" value="{{ $tpl->id }}" class="d-none tpl-radio"
                                {{ $loop->first ? 'checked' : '' }}>
                            <div class="border rounded-3 p-3 tpl-card {{ $loop->first ? 'border-primary bg-primary bg-opacity-5' : '' }}">
                                <div class="fw-semibold small">{{ $tpl->name }}</div>
                                <div class="text-muted" style="font-size:.72rem;">
                                    {{ ucwords(str_replace('_',' ',$tpl->page_layout ?? 'a4_portrait')) }}
                                    · {{ ucfirst($tpl->photo_style ?? 'square') }} photo
                                </div>
                            </div>
                        </label>
                    </div>
                    @endforeach
                </div>
                @endif
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header border-bottom py-3 fw-semibold">
                <i class="bi bi-clipboard2-check-fill me-2 text-warning"></i>Step 2 — Select Exam & Class
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small text-secondary">Exam</label>
                        <select name="exam_id" class="form-select" required>
                            <option value="">— Select Exam —</option>
                            @foreach($exams as $exam)
                                <option value="{{ $exam->id }}">{{ $exam->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small text-secondary">Academic Session</label>
                        <select name="session_id" class="form-select">
                            <option value="">— Current Session —</option>
                            @foreach($sessions as $session)
                                <option value="{{ $session->id }}" {{ $session->is_current ? 'selected' : '' }}>
                                    {{ $session->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small text-secondary">Class</label>
                        <select name="class_id" id="classSelect" class="form-select" required>
                            <option value="">— Select Class —</option>
                            @foreach($classes as $class)
                                <option value="{{ $class->id }}">{{ $class->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small text-secondary">Section (optional)</label>
                        <select name="section_id" id="sectionSelect" class="form-select">
                            <option value="">All Sections</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header border-bottom py-3 fw-semibold">
                <i class="bi bi-people-fill me-2 text-success"></i>Step 3 — Filter Students (optional)
            </div>
            <div class="card-body">
                <div id="studentList" class="text-muted small">
                    Select a class above to see individual students (leave all unchecked to print whole class).
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-end gap-3">
            <a href="{{ route('admin.report-card.templates') }}" class="btn btn-outline-secondary">
                <i class="bi bi-palette me-1"></i>Manage Templates
            </a>
            <button type="submit" class="btn btn-primary px-5 fw-semibold">
                <i class="bi bi-printer-fill me-2"></i>Generate Report Cards
            </button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
const sectionsData = @json($sections);

// Template selection highlight
document.querySelectorAll('.tpl-radio').forEach(radio => {
    radio.addEventListener('change', () => {
        document.querySelectorAll('.tpl-card').forEach(c => c.classList.remove('border-primary','bg-primary','bg-opacity-5'));
        radio.closest('label').querySelector('.tpl-card').classList.add('border-primary','bg-primary','bg-opacity-5');
    });
});

// Section load on class change
document.getElementById('classSelect').addEventListener('change', function () {
    const classId  = this.value;
    const secSel   = document.getElementById('sectionSelect');
    secSel.innerHTML = '<option value="">All Sections</option>';

    if (classId && sectionsData[classId]) {
        sectionsData[classId].forEach(s => {
            secSel.insertAdjacentHTML('beforeend', `<option value="${s.id}">Section ${s.name}</option>`);
        });
    }

    // Load students via AJAX
    if (classId) {
        fetch(`{{ route('admin.students.sections') }}?class_id=${classId}`)
            .then(r => r.json())
            .then(students => {
                const list = document.getElementById('studentList');
                if (!students.length) { list.innerHTML = '<span class="text-muted">No students in this class.</span>'; return; }
                list.innerHTML = `<div class="mb-2 small text-muted">Leave all unchecked to print all ${students.length} student(s).</div>` +
                    '<div class="d-flex flex-wrap gap-2">' +
                    students.map(s => `<label class="form-check d-flex align-items-center gap-1 border rounded-2 px-2 py-1">
                        <input type="checkbox" name="student_ids[]" value="${s.id}" class="form-check-input mb-0">
                        <span class="small">${s.name} ${s.last_name ?? ''}</span>
                    </label>`).join('') + '</div>';
            });
    }
});
</script>
@endpush
