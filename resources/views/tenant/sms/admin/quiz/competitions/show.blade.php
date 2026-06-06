@extends('tenant.sms.layouts.app')

@section('content')
<div class="container-fluid py-4">
    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <div class="card mb-4">
        <div class="card-body d-flex flex-wrap justify-content-between align-items-start gap-3">
            <div>
                <h4 class="mb-1 fw-semibold text-dark">{{ $competition->title }}</h4>
                <div class="text-muted small">
                    Grade {{ $competition->class_id }} · {{ app(\App\Services\Quiz\QuizSubjectCatalogService::class)->label((int) $competition->subject_id) }} · {{ ucfirst($competition->status) }}
                </div>
                <div class="text-muted small mt-1">
                    {{ $competition->starts_at?->format('d M Y H:i') ?? 'Anytime' }} to {{ $competition->ends_at?->format('d M Y H:i') ?? 'No end' }}
                </div>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('admin.quiz.competitions.edit', $competition) }}" class="btn btn-primary btn-sm">
                    <i class="bi bi-pencil-square me-1"></i>Edit
                </a>
                <a href="{{ route('admin.quiz.competitions.index') }}" class="btn btn-outline-secondary btn-sm">Back</a>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header bg-white">
            <div class="fw-semibold">Selected Questions</div>
            <div class="text-muted small">{{ $competition->questions->count() }} fixed questions in this master set</div>
        </div>
        <div class="list-group list-group-flush">
            @forelse($competition->questions as $question)
                <div class="list-group-item">
                    <div class="d-flex gap-3">
                        <div class="fw-bold text-primary">#{{ $question->pivot->position }}</div>
                        @if($question->question_image_src)
                            <img src="{{ $question->question_image_src }}" alt="{{ $question->question_image_alt ?: 'Question image' }}"
                                class="rounded border" style="width:80px;height:60px;object-fit:cover">
                        @endif
                        <div class="flex-grow-1">
                            <div class="fw-semibold">{{ $question->question_text }}</div>
                            <div class="small text-muted mt-1">
                                Difficulty {{ $question->difficulty_score }}/10 · Chapter {{ $question->chapter_id ?? 'Any' }} · Topic {{ $question->topic_id ?? 'Any' }}
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="list-group-item text-center text-muted py-4">No questions attached.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection
