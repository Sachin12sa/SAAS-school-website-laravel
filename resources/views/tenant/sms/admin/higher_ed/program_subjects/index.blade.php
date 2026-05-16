@extends('tenant.sms.layouts.app')
@php $header_title = 'Program Subjects — ' . $program->name; @endphp

@section('content')
<div class="container-fluid py-3">

    {{-- Page Header --}}
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h4 class="fw-bold mb-0">
                <i class="bi bi-journal-bookmark-fill me-2 text-primary"></i>
                {{ $program->name }} — Subjects
            </h4>
            <p class="text-muted small mb-0">
                {{ ucfirst($program->degree_level) }} · {{ $program->affiliation }} ·
                {{ $program->isSemesterBased() ? 'Semester-based' : 'Annual' }}
                <a href="{{ route('admin.higher-ed.programs.show', $program->id) }}" class="ms-2 text-muted small">
                    <i class="bi bi-arrow-left me-1"></i>Back to Program
                </a>
            </p>
        </div>
        <a href="{{ route('admin.higher-ed.programs.index') }}" class="btn btn-outline-secondary btn-sm">
            All Programs
        </a>
    </div>

    {{-- Flash --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- Add Subject Modal --}}
    <div class="d-flex justify-content-end mb-3">
        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addSubjectModal">
            <i class="bi bi-plus-lg me-1"></i>Add Subject
        </button>
    </div>

    {{-- Subjects by Level --}}
    @foreach($program->levels->sortBy('level_number') as $level)
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header py-2 d-flex justify-content-between align-items-center">
            <h6 class="mb-0 fw-semibold">
                <i class="bi bi-layers me-2 text-info"></i>{{ $level->label }}
                <span class="badge bg-secondary ms-2" style="font-size:.7rem">
                    {{ $subjectsByLevel[$level->id]->count() }} subjects
                </span>
            </h6>
            <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#addSubjectModal"
                onclick="document.getElementById('modal_level_id').value='{{ $level->id }}'; document.getElementById('modal_level_name').textContent='{{ $level->label }}'">
                <i class="bi bi-plus me-1"></i>Add to {{ $level->label }}
            </button>
        </div>
        <div class="card-body p-0">
            @if($subjectsByLevel[$level->id]->isEmpty())
                <div class="text-center py-4 text-muted small">
                    <i class="bi bi-journal-x d-block fs-4 mb-1"></i>No subjects assigned to {{ $level->label }} yet.
                </div>
            @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">#</th>
                            <th>Subject Name</th>
                            <th>Code</th>
                            <th>Type</th>
                            <th>Credit Hours</th>
                            <th>Theory Marks</th>
                            <th>Practical Marks</th>
                            <th class="pe-4 text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($subjectsByLevel[$level->id] as $i => $subject)
                        <tr>
                            <td class="ps-4 text-muted">{{ $i + 1 }}</td>
                            <td class="fw-semibold">{{ $subject->name }}</td>
                            <td class="text-muted">{{ $subject->code ?? '—' }}</td>
                            <td>
                                <span class="badge
                                    {{ $subject->subject_type === 'core' ? 'bg-primary' : ($subject->subject_type === 'elective' ? 'bg-info text-dark' : 'bg-secondary') }}
                                    bg-opacity-85">
                                    {{ ucfirst($subject->subject_type ?? 'core') }}
                                </span>
                            </td>
                            <td>{{ $subject->credit_hour ? number_format($subject->credit_hour, 1) : '—' }}</td>
                            <td>{{ $subject->theory_full_marks ?? '—' }} / {{ $subject->theory_pass_marks ?? '—' }}</td>
                            <td>{{ $subject->practical_full_marks ?? '—' }} / {{ $subject->practical_pass_marks ?? '—' }}</td>
                            <td class="pe-4 text-center">
                                <form action="{{ route('admin.higher-ed.programs.subjects.destroy', [$program->id, $subject->id]) }}"
                                    method="POST" class="d-inline" onsubmit="return confirm('Remove this subject?')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger px-2">
                                        <i class="bi bi-trash3"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @endif
        </div>
    </div>
    @endforeach

</div>

{{-- Add Subject Modal --}}
<div class="modal fade" id="addSubjectModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header border-0">
                <h5 class="modal-title fw-bold">
                    <i class="bi bi-journal-plus me-2 text-primary"></i>
                    Add Subject — <span id="modal_level_name">Select Level</span>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('admin.higher-ed.programs.subjects.store', $program->id) }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Level / Semester <span class="text-danger">*</span></label>
                            <select name="program_level_id" id="modal_level_id" class="form-select" required>
                                <option value="">Select Level</option>
                                @foreach($program->levels->sortBy('level_number') as $level)
                                    <option value="{{ $level->id }}">{{ $level->label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Subject Type <span class="text-danger">*</span></label>
                            <select name="subject_type" class="form-select" required>
                                <option value="core">Core (Required)</option>
                                <option value="elective">Elective</option>
                                <option value="optional">Optional</option>
                            </select>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label fw-semibold">Subject Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" placeholder="e.g. Business Mathematics" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Code</label>
                            <input type="text" name="code" class="form-control" placeholder="e.g. BBS101">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Credit Hours</label>
                            <input type="number" name="credit_hour" class="form-control" min="0" max="10" step="0.5" value="3">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Weekly Periods</label>
                            <input type="number" name="weekly_periods" class="form-control" min="0" max="20" value="4">
                        </div>
                        <div class="col-12">
                            <div class="row g-2">
                                <div class="col-3">
                                    <label class="form-label fw-semibold small">Theory Full</label>
                                    <input type="number" name="theory_full_marks" class="form-control" min="0" value="80">
                                </div>
                                <div class="col-3">
                                    <label class="form-label fw-semibold small">Theory Pass</label>
                                    <input type="number" name="theory_pass_marks" class="form-control" min="0" value="32">
                                </div>
                                <div class="col-3">
                                    <label class="form-label fw-semibold small">Practical Full</label>
                                    <input type="number" name="practical_full_marks" class="form-control" min="0" value="20">
                                </div>
                                <div class="col-3">
                                    <label class="form-label fw-semibold small">Practical Pass</label>
                                    <input type="number" name="practical_pass_marks" class="form-control" min="0" value="8">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Add Subject</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
