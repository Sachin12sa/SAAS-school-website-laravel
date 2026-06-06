@extends('tenant.sms.layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="mb-4">
        <h4 class="mb-1 fw-semibold text-dark">My Quiz Analytics</h4>
        <div class="text-muted small">Your accuracy, weak topics, difficulty progress, and recent quiz history.</div>
    </div>

    <div class="row g-3 mb-4">
        @foreach([
            ['Attempts', (int) ($summary->attempts ?? 0)],
            ['Completed', (int) ($summary->completed ?? 0)],
            ['Avg Accuracy', number_format((float) ($summary->avg_accuracy ?? 0), 1).'%'],
            ['Avg Score', number_format((float) ($summary->avg_score ?? 0), 1)],
            ['Practice Today', (int) ($summary->practice_today ?? 0).'/2'],
        ] as [$label, $value])
            <div class="col-md">
                <div class="card h-100"><div class="card-body"><div class="text-muted small">{{ $label }}</div><div class="fs-4 fw-semibold">{{ $value }}</div></div></div>
            </div>
        @endforeach
    </div>

    <div class="row g-4">
        <div class="col-xl-6">
            <div class="card h-100">
                <div class="card-header fw-semibold">Subject Performance</div>
                <div class="card-body table-responsive">
                    <table class="table table-sm align-middle">
                        <thead><tr><th>Subject</th><th class="text-end">Attempts</th><th class="text-end">Accuracy</th><th class="text-end">Best Score</th></tr></thead>
                        <tbody>
                            @forelse($subjectPerformance as $row)
                                <tr><td>{{ $row->subject_name ?: 'Subject '.$row->subject_id }}</td><td class="text-end">{{ $row->attempts }}</td><td class="text-end">{{ number_format((float) $row->avg_accuracy, 1) }}%</td><td class="text-end">{{ number_format((float) $row->best_score, 1) }}</td></tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted py-4">No completed quiz yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-xl-6">
            <div class="card h-100">
                <div class="card-header fw-semibold">Topics To Improve</div>
                <div class="card-body table-responsive">
                    <table class="table table-sm align-middle">
                        <thead><tr><th>Topic</th><th>Subject</th><th class="text-end">Answers</th><th class="text-end">Accuracy</th></tr></thead>
                        <tbody>
                            @forelse($weakTopics as $row)
                                <tr><td>{{ $row->topic_name ?: ($row->chapter_name ?: 'Unmapped topic') }}</td><td>{{ $row->subject_name ?: 'Subject '.$row->subject_id }}</td><td class="text-end">{{ $row->answers }}</td><td class="text-end">{{ number_format((float) $row->accuracy, 1) }}%</td></tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted py-4">No weak topic detected yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-xl-6">
            <div class="card h-100">
                <div class="card-header fw-semibold">Difficulty Progress</div>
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
        <div class="col-xl-6">
            <div class="card h-100">
                <div class="card-header fw-semibold">Recent Attempts</div>
                <div class="card-body table-responsive">
                    <table class="table table-sm align-middle">
                        <thead><tr><th>Mode</th><th class="text-end">Score</th><th class="text-end">Accuracy</th><th class="text-end">Date</th></tr></thead>
                        <tbody>
                            @forelse($recentAttempts as $attempt)
                                <tr><td>{{ str_replace('_', ' ', ucfirst($attempt->quiz_mode)) }}</td><td class="text-end">{{ $attempt->score }} / {{ $attempt->max_score }}</td><td class="text-end">{{ $attempt->accuracy }}%</td><td class="text-end">{{ $attempt->ended_at ? \Illuminate\Support\Carbon::parse($attempt->ended_at)->format('d M Y') : 'N/A' }}</td></tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted py-4">No recent attempts yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
