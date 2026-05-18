@extends('tenant.sms.layouts.app')

@section('content')
    @php
        $canManageAssignments = auth()->user()?->canAccessAny(['assign_subject_manage', 'subject_manage']) ?? false;
        $activeTab = request('tab', 'k12');
        $columns = ['#', 'Class', 'Section', 'Subjects'];
        if ($canManageAssignments) {
            $columns[] = 'Actions';
        }
    @endphp

    {{-- Mode tabs --}}
    @if($heEnabled)
    <div class="container-fluid pt-3 pb-0">
        <ul class="nav nav-tabs border-0" style="gap:.25rem">
            <li class="nav-item">
                <a href="{{ route('admin.assign-subjects.index', ['tab' => 'k12'] + request()->except('tab','page')) }}"
                   class="nav-link fw-semibold px-4 {{ $activeTab !== 'he' ? 'active' : '' }}"
                   style="{{ $activeTab !== 'he' ? 'background:#fff;border-color:#dee2e6 #dee2e6 #fff;color:#0d6efd' : 'color:#6c757d' }}">
                    <i class="bi bi-building me-1"></i>K-12 Classes
                </a>
            </li>
            <li class="nav-item">
                <a href="{{ route('admin.assign-subjects.index', ['tab' => 'he'] + request()->except('tab','page')) }}"
                   class="nav-link fw-semibold px-4 {{ $activeTab === 'he' ? 'active' : '' }}"
                   style="{{ $activeTab === 'he' ? 'background:#fff;border-color:#dee2e6 #dee2e6 #fff;color:#8b5cf6' : 'color:#6c757d' }}">
                    <i class="bi bi-mortarboard me-1"></i>Higher Education
                </a>
            </li>
        </ul>
    </div>
    @endif

    {{-- ── K-12 Tab ─────────────────────────────────────────────────────────── --}}
    @if($activeTab !== 'he' || !$heEnabled)
    <x-data-table
        title="Assign Subjects"
        :rows="$getRecord"
        :columns="$columns"
        :search-url="route('admin.assign-subjects.index', ['tab' => 'k12'])"
        :create-url="$canManageAssignments ? route('admin.assign-subjects.create') : null"
        create-text="Assign Subjects"
        create-icon="bi-journal-plus"
        create-color="info"
        empty-msg="No subject assignments found"
    >
        <x-slot name="search">
            <div class="col-md-3">
                <x-form-select
                    name="class_id"
                    label="Class"
                    :options="$getClass"
                    :selected="request('class_id')"
                    placeholder="All classes"
                />
            </div>
            <div class="col-md-3">
                <x-form-input
                    name="subject_name"
                    label="Subject"
                    :value="request('subject_name')"
                    placeholder="Search subject"
                />
            </div>
        </x-slot>

        @foreach($getRecord as $key => $value)
            @php $subjects = collect(explode('||', $value->subject_names ?? ''))->filter(); @endphp
            <tr>
                <td class="ps-4 text-muted small">{{ $getRecord->firstItem() + $key }}</td>
                <td>
                    <span class="badge bg-primary bg-opacity-10 text-primary px-2 py-1">
                        <i class="bi bi-building me-1"></i>{{ $value->class_name }}
                    </span>
                </td>
                <td>
                    @if($value->section_name)
                        <span class="badge bg-info bg-opacity-10 text-info px-2 py-1">
                            <i class="bi bi-grid me-1"></i>Section {{ $value->section_name }}
                        </span>
                    @else
                        <span class="text-muted small">General</span>
                    @endif
                </td>
                <td>
                    <div class="d-flex flex-wrap gap-1">
                        @foreach($subjects->take(8) as $subject)
                            <span class="badge bg-light text-dark border fw-semibold">{{ $subject }}</span>
                        @endforeach
                        @if($subjects->count() > 8)
                            <span class="badge bg-secondary bg-opacity-10 text-secondary">+{{ $subjects->count() - 8 }} more</span>
                        @endif
                    </div>
                    <div class="text-muted small mt-1">{{ $value->subject_count }} subject(s)</div>
                </td>
                @if($canManageAssignments)
                    <td class="text-center pe-4">
                        <div class="d-flex align-items-center justify-content-center gap-2">
                            <a href="{{ route('admin.assign-subjects.edit', $value->id) }}"
                               class="btn btn-sm btn-outline-primary" title="Edit assignment">
                                <i class="bi bi-pencil-fill"></i>
                            </a>
                            <form method="POST" action="{{ route('admin.assign-subjects.destroy', $value->id) }}"
                                  onsubmit="return confirm('Remove all subjects from this class/section?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Remove assignment">
                                    <i class="bi bi-trash3-fill"></i>
                                </button>
                            </form>
                        </div>
                    </td>
                @endif
            </tr>
        @endforeach
    </x-data-table>
    @endif

    {{-- ── Higher Education Tab ──────────────────────────────────────────────── --}}
    @if($activeTab === 'he' && $heEnabled)
    <div class="app-content">
        <div class="container-fluid">

            <div class="d-flex align-items-center justify-content-between mb-4">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
                         style="width:46px;height:46px;background:rgba(139,92,246,.1);color:#8b5cf6;font-size:1.4rem;">
                        <i class="bi bi-mortarboard-fill"></i>
                    </div>
                    <div>
                        <h5 class="mb-0 fw-semibold">Higher Education Subjects</h5>
                        <p class="text-muted small mb-0">Manage subjects assigned to each program level / semester</p>
                    </div>
                </div>
                @if($canManageAssignments)
                <a href="{{ route('admin.higher-ed.subjects.index') }}"
                   class="btn btn-sm fw-semibold"
                   style="background:rgba(139,92,246,.1);border:1px solid rgba(139,92,246,.3);color:#8b5cf6">
                    <i class="bi bi-gear-fill me-1"></i>Manage HE Subjects
                </a>
                @endif
            </div>

            @if($hePrograms->isEmpty())
                <div class="card border-0 shadow-sm">
                    <div class="card-body text-center py-5">
                        <i class="bi bi-mortarboard text-muted" style="font-size:2.5rem;opacity:.4"></i>
                        <p class="text-muted mt-3 mb-0">No higher education programs found.</p>
                        @if($canManageAssignments)
                        <a href="{{ route('admin.higher-ed.programs.create') }}" class="btn btn-sm btn-outline-secondary mt-2">
                            Create a Program
                        </a>
                        @endif
                    </div>
                </div>
            @else
                <div class="row g-3">
                    @foreach($hePrograms as $program)
                    <div class="col-md-6 col-xl-4">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-header border-bottom py-3 d-flex align-items-center gap-2">
                                <div class="rounded-2 d-flex align-items-center justify-content-center flex-shrink-0"
                                     style="width:34px;height:34px;background:rgba(139,92,246,.1);color:#8b5cf6;font-size:.9rem;">
                                    <i class="bi bi-mortarboard-fill"></i>
                                </div>
                                <div class="flex-grow-1 min-width-0">
                                    <div class="fw-semibold text-dark text-truncate">{{ $program->name }}</div>
                                    <div class="d-flex gap-1 mt-0.5 flex-wrap">
                                        <span class="badge bg-secondary bg-opacity-10 text-secondary" style="font-size:.65rem">
                                            {{ strtoupper($program->affiliation ?? 'Custom') }}
                                        </span>
                                        <span class="badge bg-info bg-opacity-10 text-info" style="font-size:.65rem">
                                            {{ ucfirst(str_replace('_', ' ', $program->academic_system ?? 'semester')) }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                            <div class="card-body p-0">
                                <ul class="list-group list-group-flush">
                                    @forelse($program->levels as $level)
                                    <li class="list-group-item d-flex align-items-center justify-content-between px-3 py-2">
                                        <span class="small fw-semibold text-dark">{{ $level->label }}</span>
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="badge bg-primary bg-opacity-10 text-primary" style="font-size:.68rem">
                                                {{ $level->subject_count }} subject{{ $level->subject_count !== 1 ? 's' : '' }}
                                            </span>
                                            @if($canManageAssignments)
                                            <a href="{{ route('admin.assign-subjects.he-manage', ['program_id' => $program->id, 'level_id' => $level->id]) }}"
                                               class="btn btn-xs btn-outline-primary py-0 px-2" style="font-size:.7rem"
                                               title="Assign subjects to {{ $level->label }}">
                                                <i class="bi bi-pencil-square"></i> Manage
                                            </a>
                                            @endif
                                        </div>
                                    </li>
                                    @empty
                                    <li class="list-group-item text-muted small px-3">No levels configured.</li>
                                    @endforelse
                                </ul>
                            </div>
                            @if($canManageAssignments)
                            <div class="card-footer border-top py-2 text-end d-flex justify-content-between align-items-center">
                                <a href="{{ route('admin.higher-ed.subjects.index', ['program_id' => $program->id]) }}"
                                   class="btn btn-sm fw-semibold"
                                   style="background:rgba(139,92,246,.08);border:1px solid rgba(139,92,246,.2);color:#8b5cf6;font-size:.75rem">
                                    <i class="bi bi-gear-fill me-1"></i>HE Subjects
                                </a>
                                <a href="{{ route('admin.assign-subjects.he-manage', ['program_id' => $program->id]) }}"
                                   class="btn btn-sm fw-semibold"
                                   style="background:rgba(13,110,253,.08);border:1px solid rgba(13,110,253,.2);color:#0d6efd;font-size:.75rem">
                                    <i class="bi bi-journal-plus me-1"></i>Assign to Level
                                </a>
                            </div>
                            @endif
                        </div>
                    </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
    @endif
@endsection
