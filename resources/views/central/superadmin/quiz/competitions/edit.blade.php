@extends('central.superadmin.layouts.app')
@section('heading', 'Edit Championship')
@section('subheading', 'Update metadata without changing the fixed question set')

@section('content')
@if($errors->any())
    <div class="mb-5 px-4 py-3 rounded-xl text-xs" style="background:rgba(255,77,77,.08);border:1px solid rgba(255,77,77,.2);color:#ff8a8a">
        {{ $errors->first() }}
    </div>
@endif

<form method="POST" action="{{ route('superadmin.quiz.competitions.update', $competition) }}" class="rounded-xl p-6" style="background:#111118;border:1px solid rgba(255,255,255,.07)">
    @csrf @method('PUT')
    <label class="block mb-4">
        <span class="block mb-1 text-[10px] uppercase tracking-widest" style="color:#6b6b80">Title</span>
        <input name="title" value="{{ old('title', $competition->title) }}" required class="w-full px-3 py-2 rounded-lg text-sm outline-none" style="background:#16161f;border:1px solid rgba(255,255,255,.08);color:#e8e8f0">
    </label>
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <label>
            <span class="block mb-1 text-[10px] uppercase tracking-widest" style="color:#6b6b80">Starts</span>
            <input type="datetime-local" name="starts_at" value="{{ old('starts_at', $competition->starts_at?->format('Y-m-d\\TH:i')) }}" class="w-full px-3 py-2 rounded-lg text-sm outline-none" style="background:#16161f;border:1px solid rgba(255,255,255,.08);color:#e8e8f0">
        </label>
        <label>
            <span class="block mb-1 text-[10px] uppercase tracking-widest" style="color:#6b6b80">Ends</span>
            <input type="datetime-local" name="ends_at" value="{{ old('ends_at', $competition->ends_at?->format('Y-m-d\\TH:i')) }}" class="w-full px-3 py-2 rounded-lg text-sm outline-none" style="background:#16161f;border:1px solid rgba(255,255,255,.08);color:#e8e8f0">
        </label>
        <label>
            <span class="block mb-1 text-[10px] uppercase tracking-widest" style="color:#6b6b80">Status</span>
            <select name="status" class="w-full px-3 py-2 rounded-lg text-sm outline-none" style="background:#16161f;border:1px solid rgba(255,255,255,.08);color:#e8e8f0">
                @foreach(['draft','published','archived'] as $status)
                    <option value="{{ $status }}" @selected(old('status', $competition->status) === $status)>{{ ucfirst($status) }}</option>
                @endforeach
            </select>
        </label>
    </div>
    <div class="mt-4 text-xs" style="color:#6b6b80">
        Grade {{ $competition->class_id }} · {{ app(\App\Services\Quiz\QuizSubjectCatalogService::class)->label((int) $competition->subject_id) }} · {{ $competition->questions()->count() }} fixed questions
    </div>
    <div class="mt-6 flex gap-3">
        <button class="px-5 py-2 rounded-lg text-sm font-semibold" style="background:#34c88e;color:#071311">Save Changes</button>
        <a href="{{ route('superadmin.quiz.competitions.show', $competition) }}" class="px-5 py-2 rounded-lg text-sm" style="border:1px solid rgba(255,255,255,.08);color:#e8e8f0;text-decoration:none">Cancel</a>
    </div>
</form>
@endsection
