@extends('tenant.sms.layouts.app')

@section('content')
@php $answerMap = $attempt->answers->keyBy('question_id'); @endphp
<div class="container-fluid py-4">
    <div class="card mb-4">
        <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <h4 class="mb-1 fw-semibold text-dark">Quiz Result</h4>
                <div class="text-muted small">Completed {{ $attempt->ended_at?->format('d M Y, h:i A') }}</div>
            </div>
            <div class="d-flex gap-3">
                <div class="text-center">
                    <div class="fs-4 fw-bold text-primary">{{ $attempt->score }} / {{ $attempt->max_score }}</div>
                    <div class="text-muted small">Score</div>
                </div>
                <div class="text-center">
                    <div class="fs-4 fw-bold text-success">{{ $attempt->accuracy }}%</div>
                    <div class="text-muted small">Accuracy</div>
                </div>
            </div>
        </div>
    </div>

    @foreach($attempt->questions as $attemptQuestion)
        @php
            $question = $attemptQuestion->question;
        @endphp
        @if(! $question)
            <div class="alert alert-warning">Question {{ $attemptQuestion->position }} is no longer available.</div>
            @continue
        @endif
        @php
            $answer = $answerMap->get($question->id);
            $correct = $question->correct_answer_json['answer'] ?? null;
            $selected = $answer?->selected_answer_json['answer'] ?? null;
        @endphp
        <div class="card mb-3">
            <div class="card-body">
                <div class="d-flex justify-content-between gap-3">
                    <div>
                        <div class="fw-semibold mb-2">Q{{ $attemptQuestion->position }}. {{ $question->question_text }}</div>
                        @if($question->question_image_src)
                            <img src="{{ $question->question_image_src }}" alt="{{ $question->question_image_alt ?: 'Question image' }}"
                                class="img-fluid rounded border mb-3" style="max-height:300px;object-fit:contain">
                        @endif
                        <div class="small">
                            <span class="me-3">Your answer: <strong>{{ $selected ?: 'Not answered' }}</strong></span>
                            <span>Correct answer: <strong>{{ $correct }}</strong></span>
                        </div>
                    </div>
                    <span class="badge {{ $answer?->is_correct ? 'bg-success' : 'bg-danger' }} align-self-start">
                        {{ $answer?->is_correct ? 'Correct' : 'Wrong' }}
                    </span>
                </div>
                @if($question->explanation)
                    <div class="mt-3 p-3 rounded bg-light small">{{ $question->explanation }}</div>
                @endif
            </div>
        </div>
    @endforeach

    <a href="{{ route('sms.student.quiz.practice.index') }}" class="btn btn-primary">Back to Quiz Practice</a>
</div>
@endsection
