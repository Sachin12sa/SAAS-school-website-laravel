@extends('tenant.sms.layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="mb-4">
        <h4 class="mb-1 fw-semibold text-dark">Quiz Readiness</h4>
        <div class="text-muted small">Check whether this school has enough published questions for practice, competitions, and championships.</div>
    </div>

    @if($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    <form method="GET" class="card mb-4">
        <div class="card-body row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small">Grade</label>
                <input type="number" min="1" max="10" name="class_id" value="{{ request('class_id') }}" class="form-control form-control-sm">
            </div>
            <div class="col-md-3">
                <label class="form-label small">Subject</label>
                <input type="number" min="1" name="subject_id" value="{{ request('subject_id') }}" class="form-control form-control-sm">
            </div>
            <div class="col-md-3">
                <label class="form-label small">Mode</label>
                <select name="mode" class="form-select form-select-sm">
                    <option value="">All templates</option>
                    @foreach(['practice','school_competition','global_championship'] as $mode)
                        <option value="{{ $mode }}" @selected(request('mode') === $mode)>{{ str_replace('_', ' ', ucfirst($mode)) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button class="btn btn-primary btn-sm">Check</button>
                <a href="{{ route('admin.quiz.readiness.index') }}" class="btn btn-outline-secondary btn-sm">Clear</a>
            </div>
        </div>
    </form>

    <div class="row g-3 mb-4">
        @foreach([
            ['Grade-Subject Pools', $summary['pairs']],
            ['Fully Ready', $summary['ready_pairs']],
            ['Needs Questions', $summary['blocked_pairs']],
            ['Published', $summary['published_questions']],
            ['Draft / Review', $summary['pending_questions']],
        ] as [$label, $value])
            <div class="col-md">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="text-muted small">{{ $label }}</div>
                        <div class="fs-4 fw-semibold">{{ $value }}</div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="d-flex flex-column gap-3">
        @forelse($coverage as $row)
            <div class="card">
                <div class="card-header d-flex flex-column flex-xl-row justify-content-between gap-2">
                    <div>
                        <div class="fw-semibold">{{ $row->class_name ?: 'Grade '.$row->class_id }} / {{ $row->subject_name ?: 'Subject '.$row->subject_id }}</div>
                        <div class="text-muted small">{{ $row->published_questions }} published · {{ $row->pending_questions }} draft/review · {{ $row->total_questions }} total</div>
                    </div>
                    <div class="d-flex flex-wrap gap-1">
                        @for($difficulty = 1; $difficulty <= 10; $difficulty++)
                            <span class="badge text-bg-light border">D{{ $difficulty }}: {{ $row->difficulty_counts[$difficulty] ?? 0 }}</span>
                        @endfor
                    </div>
                </div>
                <div class="card-body table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Template</th>
                                <th>Mode</th>
                                <th class="text-end">Questions</th>
                                <th>Difficulty Coverage</th>
                                <th class="text-end">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($row->checks as $check)
                                <tr>
                                    <td class="fw-semibold">{{ $check['name'] }}</td>
                                    <td>{{ str_replace('_', ' ', ucfirst($check['mode'])) }}</td>
                                    <td class="text-end">{{ $check['question_count'] }}</td>
                                    <td>
                                        <div class="d-flex flex-wrap gap-1">
                                            @foreach($check['shortages'] as $shortage)
                                                <span class="badge {{ $shortage['missing'] > 0 ? 'text-bg-danger' : 'text-bg-success' }}">
                                                    {{ $shortage['range'] }}: {{ $shortage['available'] }}/{{ $shortage['needed'] }}
                                                    @if($shortage['missing'] > 0)
                                                        missing {{ $shortage['missing'] }}
                                                    @endif
                                                </span>
                                            @endforeach
                                        </div>
                                    </td>
                                    <td class="text-end">
                                        <span class="badge {{ $check['ready'] ? 'text-bg-success' : 'text-bg-danger' }}">
                                            {{ $check['ready'] ? 'Ready' : 'Needs Questions' }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @empty
            <div class="card">
                <div class="card-body text-center text-muted py-5">No question pools found for this school yet.</div>
            </div>
        @endforelse
    </div>
</div>
@endsection
