@extends('central.superadmin.layouts.app')
@section('heading', 'Quiz Review Queue')
@section('subheading', 'Approve, request review, or archive questions before they go live')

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

@include('central.superadmin.quiz.questions.partials.metadata-datalists')

<div class="mb-5 flex items-start justify-between gap-4">
    <form method="GET" class="flex flex-wrap gap-2">
        <input name="search" value="{{ request('search') }}" placeholder="Search question..."
            class="px-3 py-2 rounded-lg text-xs outline-none" style="background:#111118;border:1px solid rgba(255,255,255,.08);color:#e8e8f0">
        <input type="number" min="1" max="10" name="class_id" list="quiz-class-options" value="{{ request('class_id') }}" placeholder="Grade"
            class="w-24 px-3 py-2 rounded-lg text-xs outline-none" style="background:#111118;border:1px solid rgba(255,255,255,.08);color:#e8e8f0">
        <input type="number" min="1" name="subject_id" list="quiz-subject-options" value="{{ request('subject_id') }}" placeholder="Subject"
            class="w-28 px-3 py-2 rounded-lg text-xs outline-none" style="background:#111118;border:1px solid rgba(255,255,255,.08);color:#e8e8f0">
        <input type="number" min="1" max="10" name="difficulty_min" value="{{ request('difficulty_min') }}" placeholder="Min diff"
            class="w-24 px-3 py-2 rounded-lg text-xs outline-none" style="background:#111118;border:1px solid rgba(255,255,255,.08);color:#e8e8f0">
        <input type="number" min="1" max="10" name="difficulty_max" value="{{ request('difficulty_max') }}" placeholder="Max diff"
            class="w-24 px-3 py-2 rounded-lg text-xs outline-none" style="background:#111118;border:1px solid rgba(255,255,255,.08);color:#e8e8f0">
        <button class="px-4 py-2 rounded-lg text-xs font-semibold" style="background:#34c88e;color:#071311">Filter</button>
        <a href="{{ route('superadmin.quiz.questions.review') }}" class="px-4 py-2 rounded-lg text-xs" style="border:1px solid rgba(255,255,255,.08);color:#e8e8f0;text-decoration:none">Clear</a>
    </form>

    <a href="{{ route('superadmin.quiz.questions.index') }}" class="px-4 py-2 rounded-lg text-xs font-semibold whitespace-nowrap"
        style="border:1px solid rgba(129,140,248,.35);color:#a5b4fc;text-decoration:none">Question Bank</a>
</div>

<div class="space-y-4">
    @forelse($questions as $question)
        @php
            $options = collect($question->options_json ?? []);
            $correct = $question->correct_answer_json['answer'] ?? null;
        @endphp
        <section class="rounded-xl p-5" style="background:#111118;border:1px solid rgba(255,255,255,.07)">
            <div class="flex flex-col xl:flex-row gap-5 justify-between">
                <div class="min-w-0 flex-1">
                    <div class="mb-2 flex flex-wrap gap-2 text-[10px] font-mono">
                        <span class="px-2 py-1 rounded" style="background:rgba(129,140,248,.12);color:#a5b4fc">Grade {{ $question->class_id }}</span>
                        <span class="px-2 py-1 rounded" style="background:rgba(129,140,248,.12);color:#a5b4fc">{{ app(\App\Services\Quiz\QuizSubjectCatalogService::class)->label((int) $question->subject_id) }}</span>
                        <span class="px-2 py-1 rounded" style="background:rgba(52,200,142,.1);color:#34c88e">Difficulty {{ $question->difficulty_score }}/10</span>
                        <span class="px-2 py-1 rounded" style="background:rgba(255,255,255,.05);color:#9ca3af">{{ ucfirst($question->status) }}</span>
                    </div>

                    <div class="font-semibold text-sm" style="color:#e8e8f0">{{ $question->question_text }}</div>

                    @if($question->question_image_src)
                        <img src="{{ $question->question_image_src }}" alt="{{ $question->question_image_alt ?: 'Question image' }}"
                            class="mt-3 rounded-lg max-w-full" style="max-height:220px;border:1px solid rgba(255,255,255,.08)">
                    @endif

                    <div class="mt-4 grid grid-cols-1 md:grid-cols-2 gap-2">
                        @foreach($options as $option)
                            @php
                                $key = $option['key'] ?? $loop->iteration;
                                $text = $option['text'] ?? $option;
                            @endphp
                            <div class="rounded-lg px-3 py-2 text-xs" style="background:{{ $key === $correct ? 'rgba(52,200,142,.1)' : '#0b0b10' }};border:1px solid rgba(255,255,255,.06);color:#e8e8f0">
                                <strong>{{ $key }}.</strong> {{ $text }}
                            </div>
                        @endforeach
                    </div>

                    @if($question->explanation)
                        <div class="mt-3 rounded-lg px-3 py-2 text-xs" style="background:#0b0b10;border:1px solid rgba(255,255,255,.06);color:#9ca3af">
                            {{ $question->explanation }}
                        </div>
                    @endif
                </div>

                <div class="xl:w-72 shrink-0">
                    <form method="POST" action="{{ route('superadmin.quiz.questions.review-action', $question) }}" class="space-y-3">
                        @csrf @method('PATCH')
                        <textarea name="review_note" rows="3" placeholder="Optional review note"
                            class="w-full px-3 py-2 rounded-lg text-xs outline-none" style="background:#0b0b10;border:1px solid rgba(255,255,255,.08);color:#e8e8f0"></textarea>
                        <div class="grid grid-cols-1 gap-2">
                            <button name="action" value="approve" class="px-4 py-2 rounded-lg text-xs font-semibold" style="background:#34c88e;color:#071311">Approve & Publish</button>
                            <button name="action" value="needs_review" class="px-4 py-2 rounded-lg text-xs" style="border:1px solid rgba(129,140,248,.35);color:#a5b4fc">Keep In Review</button>
                            <button name="action" value="archive" class="px-4 py-2 rounded-lg text-xs" style="border:1px solid rgba(255,77,77,.35);color:#ff8a8a">Archive / Reject</button>
                        </div>
                    </form>
                    <a href="{{ route('superadmin.quiz.questions.edit', $question) }}" class="mt-3 block text-center px-4 py-2 rounded-lg text-xs"
                        style="border:1px solid rgba(255,255,255,.08);color:#e8e8f0;text-decoration:none">Edit First</a>
                </div>
            </div>
        </section>
    @empty
        <div class="rounded-xl px-4 py-16 text-center" style="background:#111118;border:1px solid rgba(255,255,255,.07);color:#6b6b80">
            Review queue is clear.
        </div>
    @endforelse
</div>

<x-quiz.pagination :paginator="$questions" />
@endsection
