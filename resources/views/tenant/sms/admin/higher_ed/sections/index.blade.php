@extends('tenant.sms.layouts.app')
@php $header_title = 'HE Sections'; @endphp

@section('style')
<style>
/* ═══════════════════════════════════════════════════════════════
   HE Sections — modal table & inputs: light + dark mode support
   ═══════════════════════════════════════════════════════════════ */

/* ── Shared: table inside modal ─────────────────────────────── */
#addModal .table {
    --bs-table-bg: transparent;
    margin-bottom: 0;
}

/* ── LIGHT MODE ─────────────────────────────────────────────── */
html:not(.dark) #addModal .modal-header,
html:not(.dark) #editModal .modal-header {
    background: rgba(139,92,246,.06) !important;
    border-bottom: 1px solid rgba(139,92,246,.15) !important;
}

html:not(.dark) #addModal thead.table-light th {
    background: #f1f0ff !important;
    color: #5b21b6 !important;
    border-color: rgba(139,92,246,.15) !important;
    font-size: .72rem;
    letter-spacing: .04em;
}

html:not(.dark) #addModal .table > :not(caption) > * > * {
    border-color: rgba(0,0,0,.07) !important;
}

html:not(.dark) #addModal .form-control,
html:not(.dark) #addModal .form-select {
    background: #fff !important;
    border-color: #d1d5db !important;
    color: #111827 !important;
}

html:not(.dark) #addModal .form-control:focus,
html:not(.dark) #addModal .form-select:focus {
    border-color: #8b5cf6 !important;
    box-shadow: 0 0 0 .2rem rgba(139,92,246,.18) !important;
}

/* ── DARK MODE ──────────────────────────────────────────────── */
html.dark #addModal .modal-header,
html.dark #editModal .modal-header {
    background: rgba(139,92,246,.10) !important;
    border-bottom: 1px solid rgba(139,92,246,.20) !important;
}

/* Divider between selectors and rows */
html.dark #addModal .border-bottom {
    border-color: rgba(255,255,255,.08) !important;
}

/* Thead */
html.dark #addModal thead.table-light th {
    background: rgba(139,92,246,.10) !important;
    color: rgba(255,255,255,.55) !important;
    border-color: rgba(255,255,255,.08) !important;
    font-size: .72rem;
    letter-spacing: .04em;
}

/* Tbody cells */
html.dark #addModal .table > :not(caption) > * > * {
    background-color: transparent !important;
    border-color: rgba(255,255,255,.07) !important;
    color: rgba(255,255,255,.88) !important;
}

html.dark #addModal tbody tr:hover > * {
    background-color: rgba(139,92,246,.07) !important;
}

/* Inputs & selects in the row table */
html.dark #addModal .form-control,
html.dark #addModal .form-select {
    background: rgba(255,255,255,.07) !important;
    border-color: rgba(255,255,255,.14) !important;
    color: rgba(255,255,255,.90) !important;
}

html.dark #addModal .form-control:focus,
html.dark #addModal .form-select:focus {
    background: rgba(255,255,255,.11) !important;
    border-color: #8b5cf6 !important;
    box-shadow: 0 0 0 .2rem rgba(139,92,246,.28) !important;
    color: #fff !important;
}

html.dark #addModal .form-control::placeholder {
    color: rgba(255,255,255,.28) !important;
}

/* Top-section selectors (program/level/batch) in dark mode */
html.dark #addModal .form-select:disabled {
    background: rgba(255,255,255,.04) !important;
    color: rgba(255,255,255,.30) !important;
}

/* Section label & heading */
html.dark #addModal .text-secondary {
    color: rgba(255,255,255,.45) !important;
}

/* Edit modal inputs */
html.dark #editModal .form-control,
html.dark #editModal .form-select {
    background: rgba(255,255,255,.07) !important;
    border-color: rgba(255,255,255,.14) !important;
    color: rgba(255,255,255,.90) !important;
}

html.dark #editModal .form-control:focus {
    background: rgba(255,255,255,.11) !important;
    border-color: #8b5cf6 !important;
    box-shadow: 0 0 0 .2rem rgba(139,92,246,.28) !important;
}

html.dark #editModal .form-label {
    color: rgba(255,255,255,.75) !important;
}

html.dark #addModal .form-label {
    color: rgba(255,255,255,.75) !important;
}
</style>
@endsection

@section('content')
<main class="app-main">
  <div class="app-content-header">
    <div class="container-fluid">
      <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
          <h4 class="fw-semibold mb-0"><i class="bi bi-grid-3x3-gap-fill me-2" style="color:#8b5cf6"></i>HE Sections</h4>
          <p class="text-muted small mb-0">Manage classroom groups within each program level (e.g. BBS Sem 1 → Section A, B)</p>
        </div>
        <button class="btn btn-sm fw-semibold" style="background:rgba(139,92,246,.1);border:1px solid rgba(139,92,246,.3);color:#8b5cf6"
                data-bs-toggle="modal" data-bs-target="#addModal">
          <i class="bi bi-plus-circle me-1"></i>Add Sections
        </button>
      </div>
    </div>
  </div>

  <div class="app-content">
    <div class="container-fluid">
      <x-alert />

      {{-- Filter card --}}
      <div class="card border-0 shadow-sm mb-4">
        <div class="card-body py-3">
          <form method="GET" class="row g-2 align-items-end" id="filter-form">
            <div class="col-md-3">
              <label class="form-label fw-semibold small text-secondary mb-1">Program</label>
              <select name="program_id" class="form-select form-select-sm" id="filter-program" onchange="this.form.submit()">
                <option value="">All Programs</option>
                @foreach($programs as $p)
                  <option value="{{ $p->id }}" {{ ($filters['program_id'] ?? '') == $p->id ? 'selected' : '' }}>
                    {{ $p->name }}
                  </option>
                @endforeach
              </select>
            </div>
            <div class="col-md-3">
              <label class="form-label fw-semibold small text-secondary mb-1">Level / Semester</label>
              <select name="level_id" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="">All Levels</option>
                @foreach($levels as $lv)
                  <option value="{{ $lv->id }}" {{ ($filters['level_id'] ?? '') == $lv->id ? 'selected' : '' }}>
                    {{ $lv->label }}
                  </option>
                @endforeach
              </select>
            </div>
            <div class="col-md-3">
              <label class="form-label fw-semibold small text-secondary mb-1">Batch</label>
              <select name="batch_id" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="">All Batches</option>
                @foreach($batches as $b)
                  <option value="{{ $b->id }}" {{ ($filters['batch_id'] ?? '') == $b->id ? 'selected' : '' }}>
                    {{ $b->name }}
                  </option>
                @endforeach
              </select>
            </div>
            <div class="col-md-2">
              <a href="{{ url('admin/higher-ed/sections') }}" class="btn btn-outline-secondary btn-sm w-100">
                <i class="bi bi-x-circle me-1"></i>Clear
              </a>
            </div>
          </form>
        </div>
      </div>

      {{-- Sections table --}}
      <div class="card border-0 shadow-sm">
        <div class="card-header py-3 d-flex justify-content-between align-items-center">
          <strong><i class="bi bi-list-ul me-2" style="color:#8b5cf6"></i>Sections</strong>
          <span class="badge bg-secondary">{{ $sections->total() }} total</span>
        </div>
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light text-secondary text-uppercase small">
              <tr>
                <th class="ps-4">#</th>
                <th>Section Name</th>
                <th>Program</th>
                <th>Level</th>
                <th>Batch</th>
                <th>Capacity</th>
                <th>Students</th>
                <th class="text-center pe-4">Actions</th>
              </tr>
            </thead>
            <tbody>
              @forelse($sections as $i => $s)
              <tr>
                <td class="ps-4 text-muted small">{{ $sections->firstItem() + $i }}</td>
                <td>
                  <span class="fw-semibold">{{ $s->name }}</span>
                  @if($s->description)
                    <div class="text-muted" style="font-size:.72rem">{{ $s->description }}</div>
                  @endif
                </td>
                <td>{{ $s->program->name ?? '—' }}</td>
                <td>{{ $s->programLevel->label ?? '—' }}</td>
                <td>{{ $s->batch->name ?? '—' }}</td>
                <td>{{ $s->capacity ?? '∞' }}</td>
                <td><span class="badge bg-primary bg-opacity-10 text-primary">{{ $s->student_count }}</span></td>
                <td class="text-center pe-4">
                  <div class="d-flex gap-1 justify-content-center">
                    <button class="btn btn-sm btn-outline-primary rounded-2" title="Edit"
                            onclick="openEdit({{ $s->id }}, '{{ addslashes($s->name) }}', {{ $s->capacity ?? 'null' }}, '{{ addslashes($s->description ?? '') }}')">
                      <i class="bi bi-pencil-fill"></i>
                    </button>
                    <a href="{{ url('admin/higher-ed/timetable?section_id='.$s->id) }}"
                       class="btn btn-sm btn-outline-success rounded-2" title="Timetable">
                      <i class="bi bi-calendar3-week"></i>
                    </a>
                    <form action="{{ route('admin.higher-ed.sections.destroy', $s) }}" method="POST"
                          onsubmit="return confirm('Delete section {{ $s->name }}?')">
                      @csrf
                      @method('DELETE')
                      <button class="btn btn-sm btn-outline-danger rounded-2" title="Delete">
                        <i class="bi bi-trash3-fill"></i>
                      </button>
                    </form>
                  </div>
                </td>
              </tr>
              @empty
              <tr>
                <td colspan="8" class="text-center py-5 text-muted">
                  <i class="bi bi-grid-3x3-gap d-block mb-2" style="font-size:2rem;opacity:.3"></i>
                  No sections yet. Click <strong>Add Sections</strong> to create some.
                </td>
              </tr>
              @endforelse
            </tbody>
          </table>
        </div>
        @if($sections->hasPages())
          <div class="card-footer bg-white border-0">{{ $sections->links() }}</div>
        @endif
      </div>
    </div>
  </div>
</main>

{{-- ADD MODAL --}}
<div class="modal fade" id="addModal" tabindex="-1">
  <div class="modal-dialog modal-xl modal-dialog-scrollable">
    <form action="{{ route('admin.higher-ed.sections.store') }}" method="POST" class="modal-content">
      @csrf
      <div class="modal-header">
        <h6 class="modal-title fw-bold"><i class="bi bi-plus-circle me-2" style="color:#8b5cf6"></i>Add HE Sections</h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        {{-- Top selectors: Program | Level | Batch --}}
        <div class="row g-3 mb-4 pb-3 border-bottom">
          <div class="col-md-4">
            <label class="form-label fw-semibold small">Program <span class="text-danger">*</span></label>
            <select name="program_id" id="modal-program" class="form-select" required>
              <option value="">— Select Program —</option>
              @foreach($programs as $p)
                <option value="{{ $p->id }}">{{ $p->name }}</option>
              @endforeach
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label fw-semibold small">Level / Semester <span class="text-danger">*</span></label>
            <select name="program_level_id" id="modal-level" class="form-select" required disabled>
              <option value="">— Select Program first —</option>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label fw-semibold small">Batch <span class="text-danger">*</span></label>
            <select name="batch_id" id="modal-batch" class="form-select" required disabled>
              <option value="">— Select Program first —</option>
            </select>
          </div>
        </div>

        {{-- Dynamic section rows --}}
        <div class="d-flex justify-content-between align-items-center mb-2">
          <h6 class="mb-0 fw-semibold small text-uppercase text-secondary">Sections to Create</h6>
          <button type="button" id="btn-add-row" class="btn btn-sm btn-outline-primary">
            <i class="bi bi-plus-lg me-1"></i>Add Another Section
          </button>
        </div>
        <div class="table-responsive">
          <table class="table align-middle" id="sections-table">
            <thead class="table-light small">
              <tr>
                <th style="min-width:200px">Section Name <span class="text-danger">*</span></th>
                <th style="min-width:120px">Capacity</th>
                <th>Description</th>
                <th style="width:40px"></th>
              </tr>
            </thead>
            <tbody id="sections-tbody">
              {{-- Rows injected by JS --}}
            </tbody>
          </table>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn fw-semibold px-4" style="background:#8b5cf6;color:#fff">
          <i class="bi bi-check-circle-fill me-2"></i>Create All Sections
        </button>
      </div>
    </form>
  </div>
</div>

{{-- EDIT MODAL --}}
<div class="modal fade" id="editModal" tabindex="-1">
  <div class="modal-dialog">
    <form id="editForm" method="POST" class="modal-content">
      @csrf
      @method('PUT')
      <div class="modal-header">
        <h6 class="modal-title fw-bold"><i class="bi bi-pencil me-2" style="color:#8b5cf6"></i>Edit Section</h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="mb-3">
          <label class="form-label fw-semibold small">Section Name <span class="text-danger">*</span></label>
          <input type="text" name="name" id="edit-name" class="form-control" required>
        </div>
        <div class="row g-2">
          <div class="col-6">
            <label class="form-label fw-semibold small">Capacity</label>
            <input type="number" name="capacity" id="edit-capacity" class="form-control" min="1" placeholder="Max students">
          </div>
          <div class="col-6">
            <label class="form-label fw-semibold small">Description</label>
            <input type="text" name="description" id="edit-description" class="form-control" placeholder="Optional note">
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn fw-semibold px-4" style="background:#8b5cf6;color:#fff">
          <i class="bi bi-check-circle me-1"></i>Update Section
        </button>
      </div>
    </form>
  </div>
</div>
@endsection

@push('scripts')
<script>
// ── Modal Program change: load levels + batches ──────────────────────
document.getElementById('modal-program').addEventListener('change', function () {
    const pid = this.value;
    const levelSel = document.getElementById('modal-level');
    const batchSel = document.getElementById('modal-batch');

    [levelSel, batchSel].forEach(s => {
        s.disabled = true;
        s.innerHTML = '<option value="">Loading…</option>';
    });

    if (!pid) {
        levelSel.innerHTML = '<option value="">— Select Program first —</option>';
        batchSel.innerHTML = '<option value="">— Select Program first —</option>';
        return;
    }

    fetch(`/admin/higher-ed/api/levels-for-program/${pid}`)
        .then(r => { if (!r.ok) throw new Error(r.status); return r.json(); })
        .then(data => {
            levelSel.innerHTML = '<option value="">— Select Level —</option>';
            if (data.length === 0) {
                levelSel.innerHTML = '<option value="">No levels found — add them in Programs first</option>';
            } else {
                data.forEach(lv => {
                    levelSel.innerHTML += `<option value="${lv.id}">${lv.label}</option>`;
                });
            }
            levelSel.disabled = false;
        })
        .catch(() => {
            levelSel.innerHTML = '<option value="">Error loading levels</option>';
            levelSel.disabled = false;
        });

    fetch(`/admin/higher-ed/api/batches-for-program/${pid}`)
        .then(r => { if (!r.ok) throw new Error(r.status); return r.json(); })
        .then(data => {
            batchSel.innerHTML = '<option value="">— Select Batch —</option>';
            if (data.length === 0) {
                batchSel.innerHTML = '<option value="">No batches found — create one in Batches first</option>';
            } else {
                data.forEach(b => {
                    batchSel.innerHTML += `<option value="${b.id}">${b.name}</option>`;
                });
            }
            batchSel.disabled = false;
        })
        .catch(() => {
            batchSel.innerHTML = '<option value="">Error loading batches</option>';
            batchSel.disabled = false;
        });
});

// ── Dynamic section rows ──────────────────────────────────────────────
let rowIndex = 0;

function buildRow(idx) {
    return `<tr data-row="${idx}">
        <td><input type="text" name="sections[${idx}][name]" class="form-control form-control-sm" placeholder="e.g. Section A" required></td>
        <td><input type="number" name="sections[${idx}][capacity]" class="form-control form-control-sm" placeholder="Max students" min="1"></td>
        <td><input type="text" name="sections[${idx}][description]" class="form-control form-control-sm" placeholder="Optional note"></td>
        <td><button type="button" class="btn btn-sm btn-outline-danger remove-row" title="Remove"><i class="bi bi-x-lg"></i></button></td>
    </tr>`;
}

function updateRemoveButtons() {
    const rows = document.querySelectorAll('#sections-tbody tr');
    rows.forEach(r => {
        r.querySelector('.remove-row').style.display = rows.length <= 1 ? 'none' : '';
    });
}

function initRows() {
    const tbody = document.getElementById('sections-tbody');
    tbody.innerHTML = '';
    rowIndex = 0;
    for (let i = 0; i < 3; i++) {
        // insertAdjacentHTML appends WITHOUT re-parsing the tbody, so values
        // already typed in existing rows are preserved (innerHTML += wipes them).
        tbody.insertAdjacentHTML('beforeend', buildRow(rowIndex++));
    }
    updateRemoveButtons();
}

document.getElementById('btn-add-row').addEventListener('click', function () {
    document.getElementById('sections-tbody').insertAdjacentHTML('beforeend', buildRow(rowIndex++));
    updateRemoveButtons();
});

document.getElementById('sections-tbody').addEventListener('click', function (e) {
    const btn = e.target.closest('.remove-row');
    if (!btn) return;
    btn.closest('tr').remove();
    updateRemoveButtons();
});

// Reset modal on close
document.getElementById('addModal').addEventListener('hidden.bs.modal', function () {
    document.getElementById('modal-program').value = '';
    const levelSel = document.getElementById('modal-level');
    const batchSel = document.getElementById('modal-batch');
    levelSel.innerHTML = '<option value="">— Select Program first —</option>';
    levelSel.disabled = true;
    batchSel.innerHTML = '<option value="">— Select Program first —</option>';
    batchSel.disabled = true;
    initRows();
});

// openEdit for the edit modal
function openEdit(id, name, capacity, description) {
    document.getElementById('editForm').action = `/admin/higher-ed/sections/${id}`;
    document.getElementById('edit-name').value        = name;
    document.getElementById('edit-capacity').value    = capacity || '';
    document.getElementById('edit-description').value = description || '';
    new bootstrap.Modal(document.getElementById('editModal')).show();
}

// Init on page load
initRows();
</script>
@endpush
