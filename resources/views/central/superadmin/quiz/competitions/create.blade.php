@extends('central.superadmin.layouts.app')
@section('heading', 'Create Global Championship')
@section('subheading', 'Build one fixed 50-question master set for all schools')

@section('content')
@if($errors->any())
    <div class="mb-5 px-4 py-3 rounded-xl text-xs" style="background:rgba(255,77,77,.08);border:1px solid rgba(255,77,77,.2);color:#ff8a8a">
        {{ $errors->first() }}
    </div>
@endif

<form method="POST" action="{{ route('superadmin.quiz.competitions.store') }}" class="rounded-xl p-6" style="background:#111118;border:1px solid rgba(255,255,255,.07)">
    @csrf
    <label class="block mb-4">
        <span class="block mb-1 text-[10px] uppercase tracking-widest" style="color:#6b6b80">Title</span>
        <input name="title" value="{{ old('title') }}" required class="w-full px-3 py-2 rounded-lg text-sm outline-none" style="background:#16161f;border:1px solid rgba(255,255,255,.08);color:#e8e8f0">
    </label>
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
        <label>
            <span class="block mb-1 text-[10px] uppercase tracking-widest" style="color:#6b6b80">Grade</span>
            <select name="class_id" required class="w-full px-3 py-2 rounded-lg text-sm outline-none" style="background:#16161f;border:1px solid rgba(255,255,255,.08);color:#e8e8f0">
                <option value="">Choose grade</option>
                @foreach($classes as $class)
                    <option value="{{ $class['id'] }}" @selected((string) old('class_id') === (string) $class['id'])>{{ $class['label'] }}</option>
                @endforeach
            </select>
        </label>
        <label>
            <span class="block mb-1 text-[10px] uppercase tracking-widest" style="color:#6b6b80">Subject</span>
            <select name="subject_id" required class="w-full px-3 py-2 rounded-lg text-sm outline-none" style="background:#16161f;border:1px solid rgba(255,255,255,.08);color:#e8e8f0">
                <option value="">Choose subject</option>
                @foreach($subjects as $subject)
                    <option value="{{ $subject->id }}" @selected((string) old('subject_id') === (string) $subject->id)>{{ $subject->name }}</option>
                @endforeach
            </select>
        </label>
        <label>
            <span class="block mb-1 text-[10px] uppercase tracking-widest" style="color:#6b6b80">Starts</span>
            <input type="datetime-local" name="starts_at" value="{{ old('starts_at') }}" class="w-full px-3 py-2 rounded-lg text-sm outline-none" style="background:#16161f;border:1px solid rgba(255,255,255,.08);color:#e8e8f0">
        </label>
        <label>
            <span class="block mb-1 text-[10px] uppercase tracking-widest" style="color:#6b6b80">Ends</span>
            <input type="datetime-local" name="ends_at" value="{{ old('ends_at') }}" class="w-full px-3 py-2 rounded-lg text-sm outline-none" style="background:#16161f;border:1px solid rgba(255,255,255,.08);color:#e8e8f0">
        </label>
    </div>
    <label class="block mt-4">
        <span class="block mb-1 text-[10px] uppercase tracking-widest" style="color:#6b6b80">Status</span>
        <select name="status" class="px-3 py-2 rounded-lg text-sm outline-none" style="background:#16161f;border:1px solid rgba(255,255,255,.08);color:#e8e8f0">
            <option value="draft">Draft</option>
            <option value="published">Published</option>
        </select>
    </label>
    <div class="mt-6 flex gap-3">
        <button class="px-5 py-2 rounded-lg text-sm font-semibold" style="background:#00d4a0;color:#071311">Generate Master Set</button>
        <a href="{{ route('superadmin.quiz.competitions.index') }}" class="px-5 py-2 rounded-lg text-sm" style="border:1px solid rgba(255,255,255,.08);color:#e8e8f0;text-decoration:none">Cancel</a>
    </div>
</form>
@endsection
