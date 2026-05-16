@extends('tenant.sms.layouts.app')
@php $header_title = 'HE Sections'; @endphp

@section('content')
<div class="container-fluid py-3">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-0"><i class="bi bi-grid-3x3-gap-fill me-2 text-primary"></i>Higher Education Sections</h4>
            <p class="text-muted small mb-0">Manage sections/groups within each program level (e.g. BBS Sem 1 → Section A, Section B)</p>
        </div>
        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addModal">
            <i class="bi bi-plus-lg me-1"></i>Add Section
        </button>
    </div>

    <x-alert />

    {{-- Filter --}}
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
        <div class="card-header py-2 d-flex justify-content-between align-items-center">
            <h6 class="mb-0 fw-semibold"><i class="bi bi-list-ul me-2 text-primary"></i>Sections</h6>
            <span class="badge bg-secondary">{{ $sections->total() }} total</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">#</th>
                        <th>Section Name</th>
                        <th>Program</th>
                        <th>Level / Semester</th>
                        <th>Batch</th>
                        <th>Capacity</th>
                        <th>Students</th>
                        <th class="text-center">Actions</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($sections as $i => $s)
                <tr>
                    <td class="ps-3 text-muted">{{ $sections->firstItem() + $i }}</td>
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
                    <td>
                        <span class="badge bg-primary bg-opacity-10 text-primary">{{ $s->student_count }}</span>
                    </td>
                    <td class="text-center">
                        <div class="d-flex gap-1 justify-content-center">
                            <button class="btn btn-sm btn-outline-primary rounded-2"
                                    title="Edit"
                                    onclick="openEdit({{ $s->id }}, '{{ addslashes($s->name) }}', {{ $s->capacity ?? 'null' }}, '{{ addslashes($s->description ?? '') }}')">
                                <i class="bi bi-pencil-fill"></i>
                            </button>
                            <a href="{{ url('admin/higher-ed/timetable?section_id='.$s->id) }}"
                               class="btn btn-sm btn-outline-success rounded-2" title="Timetable">
                                <i class="bi bi-calendar3-week"></i>
                            </a>
                            <form action="{{ route('admin.higher-ed.sections.destroy', $s) }}" method="POST"
                                  onsubmit="return confirm('Delete section {{ $s->name }}?')">
                                @csrf @method('DELETE')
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
                        No sections yet. Click <strong>Add Section</strong> to create one.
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

{{-- Add Modal --}}
<div class="modal fade" id="addModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('admin.higher-ed.sections.store') }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header">
                <h6 class="modal-title fw-bold"><i class="bi bi-plus-circle me-2 text-primary"></i>Add HE Section</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Program <span class="text-danger">*</span></label>
                    <select name="program_id" class="form-select" id="modal-program" required>
                        <option value="">— Select Program —</option>
                        @foreach($programs as $p)
                            <option value="{{ $p->id }}">{{ $p->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Level / Semester <span class="text-danger">*</span></label>
                    <select name="program_level_id" class="form-select" id="modal-level" required>
                        <option value="">— Select Program first —</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Batch <span class="text-danger">*</span></label>
                    <select name="batch_id" class="form-select" id="modal-batch" required>
                        <option value="">— Select Program first —</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Section Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control" placeholder="e.g. Section A, Morning Group, Group 1" required>
                    <div class="form-text">This is like a class-room group within the semester.</div>
                </div>
                <div class="row g-2">
                    <div class="col-6">
                        <label class="form-label fw-semibold small">Capacity</label>
                        <input type="number" name="capacity" class="form-control" placeholder="Max students" min="1">
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-semibold small">Description</label>
                        <input type="text" name="description" class="form-control" placeholder="Optional note">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary"><i class="bi bi-check-circle me-1"></i>Create Section</button>
            </div>
        </form>
    </div>
</div>

{{-- Edit Modal --}}
<div class="modal fade" id="editModal" tabindex="-1">
    <div class="modal-dialog">
        <form id="editForm" method="POST" class="modal-content">
            @csrf @method('PUT')
            <div class="modal-header">
                <h6 class="modal-title fw-bold"><i class="bi bi-pencil me-2 text-primary"></i>Edit Section</h6>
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
                        <input type="number" name="capacity" id="edit-capacity" class="form-control" min="1">
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-semibold small">Description</label>
                        <input type="text" name="description" id="edit-description" class="form-control">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary"><i class="bi bi-check-circle me-1"></i>Update</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
// Load levels & batches when program changes in modal
document.getElementById('modal-program').addEventListener('change', function () {
    const pid = this.value;
    const levelSel = document.getElementById('modal-level');
    const batchSel = document.getElementById('modal-batch');

    levelSel.innerHTML = '<option value="">Loading…</option>';
    batchSel.innerHTML = '<option value="">Loading…</option>';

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
        })
        .catch(() => {
            levelSel.innerHTML = '<option value="">Error loading levels</option>';
        });

    fetch(`/admin/higher-ed/api/batches-for-program/${pid}`)
        .then(r => { if (!r.ok) throw new Error(r.status); return r.json(); })
        .then(data => {
            batchSel.innerHTML = '<option value="">— Select Batch —</option>';
            data.forEach(b => {
                batchSel.innerHTML += `<option value="${b.id}">${b.name}</option>`;
            });
        })
        .catch(() => {
            batchSel.innerHTML = '<option value="">Error loading batches</option>';
        });
});

function openEdit(id, name, capacity, description) {
    document.getElementById('editForm').action = `/admin/higher-ed/sections/${id}`;
    document.getElementById('edit-name').value        = name;
    document.getElementById('edit-capacity').value    = capacity || '';
    document.getElementById('edit-description').value = description;
    new bootstrap.Modal(document.getElementById('editModal')).show();
}
</script>
@endpush
