@extends('tenant.sms.layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1 fw-semibold text-dark">Quiz Leaderboards</h4>
            <div class="text-muted small">School competition rankings for your school only.</div>
        </div>
    </div>

    <form method="GET" class="card mb-4">
        <div class="card-body d-flex gap-2 flex-wrap">
            <select name="competition_id" class="form-select" style="max-width:360px">
                @foreach($competitions as $item)
                    <option value="{{ $item->id }}" @selected((int) $competitionId === (int) $item->id)>{{ $item->title }}</option>
                @endforeach
            </select>
            <button class="btn btn-primary">View</button>
        </div>
    </form>

    <div class="card">
        <div class="card-header">
            <strong>{{ $competition?->title ?? 'Leaderboard' }}</strong>
            <span class="text-muted small ms-2">{{ $periodKey }}</span>
        </div>
        <div class="card-body table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Rank</th>
                        <th>Student</th>
                        <th>Score</th>
                        <th>Accuracy</th>
                        <th>Time</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rows as $row)
                        @php $snapshot = $row->public_snapshot_json ?? []; @endphp
                        <tr>
                            <td class="fw-bold text-primary">#{{ $row->rank }}</td>
                            <td>{{ $snapshot['student_name'] ?? 'Student '.$row->student_id }}</td>
                            <td>{{ $row->score }}</td>
                            <td>{{ $row->accuracy }}%</td>
                            <td>{{ gmdate('i:s', $row->time_taken) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-4">No leaderboard results yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
            {{ $rows->links() }}
        </div>
    </div>
</div>
@endsection
