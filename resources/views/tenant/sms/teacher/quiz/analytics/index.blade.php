@extends('tenant.sms.layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="mb-4">
        <h4 class="mb-1 fw-semibold text-dark">Quiz Class Analytics</h4>
        <div class="text-muted small">Performance and weak-topic signals for classes and subjects assigned to you.</div>
    </div>

    <div class="alert alert-light border small">
        Assigned quiz scope: <strong>{{ $assignedPairs->count() }}</strong> class-subject {{ $assignedPairs->count() === 1 ? 'pair' : 'pairs' }}.
    </div>

    <div class="row g-3 mb-4">
        @foreach([
            ['Attempts', (int) ($summary->attempts ?? 0)],
            ['Completed', (int) ($summary->completed ?? 0)],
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
                <div class="card-header fw-semibold">Class Performance</div>
                <div class="card-body table-responsive">
                    <table class="table table-sm align-middle">
                        <thead><tr><th>Class / Subject</th><th class="text-end">Attempts</th><th class="text-end">Avg Accuracy</th><th class="text-end">Avg Score</th></tr></thead>
                        <tbody>
                            @forelse($classPerformance as $row)
                                <tr><td>{{ $row->class_name ?: 'Class '.$row->class_id }} / {{ $row->subject_name ?: 'Subject '.$row->subject_id }}</td><td class="text-end">{{ $row->attempts }}</td><td class="text-end">{{ number_format((float) $row->avg_accuracy, 1) }}%</td><td class="text-end">{{ number_format((float) $row->avg_score, 1) }}</td></tr>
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
                <div class="card-header fw-semibold">Weak Topics</div>
                <div class="card-body table-responsive">
                    <table class="table table-sm align-middle">
                        <thead><tr><th>Topic</th><th>Subject</th><th class="text-end">Answers</th><th class="text-end">Accuracy</th></tr></thead>
                        <tbody>
                            @forelse($weakTopics as $row)
                                <tr><td>{{ $row->topic_name ?: ($row->chapter_name ?: 'Unmapped topic') }}</td><td>{{ $row->subject_name ?: 'Subject '.$row->subject_id }}</td><td class="text-end">{{ $row->answers }}</td><td class="text-end">{{ number_format((float) $row->accuracy, 1) }}%</td></tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted py-4">No weak-topic signal yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
