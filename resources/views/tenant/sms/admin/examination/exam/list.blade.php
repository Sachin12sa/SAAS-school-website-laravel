@extends('tenant.sms.layouts.app')
@php $header_title = 'Exam List'; @endphp

@section('style')
<style>
:root {
    --exam-badge-terminal:  rgba(79,70,229,.12);
    --exam-badge-combined:  rgba(111,66,193,.14);
    --exam-badge-semester:  rgba(13,202,240,.14);
    --exam-badge-practical: rgba(13,110,253,.12);
    --exam-badge-ia:        rgba(253,126,20,.12);
    --exam-badge-eval:      rgba(108,117,125,.12);
    --exam-badge-selective: rgba(102,16,242,.12);
    --exam-badge-back:      rgba(220,53,69,.12);
}
.exam-cat-badge {
    font-size: .68rem;
    font-weight: 700;
    padding: .3em .65em;
    border-radius: 20px;
    letter-spacing: .02em;
    white-space: nowrap;
}
.exam-cat-terminal   { background:var(--exam-badge-terminal);  color:#4f46e5; }
.exam-cat-combined   { background:var(--exam-badge-combined);  color:#6f42c1; }
.exam-cat-semester   { background:var(--exam-badge-semester);  color:#0dcaf0; }
.exam-cat-practical  { background:var(--exam-badge-practical); color:#0d6efd; }
.exam-cat-ia         { background:var(--exam-badge-ia);        color:#fd7e14; }
.exam-cat-evaluation { background:var(--exam-badge-eval);      color:#6c757d; }
.exam-cat-selective  { background:var(--exam-badge-selective); color:#6610f2; }
.exam-cat-back       { background:var(--exam-badge-back);      color:#dc3545; }

.gs-pill {
    font-size: .65rem;
    font-weight: 600;
    padding: .2em .55em;
    border-radius: 12px;
    background: rgba(0,0,0,.06);
    color: #495057;
}
html.dark .gs-pill { background:rgba(255,255,255,.1); color:#cbd5e1; }

.scope-icon { font-size: .75rem; color: #198754; }
.date-meta   { font-size: .68rem; color: #6c757d; }
</style>
@endsection

@section('content')
<main class="app-main">
    <div class="app-content-header">
        <div class="container-fluid">
            <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
                        style="width:46px;height:46px;font-size:1.4rem;background:rgba(111,66,193,.1);color:#6f42c1;">
                        <i class="bi bi-mortarboard-fill"></i>
                    </div>
                    <div>
                        <h4 class="mb-0 fw-semibold">Exam List</h4>
                        <span class="text-muted small">
                            <i class="bi bi-collection me-1"></i>{{ $totalExam }} {{ Str::plural('exam', $totalExam) }} total
                        </span>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2">
                    @canFeature('ai_report_remarks')
                    <a href="{{ route('admin.report_remarks.ai.create') }}"
                        class="btn btn-sm fw-semibold"
                        style="background:linear-gradient(135deg,#6366f1,#8b5cf6);color:#fff;border:none;">
                        <i class="bi bi-stars me-1"></i>AI Report Remarks
                    </a>
                    @endcanFeature
                    <a href="{{ url('admin/examination/exam/add') }}"
                        class="btn px-4 shadow-sm fw-semibold text-white" style="background:#6f42c1;">
                        <i class="bi bi-plus-circle-fill me-2"></i>Add New Exam
                    </a>
                </div>
            </div>

            {{-- Filter ──────────────────────────────────────────────────── --}}
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header border-bottom d-flex align-items-center gap-2 py-3">
                    <i class="bi bi-funnel-fill" style="color:#6f42c1;"></i>
                    <h6 class="mb-0 fw-semibold">Filter Exams</h6>
                </div>
                <div class="card-body">
                    <form method="GET" action="">
                        <div class="row g-3 align-items-end">
                            <div class="col-md-3">
                                <label class="form-label fw-semibold small text-secondary">Exam Name</label>
                                <input type="text" name="name" value="{{ request('name') }}" class="form-control" placeholder="Search…">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-semibold small text-secondary">Category</label>
                                <select name="category" class="form-select">
                                    <option value="">All Types</option>
                                    @foreach(['terminal'=>'Terminal / Period','combined'=>'Combined','semester'=>'Semester Final','practical'=>'Practical / Lab','internal_assessment'=>'Internal Assessment','evaluation'=>'General Evaluation','selective'=>'Selective / Entrance','back'=>'Back Exam'] as $val => $lbl)
                                        <option value="{{ $val }}" @selected(request('category')===$val)>{{ $lbl }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label fw-semibold small text-secondary">Date</label>
                                <input type="date" name="date" value="{{ request('date') }}" class="form-control">
                            </div>
                            <div class="col-md-4 d-flex gap-2">
                                <button type="submit" class="btn flex-fill fw-semibold text-white" style="background:#6f42c1;">
                                    <i class="bi bi-search me-1"></i>Search
                                </button>
                                <a href="{{ url('admin/examination/exam/list') }}" class="btn btn-outline-secondary flex-fill">
                                    <i class="bi bi-arrow-counterclockwise"></i>
                                </a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="app-content">
        <div class="container-fluid">
            <x-alert />

            <div class="card border-0 shadow-sm">
                <div class="card-header border-bottom d-flex align-items-center justify-content-between py-3">
                    <h6 class="mb-0 fw-semibold">
                        <i class="bi bi-table me-2" style="color:#6f42c1;"></i>All Exams
                    </h6>
                    <span class="badge" style="background:rgba(111,66,193,.1);color:#6f42c1;">
                        Page {{ $getRecord->currentPage() }} of {{ $getRecord->lastPage() }}
                    </span>
                </div>

                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr class="table-light text-uppercase text-secondary" style="font-size:.7rem;letter-spacing:.05em;">
                                    <th class="ps-4" width="50">#</th>
                                    <th>Exam</th>
                                    <th>Type</th>
                                    <th>Grading</th>
                                    <th>Scope</th>
                                    <th>Dates</th>
                                    <th>Status</th>
                                    <th>Term</th>
                                    <th>Created</th>
                                    <th class="text-center pe-4" width="120">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($getRecord as $key => $value)
                                @php
                                    $cat = $value->exam_category ?? 'terminal';
                                    $catLabels = [
                                        'terminal'            => 'Terminal',
                                        'combined'            => 'Combined',
                                        'semester'            => 'Semester',
                                        'practical'           => 'Practical',
                                        'internal_assessment' => 'Intern. Assess.',
                                        'evaluation'          => 'Evaluation',
                                        'selective'           => 'Selective',
                                        'back'                => 'Back Exam',
                                    ];
                                    $catIcons = [
                                        'terminal'            => 'bi-clipboard-check-fill',
                                        'combined'            => 'bi-diagram-3-fill',
                                        'semester'            => 'bi-calendar2-week-fill',
                                        'practical'           => 'bi-eyedropper',
                                        'internal_assessment' => 'bi-journal-check',
                                        'evaluation'          => 'bi-bar-chart-steps',
                                        'selective'           => 'bi-funnel-fill',
                                        'back'                => 'bi-arrow-counterclockwise',
                                    ];
                                    $gsLabels = [
                                        'neb_marks_grade' => 'NEB M+G',
                                        'neb_marks'       => 'NEB Marks',
                                        'neb_gpa'         => 'NEB GPA',
                                        'percentage'      => 'Percentage',
                                        'gpa'             => 'GPA 4.0',
                                        'custom'          => 'Custom',
                                    ];
                                    $scopeIcons = ['k12'=>'bi-building','higher_ed'=>'bi-mortarboard-fill','both'=>'bi-layers-fill'];
                                    $scopeLabels = ['k12'=>'K-12','higher_ed'=>'Higher Ed','both'=>'Both'];
                                    $scope = $value->scope_type ?? 'k12';
                                @endphp
                                <tr>
                                    <td class="ps-4 text-muted small">{{ $getRecord->firstItem() + $key }}</td>

                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="rounded-2 d-flex align-items-center justify-content-center flex-shrink-0"
                                                style="width:32px;height:32px;font-size:.85rem;background:rgba(111,66,193,.1);color:#6f42c1;">
                                                <i class="bi {{ $catIcons[$cat] ?? 'bi-mortarboard-fill' }}"></i>
                                            </div>
                                            <div>
                                                <div class="fw-semibold small">{{ $value->name }}</div>
                                                @if($value->start_date)
                                                    <div class="date-meta">
                                                        {{ bs_date($value->start_date, 'd M Y') }}
                                                        @if($value->end_date) – {{ bs_date($value->end_date, 'd M Y') }} @endif
                                                    </div>
                                                @endif
                                            </div>
                                        </div>
                                    </td>

                                    <td>
                                        <span class="exam-cat-badge exam-cat-{{ str_replace('_','',$cat === 'internal_assessment' ? 'ia' : $cat) }}">
                                            <i class="bi {{ $catIcons[$cat] ?? 'bi-mortarboard-fill' }} me-1"></i>
                                            {{ $catLabels[$cat] ?? ucfirst($cat) }}
                                        </span>
                                        @if($cat === 'combined' && ($value->component_count ?? 0) > 0)
                                            <div class="date-meta mt-1">
                                                <i class="bi bi-diagram-3 me-1"></i>{{ $value->component_count }} component{{ $value->component_count > 1 ? 's' : '' }}
                                            </div>
                                        @endif
                                    </td>

                                    <td>
                                        <span class="gs-pill">
                                            {{ $gsLabels[$value->grading_system ?? ''] ?? strtoupper(str_replace('_',' ',$value->exam_type ?? '')) }}
                                        </span>
                                        {{-- Mark scheme — full/pass marks visible right on the list --}}
                                        <div class="date-meta mt-1" title="Full marks / pass marks (Theory · Internal). Per-subject overrides live in the exam schedule.">
                                            <i class="bi bi-123 me-1"></i>{{ $value->markSchemeLabel() }}{{ $value->markScheme()['is_default'] ? ' (default)' : '' }}
                                        </div>
                                    </td>

                                    <td>
                                        <span class="scope-icon" title="{{ $scopeLabels[$scope] ?? $scope }}">
                                            <i class="bi {{ $scopeIcons[$scope] ?? 'bi-building' }}"></i>
                                            <span class="small ms-1">{{ $scopeLabels[$scope] ?? $scope }}</span>
                                        </span>
                                    </td>

                                    <td class="date-meta">
                                        @if($value->result_date)
                                            <i class="bi bi-flag-fill text-success me-1"></i>Result: {{ bs_date($value->result_date, 'd M Y') }}
                                        @elseif($value->start_date)
                                            <i class="bi bi-calendar3 me-1"></i>{{ bs_date($value->start_date, 'd M Y') }}
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>

                                    <td>
                                        @if($value->is_publish)
                                            <span class="badge bg-success-subtle text-success">
                                                <i class="bi bi-check-circle-fill me-1"></i>Published
                                            </span>
                                        @else
                                            <span class="badge bg-secondary-subtle text-secondary">
                                                <i class="bi bi-pencil me-1"></i>Draft
                                            </span>
                                        @endif
                                    </td>

                                    <td class="small text-muted">{{ $value->term_name ?? '—' }}</td>

                                    <td>
                                        <div class="small">{{ bs_date($value->created_at, 'd M Y') }}</div>
                                        <div class="date-meta">{{ $value->created_at->format('h:i A') }}</div>
                                    </td>

                                    <td class="text-center pe-4">
                                        <div class="d-flex align-items-center justify-content-center gap-1">
                                            <a href="{{ url('admin/examination/exam/edit/'.$value->id) }}"
                                                class="btn btn-sm btn-outline-warning px-2" title="Edit">
                                                <i class="bi bi-pencil-fill"></i>
                                            </a>
                                            <a href="{{ url('admin/examination/exam/delete/'.$value->id) }}"
                                                class="btn btn-sm btn-outline-danger px-2" title="Delete"
                                                onclick="return confirm('Delete exam \'{{ addslashes($value->name) }}\'?')">
                                                <i class="bi bi-trash3-fill"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="10" class="text-center py-5">
                                        <i class="bi bi-mortarboard d-block mb-2 text-muted" style="font-size:2.5rem;opacity:.3;"></i>
                                        <div class="fw-semibold small text-muted">No exams found</div>
                                        <a href="{{ url('admin/examination/exam/add') }}" class="btn btn-sm btn-outline-primary mt-2">
                                            <i class="bi bi-plus-circle me-1"></i>Create First Exam
                                        </a>
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="card-footer d-flex align-items-center justify-content-between py-3">
                    <span class="text-muted small">
                        Showing {{ $getRecord->firstItem() }}–{{ $getRecord->lastItem() }} of {{ $getRecord->total() }} exams
                    </span>
                    {{ $getRecord->appends(request()->query())->links() }}
                </div>
            </div>

        </div>
    </div>
</main>
@endsection
