@extends('central.superadmin.layouts.app')
@section('heading', 'Quiz Question Bank')
@section('subheading', 'Grade-wise global questions controlled by Super Admin')

@section('content')
@if(session('success'))
    <div class="mb-5 px-4 py-3 rounded-xl text-xs font-mono" style="background:rgba(52,200,142,.08);border:1px solid rgba(52,200,142,.2);color:#34c88e">
        {{ session('success') }}
    </div>
@endif

@if($errors->any())
    <div class="mb-5 px-4 py-3 rounded-xl text-xs" style="background:rgba(255,77,77,.08);border:1px solid rgba(255,77,77,.2);color:#ff8a8a">
        {{ $errors->first() }}
    </div>
@endif

<div class="grid grid-cols-1 md:grid-cols-4 gap-3 mb-5">
    @forelse($classStats as $stat)
        <a href="{{ route('superadmin.quiz.questions.index', ['class_id' => $stat->class_id]) }}"
            class="rounded-xl p-4 transition-all"
            style="background:{{ (string) request('class_id') === (string) $stat->class_id ? 'rgba(129,140,248,.18)' : '#111118' }};border:1px solid rgba(255,255,255,.07);text-decoration:none">
            <div class="text-[10px] uppercase tracking-widest" style="color:#6b6b80">Grade</div>
            <div class="text-xl font-bold mt-1" style="color:#e8e8f0">Grade {{ $stat->class_id }}</div>
            <div class="mt-3 flex justify-between text-xs" style="color:#a5b4fc">
                <span>{{ $stat->total_questions }} questions</span>
                <span>{{ $stat->published_questions }} live</span>
            </div>
            <div class="text-[10px] mt-1" style="color:#6b6b80">Avg difficulty {{ number_format((float) $stat->average_difficulty, 1) }}/10</div>
        </a>
    @empty
        <div class="rounded-xl p-4 md:col-span-4" style="background:#111118;border:1px solid rgba(255,255,255,.07);color:#6b6b80">
            No grade sections yet. Add your first question to create a grade section.
        </div>
    @endforelse
</div>

<div class="mb-5 flex items-start justify-between gap-4">
    <form method="GET" class="flex flex-wrap gap-2">
        <input name="search" value="{{ request('search') }}" placeholder="Search question..."
            class="px-3 py-2 rounded-lg text-xs outline-none" style="background:#111118;border:1px solid rgba(255,255,255,.08);color:#e8e8f0">
        <input type="number" min="1" max="10" name="class_id" list="quiz-class-options" value="{{ request('class_id') }}" placeholder="Grade"
            class="w-20 px-3 py-2 rounded-lg text-xs outline-none" style="background:#111118;border:1px solid rgba(255,255,255,.08);color:#e8e8f0">
        <input type="number" min="1" name="subject_id" list="quiz-subject-options" value="{{ request('subject_id') }}" placeholder="Subject"
            class="w-24 px-3 py-2 rounded-lg text-xs outline-none" style="background:#111118;border:1px solid rgba(255,255,255,.08);color:#e8e8f0">
        <input type="number" min="1" name="chapter_id" list="quiz-chapter-options" value="{{ request('chapter_id') }}" placeholder="Chapter"
            class="w-24 px-3 py-2 rounded-lg text-xs outline-none" style="background:#111118;border:1px solid rgba(255,255,255,.08);color:#e8e8f0">
        <input type="number" min="1" name="topic_id" list="quiz-topic-options" value="{{ request('topic_id') }}" placeholder="Topic"
            class="w-20 px-3 py-2 rounded-lg text-xs outline-none" style="background:#111118;border:1px solid rgba(255,255,255,.08);color:#e8e8f0">
        <input name="difficulty_min" value="{{ request('difficulty_min') }}" placeholder="Min diff"
            class="w-24 px-3 py-2 rounded-lg text-xs outline-none" style="background:#111118;border:1px solid rgba(255,255,255,.08);color:#e8e8f0">
        <input name="difficulty_max" value="{{ request('difficulty_max') }}" placeholder="Max diff"
            class="w-24 px-3 py-2 rounded-lg text-xs outline-none" style="background:#111118;border:1px solid rgba(255,255,255,.08);color:#e8e8f0">
        <select name="status" class="px-3 py-2 rounded-lg text-xs outline-none" style="background:#111118;border:1px solid rgba(255,255,255,.08);color:#e8e8f0">
            <option value="">All status</option>
            @foreach(['draft','review','published','archived'] as $status)
                <option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>
            @endforeach
        </select>
        <button class="px-4 py-2 rounded-lg text-xs font-semibold" style="background:#34c88e;color:#071311">Filter</button>
        <a href="{{ route('superadmin.quiz.questions.index') }}" class="px-4 py-2 rounded-lg text-xs" style="border:1px solid rgba(255,255,255,.08);color:#e8e8f0;text-decoration:none">Clear</a>
    </form>
    <div class="flex items-center gap-2 shrink-0">
        <a href="{{ route('superadmin.quiz.curriculum.index') }}" class="px-4 py-2 rounded-lg text-xs font-semibold whitespace-nowrap"
            style="border:1px solid rgba(255,255,255,.08);color:#e8e8f0;text-decoration:none">Curriculum</a>
        <a href="{{ route('superadmin.quiz.questions.review') }}" class="px-4 py-2 rounded-lg text-xs font-semibold whitespace-nowrap"
            style="border:1px solid rgba(52,200,142,.35);color:#34c88e;text-decoration:none">Review Queue</a>
        <form method="POST" action="{{ route('superadmin.quiz.questions.publish-all') }}" class="inline-block"
            onsubmit="return confirm('Publish ALL unpublished (draft/review) questions now? They become live to students.');">
            @csrf
            <button type="submit" class="px-4 py-2 rounded-lg text-xs font-semibold whitespace-nowrap"
                style="border:1px solid rgba(52,200,142,.55);background:rgba(52,200,142,.14);color:#34c88e">Publish All</button>
        </form>
        <a href="{{ route('superadmin.quiz.questions.activity') }}" class="px-4 py-2 rounded-lg text-xs font-semibold whitespace-nowrap"
            style="border:1px solid rgba(255,255,255,.08);color:#e8e8f0;text-decoration:none">Activity</a>
        <a href="{{ route('superadmin.quiz.questions.import') }}" class="px-4 py-2 rounded-lg text-xs font-semibold whitespace-nowrap"
            style="border:1px solid rgba(129,140,248,.35);color:#a5b4fc;text-decoration:none">Import CSV</a>
        <a href="{{ route('superadmin.quiz.questions.create') }}" class="px-4 py-2 rounded-lg text-xs font-semibold whitespace-nowrap"
            style="background:#818cf8;color:white;text-decoration:none">Add Question</a>
    </div>
</div>

@include('central.superadmin.quiz.questions.partials.metadata-datalists')

<form id="bulkQuestionForm" method="POST" action="{{ route('superadmin.quiz.questions.bulk-action') }}" onsubmit="return confirmBulkQuestionAction()" class="mb-5 rounded-xl p-4 flex flex-wrap items-center gap-3" style="background:#111118;border:1px solid rgba(255,255,255,.07)">
    @csrf
    <label class="flex items-center gap-2 text-xs" style="color:#e8e8f0">
        <input type="checkbox" id="selectAllQuestions">
        Select visible
    </label>
    <select name="action" id="bulkActionSelect" required class="px-3 py-2 rounded-lg text-xs outline-none" style="background:#16161f;border:1px solid rgba(255,255,255,.08);color:#e8e8f0">
        <option value="">Bulk action</option>
        <option value="publish">Publish</option>
        <option value="review">Move to review</option>
        <option value="archive">Archive</option>
        <option value="difficulty">Update difficulty</option>
        <option value="delete">Delete</option>
    </select>
    <input type="number" min="1" max="10" name="difficulty_score" id="bulkDifficultyInput" placeholder="Difficulty 1-10"
        class="hidden w-32 px-3 py-2 rounded-lg text-xs outline-none" style="background:#16161f;border:1px solid rgba(255,255,255,.08);color:#e8e8f0">
    <button class="px-4 py-2 rounded-lg text-xs font-semibold" style="background:#34c88e;color:#071311">Apply</button>
    <div class="text-[10px] font-mono" style="color:#6b6b80">Works on selected questions from this page.</div>
</form>

@forelse($groupedQuestions as $classId => $classQuestions)
    <section class="rounded-xl overflow-hidden mb-5" style="background:#111118;border:1px solid rgba(255,255,255,.07)">
        <div class="px-5 py-4 flex items-center justify-between" style="border-bottom:1px solid rgba(255,255,255,.06)">
            <div>
                <h3 class="font-semibold text-sm mb-1" style="color:#e8e8f0">Grade {{ $classId }}</h3>
                <div class="text-xs" style="color:#6b6b80">
                    {{ $classQuestions->count() }} matching questions · grouped for quick edit, delete, and review
                </div>
            </div>
        </div>

        <div class="divide-y" style="--tw-divide-opacity:1; border-color:rgba(255,255,255,.05)">
            @foreach($classQuestions->groupBy('subject_id') as $subjectId => $subjectQuestions)
                <div class="p-4">
                    <div class="mb-3 flex items-center justify-between">
                        <div class="font-mono text-xs" style="color:#a5b4fc">{{ isset($subjectLabels) ? $subjectLabels->label((int) $subjectId) : 'Subject '.$subjectId }}</div>
                        <div class="text-[10px] uppercase tracking-widest" style="color:#6b6b80">{{ $subjectQuestions->count() }} questions</div>
                    </div>

                    <div class="space-y-3">
                        @foreach($subjectQuestions as $question)
                            <div class="rounded-lg p-4" style="background:#0b0b10;border:1px solid rgba(255,255,255,.06)">
                                <div class="flex items-start justify-between gap-4">
                                    <div class="flex items-start gap-3 min-w-0">
                                        <input type="checkbox" form="bulkQuestionForm" name="question_ids[]" value="{{ $question->id }}" class="question-checkbox mt-1 shrink-0">
                                        <div class="min-w-0">
                                        <div class="flex items-start gap-3">
                                            @if($question->question_image_src)
                                                <img src="{{ $question->question_image_src }}" alt="{{ $question->question_image_alt ?: 'Question image' }}"
                                                    class="rounded-lg shrink-0" style="width:72px;height:54px;object-fit:cover;border:1px solid rgba(255,255,255,.08)">
                                            @endif
                                            <div class="font-semibold text-sm" style="color:#e8e8f0">{{ \Illuminate\Support\Str::limit($question->question_text, 160) }}</div>
                                        </div>
                                        <div class="mt-2 flex flex-wrap gap-2 text-[10px] font-mono">
                                            <span class="px-2 py-1 rounded" style="background:rgba(52,200,142,.1);color:#34c88e">Difficulty {{ $question->difficulty_score }}/10</span>
                                            <span class="px-2 py-1 rounded" style="background:rgba(129,140,248,.1);color:#a5b4fc">Chapter {{ $question->chapter_id ?? 'Any' }}</span>
                                            <span class="px-2 py-1 rounded" style="background:rgba(129,140,248,.1);color:#a5b4fc">Topic {{ $question->topic_id ?? 'Any' }}</span>
                                            <span class="px-2 py-1 rounded" style="background:rgba(255,255,255,.05);color:#9ca3af">Used {{ $question->usage_count }}</span>
                                            <span class="px-2 py-1 rounded" style="background:rgba(255,255,255,.05);color:#9ca3af">Accuracy {{ $question->accuracy_rate ?? 'N/A' }}%</span>
                                            @if($question->question_image_src)
                                                <span class="px-2 py-1 rounded" style="background:rgba(52,200,142,.1);color:#34c88e">Image</span>
                                            @endif
                                            <span class="px-2 py-1 rounded" style="background:rgba(255,255,255,.05);color:#9ca3af">{{ ucfirst($question->status) }}</span>
                                        </div>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-2 shrink-0">
                                        <a href="{{ route('superadmin.quiz.questions.edit', $question) }}" class="px-3 py-1.5 rounded-lg text-xs"
                                            style="border:1px solid rgba(129,140,248,.35);color:#a5b4fc;text-decoration:none">Edit</a>
                                        <form method="POST" action="{{ route('superadmin.quiz.questions.destroy', $question) }}" onsubmit="return confirm('Delete this question?')">
                                            @csrf @method('DELETE')
                                            <button class="px-3 py-1.5 rounded-lg text-xs" style="border:1px solid rgba(255,77,77,.35);color:#ff8a8a">Delete</button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    </section>
@empty
    <div class="rounded-xl px-4 py-16 text-center" style="background:#111118;border:1px solid rgba(255,255,255,.07);color:#6b6b80">
        No questions match this filter.
    </div>
@endforelse

<x-quiz.pagination :paginator="$questions" />

<script>
    (function () {
        const selectAll = document.getElementById('selectAllQuestions');
        const action = document.getElementById('bulkActionSelect');
        const difficulty = document.getElementById('bulkDifficultyInput');

        if (selectAll) {
            selectAll.addEventListener('change', function () {
                document.querySelectorAll('.question-checkbox').forEach(function (checkbox) {
                    checkbox.checked = selectAll.checked;
                });
            });
        }

        if (action && difficulty) {
            action.addEventListener('change', function () {
                const needsDifficulty = action.value === 'difficulty';
                difficulty.classList.toggle('hidden', ! needsDifficulty);
                difficulty.required = needsDifficulty;
            });
        }
    })();

    function confirmBulkQuestionAction() {
        const checked = document.querySelectorAll('.question-checkbox:checked').length;
        const action = document.getElementById('bulkActionSelect')?.value;

        if (! checked) {
            alert('Select at least one question.');
            return false;
        }

        if (action === 'delete') {
            return confirm('Delete ' + checked + ' selected questions? This cannot be undone.');
        }

        return true;
    }
</script>
@endsection
