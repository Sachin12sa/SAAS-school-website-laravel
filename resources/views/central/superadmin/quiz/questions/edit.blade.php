@extends('central.superadmin.layouts.app')
@section('heading', 'Edit Quiz Question')
@section('subheading', 'Update class, subject, difficulty, answer, and explanation')

@section('content')
@php
    $options = collect($question->options_json ?? [])->keyBy('key');
    $correct = $question->correct_answer_json['answer'] ?? null;
@endphp

@if($errors->any())
    <div class="mb-5 px-4 py-3 rounded-xl text-xs" style="background:rgba(255,77,77,.08);border:1px solid rgba(255,77,77,.2);color:#ff8a8a">
        {{ $errors->first() }}
    </div>
@endif

<form method="POST" action="{{ route('superadmin.quiz.questions.update', $question) }}" enctype="multipart/form-data" class="rounded-xl p-6" style="background:#111118;border:1px solid rgba(255,255,255,.07)">
    @csrf @method('PUT')

    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
        @include('central.superadmin.quiz.questions.partials.metadata-fields', [
            'values' => [
                'class_id' => $question->class_id,
                'subject_id' => $question->subject_id,
                'chapter_id' => $question->chapter_id,
                'topic_id' => $question->topic_id,
            ],
        ])
    </div>

    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mt-4">
        <label>
            <span class="block mb-1 text-[10px] uppercase tracking-widest" style="color:#6b6b80">Difficulty 1-10</span>
            <input type="number" min="1" max="10" name="difficulty_score" value="{{ old('difficulty_score', $question->difficulty_score) }}" required
                class="w-full px-3 py-2 rounded-lg text-sm outline-none" style="background:#16161f;border:1px solid rgba(255,255,255,.08);color:#e8e8f0">
        </label>
        <label>
            <span class="block mb-1 text-[10px] uppercase tracking-widest" style="color:#6b6b80">Correct</span>
            <select name="correct_answer" class="w-full px-3 py-2 rounded-lg text-sm outline-none" style="background:#16161f;border:1px solid rgba(255,255,255,.08);color:#e8e8f0">
                @foreach(['A','B','C','D'] as $key)
                    <option value="{{ $key }}" @selected(old('correct_answer', $correct) === $key)>{{ $key }}</option>
                @endforeach
            </select>
        </label>
        <label>
            <span class="block mb-1 text-[10px] uppercase tracking-widest" style="color:#6b6b80">Estimated Sec</span>
            <input type="number" name="estimated_time" value="{{ old('estimated_time', $question->estimated_time) }}"
                class="w-full px-3 py-2 rounded-lg text-sm outline-none" style="background:#16161f;border:1px solid rgba(255,255,255,.08);color:#e8e8f0">
        </label>
        <label>
            <span class="block mb-1 text-[10px] uppercase tracking-widest" style="color:#6b6b80">Status</span>
            <select name="status" class="w-full px-3 py-2 rounded-lg text-sm outline-none" style="background:#16161f;border:1px solid rgba(255,255,255,.08);color:#e8e8f0">
                @foreach(['draft','review','published'] as $status)
                    <option value="{{ $status }}" @selected(old('status', $question->status) === $status)>{{ ucfirst($status) }}</option>
                @endforeach
            </select>
        </label>
    </div>

    <label class="block mt-4">
        <span class="block mb-1 text-[10px] uppercase tracking-widest" style="color:#6b6b80">Question</span>
        <textarea name="question_text" rows="4" required class="w-full px-3 py-2 rounded-lg text-sm outline-none" style="background:#16161f;border:1px solid rgba(255,255,255,.08);color:#e8e8f0">{{ old('question_text', $question->question_text) }}</textarea>
    </label>

    @include('central.superadmin.quiz.questions.partials.image-fields', ['question' => $question])

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-4">
        @foreach(['A','B','C','D'] as $key)
            <label>
                <span class="block mb-1 text-[10px] uppercase tracking-widest" style="color:#6b6b80">Option {{ $key }}</span>
                <input name="options[{{ $key }}]" value="{{ old('options.'.$key, $options->get($key)['text'] ?? '') }}" @if(in_array($key, ['A','B'])) required @endif
                    class="w-full px-3 py-2 rounded-lg text-sm outline-none" style="background:#16161f;border:1px solid rgba(255,255,255,.08);color:#e8e8f0">
            </label>
        @endforeach
    </div>

    <label class="block mt-4">
        <span class="block mb-1 text-[10px] uppercase tracking-widest" style="color:#6b6b80">Explanation</span>
        <textarea name="explanation" rows="3" class="w-full px-3 py-2 rounded-lg text-sm outline-none" style="background:#16161f;border:1px solid rgba(255,255,255,.08);color:#e8e8f0">{{ old('explanation', $question->explanation) }}</textarea>
    </label>

    <div class="mt-6 flex gap-3">
        <button class="px-5 py-2 rounded-lg text-sm font-semibold" style="background:#00d4a0;color:#071311">Update Question</button>
        <a href="{{ route('superadmin.quiz.questions.index', ['class_id' => $question->class_id]) }}" class="px-5 py-2 rounded-lg text-sm" style="border:1px solid rgba(255,255,255,.08);color:#e8e8f0;text-decoration:none">Cancel</a>
    </div>
</form>
@endsection
