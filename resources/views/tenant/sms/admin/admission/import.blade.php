@extends('tenant.sms.layouts.app')

@php
    $statusBadge = fn(string $s) => match($s) {
        'queued'     => '<span class="badge bg-secondary">Queued</span>',
        'mapping'    => '<span class="badge bg-info text-dark">Needs Mapping</span>',
        'processing' => '<span class="badge bg-warning text-dark"><span class="spinner-border spinner-border-sm me-1" style="width:.55rem;height:.55rem;"></span>Processing</span>',
        'completed'  => '<span class="badge bg-success">Completed</span>',
        'failed'     => '<span class="badge bg-danger">Failed</span>',
        'cancelled'  => '<span class="badge bg-secondary">Cancelled</span>',
        default      => '<span class="badge bg-secondary">' . e($s) . '</span>',
    };
@endphp

@section('content')

{{-- ── Page Header ──────────────────────────────────────────────────────────── --}}
<div class="d-flex align-items-center justify-content-between mb-4">
    <div>
        <h4 class="mb-0 fw-bold d-flex align-items-center gap-2">
            <i class="bi bi-file-earmark-arrow-up-fill text-success"></i> Bulk Student Import
        </h4>
        <div class="text-muted small">Import students class-wise or upload all at once</div>
    </div>
    <a href="{{ route('admin.admission.import.template') }}"
       class="btn btn-outline-primary fw-semibold px-4 rounded-3">
        <i class="bi bi-download me-2"></i>Download Template
    </a>
</div>

<x-alert />

{{-- ── Mode Tabs ────────────────────────────────────────────────────────────── --}}
<div class="card shadow-sm mb-4 border-0">
    <div class="card-header p-0 border-bottom">
        <ul class="nav nav-tabs border-0 px-3 pt-2" id="importTabs" role="tablist">
            <li class="nav-item me-1">
                <button class="nav-link active fw-semibold d-flex align-items-center gap-2 px-4"
                        id="classwise-tab" data-bs-toggle="tab"
                        data-bs-target="#classwise" type="button">
                    <i class="bi bi-grid-3x3-gap"></i>
                    <span>Class-wise Import</span>
                </button>
            </li>
            <li class="nav-item">
                <button class="nav-link fw-semibold d-flex align-items-center gap-2 px-4"
                        id="bulk-tab" data-bs-toggle="tab"
                        data-bs-target="#bulk" type="button">
                    <i class="bi bi-stack"></i>
                    <span>Bulk Import (All Classes)</span>
                </button>
            </li>
        </ul>
    </div>

    <div class="card-body p-4">
        <div class="tab-content">

            {{-- ══ Tab 1: Class-wise ══════════════════════════════════════════ --}}
            <div class="tab-pane fade show active" id="classwise" role="tabpanel">
                <div class="row g-4">

                    {{-- How it works --}}
                    <div class="col-lg-4">
                        <div class="rounded-3 p-3 h-100 border border-success border-opacity-25 bg-success bg-opacity-10">
                            <div class="fw-semibold text-success mb-2 small">
                                <i class="bi bi-info-circle-fill me-1"></i>How it works
                            </div>
                            <ol class="small mb-3 ps-3" style="line-height:2.1;">
                                <li>Select the <strong>Class</strong> and <strong>Section</strong> from your school's setup.</li>
                                <li>Upload a CSV — every student goes to that class/section.</li>
                                <li>No <code>class</code> or <code>section</code> column needed in the CSV.</li>
                                <li>Best for importing one grade at a time.</li>
                            </ol>
                            <div class="rounded-2 p-2 small text-success bg-success bg-opacity-10 border border-success border-opacity-25">
                                <i class="bi bi-check2-circle me-1"></i>
                                Simplest option — no class name mapping required.
                            </div>
                        </div>
                    </div>

                    {{-- Form --}}
                    <div class="col-lg-8">
                        <form method="POST"
                              action="{{ route('admin.admission.import.store') }}"
                              enctype="multipart/form-data"
                              id="classwise-form">
                            @csrf
                            <input type="hidden" name="mode" value="classwise">

                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small">
                                        Class <span class="text-danger">*</span>
                                    </label>
                                    <select name="class_id" id="cw-class" class="form-select"
                                            required onchange="loadCwSections(this.value)">
                                        <option value="">— Select Class —</option>
                                        @foreach($classes as $class)
                                            <option value="{{ $class->id }}">{{ $class->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small">Section</label>
                                    <select name="section_id" id="cw-section" class="form-select">
                                        <option value="">— Select Section (optional) —</option>
                                    </select>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold small">
                                    CSV File <span class="text-danger">*</span>
                                </label>
                                <div id="cw-drop-zone"
                                     class="rounded-3 text-center p-4 border border-2 border-success border-opacity-50"
                                     style="cursor:pointer;border-style:dashed !important;transition:all .2s;"
                                     onclick="document.getElementById('cw-file').click()"
                                     ondragover="event.preventDefault();this.classList.add('border-opacity-100')"
                                     ondragleave="this.classList.remove('border-opacity-100')"
                                     ondrop="handleDrop(event,'cw-file','cw-fname')">
                                    <i class="bi bi-cloud-upload text-success d-block mb-2" style="font-size:2rem;"></i>
                                    <div class="fw-semibold small">
                                        Drag &amp; drop or <span class="text-success">browse</span>
                                    </div>
                                    <div class="text-muted small mt-1" id="cw-fname">
                                        Accepted: .csv — Max 5 MB
                                    </div>
                                </div>
                                <input type="file" id="cw-file" name="csv_file"
                                       accept=".csv,text/csv" class="d-none"
                                       onchange="showFileName(this,'cw-fname')">
                            </div>

                            <button type="submit"
                                    class="btn btn-success w-100 fw-semibold py-2"
                                    onclick="spinBtn(this,'Importing…')">
                                <i class="bi bi-file-earmark-arrow-up me-2"></i>Import to Selected Class
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            {{-- ══ Tab 2: Bulk ════════════════════════════════════════════════ --}}
            <div class="tab-pane fade" id="bulk" role="tabpanel">
                <div class="row g-4">

                    {{-- How it works --}}
                    <div class="col-lg-4">
                        <div class="rounded-3 p-3 h-100 border border-primary border-opacity-25 bg-primary bg-opacity-10">
                            <div class="fw-semibold text-primary mb-2 small">
                                <i class="bi bi-info-circle-fill me-1"></i>How it works
                            </div>
                            <ol class="small mb-3 ps-3" style="line-height:2.1;">
                                <li>Your CSV must have a <code>class</code> and <code>section</code> column.</li>
                                <li>Upload the file — the system reads all unique class/section names.</li>
                                <li>You get a <strong>mapping screen</strong> to match each CSV name to your school's actual classes.</li>
                                <li>Confirm → import runs with the correct assignments.</li>
                            </ol>
                            <div class="rounded-2 p-2 small text-primary bg-primary bg-opacity-10 border border-primary border-opacity-25">
                                <i class="bi bi-diagram-3 me-1"></i>
                                Works for <strong>any naming convention</strong> — no guessing, no silent failures.
                            </div>
                        </div>
                    </div>

                    {{-- Form --}}
                    <div class="col-lg-8">
                        <form method="POST"
                              action="{{ route('admin.admission.import.store') }}"
                              enctype="multipart/form-data"
                              id="bulk-form">
                            @csrf
                            <input type="hidden" name="mode" value="bulk">

                            <div class="mb-3">
                                <label class="form-label fw-semibold small">
                                    CSV File <span class="text-danger">*</span>
                                </label>
                                <div id="bulk-drop-zone"
                                     class="rounded-3 text-center p-4 border border-2 border-primary border-opacity-50"
                                     style="cursor:pointer;border-style:dashed !important;transition:all .2s;"
                                     onclick="document.getElementById('bulk-file').click()"
                                     ondragover="event.preventDefault();this.classList.add('border-opacity-100')"
                                     ondragleave="this.classList.remove('border-opacity-100')"
                                     ondrop="handleDrop(event,'bulk-file','bulk-fname')">
                                    <i class="bi bi-cloud-upload text-primary d-block mb-2" style="font-size:2rem;"></i>
                                    <div class="fw-semibold small">
                                        Drag &amp; drop or <span class="text-primary">browse</span>
                                    </div>
                                    <div class="text-muted small mt-1" id="bulk-fname">
                                        Accepted: .csv — Max 5 MB
                                    </div>
                                </div>
                                <input type="file" id="bulk-file" name="csv_file"
                                       accept=".csv,text/csv" class="d-none"
                                       onchange="showFileName(this,'bulk-fname')">
                            </div>

                            <button type="submit"
                                    class="btn btn-primary w-100 fw-semibold py-2"
                                    onclick="spinBtn(this,'Analysing CSV…')">
                                <i class="bi bi-arrow-right-circle me-2"></i>Upload &amp; Map Classes
                            </button>
                        </form>
                    </div>
                </div>
            </div>

        </div>{{-- /.tab-content --}}
    </div>{{-- /.card-body --}}
</div>{{-- /.card --}}


{{-- ── Import History ────────────────────────────────────────────────────────── --}}
<div class="card shadow-sm border-0">
    <div class="card-header d-flex align-items-center gap-2">
        <i class="bi bi-clock-history text-primary"></i>
        <span class="fw-semibold">Import History</span>
    </div>
    <div class="card-body p-0">
        @if($batches->isEmpty())
            <div class="text-center py-5 text-muted">
                <i class="bi bi-inbox d-block mb-2" style="font-size:2.5rem;opacity:.3;"></i>
                No imports yet. Upload your first CSV above.
            </div>
        @else
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th>Date</th>
                        <th>File</th>
                        <th>Mode</th>
                        <th>Status</th>
                        <th class="text-center">Total</th>
                        <th class="text-center">Done</th>
                        <th class="text-center">Failed</th>
                        <th>Errors</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($batches as $batch)
                    <tr>
                        <td class="text-muted text-nowrap">
                            {{ bs_date($batch->created_at, 'd M Y') }}<br>
                            <span style="font-size:.75rem;">{{ $batch->created_at->format('H:i') }}</span>
                        </td>
                        <td class="fw-semibold" style="max-width:180px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"
                            title="{{ $batch->filename }}">
                            {{ $batch->filename }}
                        </td>
                        <td>
                            @if(($batch->mode ?? 'bulk') === 'classwise')
                                <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25">
                                    <i class="bi bi-grid-3x3-gap me-1"></i>Class-wise
                                </span>
                            @else
                                <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25">
                                    <i class="bi bi-stack me-1"></i>Bulk
                                </span>
                            @endif
                        </td>
                        <td>{!! $statusBadge($batch->status) !!}</td>
                        <td class="text-center">{{ $batch->total_rows ?: '—' }}</td>
                        <td class="text-center fw-semibold text-success">{{ $batch->processed_rows ?: '—' }}</td>
                        <td class="text-center {{ $batch->failed_rows ? 'fw-semibold text-danger' : '' }}">
                            {{ $batch->failed_rows ?: '—' }}
                        </td>
                        <td style="max-width:180px;">
                            @if(!empty($batch->errors))
                                <button class="btn btn-sm btn-outline-danger py-0 px-2"
                                        type="button"
                                        data-bs-toggle="collapse"
                                        data-bs-target="#err-{{ $batch->id }}"
                                        style="font-size:.75rem;">
                                    <i class="bi bi-exclamation-triangle me-1"></i>
                                    {{ count($batch->errors) }} error(s)
                                </button>
                                <div class="collapse mt-1" id="err-{{ $batch->id }}">
                                    <div class="rounded-2 p-2 bg-danger bg-opacity-10 border border-danger border-opacity-25"
                                         style="max-height:120px;overflow-y:auto;">
                                        @foreach($batch->errors as $err)
                                            <div class="small text-danger py-1 border-bottom border-danger border-opacity-25">
                                                <strong>Row {{ $err['row'] ?? '?' }}:</strong>
                                                {{ $err['message'] ?? $err }}
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                        <td class="text-nowrap">
                            @if($batch->status === 'mapping')
                                <a href="{{ route('admin.admission.import.mapping', $batch->id) }}"
                                   class="btn btn-sm btn-info fw-semibold">
                                    <i class="bi bi-diagram-3 me-1"></i>Map Classes
                                </a>
                            @elseif(in_array($batch->status, ['queued', 'processing']))
                                <form method="POST"
                                      action="{{ route('admin.admission.import.cancel', $batch->id) }}"
                                      onsubmit="return confirm('Cancel this import?')">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-outline-danger fw-semibold">
                                        <i class="bi bi-x-circle me-1"></i>Cancel
                                    </button>
                                </form>
                            @elseif($batch->status === 'completed' && $batch->processed_rows > 0)
                                <form method="POST"
                                      action="{{ route('admin.admission.import.rollback', $batch->id) }}"
                                      onsubmit="return confirm('This will permanently delete all {{ $batch->processed_rows }} student(s) imported in this batch. Continue?')">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-outline-warning fw-semibold">
                                        <i class="bi bi-arrow-counterclockwise me-1"></i>Undo Import
                                    </button>
                                </form>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if($batches->hasPages())
            <div class="px-4 py-3 border-top">{{ $batches->links() }}</div>
        @endif
        @endif
    </div>
</div>

@endsection

@push('scripts')
<script>
function showFileName(input, displayId) {
    const d = document.getElementById(displayId);
    if (input.files && input.files[0]) {
        d.textContent = '✓ ' + input.files[0].name + ' (' + (input.files[0].size / 1024).toFixed(1) + ' KB)';
        d.classList.add('text-success', 'fw-semibold');
    }
}

function handleDrop(e, inputId, displayId) {
    e.preventDefault();
    const input = document.getElementById(inputId);
    const dt    = new DataTransfer();
    dt.items.add(e.dataTransfer.files[0]);
    input.files = dt.files;
    showFileName(input, displayId);
}

function spinBtn(btn, label) {
    setTimeout(() => {
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>' + label;
    }, 0);
}

function loadCwSections(classId) {
    const sel = document.getElementById('cw-section');
    sel.innerHTML = '<option value="">Loading…</option>';
    if (!classId) {
        sel.innerHTML = '<option value="">— Select Section (optional) —</option>';
        return;
    }
    fetch('{{ route('admin.admission.import.sections') }}?class_id=' + classId)
        .then(r => r.json())
        .then(data => {
            sel.innerHTML = '<option value="">— No specific section —</option>';
            data.forEach(s => sel.innerHTML += `<option value="${s.id}">${s.name}</option>`);
        });
}
</script>
@endpush
