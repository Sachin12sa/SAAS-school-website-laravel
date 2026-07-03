@extends('central.superadmin.layouts.app')
@section('heading', 'Quiz Curriculum')
@section('subheading', 'Named chapters and topics used by the question bank and quiz engine')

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

<datalist id="quiz-class-options">
    @foreach(($selectors['classes'] ?? collect()) as $class)
        <option value="{{ $class['id'] }}">{{ $class['label'] }}</option>
    @endforeach
</datalist>
<datalist id="quiz-subject-options">
    @foreach(($selectors['subjects'] ?? collect()) as $subject)
        <option value="{{ $subject['id'] }}">{{ $subject['label'] }}</option>
    @endforeach
</datalist>

<div class="grid grid-cols-1 xl:grid-cols-3 gap-5 mb-5">
    <form method="POST" action="{{ route('superadmin.quiz.curriculum.chapters.store') }}" class="rounded-xl p-5" style="background:#111118;border:1px solid rgba(255,255,255,.07)">
        @csrf
        <div class="text-sm font-semibold mb-4" style="color:#e8e8f0">Add Chapter</div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
            <label>
                <span class="block mb-1 text-[10px] uppercase tracking-widest" style="color:#6b6b80">Grade</span>
                <input type="number" min="1" max="10" name="class_id" list="quiz-class-options" required class="w-full px-3 py-2 rounded-lg text-sm outline-none" style="background:#16161f;border:1px solid rgba(255,255,255,.08);color:#e8e8f0">
            </label>
            <label>
                <span class="block mb-1 text-[10px] uppercase tracking-widest" style="color:#6b6b80">Subject</span>
                <input type="number" min="1" name="subject_id" list="quiz-subject-options" required class="w-full px-3 py-2 rounded-lg text-sm outline-none" style="background:#16161f;border:1px solid rgba(255,255,255,.08);color:#e8e8f0">
            </label>
        </div>
        <label class="block mt-3">
            <span class="block mb-1 text-[10px] uppercase tracking-widest" style="color:#6b6b80">Chapter Name</span>
            <input name="name" required placeholder="Motion and Force" class="w-full px-3 py-2 rounded-lg text-sm outline-none" style="background:#16161f;border:1px solid rgba(255,255,255,.08);color:#e8e8f0">
        </label>
        <div class="grid grid-cols-2 gap-3 mt-3">
            <input type="number" min="0" name="sort_order" placeholder="Sort" class="px-3 py-2 rounded-lg text-sm outline-none" style="background:#16161f;border:1px solid rgba(255,255,255,.08);color:#e8e8f0">
            <select name="status" class="px-3 py-2 rounded-lg text-sm outline-none" style="background:#16161f;border:1px solid rgba(255,255,255,.08);color:#e8e8f0">
                <option value="active">Active</option>
                <option value="archived">Archived</option>
            </select>
        </div>
        <button class="mt-4 px-4 py-2 rounded-lg text-xs font-semibold" style="background:#34c88e;color:#071311">Save Chapter</button>
    </form>

    <form method="POST" action="{{ route('superadmin.quiz.curriculum.topics.store') }}" class="rounded-xl p-5" style="background:#111118;border:1px solid rgba(255,255,255,.07)">
        @csrf
        <div class="text-sm font-semibold mb-4" style="color:#e8e8f0">Add Topic</div>
        <label>
            <span class="block mb-1 text-[10px] uppercase tracking-widest" style="color:#6b6b80">Chapter</span>
            <select name="chapter_id" required class="w-full px-3 py-2 rounded-lg text-sm outline-none" style="background:#16161f;border:1px solid rgba(255,255,255,.08);color:#e8e8f0">
                <option value="">Choose chapter</option>
                @foreach($chapters as $chapter)
                    <option value="{{ $chapter->id }}">Grade {{ $chapter->class_id }} · {{ app(\App\Services\Quiz\QuizSubjectCatalogService::class)->label((int) $chapter->subject_id) }} · {{ $chapter->name }}</option>
                @endforeach
            </select>
        </label>
        <label class="block mt-3">
            <span class="block mb-1 text-[10px] uppercase tracking-widest" style="color:#6b6b80">Topic Name</span>
            <input name="name" required placeholder="Newton's Laws" class="w-full px-3 py-2 rounded-lg text-sm outline-none" style="background:#16161f;border:1px solid rgba(255,255,255,.08);color:#e8e8f0">
        </label>
        <div class="grid grid-cols-2 gap-3 mt-3">
            <input type="number" min="0" name="sort_order" placeholder="Sort" class="px-3 py-2 rounded-lg text-sm outline-none" style="background:#16161f;border:1px solid rgba(255,255,255,.08);color:#e8e8f0">
            <select name="status" class="px-3 py-2 rounded-lg text-sm outline-none" style="background:#16161f;border:1px solid rgba(255,255,255,.08);color:#e8e8f0">
                <option value="active">Active</option>
                <option value="archived">Archived</option>
            </select>
        </div>
        <button class="mt-4 px-4 py-2 rounded-lg text-xs font-semibold" style="background:#818cf8;color:white">Save Topic</button>
    </form>

    <form method="GET" class="rounded-xl p-5" style="background:#111118;border:1px solid rgba(255,255,255,.07)">
        <div class="text-sm font-semibold mb-4" style="color:#e8e8f0">Find Curriculum</div>
        <div class="grid grid-cols-2 gap-3">
            <input type="number" min="1" max="10" name="class_id" list="quiz-class-options" value="{{ request('class_id') }}" placeholder="Grade" class="px-3 py-2 rounded-lg text-sm outline-none" style="background:#16161f;border:1px solid rgba(255,255,255,.08);color:#e8e8f0">
            <input type="number" min="1" name="subject_id" list="quiz-subject-options" value="{{ request('subject_id') }}" placeholder="Subject" class="px-3 py-2 rounded-lg text-sm outline-none" style="background:#16161f;border:1px solid rgba(255,255,255,.08);color:#e8e8f0">
        </div>
        <input name="search" value="{{ request('search') }}" placeholder="Search chapter/topic" class="mt-3 w-full px-3 py-2 rounded-lg text-sm outline-none" style="background:#16161f;border:1px solid rgba(255,255,255,.08);color:#e8e8f0">
        <select name="status" class="mt-3 w-full px-3 py-2 rounded-lg text-sm outline-none" style="background:#16161f;border:1px solid rgba(255,255,255,.08);color:#e8e8f0">
            <option value="">All status</option>
            <option value="active" @selected(request('status') === 'active')>Active</option>
            <option value="archived" @selected(request('status') === 'archived')>Archived</option>
        </select>
        <div class="mt-4 flex gap-2">
            <button class="px-4 py-2 rounded-lg text-xs font-semibold" style="background:#34c88e;color:#071311">Filter</button>
            <a href="{{ route('superadmin.quiz.curriculum.index') }}" class="px-4 py-2 rounded-lg text-xs" style="border:1px solid rgba(255,255,255,.08);color:#e8e8f0;text-decoration:none">Clear</a>
        </div>
    </form>
</div>

@forelse($chapters as $chapter)
    <section class="rounded-xl mb-4 overflow-hidden" style="background:#111118;border:1px solid rgba(255,255,255,.07)">
        <div class="p-4 grid grid-cols-1 xl:grid-cols-12 gap-3 items-start" style="border-bottom:1px solid rgba(255,255,255,.06)">
            <form method="POST" action="{{ route('superadmin.quiz.curriculum.chapters.update', $chapter) }}" class="xl:col-span-10 grid grid-cols-1 md:grid-cols-6 gap-3">
                @csrf @method('PUT')
                <input type="number" min="1" max="10" name="class_id" list="quiz-class-options" value="{{ $chapter->class_id }}" required class="px-3 py-2 rounded-lg text-xs outline-none" style="background:#16161f;border:1px solid rgba(255,255,255,.08);color:#e8e8f0">
                <input type="number" min="1" name="subject_id" list="quiz-subject-options" value="{{ $chapter->subject_id }}" required class="px-3 py-2 rounded-lg text-xs outline-none" style="background:#16161f;border:1px solid rgba(255,255,255,.08);color:#e8e8f0">
                <input name="name" value="{{ $chapter->name }}" required class="md:col-span-2 px-3 py-2 rounded-lg text-xs outline-none" style="background:#16161f;border:1px solid rgba(255,255,255,.08);color:#e8e8f0">
                <input type="number" min="0" name="sort_order" value="{{ $chapter->sort_order }}" class="px-3 py-2 rounded-lg text-xs outline-none" style="background:#16161f;border:1px solid rgba(255,255,255,.08);color:#e8e8f0">
                <select name="status" class="px-3 py-2 rounded-lg text-xs outline-none" style="background:#16161f;border:1px solid rgba(255,255,255,.08);color:#e8e8f0">
                    <option value="active" @selected($chapter->status === 'active')>Active</option>
                    <option value="archived" @selected($chapter->status === 'archived')>Archived</option>
                </select>
                <button class="md:col-start-6 px-3 py-2 rounded-lg text-xs font-semibold" style="background:#34c88e;color:#071311">Update</button>
            </form>
            <form method="POST" action="{{ route('superadmin.quiz.curriculum.chapters.destroy', $chapter) }}" class="xl:col-span-2 xl:text-right" onsubmit="return confirm('Delete this chapter and its topics? Existing questions keep their numeric chapter/topic IDs.')">
                @csrf @method('DELETE')
                <button class="px-3 py-2 rounded-lg text-xs" style="border:1px solid rgba(255,77,77,.35);color:#ff8a8a">Delete Chapter</button>
            </form>
        </div>

        <div class="p-4">
            <div class="mb-3 text-[10px] uppercase tracking-widest" style="color:#6b6b80">{{ $chapter->topics->count() }} topics</div>
            <div class="space-y-2">
                @forelse($chapter->topics as $topic)
                    <div class="grid grid-cols-1 xl:grid-cols-12 gap-2">
                        <form method="POST" action="{{ route('superadmin.quiz.curriculum.topics.update', $topic) }}" class="xl:col-span-10 grid grid-cols-1 md:grid-cols-5 gap-2">
                            @csrf @method('PUT')
                            <input type="hidden" name="chapter_id" value="{{ $chapter->id }}">
                            <input name="name" value="{{ $topic->name }}" required class="md:col-span-3 px-3 py-2 rounded-lg text-xs outline-none" style="background:#0b0b10;border:1px solid rgba(255,255,255,.08);color:#e8e8f0">
                            <input type="number" min="0" name="sort_order" value="{{ $topic->sort_order }}" class="px-3 py-2 rounded-lg text-xs outline-none" style="background:#0b0b10;border:1px solid rgba(255,255,255,.08);color:#e8e8f0">
                            <select name="status" class="px-3 py-2 rounded-lg text-xs outline-none" style="background:#0b0b10;border:1px solid rgba(255,255,255,.08);color:#e8e8f0">
                                <option value="active" @selected($topic->status === 'active')>Active</option>
                                <option value="archived" @selected($topic->status === 'archived')>Archived</option>
                            </select>
                            <button class="md:col-start-5 px-3 py-2 rounded-lg text-xs" style="border:1px solid rgba(52,200,142,.35);color:#34c88e">Update Topic</button>
                        </form>
                        <form method="POST" action="{{ route('superadmin.quiz.curriculum.topics.destroy', $topic) }}" class="xl:col-span-2 xl:text-right" onsubmit="return confirm('Delete this topic? Existing questions keep their numeric topic ID.')">
                            @csrf @method('DELETE')
                            <button class="px-3 py-2 rounded-lg text-xs" style="border:1px solid rgba(255,77,77,.35);color:#ff8a8a">Delete</button>
                        </form>
                    </div>
                @empty
                    <div class="rounded-lg px-3 py-4 text-xs text-center" style="background:#0b0b10;color:#6b6b80">No topics yet.</div>
                @endforelse
            </div>
        </div>
    </section>
@empty
    <div class="rounded-xl px-4 py-16 text-center" style="background:#111118;border:1px solid rgba(255,255,255,.07);color:#6b6b80">
        No curriculum sections yet. Add a chapter to begin.
    </div>
@endforelse

<x-quiz.pagination :paginator="$chapters" />
@endsection
