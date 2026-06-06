@extends('tenant.sms.layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="mb-4">
        <h4 class="mb-1 fw-semibold text-dark">Quiz Competitions</h4>
        <div class="text-muted small">Join active school competitions and global championships.</div>
    </div>

    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header"><strong>School Competitions</strong></div>
                <div class="card-body">
                    @forelse($schoolCompetitions as $competition)
                        <div class="d-flex justify-content-between align-items-center border rounded p-3 mb-2 bg-light">
                            <div>
                                <div class="fw-semibold">{{ $competition->title }}</div>
                                <div class="text-muted small">Grade {{ $competition->class_id }} · {{ app(\App\Services\Quiz\QuizSubjectCatalogService::class)->label((int) $competition->subject_id) }}</div>
                            </div>
                            <form method="POST" action="{{ route('sms.student.quiz.competitions.start', $competition->id) }}">
                                @csrf
                                <button class="btn btn-sm btn-primary">Start</button>
                            </form>
                        </div>
                    @empty
                        <div class="text-muted">No active school competitions.</div>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header"><strong>Global Championships</strong></div>
                <div class="card-body">
                    @forelse($globalCompetitions as $competition)
                        <div class="d-flex justify-content-between align-items-center border rounded p-3 mb-2 bg-light">
                            <div>
                                <div class="fw-semibold">{{ $competition->title }}</div>
                                <div class="text-muted small">Grade {{ $competition->class_id }} · {{ app(\App\Services\Quiz\QuizSubjectCatalogService::class)->label((int) $competition->subject_id) }}</div>
                            </div>
                            <form method="POST" action="{{ route('sms.student.quiz.competitions.start', $competition->id) }}">
                                @csrf
                                <button class="btn btn-sm btn-success">Start</button>
                            </form>
                        </div>
                    @empty
                        <div class="text-muted">No active global championships.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
