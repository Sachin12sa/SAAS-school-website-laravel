@extends('tenant.sms.layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1 fw-semibold text-dark">Quiz Leaderboard</h4>
            <div class="text-muted small">Your school and global rankings.</div>
        </div>
    </div>

    <form method="GET" class="card mb-4">
        <div class="card-body d-flex gap-2 flex-wrap align-items-center">
            <select name="scope" class="form-select" style="max-width:220px">
                <option value="school" @selected($scope === 'school')>School leaderboard</option>
                <option value="global" @selected($scope === 'global')>Global leaderboard</option>
            </select>
            <input name="period_key" value="{{ $periodKey }}" class="form-control" style="max-width:220px">
            <button class="btn btn-primary">View</button>
        </div>
    </form>

    @if($myRank)
        <div class="alert alert-info">
            Your rank is <strong>#{{ $myRank->rank }}</strong> with score <strong>{{ $myRank->score }}</strong>.
        </div>
    @endif

    <div class="card">
        <div class="card-body table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Rank</th>
                        <th>Student</th>
                        <th>School</th>
                        <th>Score</th>
                        <th>Accuracy</th>
                        <th>Time</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rows as $row)
                        @php $snapshot = $row->public_snapshot_json ?? []; @endphp
                        <tr class="{{ (int) $row->student_id === (int) auth()->id() ? 'table-primary' : '' }}">
                            <td class="fw-bold">#{{ $row->rank }}</td>
                            <td>{{ $snapshot['student_name'] ?? 'Student '.$row->student_id }}</td>
                            <td>{{ $snapshot['school_name'] ?? tenant('name') }}</td>
                            <td>{{ $row->score }}</td>
                            <td>{{ $row->accuracy }}%</td>
                            <td>{{ gmdate('i:s', $row->time_taken) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">No leaderboard results yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
