@extends('tenant.sms.layouts.app')

@section('content')
<div class="d-flex align-items-center justify-content-between mb-4">
    <div>
        <h4 class="mb-0 fw-bold d-flex align-items-center gap-2">
            <i class="bi bi-people-fill text-primary"></i> Students By Class
        </h4>
        <div class="text-muted small">View student list filtered by class and section</div>
    </div>
</div>

<x-alert />

{{-- ── Filter / Select Ground ──────────────────────────────────── --}}
<div class="card mb-4">
    <div class="card-header d-flex align-items-center gap-2"
         style="border-left: 4px solid #3b82f6;">
        <i class="bi bi-funnel-fill text-primary"></i>
        <span class="fw-semibold">Select Ground</span>
    </div>
    <div class="card-body">
        <form method="GET" action="{{ route('admin.admission.multi-class') }}">
            <div class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label fw-semibold">
                        Class <span class="text-danger">*</span>
                    </label>
                    <select name="class_id" id="class-select" class="form-select" required>
                        <option value="">— Select Class —</option>
                        @foreach($classes as $class)
                            <option value="{{ $class->id }}"
                                {{ request('class_id') == $class->id ? 'selected' : '' }}>
                                {{ $class->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-4">
                    <label class="form-label fw-semibold">Section</label>
                    <select name="section_id" id="section-select" class="form-select">
                        <option value="">— All Sections —</option>
                        @foreach($sections as $sec)
                            <option value="{{ $sec->id }}"
                                {{ request('section_id') == $sec->id ? 'selected' : '' }}>
                                {{ $sec->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-4 d-flex gap-2">
                    <button type="submit" class="btn btn-primary px-4 fw-semibold flex-fill">
                        <i class="bi bi-search me-1"></i>Search
                    </button>
                    <a href="{{ route('admin.admission.multi-class') }}"
                       class="btn btn-outline-secondary">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </a>
                </div>
            </div>
        </form>
    </div>
</div>

{{-- ── Student Table ────────────────────────────────────────────── --}}
<div class="card">
    <div class="card-header d-flex align-items-center justify-content-between"
         style="border-left: 4px solid #10b981;">
        <div class="d-flex align-items-center gap-2">
            <i class="bi bi-table text-success"></i>
            <span class="fw-semibold">Student List</span>
        </div>
        @if(request('class_id'))
            <span class="badge bg-success bg-opacity-10 text-success">
                {{ $students->count() }} student(s)
            </span>
        @endif
    </div>
    <div class="card-body p-0">
        @if(!request('class_id'))
            <div class="text-center py-5 text-muted">
                <i class="bi bi-arrow-up-circle d-block mb-2" style="font-size:2.5rem;opacity:.3;"></i>
                <div class="fw-semibold small">Select a class above to view students</div>
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="ps-4" width="60">#</th>
                            <th>Photo</th>
                            <th>Name</th>
                            <th>Class</th>
                            <th>Register No</th>
                            <th>Mobile No</th>
                            <th>Guardian</th>
                            <th class="text-center pe-4">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($students as $key => $student)
                            <tr>
                                <td class="ps-4 text-muted small">{{ $key + 1 }}</td>

                                {{-- Photo --}}
                                <td>
                                    @if(!empty($student->profile_pic))
                                        <img src="{{ asset('storage/' . $student->profile_pic) }}"
                                             class="rounded-circle shadow-sm"
                                             style="width:36px;height:36px;object-fit:cover;"
                                             alt="{{ $student->name }}">
                                    @else
                                        <div class="rounded-circle d-flex align-items-center justify-content-center fw-bold shadow-sm"
                                             style="width:36px;height:36px;font-size:.8rem;background:rgba(16,185,129,.1);color:#10b981;">
                                            {{ strtoupper(substr($student->name, 0, 1)) }}{{ strtoupper(substr($student->last_name ?? '', 0, 1)) }}
                                        </div>
                                    @endif
                                </td>

                                {{-- Name --}}
                                <td>
                                    <div class="fw-semibold small">{{ $student->name }} {{ $student->last_name }}</div>
                                    <div class="text-muted" style="font-size:.72rem;">{{ $student->gender ?? '—' }}</div>
                                </td>

                                {{-- Class --}}
                                <td>
                                    <span class="badge bg-primary bg-opacity-10 text-primary small">
                                        {{ $student->class_name ?? '—' }}
                                    </span>
                                    @if($student->section_name ?? null)
                                        <div class="text-muted mt-1" style="font-size:.72rem;">
                                            {{ $student->section_name }}
                                        </div>
                                    @endif
                                </td>

                                {{-- Register No --}}
                                <td class="small text-muted">
                                    {{ $student->admission_number ?? '—' }}
                                </td>

                                {{-- Mobile --}}
                                <td class="small">
                                    {{ $student->mobile_number ?? '—' }}
                                </td>

                                {{-- Guardian --}}
                                <td class="small text-muted">
                                    @php
                                        $guardian = $student->parents->first();
                                    @endphp
                                    {{ $guardian ? $guardian->name . ' ' . $guardian->last_name : '—' }}
                                </td>

                                {{-- Action --}}
                                <td class="text-center pe-4">
                                    <a href="{{ route('admin.students.edit', $student->id) }}"
                                       class="btn btn-sm btn-outline-primary border p-1 px-2"
                                       style="border-radius:6px;"
                                       title="Edit Student">
                                        <i class="bi bi-pencil" style="font-size:.85rem;"></i>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center py-5 text-muted">
                                    <i class="bi bi-people d-block mb-2" style="font-size:2.5rem;opacity:.3;"></i>
                                    <div class="small fw-semibold">No students found for the selected filter</div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>

@push('scripts')
<script>
// AJAX section load on class change
document.getElementById('class-select').addEventListener('change', function () {
    const classId = this.value;
    const sectionSelect = document.getElementById('section-select');

    // Clear existing options
    sectionSelect.innerHTML = '<option value="">— All Sections —</option>';

    if (!classId) return;

    fetch('{{ route('admin.students.sections') }}?class_id=' + classId)
        .then(r => r.json())
        .then(data => {
            data.forEach(function (sec) {
                const opt = document.createElement('option');
                opt.value = sec.id;
                opt.textContent = sec.name;
                sectionSelect.appendChild(opt);
            });
        });
});
</script>
@endpush
@endsection
