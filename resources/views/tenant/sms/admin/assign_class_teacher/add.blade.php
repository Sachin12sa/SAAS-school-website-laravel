@extends('tenant.sms.layouts.app')
@section('content')

<div class="app-content-header">
    <div class="container-fluid">
        <x-page-header
            title="Assign Class Teacher"
            :breadcrumbs="[
                ['label' => 'Employees',              'url' => url('admin/employees')],
                ['label' => 'Class Teacher Assignments', 'url' => url('admin/assign_class_teacher/list')],
                ['label' => 'New Assignment',         'url' => '#'],
            ]"
        />
    </div>
</div>

<div class="app-content">
    <div class="container-fluid">

        <x-alert />

        <x-form-card
            title="New Class Teacher Assignment"
            action="{{ url('admin/assign_class_teacher/add') }}"
            method="POST"
            cancelUrl="{{ url('admin/assign_class_teacher/list') }}"
            color="success"
        >
            {{-- Class --}}
            <div class="col-md-6">
                <label class="form-label fw-semibold small text-secondary mb-1">
                    <i class="bi bi-building me-1 text-success"></i>Class <span class="text-danger">*</span>
                </label>
                <select name="class_id" id="class_id" required
                    class="form-select @error('class_id') is-invalid @enderror">
                    <option value="">— Select Class —</option>
                    @foreach ($getClass as $class)
                        <option value="{{ $class->id }}" {{ old('class_id') == $class->id ? 'selected' : '' }}>
                            {{ $class->name }}
                        </option>
                    @endforeach
                </select>
                @error('class_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            {{-- Section --}}
            <div class="col-md-6">
                <label class="form-label fw-semibold small text-secondary mb-1">
                    <i class="bi bi-diagram-3 me-1 text-success"></i>Section
                </label>
                <select name="section_id" id="section_id"
                    class="form-select @error('section_id') is-invalid @enderror" disabled>
                    <option value="">— Select Class First —</option>
                </select>
                <div class="form-text" id="section-hint">Select a class to load sections.</div>
                @error('section_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            {{-- Teacher picker --}}
            <div class="col-12">
                <label class="form-label fw-semibold small text-secondary mb-2">
                    <i class="bi bi-people-fill me-1 text-success"></i>
                    Assign Teacher(s) <span class="text-danger">*</span>
                    <span class="badge bg-success bg-opacity-10 text-success ms-1">{{ count($getTeacherClass) }} available</span>
                </label>

                @error('teacher_id')
                    <div class="text-danger small mb-2"><i class="bi bi-exclamation-circle me-1"></i>{{ $message }}</div>
                @enderror

                <div class="row g-2">
                    @foreach ($getTeacherClass as $teacher)
                    @php $assignedTo = $assignedMap[$teacher->id] ?? null; @endphp
                    <div class="col-md-4 col-sm-6">
                        <label class="d-flex align-items-center gap-2 p-3 rounded-3 border teacher-card
                            {{ in_array($teacher->id, (array) old('teacher_id', [])) ? 'border-success bg-success bg-opacity-10' : '' }}"
                            style="cursor:{{ $assignedTo ? 'not-allowed' : 'pointer' }};transition:all .15s;{{ $assignedTo ? 'opacity:.55;' : '' }}"
                            title="{{ $assignedTo ? 'Already class teacher of '.$assignedTo : '' }}">
                            <input type="checkbox"
                                name="teacher_id[]"
                                value="{{ $teacher->id }}"
                                class="teacher-cb form-check-input mt-0 flex-shrink-0"
                                style="width:18px;height:18px;accent-color:#198754"
                                {{ $assignedTo ? 'disabled' : '' }}
                                {{ in_array($teacher->id, (array) old('teacher_id', [])) ? 'checked' : '' }}>
                            <div class="overflow-hidden">
                                <div class="fw-semibold small text-truncate">
                                    {{ $teacher->name }} {{ $teacher->last_name }}
                                </div>
                                @if($assignedTo)
                                <div class="text-warning text-truncate" style="font-size:.72rem">
                                    <i class="bi bi-lock-fill"></i> Class teacher of {{ $assignedTo }}
                                </div>
                                @else
                                    @php $tDesig = $teacher->designationModel(); @endphp
                                    @if($tDesig)
                                    <div class="text-muted" style="font-size:.72rem">
                                        {{ $tDesig->name }}
                                    </div>
                                    @endif
                                @endif
                            </div>
                        </label>
                    </div>
                    @endforeach
                </div>
            </div>

        </x-form-card>

    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const classEl   = document.getElementById('class_id');
    const sectionEl = document.getElementById('section_id');
    const hint      = document.getElementById('section-hint');

    classEl.addEventListener('change', function () {
        const classId = this.value;
        sectionEl.disabled = true;
        sectionEl.innerHTML = '<option value="">Loading…</option>';
        hint.textContent = '';

        if (!classId) {
            sectionEl.innerHTML = '<option value="">— Select Class First —</option>';
            hint.textContent = 'Select a class to load sections.';
            return;
        }

        fetch('{{ url("admin/assign_class_teacher/get_sections") }}', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
            body: JSON.stringify({ class_id: classId })
        })
        .then(r => r.json())
        .then(sections => {
            sectionEl.innerHTML = '<option value="">— No Section (whole class) —</option>';
            sections.forEach(s => {
                sectionEl.innerHTML += `<option value="${s.id}">${s.name}</option>`;
            });
            sectionEl.disabled = false;
            hint.textContent = sections.length
                ? sections.length + ' section(s) available.'
                : 'No sections for this class.';
        });
    });

    // Highlight teacher cards on check
    document.querySelectorAll('.teacher-cb').forEach(cb => {
        cb.addEventListener('change', function () {
            const card = this.closest('.teacher-card');
            if (this.checked) {
                card.classList.add('border-success', 'bg-success', 'bg-opacity-10');
            } else {
                card.classList.remove('border-success', 'bg-success', 'bg-opacity-10');
            }
        });
    });
});
</script>
@endsection
