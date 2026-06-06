@extends('tenant.sms.layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="mb-4">
        <h4 class="mb-1 fw-semibold text-dark">Quiz Anti-Cheat Reports</h4>
        <div class="text-muted small">Review flagged attempts, suspicious events, IP address, and device details.</div>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    <form method="GET" class="card mb-4">
        <div class="card-body row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small">Student ID</label>
                <input type="number" min="1" name="student_id" value="{{ request('student_id') }}" class="form-control form-control-sm">
            </div>
            <div class="col-md-3">
                <label class="form-label small">Mode</label>
                <select name="quiz_mode" class="form-select form-select-sm">
                    <option value="">All modes</option>
                    @foreach(['practice','school_competition','global_championship'] as $mode)
                        <option value="{{ $mode }}" @selected(request('quiz_mode') === $mode)>{{ str_replace('_', ' ', ucfirst($mode)) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small">Flag Status</label>
                <select name="flagged" class="form-select form-select-sm">
                    <option value="">Flagged only</option>
                    <option value="1" @selected(request('flagged') === '1')>Flagged</option>
                    <option value="0" @selected(request('flagged') === '0')>Cleared</option>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button class="btn btn-primary btn-sm">Filter</button>
                <a href="{{ route('admin.quiz.anti-cheat.index') }}" class="btn btn-outline-secondary btn-sm">Clear</a>
            </div>
        </div>
    </form>

    <div class="d-flex flex-column gap-3">
        @forelse($attempts as $attempt)
            <div class="card">
                <div class="card-body">
                    <div class="d-flex flex-column flex-xl-row justify-content-between gap-4">
                        <div class="flex-grow-1">
                            <div class="d-flex flex-wrap gap-2 mb-2">
                                <span class="badge bg-primary">Attempt #{{ $attempt->id }}</span>
                                <span class="badge bg-secondary">Student {{ $attempt->student_id }}</span>
                                <span class="badge {{ $attempt->is_flagged ? 'bg-danger' : 'bg-success' }}">{{ $attempt->is_flagged ? 'Flagged' : 'Cleared' }}</span>
                            </div>
                            <div class="fw-semibold">
                                {{ str_replace('_', ' ', ucfirst($attempt->quiz_mode)) }} · {{ $attempt->masterSet?->title ?? 'Practice quiz' }}
                            </div>
                            <div class="row g-2 mt-2 small text-muted">
                                <div class="col-md-3">Score: {{ $attempt->score }} / {{ $attempt->max_score }}</div>
                                <div class="col-md-3">Accuracy: {{ $attempt->accuracy }}%</div>
                                <div class="col-md-3">IP: {{ $attempt->ip_address ?: 'N/A' }}</div>
                                <div class="col-md-3">{{ $attempt->created_at?->format('d M Y H:i') }}</div>
                            </div>
                            <div class="small text-muted mt-2 text-break">{{ $attempt->user_agent ?: 'No user agent captured' }}</div>

                            <div class="table-responsive mt-3">
                                <table class="table table-sm align-middle mb-0">
                                    <thead>
                                        <tr>
                                            <th>Event</th>
                                            <th>Time</th>
                                            <th>IP</th>
                                            <th>Payload</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($attempt->events as $event)
                                            <tr>
                                                <td><code>{{ $event->event_type }}</code></td>
                                                <td>{{ $event->created_at?->format('H:i:s') }}</td>
                                                <td>{{ $event->ip_address ?: 'N/A' }}</td>
                                                <td class="small text-muted text-break">{{ $event->payload_json ? json_encode($event->payload_json) : 'N/A' }}</td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="4" class="text-center text-muted py-3">No anti-cheat events recorded.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <form method="POST" action="{{ route('admin.quiz.anti-cheat.review', $attempt) }}" class="flex-shrink-0" style="min-width:260px">
                            @csrf @method('PATCH')
                            <textarea name="review_note" rows="3" class="form-control form-control-sm mb-2" placeholder="Optional review note"></textarea>
                            <div class="d-grid gap-2">
                                <button name="action" value="keep_flagged" class="btn btn-outline-danger btn-sm">Keep Flagged</button>
                                <button name="action" value="clear_flag" class="btn btn-success btn-sm">Clear Flag</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        @empty
            <div class="card">
                <div class="card-body text-center text-muted py-5">No attempts match this anti-cheat filter.</div>
            </div>
        @endforelse
    </div>

    <div class="mt-4">{{ $attempts->links() }}</div>
</div>
@endsection
