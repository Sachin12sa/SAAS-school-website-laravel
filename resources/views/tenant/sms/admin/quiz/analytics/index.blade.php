@extends('tenant.sms.layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="mb-4">
        <h4 class="mb-1 fw-semibold text-dark">Quiz Analytics</h4>
        <div class="text-muted small">Weak topics, class performance, student accuracy, and difficulty health for this school.</div>
    </div>

    @if($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    <form method="GET" class="card mb-4">
        <div class="card-body row g-2 align-items-end">
            <div class="col-md-2"><label class="form-label small">Grade</label><input type="number" min="1" max="10" name="class_id" value="{{ request('class_id') }}" class="form-control form-control-sm"></div>
            <div class="col-md-2"><label class="form-label small">Subject</label><input type="number" min="1" name="subject_id" value="{{ request('subject_id') }}" class="form-control form-control-sm"></div>
            <div class="col-md-2"><label class="form-label small">Student ID</label><input type="number" min="1" name="student_id" value="{{ request('student_id') }}" class="form-control form-control-sm"></div>
            <div class="col-md-2">
                <label class="form-label small">Mode</label>
                <select name="quiz_mode" class="form-select form-select-sm">
                    <option value="">All modes</option>
                    @foreach(['practice','school_competition','global_championship'] as $mode)
                        <option value="{{ $mode }}" @selected(request('quiz_mode') === $mode)>{{ str_replace('_', ' ', ucfirst($mode)) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2"><label class="form-label small">From</label><input type="date" name="date_from" value="{{ request('date_from') }}" class="form-control form-control-sm"></div>
            <div class="col-md-2"><label class="form-label small">To</label><input type="date" name="date_to" value="{{ request('date_to') }}" class="form-control form-control-sm"></div>
            <div class="col-12 d-flex gap-2">
                <button class="btn btn-primary btn-sm">Filter</button>
                <a href="{{ route('admin.quiz.analytics.index') }}" class="btn btn-outline-secondary btn-sm">Clear</a>
            </div>
        </div>
    </form>

    <div class="row g-3 mb-4">
        @foreach([
            ['Attempts', (int) ($summary->attempts ?? 0)],
            ['Completed', (int) ($summary->completed ?? 0)],
            ['Flagged', (int) ($summary->flagged ?? 0)],
            ['Avg Accuracy', number_format((float) ($summary->avg_accuracy ?? 0), 1).'%'],
            ['Avg Score', number_format((float) ($summary->avg_score ?? 0), 1)],
        ] as [$label, $value])
            <div class="col-md">
                <div class="card h-100"><div class="card-body"><div class="text-muted small">{{ $label }}</div><div class="fs-4 fw-semibold">{{ $value }}</div></div></div>
            </div>
        @endforeach
    </div>

    <div class="row g-4">
        <div class="col-xl-6">
            <div class="card h-100">
                <div class="card-header fw-semibold">Weak Topics</div>
                <div class="card-body table-responsive">
                    <table class="table table-sm align-middle">
                        <thead><tr><th>Topic</th><th>Grade / Subject</th><th class="text-end">Answers</th><th class="text-end">Accuracy</th></tr></thead>
                        <tbody>
                            @forelse($weakTopics as $row)
                                <tr><td>{{ $row->topic_name ?: ($row->chapter_name ?: 'Unmapped topic') }}</td><td>{{ $row->class_name ?: 'Grade '.$row->class_id }} / {{ $row->subject_name ?: 'Subject '.$row->subject_id }}</td><td class="text-end">{{ $row->answers }}</td><td class="text-end">{{ number_format((float) $row->accuracy, 1) }}%</td></tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted py-4">No weak-topic signal yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-xl-6">
            <div class="card h-100">
                <div class="card-header fw-semibold">Grade Performance</div>
                <div class="card-body table-responsive">
                    <table class="table table-sm align-middle">
                        <thead><tr><th>Grade / Subject</th><th class="text-end">Attempts</th><th class="text-end">Avg Accuracy</th><th class="text-end">Flagged</th></tr></thead>
                        <tbody>
                            @forelse($classPerformance as $row)
                                <tr><td>{{ $row->class_name ?: 'Grade '.$row->class_id }} / {{ $row->subject_name ?: 'Subject '.$row->subject_id }}</td><td class="text-end">{{ $row->attempts }}</td><td class="text-end">{{ number_format((float) $row->avg_accuracy, 1) }}%</td><td class="text-end">{{ $row->flagged }}</td></tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted py-4">No class performance yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-xl-6">
            <div class="card h-100">
                <div class="card-header fw-semibold">Top Student Accuracy</div>
                <div class="card-body table-responsive">
                    <table class="table table-sm align-middle">
                        <thead><tr><th>Student</th><th class="text-end">Attempts</th><th class="text-end">Accuracy</th><th class="text-end">Best Score</th></tr></thead>
                        <tbody>
                            @forelse($studentPerformance as $row)
                                <tr><td>{{ trim(($row->name ?? 'Student').' '.($row->last_name ?? '')) }} #{{ $row->student_id }}</td><td class="text-end">{{ $row->attempts }}</td><td class="text-end">{{ number_format((float) $row->avg_accuracy, 1) }}%</td><td class="text-end">{{ number_format((float) $row->best_score, 1) }}</td></tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted py-4">No student performance yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-xl-6">
            <div class="card h-100">
                <div class="card-header fw-semibold">Difficulty Accuracy</div>
                <div class="card-body">
                    @forelse($difficultyPerformance as $row)
                        <div class="mb-3">
                            <div class="d-flex justify-content-between small mb-1"><span>Difficulty {{ $row->difficulty_score }}</span><span>{{ number_format((float) $row->accuracy, 1) }}%</span></div>
                            <div class="progress" style="height:8px"><div class="progress-bar" style="width:{{ min(100, max(0, (float) $row->accuracy)) }}%"></div></div>
                        </div>
                    @empty
                        <div class="text-center text-muted py-4">No difficulty data yet.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
