@extends('tenant.sms.layouts.app')

@section('content')
<div class="d-flex align-items-center justify-content-between mb-4">
    <div>
        <h4 class="mb-0 fw-bold d-flex align-items-center gap-2">
            <i class="bi bi-file-earmark-arrow-up-fill text-success"></i> Multiple Import
        </h4>
        <div class="text-muted small">Bulk import students via CSV file</div>
    </div>
    <a href="{{ route('admin.admission.import.sample') }}"
       class="btn btn-outline-success fw-semibold px-4"
       style="border-radius:8px;">
        <i class="bi bi-download me-2"></i>Download Sample CSV
    </a>
</div>

<x-alert />

<div class="row g-4">
    {{-- ── Instructions ──────────────────────────────────────────────── --}}
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header d-flex align-items-center gap-2"
                 style="border-left: 4px solid #f59e0b;">
                <i class="bi bi-info-circle-fill text-warning"></i>
                <span class="fw-semibold">Instructions</span>
            </div>
            <div class="card-body">
                <ol class="small" style="line-height:2;">
                    <li>Download the sample CSV file using the button above.</li>
                    <li>Fill in student data following the sample format exactly.</li>
                    <li>Required columns: <strong>name</strong>, <strong>email</strong>, <strong>password</strong>.</li>
                    <li>Optional columns: last_name, gender, date_of_birth, admission_date, roll_number, mobile_number, blood_group.</li>
                    <li>Date format must be <strong>YYYY-MM-DD</strong> (e.g. 2010-01-15).</li>
                    <li>Emails must be unique per tenant — duplicates will be skipped.</li>
                    <li>Max file size: <strong>2 MB</strong>. Accepted formats: <strong>.csv</strong> or <strong>.txt</strong>.</li>
                    <li>All imported students will be assigned to the selected Class and Section.</li>
                </ol>

                <div class="alert alert-warning border-0 mt-3" style="border-radius:10px;font-size:.82rem;">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>
                    Do not change the column headers in the sample file. The import depends on exact column names.
                </div>
            </div>
        </div>
    </div>

    {{-- ── Import Form ───────────────────────────────────────────────── --}}
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header d-flex align-items-center gap-2"
                 style="border-left: 4px solid #10b981;">
                <i class="bi bi-upload text-success"></i>
                <span class="fw-semibold">Upload CSV</span>
            </div>
            <div class="card-body">
                <form method="POST"
                      action="{{ route('admin.admission.import.store') }}"
                      enctype="multipart/form-data">
                    @csrf

                    {{-- Class --}}
                    <div class="mb-3">
                        <label class="form-label fw-semibold">
                            Class <span class="text-danger">*</span>
                        </label>
                        <select name="class_id"
                                id="import-class"
                                class="form-select @error('class_id') is-invalid @enderror"
                                required>
                            <option value="">— Select Class —</option>
                            @foreach($classes as $class)
                                <option value="{{ $class->id }}"
                                    {{ old('class_id') == $class->id ? 'selected' : '' }}>
                                    {{ $class->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('class_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Section --}}
                    <div class="mb-3">
                        <label class="form-label fw-semibold">
                            Section <span class="text-danger">*</span>
                        </label>
                        <select name="section_id"
                                id="import-section"
                                class="form-select @error('section_id') is-invalid @enderror"
                                required>
                            <option value="">— Select Section —</option>
                        </select>
                        @error('section_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- File Upload --}}
                    <div class="mb-4">
                        <label class="form-label fw-semibold">
                            Select CSV File <span class="text-danger">*</span>
                        </label>

                        {{-- Drag & Drop area --}}
                        <div id="drop-zone"
                             class="text-center p-4"
                             style="border:2px dashed rgba(16,185,129,.5);border-radius:12px;cursor:pointer;transition:border-color .2s;"
                             onclick="document.getElementById('csv_file').click()"
                             ondragover="event.preventDefault();this.style.borderColor='#10b981';"
                             ondragleave="this.style.borderColor='rgba(16,185,129,.5)'"
                             ondrop="handleDrop(event)">
                            <i class="bi bi-cloud-upload d-block mb-2 text-success" style="font-size:2rem;"></i>
                            <div class="fw-semibold small">
                                Drag &amp; drop your CSV file here, or <span class="text-success">browse</span>
                            </div>
                            <div class="text-muted mt-1" style="font-size:.78rem;" id="file-name-display">
                                Accepted: .csv, .txt — Max 2 MB
                            </div>
                        </div>

                        <input type="file"
                               name="csv_file"
                               id="csv_file"
                               accept=".csv,.txt"
                               class="d-none @error('csv_file') is-invalid @enderror"
                               onchange="updateFileName(this)">
                        @error('csv_file')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                    </div>

                    <button type="submit" class="btn btn-success px-5 fw-semibold w-100">
                        <i class="bi bi-file-earmark-arrow-up me-2"></i>Import Students
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
// Section AJAX on class change
document.getElementById('import-class').addEventListener('change', function () {
    const classId = this.value;
    const sectionSelect = document.getElementById('import-section');
    sectionSelect.innerHTML = '<option value="">— Select Section —</option>';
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

function updateFileName(input) {
    const display = document.getElementById('file-name-display');
    if (input.files && input.files[0]) {
        display.textContent = input.files[0].name;
        display.classList.add('text-success');
    }
}

function handleDrop(event) {
    event.preventDefault();
    document.getElementById('drop-zone').style.borderColor = 'rgba(16,185,129,.5)';
    const dt = event.dataTransfer;
    const files = dt.files;
    const input = document.getElementById('csv_file');

    // Assign dropped file to input
    const dataTransfer = new DataTransfer();
    dataTransfer.items.add(files[0]);
    input.files = dataTransfer.files;
    updateFileName(input);
}
</script>
@endpush
@endsection
