@extends('tenant.sms.layouts.app')

@section('content')
<div class="container-fluid px-4">
    {{-- Header --}}
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h4 class="fw-bold mb-0">{{ $program->name }}</h4>
            @php
                $degreeLabels = ['plus_two' => '+2 / Grade 11-12 (NEB)', 'bachelor' => 'Bachelor', 'master' => 'Master', 'phd' => 'PhD', 'diploma' => 'Diploma'];
            @endphp
            <span class="text-muted small">{{ $degreeLabels[$program->degree_level] ?? ucfirst($program->degree_level) }} · {{ $program->affiliation }} · {{ ucfirst($program->academic_system) }}</span>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('admin.higher-ed.programs.edit', $program->id) }}" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-pencil-fill me-1"></i>Edit
            </a>
            <a href="{{ route('admin.higher-ed.programs.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i>Back
            </a>
        </div>
    </div>

    <div class="row g-4">
        {{-- Program Info --}}
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header border-bottom py-3">
                    <h6 class="mb-0 fw-semibold"><i class="bi bi-info-circle me-2 text-primary"></i>Program Info</h6>
                </div>
                <div class="card-body">
                    <table class="table table-sm table-borderless">
                        <tr><td class="text-muted small">Faculty</td><td class="fw-medium small">{{ $program->faculty?->name ?? '—' }}</td></tr>
                        <tr><td class="text-muted small">Code</td><td class="fw-medium small">{{ $program->code ?? '—' }}</td></tr>
                        <tr><td class="text-muted small">Duration</td><td class="fw-medium small">{{ $program->duration_years }} years</td></tr>
                        <tr><td class="text-muted small">Total Levels</td><td class="fw-medium small">{{ $program->total_levels }}</td></tr>
                        <tr><td class="text-muted small">Grading</td><td><span class="badge bg-purple bg-opacity-10" style="color:#6f42c1;background:#f3f0ff">{{ strtoupper($program->grading_system) }}</span></td></tr>
                        <tr><td class="text-muted small">Status</td><td>
                            <x-status :value="$program->status" :map="[
                                1 => ['label' => 'Active',   'bg' => '#E1F5EE', 'color' => '#085041'],
                                0 => ['label' => 'Inactive', 'bg' => '#FCEBEB', 'color' => '#A32D2D'],
                            ]" />
                        </td></tr>
                    </table>
                    @if($program->description)
                        <p class="text-muted small mt-2 mb-0">{{ $program->description }}</p>
                    @endif
                </div>
            </div>
        </div>

        {{-- Levels --}}
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header border-bottom py-3 d-flex justify-content-between align-items-center">
                    <h6 class="mb-0 fw-semibold"><i class="bi bi-layers me-2 text-info"></i>{{ $program->degree_level === 'plus_two' ? 'Grades' : ($program->isSemesterBased() ? 'Semesters' : 'Years') }}</h6>
                    <div class="d-flex gap-1">
                        <button type="button" class="btn btn-sm btn-outline-info" data-bs-toggle="modal" data-bs-target="#addLevelModal">
                            <i class="bi bi-plus"></i> Add
                        </button>
                        <form action="{{ route('admin.higher-ed.programs.levels.regenerate', $program->id) }}" method="POST"
                              onsubmit="return confirm('This will delete all existing levels and regenerate {{ $program->total_levels }} levels. Continue?')">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-outline-warning" title="Regenerate levels">
                                <i class="bi bi-arrow-repeat"></i>
                            </button>
                        </form>
                    </div>
                </div>
                <div class="card-body p-0">
                    <ul class="list-group list-group-flush">
                        @forelse($program->levels as $level)
                            <li class="list-group-item d-flex justify-content-between align-items-center px-3 py-2">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="badge bg-info bg-opacity-10 text-info">{{ $level->level_number }}</span>
                                    <span class="small fw-medium">{{ $level->label }}</span>
                                </div>
                                <form action="{{ route('admin.higher-ed.programs.levels.destroy', [$program->id, $level->id]) }}" method="POST"
                                      onsubmit="return confirm('Delete level {{ $level->label }}?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-2" style="padding:2px 6px">
                                        <i class="bi bi-trash3" style="font-size:.75rem"></i>
                                    </button>
                                </form>
                            </li>
                        @empty
                            <li class="list-group-item text-center text-muted small py-4">No levels generated yet.</li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </div>

        {{-- Add Level Modal --}}
        <div class="modal fade" id="addLevelModal" tabindex="-1" aria-labelledby="addLevelModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-sm">
                <div class="modal-content border-0 shadow">
                    <div class="modal-header border-bottom py-3">
                        <h6 class="modal-title fw-semibold" id="addLevelModalLabel">
                            <i class="bi bi-plus-circle me-2 text-info"></i>Add Level
                        </h6>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <form action="{{ route('admin.higher-ed.programs.levels.store', $program->id) }}" method="POST">
                        @csrf
                        <div class="modal-body">
                            <div class="mb-3">
                                <label class="form-label fw-semibold small text-secondary mb-1">Label <span class="text-danger">*</span></label>
                                <input type="text" name="label" class="form-control" required
                                    placeholder="{{ $program->degree_level === 'plus_two' ? 'e.g. Grade 11' : ($program->isSemesterBased() ? 'e.g. Semester 5' : 'e.g. Third Year') }}">
                            </div>
                            <div class="mb-1">
                                <label class="form-label fw-semibold small text-secondary mb-1">Order / Number <span class="text-danger">*</span></label>
                                <input type="number" name="level_number" class="form-control" required min="1"
                                    value="{{ $program->levels->count() + 1 }}">
                            </div>
                        </div>
                        <div class="modal-footer border-top py-2">
                            <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-sm btn-info text-white">
                                <i class="bi bi-plus-circle me-1"></i>Add Level
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- Batches --}}
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header border-bottom py-3 d-flex justify-content-between align-items-center">
                    <h6 class="mb-0 fw-semibold"><i class="bi bi-people me-2 text-success"></i>Batches</h6>
                    <a href="{{ route('admin.higher-ed.batches.create', ['program_id' => $program->id]) }}"
                        class="btn btn-sm btn-outline-success">
                        <i class="bi bi-plus"></i> Add Batch
                    </a>
                </div>
                <div class="card-body p-0">
                    <ul class="list-group list-group-flush">
                        @forelse($program->batches as $batch)
                            <li class="list-group-item d-flex justify-content-between align-items-center px-3 py-2">
                                <div>
                                    <div class="small fw-medium">{{ $batch->name }}</div>
                                    <div class="text-muted" style="font-size:.72rem">{{ $batch->start_year }} – {{ $batch->end_year ?? 'ongoing' }}</div>
                                </div>
                                <span class="badge {{ $batch->status === 'active' ? 'bg-success' : ($batch->status === 'completed' ? 'bg-secondary' : 'bg-warning') }} bg-opacity-10
                                    {{ $batch->status === 'active' ? 'text-success' : ($batch->status === 'completed' ? 'text-secondary' : 'text-warning') }}"
                                    style="font-size:.7rem">
                                    {{ ucfirst($batch->status) }}
                                </span>
                            </li>
                        @empty
                            <li class="list-group-item text-center text-muted small py-4">No batches yet.</li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
