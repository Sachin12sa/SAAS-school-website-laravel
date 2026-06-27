@extends('tenant.sms.layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1 fw-semibold text-dark">Quiz Practice</h4>
            <div class="text-muted small">Two official practice attempts are available each day. {{ $quizGrade ? 'Your quiz grade: Grade '.$quizGrade.'.' : 'Ask admin to map your class to Grade 1-10.' }}</div>
        </div>
    </div>

    @if($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif
    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @if($selectableOptionals->isNotEmpty())
        <div class="card mb-4">
            <div class="card-header"><strong>My Optional Subjects</strong></div>
            <div class="card-body">
                <p class="text-muted small mb-3">Tick the optional subjects you study. Your quiz — including “All subjects” — will only use the subjects you take.</p>
                <form method="POST" action="{{ route('sms.student.quiz.practice.subjects') }}">
                    @csrf
                    <div class="d-flex flex-wrap gap-2 mb-3">
                        @foreach($selectableOptionals as $opt)
                            <label class="border rounded px-3 py-2 d-inline-flex align-items-center gap-2" style="cursor:pointer">
                                <input type="checkbox" name="subjects[]" value="{{ $opt->id }}" @checked(in_array($opt->id, $chosenOptionalIds))>
                                {{ $opt->name }}
                            </label>
                        @endforeach
                    </div>
                    <button type="submit" class="btn btn-sm btn-primary">Save my subjects</button>
                </form>
            </div>
        </div>
    @endif

    <div class="row g-4">
        <div class="col-lg-5">
            <div class="card">
                <div class="card-header"><strong>Start Practice</strong></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('sms.student.quiz.practice.start') }}">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label">Questions</label>
                            <select name="question_count" class="form-select" required>
                                <option value="20">20 questions</option>
                                <option value="30">30 questions</option>
                                <option value="50">50 questions</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Subject</label>
                            <select name="subject_id" class="form-select">
                                <option value="">All subjects</option>
                                @foreach($subjects as $subject)
                                    <option value="{{ $subject->subject_id }}">
                                        {{ $subject->name }}{{ $subject->code ? ' - '.$subject->code : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Difficulty</label>
                            <select name="difficulty" class="form-select">
                                @foreach(\App\Services\Quiz\QuizRuleService::DIFFICULTY_LEVELS as $value => $label)
                                    <option value="{{ $value }}" @selected($value === 'adaptive')>{{ $label }}</option>
                                @endforeach
                            </select>
                            <small class="text-muted">Adaptive auto-matches questions to your skill level.</small>
                        </div>
                        <button class="btn btn-primary w-100">
                            <i class="bi bi-play-fill me-1"></i>Start Quiz
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card">
                <div class="card-header"><strong>Quiz Skill</strong></div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="p-3 rounded border bg-light">
                                <div class="fw-semibold">All subjects</div>
                                <div class="text-muted small">Skill rating</div>
                                <div class="fs-4 fw-bold text-primary">{{ $allSubjectProfile?->skill_rating ?? 1200 }}</div>
                            </div>
                        </div>
                        @forelse($subjects as $subject)
                            @php $profile = $profiles->get($subject->subject_id); @endphp
                            <div class="col-md-6">
                                <div class="p-3 rounded border bg-light">
                                    <div class="fw-semibold">{{ $subject->name }}</div>
                                    <div class="text-muted small">Skill rating</div>
                                    <div class="fs-4 fw-bold text-primary">{{ $profile?->skill_rating ?? 1200 }}</div>
                                </div>
                            </div>
                        @empty
                            <div class="text-muted">No active subjects are available.</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card mt-4">
        <div class="card-header"><strong>Recent Practice</strong></div>
        <div class="card-body table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Questions</th>
                        <th>Score</th>
                        <th>Accuracy</th>
                        <th>Status</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($attempts as $attempt)
                        <tr>
                            <td>{{ bs_datetime($attempt->created_at, 'd M Y') }}</td>
                            <td>{{ $attempt->question_count }}</td>
                            <td>{{ $attempt->score }} / {{ $attempt->max_score }}</td>
                            <td>{{ $attempt->accuracy }}%</td>
                            <td>
                                <span class="badge {{ $attempt->is_completed ? 'bg-success' : 'bg-warning text-dark' }}">
                                    {{ $attempt->is_completed ? 'Completed' : 'In progress' }}
                                </span>
                            </td>
                            <td class="text-end">
                                @if($attempt->is_completed)
                                    <a class="btn btn-sm btn-outline-primary" href="{{ route('sms.student.quiz.practice.result', $attempt) }}">Result</a>
                                @else
                                    <a class="btn btn-sm btn-primary" href="{{ route('sms.student.quiz.practice.show', $attempt) }}">Continue</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">No practice attempts yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
