@extends('central.superadmin.layouts.app')
@section('heading', 'Championship Details')
@section('subheading', 'Inspect the fixed global master quiz set')

@section('content')
@if(session('success'))
    <div class="mb-5 px-4 py-3 rounded-xl text-xs font-mono" style="background:rgba(52,200,142,.08);border:1px solid rgba(52,200,142,.2);color:#34c88e">
        {{ session('success') }}
    </div>
@endif

<div class="mb-5 rounded-xl p-5" style="background:#111118;border:1px solid rgba(255,255,255,.07)">
    <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-4">
        <div>
            <h2 class="text-xl font-bold" style="color:#e8e8f0">{{ $competition->title }}</h2>
            <div class="mt-2 flex flex-wrap gap-2 text-[10px] font-mono">
                <span class="px-2 py-1 rounded" style="background:rgba(129,140,248,.1);color:#a5b4fc">Grade {{ $competition->class_id }}</span>
                <span class="px-2 py-1 rounded" style="background:rgba(129,140,248,.1);color:#a5b4fc">{{ app(\App\Services\Quiz\QuizSubjectCatalogService::class)->label((int) $competition->subject_id) }}</span>
                <span class="px-2 py-1 rounded" style="background:rgba(52,200,142,.1);color:#34c88e">{{ ucfirst($competition->status) }}</span>
                <span class="px-2 py-1 rounded" style="background:rgba(255,255,255,.05);color:#9ca3af">{{ $competition->template?->name ?? 'Template' }}</span>
            </div>
            <div class="mt-3 text-xs" style="color:#9ca3af">
                {{ $competition->starts_at?->format('d M Y H:i') ?? 'Anytime' }} to {{ $competition->ends_at?->format('d M Y H:i') ?? 'No end' }}
            </div>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('superadmin.quiz.competitions.edit', $competition) }}" class="px-4 py-2 rounded-lg text-xs font-semibold"
                style="background:#818cf8;color:white;text-decoration:none">Edit</a>
            <a href="{{ route('superadmin.quiz.competitions.index') }}" class="px-4 py-2 rounded-lg text-xs"
                style="border:1px solid rgba(255,255,255,.08);color:#e8e8f0;text-decoration:none">Back</a>
        </div>
    </div>
</div>

<x-quiz.master-set-question-list :competition="$competition" />
@endsection
