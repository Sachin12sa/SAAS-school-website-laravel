@extends('tenant.sms.layouts.app')

@section('content')
@php
    $question = $attemptQuestion?->question;
    $progress = $attempt->question_count > 0 ? min(100, round(($answeredCount / $attempt->question_count) * 100)) : 0;
@endphp

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1 fw-semibold text-dark">Quiz</h4>
            <div class="text-muted small">
                {{ $answeredCount }} of {{ $attempt->question_count }} answers locked
                @if($attempt->expires_at)
                    · Submit before {{ $attempt->expires_at->format('h:i A') }}
                @endif
            </div>
        </div>
        <div class="badge bg-primary fs-6" id="quizTimer">--:--</div>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    <div class="card mb-3">
        <div class="card-body">
            <div class="progress" style="height:10px">
                <div class="progress-bar" style="width: {{ $progress }}%"></div>
            </div>
        </div>
    </div>

    @if($canSubmit)
        <div class="card quiz-question-card">
            <div class="card-body p-4 p-lg-5 text-center">
                <div class="display-6 text-success mb-3">
                    <i class="bi bi-lock-fill"></i>
                </div>
                <h5 class="fw-semibold text-dark mb-2">All answers are locked</h5>
                <p class="text-muted mb-4">Submit now to calculate your result. Saved answers cannot be changed.</p>
                <form method="POST" action="{{ route('sms.student.quiz.practice.submit', $attempt) }}">
                    @csrf
                    <button type="submit" class="btn btn-success btn-lg">
                        <i class="bi bi-check2-circle me-1"></i>Submit Quiz
                    </button>
                </form>
            </div>
        </div>
    @elseif(! $attemptQuestion || ! $question)
        <div class="alert alert-warning">
            The next question is no longer available. Please ask an administrator to review this attempt.
        </div>
    @else
        <form method="POST" action="{{ route('sms.student.quiz.practice.answer', $attempt) }}" id="quizRunnerForm">
            @csrf
            <input type="hidden" name="question_id" value="{{ $question->id }}">
            <input type="hidden" name="time_taken" value="0" id="timeTakenInput">

            <div class="card mb-3 quiz-question-card">
                <div class="card-body p-4 p-lg-5">
                    <div class="d-flex flex-column flex-lg-row gap-3">
                        <div class="fw-bold text-primary">Q{{ $attemptQuestion->position }}</div>
                        <div class="flex-grow-1">
                            <div class="d-flex justify-content-between align-items-start gap-3 mb-3">
                                <div>
                                    <div class="text-muted small mb-1">Question {{ $attemptQuestion->position }} of {{ $attempt->question_count }}</div>
                                    <div class="fw-semibold fs-5">{{ $question->question_text }}</div>
                                </div>
                                <span class="badge bg-light text-dark border">{{ $attemptQuestion->position }}/{{ $attempt->question_count }}</span>
                            </div>

                            @if($question->question_image_src)
                                <div class="mb-4">
                                    <img src="{{ $question->question_image_src }}" alt="{{ $question->question_image_alt ?: 'Question image' }}"
                                        class="img-fluid rounded border bg-white p-2 quiz-question-image" style="max-height:320px;object-fit:contain"
                                        onerror="this.closest('.mb-4').innerHTML='<div class=&quot;alert alert-warning mb-0&quot;>Question image could not load.</div>'">
                                </div>
                            @endif

                            <div class="row g-2">
                                @foreach($attemptQuestion->options_json as $option)
                                    @php
                                        $key = $option['key'] ?? $loop->iteration;
                                        $text = $option['text'] ?? $option;
                                    @endphp
                                    <div class="col-md-6">
                                        <label class="quiz-option d-flex gap-2 align-items-start p-3 rounded border bg-light h-100">
                                            <input type="radio" name="answer" value="{{ $key }}" class="form-check-input mt-1 quiz-answer" required>
                                            <span><strong>{{ $key }}.</strong> {{ $text }}</span>
                                        </label>
                                    </div>
                                @endforeach
                            </div>

                            <div class="mt-4 d-flex justify-content-between align-items-center gap-3">
                                <div class="text-muted small">
                                    Once saved, this answer is locked and the next question opens.
                                </div>
                                <button type="submit" class="btn btn-primary btn-lg quiz-next-btn" disabled>
                                    Lock Answer & Next <i class="bi bi-arrow-right ms-1"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    @endif
</div>

<style>
    .quiz-option {
        cursor: pointer;
        transition: border-color .15s ease, background .15s ease, box-shadow .15s ease;
    }
    .quiz-option:has(input:checked) {
        border-color: rgba(13,110,253,.45) !important;
        background: rgba(13,110,253,.08) !important;
        box-shadow: 0 0 0 3px rgba(13,110,253,.08);
    }
    .quiz-question-card {
        border: 0;
        border-radius: 18px;
        box-shadow: 0 14px 40px rgba(15,23,42,.12);
    }
    .quiz-question-image {
        min-width: 120px;
        min-height: 90px;
    }
</style>

<script>
    (function () {
        const expiresAt = new Date(@json(optional($attempt->expires_at)->toIso8601String())).getTime();
        const timer = document.getElementById('quizTimer');
        if (!expiresAt || !timer) return;

        setInterval(function () {
            const left = Math.max(0, Math.floor((expiresAt - Date.now()) / 1000));
            const mins = String(Math.floor(left / 60)).padStart(2, '0');
            const secs = String(left % 60).padStart(2, '0');
            timer.textContent = mins + ':' + secs;
            timer.classList.toggle('bg-danger', left < 60);
        }, 1000);
    })();

    (function () {
        const startedAt = Date.now();
        const form = document.getElementById('quizRunnerForm');
        const timeTaken = document.getElementById('timeTakenInput');
        const submit = document.querySelector('.quiz-next-btn');

        document.querySelectorAll('.quiz-answer').forEach(answer => {
            answer.addEventListener('change', function () {
                if (submit) submit.disabled = false;
            });
        });

        form?.addEventListener('submit', function () {
            if (timeTaken) {
                timeTaken.value = String(Math.max(0, Math.floor((Date.now() - startedAt) / 1000)));
            }
            if (submit) {
                submit.disabled = true;
                submit.innerHTML = 'Saving...';
            }
        });
    })();
</script>
@endsection
