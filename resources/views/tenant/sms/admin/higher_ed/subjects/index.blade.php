@extends('tenant.sms.layouts.app')
@php $header_title = 'HE Subjects'; @endphp

@section('style')
<style>
/* ── Subject library picker ─────────────────────────────────── */
.lib-subject-label {
    cursor: pointer;
    border-radius: 8px;
    transition: background .12s, border-color .12s;
    border: 1px solid transparent;
}
.lib-subject-label:hover {
    background: rgba(139,92,246,.07);
    border-color: rgba(139,92,246,.25);
}
.lib-subject-label input:checked ~ .lib-subject-body {
    color: #8b5cf6;
}
.lib-subject-label:has(input:checked) {
    background: rgba(139,92,246,.10);
    border-color: rgba(139,92,246,.40);
}
.lib-subject-label.is-assigned {
    cursor: not-allowed;
    background: rgba(148,163,184,.10);
    border-color: rgba(148,163,184,.25);
}
.lib-subject-label.is-assigned .lib-subject-body {
    color: #64748b;
}

html.dark .lib-subject-label {
    border-color: rgba(255,255,255,.08);
}
html.dark .lib-subject-label:hover {
    background: rgba(139,92,246,.12);
    border-color: rgba(139,92,246,.35);
}
html.dark .lib-subject-label:has(input:checked) {
    background: rgba(139,92,246,.18);
    border-color: rgba(139,92,246,.50);
}

/* ── Modal tab pills ─────────────────────────────────────────── */
#subjectModalTabs .nav-link {
    font-size: .82rem;
    font-weight: 600;
    padding: .4rem 1rem;
    border-radius: 6px;
    color: #6c757d;
}
#subjectModalTabs .nav-link.active {
    background: rgba(139,92,246,.15);
    color: #8b5cf6;
}
html.dark #subjectModalTabs .nav-link.active {
    background: rgba(139,92,246,.25);
    color: #c4b5fd;
}

/* ── Level cards ─────────────────────────────────────────────── */
.card-hover { transition: box-shadow .2s, transform .2s; }
.card-hover:hover { box-shadow: 0 4px 20px rgba(0,0,0,.12) !important; transform: translateY(-2px); }

/* ── Dark mode: modal inputs ─────────────────────────────────── */
html.dark #addSubjectModal .form-control,
html.dark #addSubjectModal .form-select {
    background: rgba(255,255,255,.07) !important;
    border-color: rgba(255,255,255,.14) !important;
    color: rgba(255,255,255,.90) !important;
}
html.dark #addSubjectModal .form-control:focus,
html.dark #addSubjectModal .form-select:focus {
    background: rgba(255,255,255,.11) !important;
    border-color: #8b5cf6 !important;
    box-shadow: 0 0 0 .2rem rgba(139,92,246,.28) !important;
}
html.dark #addSubjectModal .form-control::placeholder {
    color: rgba(255,255,255,.28) !important;
}
html.dark #addSubjectModal .form-label {
    color: rgba(255,255,255,.72) !important;
}
html.dark #addSubjectModal .modal-header,
html.dark .modal-content .modal-header {
    background: rgba(139,92,246,.10) !important;
    border-bottom: 1px solid rgba(139,92,246,.20) !important;
}
html:not(.dark) #addSubjectModal .modal-header {
    background: rgba(139,92,246,.05) !important;
    border-bottom: 1px solid rgba(139,92,246,.12) !important;
}

#addSubjectModal .modal-dialog {
    height: calc(100vh - 2rem);
}
#addSubjectModal .modal-content {
    max-height: 100%;
    overflow: hidden;
}
#addSubjectModal .modal-header,
#addSubjectModal .modal-footer,
#addSubjectModal .nav {
    flex-shrink: 0;
}
#addSubjectModal .tab-content {
    display: flex;
    flex: 1 1 auto;
    min-height: 0;
    overflow: hidden;
}
#addSubjectModal .tab-pane.active {
    display: flex !important;
    flex: 1 1 auto;
    min-height: 0;
    width: 100%;
}
#addSubjectModal .tab-pane form {
    display: flex;
    flex: 1 1 auto;
    flex-direction: column;
    min-height: 0;
    width: 100%;
}
#addSubjectModal .modal-body {
    overflow-y: auto;
}
</style>
@endsection

@section('content')
<main class="app-main">
  <div class="app-content-header">
    <div class="container-fluid">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h4 class="fw-semibold mb-0">
                <i class="bi bi-journal-bookmark-fill me-2" style="color:#8b5cf6"></i>
                Higher Education — Subjects
            </h4>
            <p class="text-muted small mb-0">Manage subjects per program and semester / year level.</p>
        </div>
        @if($program)
        <button class="btn btn-sm fw-semibold"
                style="background:rgba(139,92,246,.1);border:1px solid rgba(139,92,246,.3);color:#8b5cf6"
                data-bs-toggle="modal" data-bs-target="#addSubjectModal">
            <i class="bi bi-plus-circle me-1"></i>Add Subject
        </button>
        @endif
      </div>
    </div>
  </div>

  <div class="app-content">
    <div class="container-fluid">

        <x-alert />

        {{-- Program Selector --}}
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body py-3">
                <form method="GET" action="{{ route('admin.higher-ed.subjects.index') }}" class="row g-2 align-items-end">
                    <div class="col-md-5">
                        <label class="form-label fw-semibold small mb-1">Select Program</label>
                        <select name="program_id" class="form-select" onchange="this.form.submit()">
                            <option value="">— Choose a Program —</option>
                            @foreach($programs as $p)
                                <option value="{{ $p->id }}" @selected(request('program_id') == $p->id)>
                                    {{ $p->name }} ({{ ucfirst($p->degree_level) }} · {{ $p->affiliation }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    @if($programs->isEmpty())
                    <div class="col-auto">
                        <a href="{{ route('admin.higher-ed.programs.create') }}" class="btn btn-outline-primary btn-sm">
                            <i class="bi bi-plus me-1"></i>Create a Program first
                        </a>
                    </div>
                    @endif
                </form>
            </div>
        </div>

        @if(!$program)
        {{-- No program selected: program overview cards --}}
        <div class="row g-3">
            @forelse($programs as $p)
            <div class="col-md-4">
                <a href="{{ route('admin.higher-ed.subjects.index', ['program_id' => $p->id]) }}"
                   class="card border-0 shadow-sm text-decoration-none h-100 card-hover">
                    <div class="card-body">
                        <div class="d-flex align-items-center gap-3">
                            <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0"
                                 style="width:48px;height:48px;background:rgba(139,92,246,.1)">
                                <i class="bi bi-journal-bookmark-fill" style="color:#8b5cf6;font-size:1.2rem"></i>
                            </div>
                            <div>
                                <h6 class="fw-bold mb-0 text-dark">{{ $p->name }}</h6>
                                <small class="text-muted">
                                    {{ ucfirst($p->degree_level) }} ·
                                    {{ $p->affiliation }} ·
                                    {{ $p->academic_system === 'semester' ? 'Semester-based' : 'Annual' }}
                                </small>
                            </div>
                        </div>
                    </div>
                </a>
            </div>
            @empty
            <div class="col-12 text-center py-5 text-muted">
                <i class="bi bi-journals d-block fs-1 mb-2 opacity-25"></i>
                <p class="mb-2">No programs created yet.</p>
                <a href="{{ route('admin.higher-ed.programs.create') }}" class="btn btn-primary btn-sm">
                    <i class="bi bi-plus me-1"></i>Create First Program
                </a>
            </div>
            @endforelse
        </div>

        @else
        {{-- Program selected: subjects by level --}}
        <div class="mb-3 d-flex align-items-center gap-2 flex-wrap">
            <h5 class="fw-bold mb-0">{{ $program->name }}</h5>
            <span class="badge bg-primary bg-opacity-10 text-primary">{{ ucfirst($program->degree_level) }}</span>
            <span class="badge bg-secondary bg-opacity-10 text-secondary">{{ $program->affiliation }}</span>
            <span class="badge bg-info bg-opacity-10 text-info">
                {{ $program->academic_system === 'semester' ? 'Semester-based' : 'Annual' }}
            </span>
            @if($librarySubjects->isNotEmpty())
            <span class="badge ms-auto" style="background:rgba(139,92,246,.12);color:#8b5cf6;font-size:.72rem">
                <i class="bi bi-bookmarks-fill me-1"></i>{{ $librarySubjects->count() }} subject(s) in library
            </span>
            @endif
        </div>

        @foreach($program->levels->sortBy('level_number') as $level)
        @php $levelSubjects = $subjectsByLevel[$level->id] ?? collect(); @endphp
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header py-3 d-flex justify-content-between align-items-center">
                <h6 class="mb-0 fw-semibold">
                    <i class="bi bi-layers me-2" style="color:#8b5cf6"></i>{{ $level->label }}
                    <span class="badge bg-secondary ms-2" style="font-size:.7rem">
                        {{ $levelSubjects->count() }} subject{{ $levelSubjects->count() !== 1 ? 's' : '' }}
                    </span>
                    @if($levelSubjects->isNotEmpty())
                        <span class="badge bg-success bg-opacity-10 text-success ms-1" style="font-size:.7rem">
                            {{ number_format($levelSubjects->sum('credit_hour'), 1) }} cr hrs
                        </span>
                    @endif
                </h6>
                <button class="btn btn-sm fw-semibold"
                        style="background:rgba(139,92,246,.08);border:1px solid rgba(139,92,246,.25);color:#8b5cf6"
                        data-bs-toggle="modal" data-bs-target="#addSubjectModal"
                        onclick="prefillModal('{{ $level->id }}', '{{ addslashes($level->label) }}')">
                    <i class="bi bi-plus me-1"></i>Add to {{ $level->label }}
                </button>
            </div>
            <div class="card-body p-0">
                @if($levelSubjects->isEmpty())
                    <div class="text-center py-5 text-muted">
                        <i class="bi bi-journal-x d-block mb-2" style="font-size:2rem;opacity:.3"></i>
                        <p class="small mb-1">No subjects for {{ $level->label }} yet.</p>
                        <button class="btn btn-sm mt-1"
                                style="background:rgba(139,92,246,.08);border:1px solid rgba(139,92,246,.25);color:#8b5cf6;font-size:.78rem"
                                data-bs-toggle="modal" data-bs-target="#addSubjectModal"
                                onclick="prefillModal('{{ $level->id }}', '{{ addslashes($level->label) }}')">
                            <i class="bi bi-plus-circle me-1"></i>Add one now
                        </button>
                    </div>
                @else
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="table-light text-secondary text-uppercase" style="font-size:.7rem">
                            <tr>
                                <th class="ps-4" style="width:40px">#</th>
                                <th>Subject Name</th>
                                <th>Code</th>
                                <th>Teaching Mode</th>
                                <th class="text-center">Cr. Hrs</th>
                                <th class="text-center">Theory (Full / Pass)</th>
                                <th class="text-center">Practical</th>
                                <th class="text-center pe-4">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($levelSubjects as $i => $subject)
                            <tr>
                                <td class="ps-4 text-muted">{{ $i + 1 }}</td>
                                <td class="fw-semibold">{{ $subject->name }}</td>
                                <td>
                                    @if($subject->code)
                                        <code class="text-muted">{{ $subject->code }}</code>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td>
                                    @if(($subject->type ?? 0) == 1)
                                        <span class="badge bg-warning bg-opacity-10 text-warning">Practical</span>
                                    @else
                                        <span class="badge bg-success bg-opacity-10 text-success">Theory</span>
                                    @endif
                                </td>
                                <td class="text-center fw-semibold" style="color:#8b5cf6">
                                    {{ $subject->credit_hour ? number_format($subject->credit_hour, 1) : '—' }}
                                </td>
                                <td class="text-center">
                                    <span class="text-success fw-semibold">{{ $subject->theory_full_marks ?? '—' }}</span>
                                    <span class="text-muted"> / {{ $subject->theory_pass_marks ?? '—' }}</span>
                                </td>
                                <td class="text-center">
                                    @if($subject->practical_full_marks)
                                        <span class="text-info fw-semibold">{{ $subject->practical_full_marks }}</span>
                                        <span class="text-muted"> / {{ $subject->practical_pass_marks ?? '—' }}</span>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td class="text-center pe-4">
                                    <div class="d-flex gap-1 justify-content-center">
                                        <button class="btn btn-sm btn-outline-secondary px-2"
                                                data-bs-toggle="modal"
                                                data-bs-target="#editModal{{ $subject->id }}"
                                                title="Edit">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                        <form action="{{ route('admin.higher-ed.subjects.destroy', $subject->id) }}"
                                              method="POST" class="d-inline"
                                              onsubmit="return confirm('Remove {{ addslashes($subject->name) }}?')">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger px-2" title="Remove from HE level">
                                                <i class="bi bi-x-lg"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>

                            {{-- Edit Modal --}}
                            <div class="modal fade" id="editModal{{ $subject->id }}" tabindex="-1">
                                <div class="modal-dialog modal-lg modal-dialog-scrollable modal-dialog-centered">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title fw-bold">
                                                <i class="bi bi-pencil-square me-2" style="color:#8b5cf6"></i>Edit — {{ $subject->name }}
                                            </h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <form action="{{ route('admin.higher-ed.subjects.update', $subject->id) }}" method="POST">
                                            @csrf @method('PUT')
                                            <div class="modal-body">
                                                <div class="row g-3">
                                                    <div class="col-md-8">
                                                        <label class="form-label fw-semibold small">Subject Name <span class="text-danger">*</span></label>
                                                        <input type="text" name="name" class="form-control" value="{{ $subject->name }}" required>
                                                    </div>
                                                    <div class="col-md-4">
                                                        <label class="form-label fw-semibold small">Code</label>
                                                        <input type="text" name="code" class="form-control" value="{{ $subject->code }}">
                                                    </div>
                                                    <input type="hidden" name="subject_type" value="core">
                                                    <div class="col-md-3">
                                                        <label class="form-label fw-semibold small">Teaching Mode <span class="text-danger">*</span></label>
                                                        <select name="type" class="form-select" required>
                                                            <option value="0" @selected(($subject->type ?? 0) == 0)>Theory</option>
                                                            <option value="1" @selected(($subject->type ?? 0) == 1)>Practical</option>
                                                        </select>
                                                    </div>
                                                    <div class="col-md-3">
                                                        <label class="form-label fw-semibold small">Credit Hours</label>
                                                        <input type="number" name="credit_hour" class="form-control" min="0" max="20" step="0.5" value="{{ $subject->credit_hour }}">
                                                    </div>
                                                    <div class="col-md-3">
                                                        <label class="form-label fw-semibold small">Status</label>
                                                        <select name="status" class="form-select">
                                                            <option value="0" @selected($subject->status == 0)>Active</option>
                                                            <option value="1" @selected($subject->status == 1)>Inactive</option>
                                                        </select>
                                                    </div>
                                                    <div class="col-12">
                                                        <label class="form-label fw-semibold small text-secondary">Marks Distribution</label>
                                                        <div class="row g-2">
                                                            <div class="col-3"><label class="form-label small">Theory Full</label><input type="number" name="theory_full_marks" class="form-control" min="0" value="{{ $subject->theory_full_marks }}"></div>
                                                            <div class="col-3"><label class="form-label small">Theory Pass</label><input type="number" name="theory_pass_marks" class="form-control" min="0" value="{{ $subject->theory_pass_marks }}"></div>
                                                            <div class="col-3"><label class="form-label small">Practical Full</label><input type="number" name="practical_full_marks" class="form-control" min="0" value="{{ $subject->practical_full_marks }}"></div>
                                                            <div class="col-3"><label class="form-label small">Practical Pass</label><input type="number" name="practical_pass_marks" class="form-control" min="0" value="{{ $subject->practical_pass_marks }}"></div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                                                <button type="submit" class="btn fw-semibold" style="background:#8b5cf6;color:#fff">
                                                    <i class="bi bi-floppy-fill me-1"></i>Save Changes
                                                </button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @endif
            </div>
        </div>
        @endforeach

        @if($program->levels->isEmpty())
        <div class="alert alert-warning border-0 shadow-sm">
            <i class="bi bi-exclamation-triangle me-2"></i>
            This program has no levels (semesters/years) defined yet.
            <a href="{{ route('admin.higher-ed.programs.show', $program->id) }}" class="alert-link ms-1">Set up levels →</a>
        </div>
        @endif
        @endif

    </div>
  </div>
</main>

{{-- ═══════════════════════════════════════════════════════════
     ADD SUBJECT MODAL — two tabs: Create New | Pick from Library
     ═══════════════════════════════════════════════════════════ --}}
@if($program)
<div class="modal fade" id="addSubjectModal" tabindex="-1">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h6 class="modal-title fw-bold mb-0">
                        <i class="bi bi-journal-plus me-2" style="color:#8b5cf6"></i>
                        Add Subject — <span id="modal_level_name">Select Level</span>
                    </h6>
                    <div class="small text-muted mt-1">{{ $program->name }}</div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            {{-- Tab Nav --}}
            <div class="px-4 pt-3 pb-0 border-bottom">
                <ul class="nav" id="subjectModalTabs" role="tablist" style="gap:.25rem">
                    <li class="nav-item">
                        <button class="nav-link active" id="tab-create-btn" data-bs-toggle="tab" data-bs-target="#tab-create" type="button">
                            <i class="bi bi-plus-circle me-1"></i>Create New Subject
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link" id="tab-library-btn" data-bs-toggle="tab" data-bs-target="#tab-library" type="button">
                            <i class="bi bi-bookmarks me-1"></i>Pick from Subject Library
                            @if($librarySubjects->isNotEmpty())
                                <span class="badge rounded-pill ms-1" style="background:rgba(139,92,246,.2);color:#8b5cf6;font-size:.65rem">{{ $librarySubjects->count() }}</span>
                            @endif
                        </button>
                    </li>
                </ul>
            </div>

            <div class="tab-content">

                {{-- ── TAB 1: Create New ─────────────────────────────────── --}}
                <div class="tab-pane fade show active" id="tab-create" role="tabpanel">
                    <form action="{{ route('admin.higher-ed.subjects.store') }}" method="POST">
                        @csrf
                        <input type="hidden" name="program_id" value="{{ $program->id }}">
                        <div class="modal-body">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small">Level / Semester <span class="text-danger">*</span></label>
                                    <select name="program_level_id" id="modal_level_id" class="form-select" required>
                                        <option value="">— Select Level —</option>
                                        @foreach($program->levels->sortBy('level_number') as $level)
                                            <option value="{{ $level->id }}">{{ $level->label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <input type="hidden" name="subject_type" value="core">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small">
                                        Teaching Mode <span class="text-danger">*</span>
                                    </label>
                                    <select name="type" class="form-select" required>
                                        <option value="0">Theory</option>
                                        <option value="1">Practical</option>
                                    </select>
                                </div>
                                <div class="col-md-8">
                                    <label class="form-label fw-semibold small">Subject Name <span class="text-danger">*</span></label>
                                    <input type="text" name="name" class="form-control" placeholder="e.g. Business Mathematics" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold small">Code</label>
                                    <input type="text" name="code" class="form-control" placeholder="e.g. BBS101">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold small">Credit Hours</label>
                                    <input type="number" name="credit_hour" class="form-control" min="0" max="20" step="0.5" value="3">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold small">Weekly Periods</label>
                                    <input type="number" name="weekly_periods" class="form-control" min="0" max="20" value="4">
                                </div>
                                <div class="col-12">
                                    <label class="form-label fw-semibold small text-secondary">Marks Distribution</label>
                                    <div class="row g-2">
                                        <div class="col-3"><label class="form-label small">Theory Full</label><input type="number" name="theory_full_marks" class="form-control" min="0" value="80" id="th_full"></div>
                                        <div class="col-3"><label class="form-label small">Theory Pass</label><input type="number" name="theory_pass_marks" class="form-control" min="0" value="32" id="th_pass"></div>
                                        <div class="col-3"><label class="form-label small">Practical Full</label><input type="number" name="practical_full_marks" class="form-control" min="0" value="20" id="pr_full"></div>
                                        <div class="col-3"><label class="form-label small">Practical Pass</label><input type="number" name="practical_pass_marks" class="form-control" min="0" value="8" id="pr_pass"></div>
                                    </div>
                                    <div class="form-text text-muted mt-1">Pass marks auto-adjust to 40% when you change Full marks.</div>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn fw-semibold px-4" style="background:#8b5cf6;color:#fff">
                                <i class="bi bi-save me-1"></i>Add Subject
                            </button>
                        </div>
                    </form>
                </div>

                {{-- ── TAB 2: Pick from Library ──────────────────────────── --}}
                <div class="tab-pane fade" id="tab-library" role="tabpanel">
                    <form action="{{ route('admin.higher-ed.subjects.assign-library') }}" method="POST">
                        @csrf
                        <input type="hidden" name="program_id" value="{{ $program->id }}">
                        <input type="hidden" name="program_level_id" id="lib_level_id" value="">

                        <div class="modal-body">
                            {{-- Level selector for library assign --}}
                            <div class="mb-3">
                                <label class="form-label fw-semibold small">Assign to Level / Semester <span class="text-danger">*</span></label>
                                <select class="form-select" id="lib_level_select" required
                                        onchange="document.getElementById('lib_level_id').value = this.value">
                                    <option value="">— Select Level —</option>
                                    @foreach($program->levels->sortBy('level_number') as $level)
                                        <option value="{{ $level->id }}">{{ $level->label }}</option>
                                    @endforeach
                                </select>
                            </div>

                            @if($librarySubjects->isEmpty())
                                <div class="text-center py-5 text-muted">
                                    <i class="bi bi-bookmarks d-block mb-2" style="font-size:2rem;opacity:.3"></i>
                                    <p class="mb-1">No subjects in the library yet.</p>
                                    <p class="small">Go to <a href="{{ route('admin.sms.subjects.index') }}">Subjects</a> and create general subjects there first,<br>or use <strong>Create New Subject</strong> tab to add directly.</p>
                                </div>
                            @else
                                {{-- Search box --}}
                                <div class="d-flex align-items-center gap-2 mb-3">
                                    <div class="flex-grow-1">
                                        <input type="search" id="lib-search" class="form-control form-control-sm"
                                               placeholder="Search subjects by name or code…">
                                    </div>
                                    <button type="button" class="btn btn-sm btn-outline-secondary" id="lib-select-all">
                                        <i class="bi bi-check2-all me-1"></i>Select All
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-secondary" id="lib-deselect-all">
                                        <i class="bi bi-square me-1"></i>Clear
                                    </button>
                                </div>

                                <div class="small text-muted mb-2">
                                    <i class="bi bi-info-circle me-1"></i>
                                    Assigned higher-ed subjects are shown for reference and cannot be selected for another level.
                                </div>

                                {{-- Subject grid --}}
                                <div class="row g-2" id="lib-subject-grid">
                                    @foreach($librarySubjects as $sub)
                                    @php
                                        $assignedLevel = $sub->programLevel;
                                        $isAssignedInHE = filled($sub->program_level_id);
                                        $assignedText = $assignedLevel
                                            ? 'Assigned to ' . ($assignedLevel->program?->name ? $assignedLevel->program->name . ' - ' : '') . $assignedLevel->label
                                            : 'Assigned to another HE level';
                                    @endphp
                                    <div class="col-md-4 col-lg-3 lib-item"
                                         data-search="{{ strtolower($sub->name . ' ' . $sub->code . ' ' . ($isAssignedInHE ? $assignedText : '')) }}">
                                        <label class="lib-subject-label {{ $isAssignedInHE ? 'is-assigned' : '' }} d-flex align-items-start gap-2 p-2 h-100 w-100">
                                            <input type="checkbox" name="subject_ids[]" value="{{ $sub->id }}"
                                                   class="form-check-input mt-1 flex-shrink-0 lib-check"
                                                   @disabled($isAssignedInHE)>
                                            <div class="lib-subject-body min-width-0">
                                                <div class="fw-semibold small text-truncate">{{ $sub->name }}</div>
                                                <div class="text-muted" style="font-size:.7rem">
                                                    {{ $sub->code ?: 'No code' }}
                                                    @if($sub->credit_hour)
                                                        · {{ $sub->credit_hour }} cr
                                                    @endif
                                                </div>
                                                <span class="badge mt-1"
                                                      style="font-size:.62rem;background:rgba(139,92,246,.12);color:#8b5cf6">
                                                    {{ $sub->type == 0 ? 'Theory' : 'Practical' }}
                                                </span>
                                                @if($isAssignedInHE)
                                                    <span class="badge mt-1 bg-secondary bg-opacity-10 text-secondary"
                                                          style="font-size:.62rem">
                                                        {{ $assignedText }}
                                                    </span>
                                                @endif
                                            </div>
                                        </label>
                                    </div>
                                    @endforeach
                                </div>

                                <div class="mt-3 small text-muted" id="lib-selected-count">0 subjects selected</div>
                            @endif
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                            @if($librarySubjects->isNotEmpty())
                            <button type="submit" class="btn fw-semibold px-4" style="background:#8b5cf6;color:#fff"
                                    onclick="return validateLibraryForm()">
                                <i class="bi bi-bookmarks-fill me-1"></i>Assign Selected to Level
                            </button>
                            @endif
                        </div>
                    </form>
                </div>

            </div>{{-- /tab-content --}}
        </div>
    </div>
</div>
@endif

@endsection

@push('scripts')
<script>
// ── Prefill level when clicking "Add to Semester X" ───────────────
function prefillModal(levelId, levelName) {
    document.getElementById('modal_level_id').value       = levelId;
    document.getElementById('modal_level_name').textContent = levelName;
    // Also sync the library level selector
    const libSel = document.getElementById('lib_level_select');
    if (libSel) {
        libSel.value = levelId;
        document.getElementById('lib_level_id').value = levelId;
    }
}

// ── Auto-adjust pass marks at 40% when full marks change ─────────
['th_full', 'pr_full'].forEach(id => {
    const el = document.getElementById(id);
    if (!el) return;
    el.addEventListener('input', function () {
        const passId = id === 'th_full' ? 'th_pass' : 'pr_pass';
        const passEl = document.getElementById(passId);
        if (passEl) passEl.value = Math.round(this.value * 0.40);
    });
});

// ── Library: search filter ─────────────────────────────────────────
const libSearch = document.getElementById('lib-search');
if (libSearch) {
    libSearch.addEventListener('input', function () {
        const term = this.value.toLowerCase();
        document.querySelectorAll('#lib-subject-grid .lib-item').forEach(item => {
            item.style.display = item.dataset.search.includes(term) ? '' : 'none';
        });
        updateLibCount();
    });
}

// ── Library: select / deselect all ────────────────────────────────
document.getElementById('lib-select-all')?.addEventListener('click', function () {
    document.querySelectorAll('#lib-subject-grid .lib-item:not([style*="none"]) .lib-check:not(:disabled)')
        .forEach(cb => cb.checked = true);
    updateLibCount();
});
document.getElementById('lib-deselect-all')?.addEventListener('click', function () {
    document.querySelectorAll('.lib-check').forEach(cb => cb.checked = false);
    updateLibCount();
});

// ── Library: update selection count ───────────────────────────────
function updateLibCount() {
    const count = document.querySelectorAll('.lib-check:not(:disabled):checked').length;
    const el = document.getElementById('lib-selected-count');
    if (el) el.textContent = `${count} subject${count !== 1 ? 's' : ''} selected`;
}
document.querySelectorAll('.lib-check').forEach(cb => {
    cb.addEventListener('change', updateLibCount);
});

// ── Library: validate before submit ───────────────────────────────
function validateLibraryForm() {
    const levelId = document.getElementById('lib_level_id').value;
    const checked = document.querySelectorAll('.lib-check:not(:disabled):checked').length;
    if (!levelId) {
        alert('Please select a Level / Semester first.');
        return false;
    }
    if (checked === 0) {
        alert('Please select at least one subject from the library.');
        return false;
    }
    return true;
}
</script>
@endpush
