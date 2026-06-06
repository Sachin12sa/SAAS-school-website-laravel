@extends('tenant.sms.layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="mb-4">
        <h4 class="mb-1 fw-semibold text-dark">Quiz Attempts</h4>
        <div class="text-muted small">Review completed, in-progress, and flagged competition attempts.</div>
    </div>

    <div class="card">
        <div class="card-body table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Attempt</th>
                        <th>Student</th>
                        <th>Mode</th>
                        <th>Score</th>
                        <th>Accuracy</th>
                        <th>Status</th>
                        <th>Flags</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($attempts as $attempt)
                        <tr>
                            <td>#{{ $attempt->id }}</td>
                            <td>{{ $attempt->student_id }}</td>
                            <td>{{ str_replace('_', ' ', $attempt->quiz_mode) }}</td>
                            <td>{{ $attempt->score }} / {{ $attempt->max_score }}</td>
                            <td>{{ $attempt->accuracy }}%</td>
                            <td>
                                <span class="badge {{ $attempt->is_completed ? 'bg-success' : 'bg-warning text-dark' }}">
                                    {{ $attempt->is_completed ? 'Completed' : 'In progress' }}
                                </span>
                            </td>
                            <td>
                                @if($attempt->is_flagged)
                                    <span class="badge bg-danger">{{ implode(', ', $attempt->flags_json ?? ['flagged']) }}</span>
                                @else
                                    <span class="text-muted small">None</span>
                                @endif
                            </td>
                            <td>{{ $attempt->created_at?->format('d M Y H:i') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">No quiz attempts yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
            {{ $attempts->links() }}
        </div>
    </div>
</div>
@endsection
