@extends('tenant.sms.layouts.app')

@section('style')
<style>
    .asm-badge { font-size: .68rem; font-weight: 700; padding: .2rem .55rem; border-radius: 999px; }
    .asm-draft      { background:#f1f5f9; color:#475569; }
    .asm-calculated { background:#eff6ff; color:#1d4ed8; }
    .asm-verified   { background:#f5f3ff; color:#6d28d9; }
    .asm-approved   { background:#fffbeb; color:#b45309; }
    .asm-published  { background:#f0fdf4; color:#15803d; }
    .asm-withheld   { background:#fef2f2; color:#b91c1c; }
    .asm-superseded, .asm-cancelled { background:#f1f5f9; color:#94a3b8; }
    .asm-type { font-size:.68rem; color:#64748b; }
    .asm-row:hover { background:#f8fafc; }
</style>
@endsection

@section('content')
<div class="container-fluid">

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            <h5 class="mb-0 fw-bold">Assessments</h5>
            <small class="text-muted">Examinations, continuous assessment, evaluation, practicals — all in one place.</small>
        </div>
        @can('create', \App\Models\Assessment\Assessment::class)
            <a href="{{ route('admin.assessment.create') }}" class="btn btn-primary btn-sm">
                Create Assessment
            </a>
        @endcan
    </div>

    {{-- Filters --}}
    <form method="GET" class="card card-body py-2 mb-3">
        <div class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label small mb-1">Search</label>
                <input type="text" name="q" value="{{ $filters['q'] ?? '' }}"
                       class="form-control form-control-sm" placeholder="Assessment name…">
            </div>
            <div class="col-md-3">
                <label class="form-label small mb-1">Type</label>
                <select name="type" class="form-select form-select-sm">
                    <option value="">All types</option>
                    @foreach ($types as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['type'] ?? '') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small mb-1">Status</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">Any status</option>
                    @foreach ($statuses as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                {{-- Dates in Bikram Sambat, like every other date field. --}}
                <x-bs-date-input name="from" :value="$filters['from'] ?? null" compact />
                <x-bs-date-input name="to" :value="$filters['to'] ?? null" compact />
                <button class="btn btn-sm btn-outline-primary flex-grow-1">Filter</button>
                <a href="{{ route('admin.assessment.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
            </div>
        </div>
    </form>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Assessment</th>
                        <th>Term</th>
                        <th>Dates</th>
                        <th>Status</th>
                        <th class="text-end">&nbsp;</th>
                    </tr>
                </thead>
                <tbody>
                @forelse ($assessments as $assessment)
                    <tr class="asm-row">
                        <td>
                            <a href="{{ route('admin.assessment.show', $assessment->id) }}"
                               class="fw-semibold text-decoration-none">{{ $assessment->name }}</a>
                            <div class="asm-type">{{ $assessment->type->label() }}</div>
                        </td>
                        <td class="small text-muted">{{ $assessment->term->name ?? '—' }}</td>
                        <td class="small text-muted">
                            {{ $assessment->start_date?->format('d M Y') ?? '—' }}
                            @if ($assessment->end_date) &ndash; {{ $assessment->end_date->format('d M Y') }} @endif
                        </td>
                        <td>
                            <span class="asm-badge asm-{{ $assessment->status->value }}">
                                {{ $assessment->status->label() }}
                            </span>
                        </td>
                        <td class="text-end">
                            <a href="{{ route('admin.assessment.show', $assessment->id) }}"
                               class="btn btn-sm btn-outline-secondary">Open</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center text-muted py-4">
                            No assessments yet.
                            @can('create', \App\Models\Assessment\Assessment::class)
                                <a href="{{ route('admin.assessment.create') }}">Create the first one</a>.
                            @endcan
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">{{ $assessments->links() }}</div>
</div>
@endsection
