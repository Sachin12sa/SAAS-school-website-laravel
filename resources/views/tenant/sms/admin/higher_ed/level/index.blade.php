@extends('tenant.sms.layouts.app')

@section('content')
<div class="container-fluid px-4">
    {{-- Header --}}
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h4 class="fw-bold mb-0">Level Management</h4>
            <span class="text-muted small">
                {{ $enrollment->student?->name }} &mdash; {{ $enrollment->program?->name }} / {{ $enrollment->batch?->name }}
            </span>
        </div>
        <a href="{{ route('admin.higher-ed.enrollments.show', $enrollment->id) }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Back to Enrollment
        </a>
    </div>

    <div class="row g-4">
        {{-- Level Progress Timeline --}}
        <div class="col-md-7">
            <div class="card border-0 shadow-sm">
                <div class="card-header border-bottom py-3">
                    <h6 class="mb-0 fw-semibold"><i class="bi bi-layers me-2 text-info"></i>Level History</h6>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-3">Level</th>
                                    <th>Symbol No.</th>
                                    <th>Status</th>
                                    <th>GPA</th>
                                    <th>CGPA</th>
                                    <th>Subjects</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($enrollment->levelEnrollments as $le)
                                    <tr class="align-middle">
                                        <td class="ps-3 fw-medium small">{{ $le->level?->label }}</td>
                                        <td class="small">
                                            @if($le->symbol_number)
                                                <span class="badge bg-primary bg-opacity-10 text-primary fw-semibold font-monospace">
                                                    {{ $le->symbol_number }}
                                                </span>
                                            @else
                                                <span class="text-muted">—</span>
                                            @endif
                                        </td>
                                        <td>
                                            @php $lc = ['enrolled'=>['bg-info','text-info'], 'passed'=>['bg-success','text-success'],
                                                        'back'=>['bg-warning','text-warning'], 'failed'=>['bg-danger','text-danger']]; @endphp
                                            <span class="badge {{ $lc[$le->status][0] ?? 'bg-secondary' }} bg-opacity-10 {{ $lc[$le->status][1] ?? 'text-secondary' }}">
                                                {{ ucfirst($le->status) }}
                                            </span>
                                        </td>
                                        <td class="small">{{ $le->gpa ? number_format($le->gpa, 2) : '—' }}</td>
                                        <td class="small">{{ $le->cgpa ? number_format($le->cgpa, 2) : '—' }}</td>
                                        <td class="small">{{ $le->subjectEnrollments->count() }}</td>
                                        <td>
                                            @if($le->status === 'enrolled' || $le->status === 'back')
                                                <button type="button" class="btn btn-xs btn-outline-primary"
                                                    data-bs-toggle="modal" data-bs-target="#progressModal"
                                                    data-level-id="{{ $le->id }}"
                                                    data-level-name="{{ $le->level?->label }}"
                                                    data-symbol="{{ $le->symbol_number ?? '' }}"
                                                    data-subjects="{{ $le->subjectEnrollments->pluck('subject.name', 'subject_id')->toJson() }}">
                                                    <i class="bi bi-arrow-right-circle"></i> Manage
                                                </button>
                                            @else
                                                <span class="text-muted small">—</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="7" class="text-center py-4 text-muted small">No levels enrolled yet.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        {{-- Enroll in New Level --}}
        <div class="col-md-5">
            <div class="card border-0 shadow-sm">
                <div class="card-header border-bottom py-3">
                    <h6 class="mb-0 fw-semibold"><i class="bi bi-plus-circle me-2 text-success"></i>Enroll in Level</h6>
                </div>
                <div class="card-body">
                    <form action="{{ route('admin.higher-ed.enrollments.levels.store', $enrollment->id) }}" method="POST">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label fw-semibold small text-secondary mb-1">Level <span class="text-danger">*</span></label>
                            <select name="program_level_id" class="form-select shadow-sm" required>
                                <option value="">— Select Level —</option>
                                @foreach($availableLevels as $level)
                                    <option value="{{ $level->id }}">{{ $level->label }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold small text-secondary mb-1">
                                Symbol Number
                                <span class="text-muted fw-normal">(university exam roll no.)</span>
                            </label>
                            <input type="text" name="symbol_number" class="form-control shadow-sm font-monospace"
                                placeholder="e.g. 2360001 or TU-2081-001"
                                value="{{ old('symbol_number') }}">
                            <div class="form-text">Issued by the university per exam season. Can be added later.</div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold small text-secondary mb-1">Subjects to Enroll</label>
                            <div style="max-height:200px;overflow-y:auto" class="border rounded p-2">
                                @foreach($subjects as $subject)
                                    <div class="form-check mb-1">
                                        <input class="form-check-input" type="checkbox"
                                            name="subject_ids[]" value="{{ $subject->id }}"
                                            id="subj_{{ $subject->id }}">
                                        <label class="form-check-label small" for="subj_{{ $subject->id }}">
                                            {{ $subject->name }}
                                            @if($subject->code) <span class="text-muted">({{ $subject->code }})</span> @endif
                                        </label>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <button type="submit" class="btn btn-success btn-sm w-100">
                            <i class="bi bi-plus-circle me-1"></i>Enroll in Level
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Progress Action Modal --}}
<div class="modal fade" id="progressModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-semibold">Manage Level: <span id="modal-level-name"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="progress-form" method="POST">
                @csrf @method('PATCH')
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold small text-secondary">Action</label>
                        <select name="action" id="action-select" class="form-select">
                            <option value="promote">✅ Promote to Next Level</option>
                            <option value="back">⚠️ Mark Back Exam (failed subjects)</option>
                            <option value="fail">❌ Mark as Failed</option>
                            <option value="update">📝 Update Symbol No. / GPA / Remarks</option>
                        </select>
                    </div>

                    <div id="failed-subjects-section" class="mb-3 d-none">
                        <label class="form-label fw-semibold small text-secondary">Failed Subjects</label>
                        <div id="failed-subjects-list" class="border rounded p-2"></div>
                    </div>

                    {{-- Symbol Number (always visible — can be set at any stage) --}}
                    <div class="mb-3">
                        <label class="form-label fw-semibold small text-secondary">
                            <i class="bi bi-hash me-1 text-primary"></i>Symbol Number
                            <span class="text-muted fw-normal">(university exam roll no.)</span>
                        </label>
                        <input type="text" name="symbol_number" id="modal-symbol-number"
                            class="form-control form-control-sm shadow-sm font-monospace"
                            placeholder="e.g. 2360001">
                    </div>

                    <div id="gpa-section" class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label fw-semibold small text-secondary">GPA (override)</label>
                            <input type="number" name="gpa" class="form-control form-control-sm shadow-sm"
                                step="0.01" min="0" max="4" placeholder="Auto-calculated">
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold small text-secondary">Percentage (override)</label>
                            <input type="number" name="percentage" class="form-control form-control-sm shadow-sm"
                                step="0.1" min="0" max="100" placeholder="Auto-calculated">
                        </div>
                    </div>

                    <div class="mb-1">
                        <label class="form-label fw-semibold small text-secondary">Remarks</label>
                        <textarea name="remarks" class="form-control form-control-sm shadow-sm" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm">Apply</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const modal = document.getElementById('progressModal');
    const form  = document.getElementById('progress-form');

    modal.addEventListener('show.bs.modal', function (event) {
        const btn      = event.relatedTarget;
        const levelId  = btn.dataset.levelId;
        const name     = btn.dataset.levelName;
        const subjects = JSON.parse(btn.dataset.subjects || '{}');
        const symbol   = btn.dataset.symbol || '';

        document.getElementById('modal-level-name').textContent = name;
        document.getElementById('modal-symbol-number').value    = symbol;
        form.action = `{{ route('admin.higher-ed.enrollments.levels.index', $enrollment->id) }}/${levelId}`;

        // Populate failed subjects checkboxes
        const list = document.getElementById('failed-subjects-list');
        list.innerHTML = Object.entries(subjects).map(([id, name]) => `
            <div class="form-check mb-1">
                <input class="form-check-input" type="checkbox" name="failed_subject_ids[]" value="${id}" id="fs_${id}">
                <label class="form-check-label small" for="fs_${id}">${name}</label>
            </div>
        `).join('') || '<span class="text-muted small">No subjects enrolled.</span>';
    });

    document.getElementById('action-select').addEventListener('change', function () {
        const section = document.getElementById('failed-subjects-section');
        section.classList.toggle('d-none', this.value !== 'back');
    });
});
</script>
@endpush
