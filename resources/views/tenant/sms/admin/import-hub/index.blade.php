@extends('tenant.sms.layouts.app')
@php $header_title = 'Import Hub'; @endphp

@section('style')
<style>
    .hub-shell { max-width:1200px; margin:0 auto; }
    .entity-card { border-radius:14px; border:1.5px solid #e2e8f0; background:#fff; transition:all .15s ease; height:100%; }
    .entity-card:hover { border-color:#818cf8; box-shadow:0 6px 18px rgba(99,102,241,.12); transform:translateY(-2px); }
    html.dark .entity-card { background:#1e293b; border-color:#334155; }
    .entity-icon { width:44px; height:44px; border-radius:12px; display:flex; align-items:center; justify-content:center; font-size:1.25rem; }
    .drop-zone { border:2px dashed #cbd5e1; border-radius:14px; padding:2.2rem 1.5rem; text-align:center; cursor:pointer; transition:all .15s; background:#f8fafc; }
    .drop-zone:hover, .drop-zone.dragover { border-color:#6366f1; background:#eef2ff; }
    html.dark .drop-zone { background:#0f172a; border-color:#334155; }
    html.dark .drop-zone:hover { background:#1e1b4b; }
    .ai-chip { font-size:.68rem; padding:3px 10px; border-radius:999px; font-weight:700; background:linear-gradient(135deg,#6366f1,#8b5cf6); color:#fff; }
    .status-badge { font-size:.7rem; padding:3px 10px; border-radius:999px; font-weight:600; }
</style>
@endsection

@section('content')
<div class="container-fluid py-3 hub-shell">

    {{-- Header --}}
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-3">
        <div>
            <h4 class="mb-1 fw-bold d-flex align-items-center gap-2">
                <i class="bi bi-cloud-arrow-up-fill text-primary"></i>
                Central Import Hub
                <span class="ai-chip">✦ AI Assisted</span>
            </h4>
            <div class="text-muted small">
                Upload any CSV — AI detects whether it holds students, staff, parents, subjects, books or classes,
                maps the columns, and imports it into the right module.
            </div>
        </div>
        <a href="{{ route('admin.admission.import') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-mortarboard me-1"></i>Student Import (dedicated)
        </a>
    </div>

    <x-alert />

    {{-- ══ Upload ═══════════════════════════════════════════════════════════ --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-4">
            <form method="POST" action="{{ route('admin.import-hub.store') }}" enctype="multipart/form-data" id="hubForm">
                @csrf
                <div class="row g-3 align-items-end">
                    <div class="col-lg-7">
                        <label class="drop-zone d-block mb-0" id="dropZone">
                            <input type="file" name="csv_file" id="csvFile" accept=".csv,text/csv" class="d-none" required>
                            <i class="bi bi-file-earmark-spreadsheet" style="font-size:2rem;color:#6366f1"></i>
                            <div class="fw-semibold mt-2" id="dropLabel">Click or drop a CSV file here</div>
                            <div class="text-muted small mt-1">Max 5 MB · .csv format</div>
                        </label>
                        @error('csv_file') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-lg-3">
                        <label class="form-label small fw-semibold text-muted">IMPORT INTO</label>
                        <select name="entity_type" class="form-select">
                            <option value="auto" selected>✦ Auto-detect with AI</option>
                            <option value="students">Students</option>
                            @foreach($importers as $type => $importer)
                                <option value="{{ $type }}">{{ $importer->label() }}</option>
                            @endforeach
                        </select>
                        @error('entity_type') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-lg-2">
                        <button type="submit" class="btn btn-primary w-100 fw-semibold">
                            <i class="bi bi-stars me-1"></i>Analyse
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- ══ Entity cards + templates ═══════════════════════════════════════ --}}
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-lg-4 col-xl">
            <div class="entity-card p-3 d-flex flex-column gap-2">
                <div class="entity-icon bg-primary bg-opacity-10 text-primary"><i class="bi bi-mortarboard"></i></div>
                <div class="fw-bold">Students</div>
                <div class="text-muted small flex-grow-1">Admissions with class/section assignment, parents &amp; logins.</div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.admission.import.template') }}" class="btn btn-sm btn-outline-secondary flex-fill">
                        <i class="bi bi-download me-1"></i>Template
                    </a>
                    <a href="{{ route('admin.admission.import') }}" class="btn btn-sm btn-outline-primary flex-fill">Import</a>
                </div>
            </div>
        </div>
        @foreach($importers as $type => $importer)
        <div class="col-sm-6 col-lg-4 col-xl">
            <div class="entity-card p-3 d-flex flex-column gap-2">
                <div class="entity-icon bg-primary bg-opacity-10 text-primary"><i class="bi {{ $importer->icon() }}"></i></div>
                <div class="fw-bold">{{ $importer->label() }}</div>
                <div class="text-muted small flex-grow-1">{{ count($importer->systemFields()) - 1 }} importable fields.</div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.import-hub.template', $type) }}" class="btn btn-sm btn-outline-secondary flex-fill"
                       title="CSV template pre-filled with demo rows — edit or import as-is">
                        <i class="bi bi-download me-1"></i>Template
                    </a>
                    <button type="button" class="btn btn-sm btn-outline-primary flex-fill preset-btn" data-type="{{ $type }}">Import</button>
                </div>
            </div>
        </div>
        @endforeach
    </div>

    {{-- ══ Recent batches ═══════════════════════════════════════════════════ --}}
    <div class="card border-0 shadow-sm">
        <div class="card-header py-3 border-bottom d-flex align-items-center gap-2">
            <i class="bi bi-clock-history text-secondary"></i>
            <span class="fw-semibold">Recent Imports</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">File</th>
                            <th>Type</th>
                            <th>Status</th>
                            <th>Rows</th>
                            <th>Imported</th>
                            <th>Failed</th>
                            <th>Date</th>
                            <th class="text-end pe-3">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($batches as $batch)
                        <tr>
                            <td class="ps-3">
                                <i class="bi bi-file-earmark-spreadsheet text-success me-1"></i>
                                {{ Str::limit($batch->filename, 32) }}
                            </td>
                            <td><span class="badge bg-primary-subtle text-primary text-capitalize">{{ $batch->entity_type ?? 'students' }}</span></td>
                            <td>
                                @php
                                    $badge = match($batch->status) {
                                        'completed'  => 'bg-success-subtle text-success',
                                        'failed'     => 'bg-danger-subtle text-danger',
                                        'cancelled'  => 'bg-secondary-subtle text-secondary',
                                        'processing' => 'bg-info-subtle text-info',
                                        default      => 'bg-warning-subtle text-warning',
                                    };
                                @endphp
                                <span class="status-badge {{ $badge }} text-capitalize">{{ $batch->status }}</span>
                            </td>
                            <td>{{ $batch->total_rows }}</td>
                            <td class="text-success fw-semibold">{{ $batch->processed_rows }}</td>
                            <td class="{{ $batch->failed_rows ? 'text-danger fw-semibold' : 'text-muted' }}">{{ $batch->failed_rows }}</td>
                            <td class="text-muted small">{{ bs_datetime($batch->created_at) }}</td>
                            <td class="text-end pe-3">
                                <div class="d-inline-flex gap-1">
                                    @if($batch->status === 'mapping')
                                        @if(($batch->entity_type ?? 'students') === 'students')
                                            <a href="{{ route('admin.admission.import.ai-review', $batch->id) }}" class="btn btn-sm btn-primary">Resume</a>
                                        @else
                                            <a href="{{ route('admin.import-hub.review', $batch->id) }}" class="btn btn-sm btn-primary">Resume</a>
                                        @endif
                                        <form method="POST" action="{{ route('admin.import-hub.cancel', $batch->id) }}">
                                            @csrf
                                            <button class="btn btn-sm btn-outline-secondary">Cancel</button>
                                        </form>
                                    @elseif($batch->status === 'completed' && $batch->processed_rows > 0)
                                        @php $isStudent = ($batch->entity_type ?? 'students') === 'students'; @endphp
                                        <form method="POST"
                                              action="{{ $isStudent ? route('admin.admission.import.rollback', $batch->id) : route('admin.import-hub.rollback', $batch->id) }}"
                                              onsubmit="return confirm('Remove all {{ $batch->processed_rows }} record(s) created by this import? This cannot be undone.')">
                                            @csrf
                                            <button class="btn btn-sm btn-outline-danger"><i class="bi bi-arrow-counterclockwise me-1"></i>Rollback</button>
                                        </form>
                                    @elseif($batch->status === 'cancelled')
                                        <span class="badge bg-secondary-subtle text-secondary">Rolled back</span>
                                    @endif
                                    @if(!empty($batch->errors))
                                        <button type="button" class="btn btn-sm btn-outline-warning"
                                            data-bs-toggle="popover" data-bs-html="true" data-bs-trigger="focus"
                                            data-bs-content="{{ implode('<br>', array_slice($batch->errors, 0, 10)) }}">
                                            <i class="bi bi-exclamation-triangle"></i>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="8" class="text-center text-muted py-5">
                            <i class="bi bi-inbox d-block mb-2" style="font-size:2rem"></i>
                            No imports yet — download a template above to try one.
                        </td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($batches->hasPages())
                <div class="p-3">{{ $batches->links() }}</div>
            @endif
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
const fileInput = document.getElementById('csvFile');
const dropZone  = document.getElementById('dropZone');
const dropLabel = document.getElementById('dropLabel');

fileInput.addEventListener('change', () => {
    if (fileInput.files.length) dropLabel.textContent = fileInput.files[0].name;
});

['dragover', 'dragenter'].forEach(ev => dropZone.addEventListener(ev, e => {
    e.preventDefault(); dropZone.classList.add('dragover');
}));
['dragleave', 'drop'].forEach(ev => dropZone.addEventListener(ev, e => {
    e.preventDefault(); dropZone.classList.remove('dragover');
}));
dropZone.addEventListener('drop', e => {
    if (e.dataTransfer.files.length) {
        fileInput.files = e.dataTransfer.files;
        dropLabel.textContent = e.dataTransfer.files[0].name;
    }
});

// "Import" buttons on cards preselect the entity type and focus the uploader
document.querySelectorAll('.preset-btn').forEach(btn => {
    btn.addEventListener('click', () => {
        document.querySelector('select[name="entity_type"]').value = btn.dataset.type;
        dropZone.scrollIntoView({ behavior: 'smooth', block: 'center' });
        fileInput.click();
    });
});

// Error popovers
document.querySelectorAll('[data-bs-toggle="popover"]').forEach(el => new bootstrap.Popover(el));
</script>
@endpush
