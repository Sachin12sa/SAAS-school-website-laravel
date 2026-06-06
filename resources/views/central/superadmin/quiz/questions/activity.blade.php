@extends('central.superadmin.layouts.app')
@section('heading', 'Question Bank Activity')
@section('subheading', 'Audit imports, edits, status changes, and deleted questions')

@section('content')
<div class="mb-5 flex items-start justify-between gap-4">
    <form method="GET" class="flex flex-wrap gap-2">
        <select name="event_type" class="px-3 py-2 rounded-lg text-xs outline-none" style="background:#111118;border:1px solid rgba(255,255,255,.08);color:#e8e8f0">
            <option value="">All activity</option>
            @foreach($eventTypes as $type)
                <option value="{{ $type }}" @selected(request('event_type') === $type)>{{ str($type)->after('question.')->replace('_', ' ')->title() }}</option>
            @endforeach
        </select>
        <input name="class_id" value="{{ request('class_id') }}" placeholder="Grade"
            class="w-24 px-3 py-2 rounded-lg text-xs outline-none" style="background:#111118;border:1px solid rgba(255,255,255,.08);color:#e8e8f0">
        <button class="px-4 py-2 rounded-lg text-xs font-semibold" style="background:#00d4a0;color:#071311">Filter</button>
        <a href="{{ route('superadmin.quiz.questions.activity') }}" class="px-4 py-2 rounded-lg text-xs" style="border:1px solid rgba(255,255,255,.08);color:#e8e8f0;text-decoration:none">Clear</a>
    </form>

    <a href="{{ route('superadmin.quiz.questions.index') }}" class="px-4 py-2 rounded-lg text-xs font-semibold whitespace-nowrap"
        style="border:1px solid rgba(129,140,248,.35);color:#a5b4fc;text-decoration:none">Question Bank</a>
</div>

<div class="rounded-xl overflow-hidden" style="background:#111118;border:1px solid rgba(255,255,255,.07)">
    <div class="px-5 py-3 grid grid-cols-12 gap-3 text-[10px] uppercase tracking-widest" style="background:#15151f;color:#6b6b80">
        <div class="col-span-3">Activity</div>
        <div class="col-span-2">Actor</div>
        <div class="col-span-2">Grade / Subject</div>
        <div class="col-span-3">Details</div>
        <div class="col-span-2 text-right">Time</div>
    </div>

    <div class="divide-y" style="border-color:rgba(255,255,255,.06)">
        @forelse($events as $event)
            @php
                $payload = $event->payload_json ?? [];
                $label = str($event->event_type)->after('question.')->replace('_', ' ')->title();
                $classId = data_get($payload, 'class_id') ?? data_get($payload, 'after.class_id');
                $subjectId = data_get($payload, 'subject_id') ?? data_get($payload, 'after.subject_id');
            @endphp
            <div class="px-5 py-4 grid grid-cols-12 gap-3 items-start text-xs">
                <div class="col-span-12 md:col-span-3">
                    <div class="font-semibold" style="color:#e8e8f0">{{ $label }}</div>
                    <div class="mt-1 font-mono text-[10px]" style="color:#6b6b80">{{ $event->event_type }}</div>
                </div>
                <div class="col-span-12 md:col-span-2" style="color:#9ca3af">
                    {{ data_get($payload, 'actor_name') ?: 'System' }}
                    <div class="font-mono text-[10px]" style="color:#6b6b80">ID {{ data_get($payload, 'actor_id') ?: 'N/A' }}</div>
                </div>
                <div class="col-span-12 md:col-span-2" style="color:#9ca3af">
                    @if($classId || $subjectId)
                        Grade {{ $classId ?: 'Any' }}
                        <div class="font-mono text-[10px]" style="color:#6b6b80">{{ $subjectId ? app(\App\Services\Quiz\QuizSubjectCatalogService::class)->label((int) $subjectId) : 'Any subject' }}</div>
                    @elseif(data_get($payload, 'classes'))
                        {{ count(data_get($payload, 'classes', [])) }} grades
                        <div class="font-mono text-[10px]" style="color:#6b6b80">{{ data_get($payload, 'created_count', 0) }} imported</div>
                    @else
                        <span style="color:#6b6b80">N/A</span>
                    @endif
                </div>
                <div class="col-span-12 md:col-span-3" style="color:#9ca3af">
                    @if($event->event_type === 'question.imported')
                        <div>{{ data_get($payload, 'created_count', 0) }} created, {{ data_get($payload, 'skipped_count', 0) }} skipped</div>
                        <div class="mt-1 font-mono text-[10px]" style="color:#6b6b80">{{ data_get($payload, 'file_name', 'CSV import') }}</div>
                    @elseif($event->event_type === 'question.status_changed')
                        <div>{{ data_get($payload, 'previous_status') }} to {{ data_get($payload, 'new_status') }}</div>
                        <div class="mt-1 font-mono text-[10px]" style="color:#6b6b80">Question #{{ data_get($payload, 'question_id') }}</div>
                    @else
                        <div>{{ str(data_get($payload, 'question_text') ?: data_get($payload, 'after.question_text') ?: 'No question preview')->limit(110) }}</div>
                        <div class="mt-1 font-mono text-[10px]" style="color:#6b6b80">Question #{{ data_get($payload, 'question_id') ?: data_get($payload, 'after.question_id') ?: 'N/A' }}</div>
                    @endif
                </div>
                <div class="col-span-12 md:col-span-2 md:text-right" style="color:#6b6b80">
                    {{ $event->created_at?->format('M d, Y h:i A') }}
                    <div class="font-mono text-[10px]">{{ $event->ip_address ?: 'No IP' }}</div>
                </div>
            </div>
        @empty
            <div class="px-4 py-16 text-center" style="color:#6b6b80">
                No question-bank activity yet.
            </div>
        @endforelse
    </div>
</div>

<x-quiz.pagination :paginator="$events" />
@endsection
