@extends('tenant.sms.layouts.app')

@section('content')
    <main class="app-main">
        <div class="app-content-header">
            <div class="container-fluid">
                <div class="row align-items-center mb-4">
                    <div class="col-lg-7">
                        <div class="d-flex align-items-center gap-3">
                            <div class="rounded-3 bg-success bg-opacity-10 text-success d-flex align-items-center justify-content-center flex-shrink-0"
                                style="width:46px;height:46px;font-size:1.4rem;">
                                <i class="bi bi-mortarboard-fill"></i>
                            </div>
                            <div>
                                <h4 class="mb-0 fw-semibold text-dark">Academic Control Center</h4>
                                <span class="text-muted small">Prepare sessions, classes, sections, subjects, and yearly student upgrade.</span>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-5 text-lg-end mt-3 mt-lg-0">
                        @if($currentSession)
                            <span class="badge bg-success bg-opacity-10 text-success px-3 py-2">
                                <i class="bi bi-check-circle-fill me-1"></i>Current session: {{ $currentSession->name }}
                            </span>
                        @else
                            <span class="badge bg-warning text-dark px-3 py-2">
                                <i class="bi bi-exclamation-triangle-fill me-1"></i>No current session selected
                            </span>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="app-content">
            <div class="container-fluid">
                <x-alert />

                <div class="row g-3 mb-4">
                    <div class="col-md-3">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-body">
                                <div class="d-flex align-items-center justify-content-between">
                                    <span class="text-muted small">Sessions</span>
                                    <i class="bi bi-calendar3-range text-success"></i>
                                </div>
                                <div class="fs-3 fw-bold text-dark mt-2">{{ $sessionCount }}</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-body">
                                <div class="d-flex align-items-center justify-content-between">
                                    <span class="text-muted small">Classes</span>
                                    <i class="bi bi-diagram-3-fill text-primary"></i>
                                </div>
                                <div class="fs-3 fw-bold text-dark mt-2">{{ $classCount }}</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-body">
                                <div class="d-flex align-items-center justify-content-between">
                                    <span class="text-muted small">Sections</span>
                                    <i class="bi bi-grid-3x3-gap-fill text-info"></i>
                                </div>
                                <div class="fs-3 fw-bold text-dark mt-2">{{ $sectionCount }}</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-body">
                                <div class="d-flex align-items-center justify-content-between">
                                    <span class="text-muted small">Subjects</span>
                                    <i class="bi bi-journal-bookmark-fill text-warning"></i>
                                </div>
                                <div class="fs-3 fw-bold text-dark mt-2">{{ $subjectCount }}</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-xl-8">
                        <div class="card border-0 shadow-sm">
                            <div class="card-header bg-transparent border-bottom py-3">
                                <h6 class="mb-0 fw-semibold">
                                    <i class="bi bi-list-check me-2 text-success"></i>Academic Setup Flow
                                </h6>
                            </div>
                            <div class="card-body p-0">
                                @php
                                    $steps = [
                                        [
                                            'title' => 'Academic Sessions',
                                            'text' => 'Create the current and upcoming school year before admission or upgrade work.',
                                            'icon' => 'bi-calendar3-range',
                                            'color' => 'success',
                                            'ready' => $sessionCount > 0,
                                            'url' => route('admin.sms.academic-sessions.index'),
                                            'action' => 'Manage Sessions',
                                            'create_url' => route('admin.sms.academic-sessions.create'),
                                        ],
                                        [
                                            'title' => 'Classes and Sections',
                                            'text' => 'Build classes, add sections, and set section capacity for cleaner admission planning.',
                                            'icon' => 'bi-diagram-3-fill',
                                            'color' => 'primary',
                                            'ready' => $classCount > 0 && $sectionCount > 0,
                                            'url' => route('admin.sms.classes.index'),
                                            'action' => 'Manage Classes',
                                        ],
                                        [
                                            'title' => 'Subjects',
                                            'text' => 'Maintain subject codes, credit hours, type, and result calculation behavior.',
                                            'icon' => 'bi-journal-bookmark-fill',
                                            'color' => 'warning',
                                            'ready' => $subjectCount > 0,
                                            'url' => route('admin.sms.subjects.index'),
                                            'action' => 'Manage Subjects',
                                        ],
                                        [
                                            'title' => 'Student Academic Upgrade',
                                            'text' => 'Set class promotion rules, preview affected students, then confirm the new session.',
                                            'icon' => 'bi-arrow-up-circle-fill',
                                            'color' => 'info',
                                            'ready' => $canUpgrade,
                                            'url' => route('admin.academic.setup'),
                                            'action' => 'Start Upgrade',
                                        ],
                                    ];
                                @endphp

                                @foreach($steps as $step)
                                    <div class="d-flex align-items-center gap-3 px-4 py-3 {{ !$loop->last ? 'border-bottom' : '' }}">
                                        <div class="rounded-3 bg-{{ $step['color'] }} bg-opacity-10 text-{{ $step['color'] }} d-flex align-items-center justify-content-center flex-shrink-0"
                                            style="width:42px;height:42px;font-size:1.25rem;">
                                            <i class="bi {{ $step['icon'] }}"></i>
                                        </div>
                                        <div class="flex-grow-1">
                                            <div class="fw-semibold text-dark">{{ $step['title'] }}</div>
                                            <div class="text-muted small">{{ $step['text'] }}</div>
                                        </div>
                                        <div class="d-flex align-items-center gap-2 flex-shrink-0">
                                            @if($step['ready'])
                                                <span class="badge bg-success bg-opacity-10 text-success">
                                                    <i class="bi bi-check-lg me-1"></i>Ready
                                                </span>
                                            @else
                                                <span class="badge bg-warning bg-opacity-25 text-dark">
                                                    <i class="bi bi-hourglass-split me-1"></i>Needs setup
                                                </span>
                                            @endif
                                            @if(! empty($step['create_url']))
                                                <a href="{{ $step['create_url'] }}" class="btn btn-sm btn-success">
                                                    <i class="bi bi-plus-circle me-1"></i>Add New
                                                </a>
                                            @endif
                                            <a href="{{ $step['url'] }}" class="btn btn-sm btn-outline-{{ $step['color'] }}">
                                                {{ $step['action'] }}
                                            </a>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <div class="col-xl-4">
                        <div class="card border-0 shadow-sm mb-3">
                            <div class="card-header bg-transparent border-bottom py-3">
                                <h6 class="mb-0 fw-semibold">
                                    <i class="bi bi-shield-check me-2 text-primary"></i>Upgrade Safety
                                </h6>
                            </div>
                            <div class="card-body">
                                <div class="d-flex gap-2 mb-3">
                                    <span class="badge bg-light text-dark border">Rules first</span>
                                    <span class="badge bg-light text-dark border">Preview before run</span>
                                    <span class="badge bg-light text-dark border">Confirm last</span>
                                </div>
                                <p class="text-muted small mb-3">
                                    Promotion data is tenant-scoped and stored as history, so the school keeps a clear record of who moved, stayed back, or graduated.
                                </p>
                                @if($pendingUpgradeCount > 0)
                                    <div class="alert alert-warning py-2 small mb-3">
                                        <i class="bi bi-exclamation-triangle-fill me-1"></i>
                                        {{ $pendingUpgradeCount }} upgrade row(s) are waiting for confirmation.
                                    </div>
                                @endif
                                <a href="{{ route('admin.academic.setup') }}" class="btn btn-success w-100 {{ $canUpgrade ? '' : 'disabled' }}">
                                    <i class="bi bi-arrow-up-circle-fill me-2"></i>Open Academic Upgrade
                                </a>
                                @unless($canUpgrade)
                                    <div class="text-muted small mt-2">
                                        Create at least two sessions and one class before running upgrade.
                                    </div>
                                @endunless
                            </div>
                        </div>

                        <div class="card border-0 shadow-sm mb-3">
                            <div class="card-body">
                                <div class="fw-semibold text-dark mb-2">
                                    <i class="bi bi-people-fill me-2 text-secondary"></i>{{ $studentCount }} students in academic records
                                </div>
                                <div class="text-muted small">
                                    Keep student session, class, and section assignment updated before using academic upgrade.
                                </div>
                            </div>
                        </div>

                        {{-- Higher Education Level Promotion --}}
                        @if(tenant()->hasFeature('higher_education'))
                        <div class="card border-0 shadow-sm"
                            style="background:linear-gradient(135deg,rgba(99,102,241,.08),rgba(139,92,246,.06));border:1px solid rgba(99,102,241,.18)!important;">
                            <div class="card-body">
                                <div class="d-flex align-items-center gap-2 mb-2">
                                    <span class="rounded-2 bg-indigo bg-opacity-10 d-flex align-items-center justify-content-center"
                                        style="width:36px;height:36px;background:rgba(99,102,241,.15);">
                                        <i class="bi bi-collection-fill" style="color:#6366f1;font-size:1rem;"></i>
                                    </span>
                                    <div class="fw-semibold text-dark">HE Level Promotion</div>
                                </div>
                                <div class="text-muted small mb-3">
                                    Bulk-advance Higher Education students from one semester/level to the next. Supports promote, back-exam, and repeat-level decisions.
                                </div>
                                <a href="{{ route('admin.academic.he-promotion') }}" class="btn btn-sm w-100 fw-semibold"
                                    style="background:linear-gradient(135deg,#6366f1,#8b5cf6);color:#fff;">
                                    <i class="bi bi-mortarboard-fill me-2"></i>Open HE Level Promotion
                                </a>
                            </div>
                        </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </main>
@endsection
