@extends('central.superadmin.layouts.app')
@section('heading', 'Quiz Analytics')
@section('subheading', 'Weak topics, accuracy trends, class performance, and platform-wide learning signals')

@section('content')
@if($errors->any())
    <div class="mb-5 px-4 py-3 rounded-xl text-xs" style="background:rgba(255,77,77,.08);border:1px solid rgba(255,77,77,.2);color:#ff8a8a">
        {{ $errors->first() }}
    </div>
@endif

<form method="GET" class="mb-5 flex flex-wrap gap-2">
    <input name="tenant_id" value="{{ request('tenant_id') }}" placeholder="Tenant ID"
        class="px-3 py-2 rounded-lg text-xs outline-none" style="background:#111118;border:1px solid rgba(255,255,255,.08);color:#e8e8f0">
    <input type="number" min="1" max="10" name="class_id" value="{{ request('class_id') }}" placeholder="Grade"
        class="w-28 px-3 py-2 rounded-lg text-xs outline-none" style="background:#111118;border:1px solid rgba(255,255,255,.08);color:#e8e8f0">
    <input type="number" min="1" name="subject_id" value="{{ request('subject_id') }}" placeholder="Subject"
        class="w-32 px-3 py-2 rounded-lg text-xs outline-none" style="background:#111118;border:1px solid rgba(255,255,255,.08);color:#e8e8f0">
    <input type="number" min="1" name="student_id" value="{{ request('student_id') }}" placeholder="Student ID"
        class="w-32 px-3 py-2 rounded-lg text-xs outline-none" style="background:#111118;border:1px solid rgba(255,255,255,.08);color:#e8e8f0">
    <select name="quiz_mode" class="px-3 py-2 rounded-lg text-xs outline-none" style="background:#111118;border:1px solid rgba(255,255,255,.08);color:#e8e8f0">
        <option value="">All modes</option>
        @foreach(['practice','school_competition','global_championship'] as $mode)
            <option value="{{ $mode }}" @selected(request('quiz_mode') === $mode)>{{ str_replace('_', ' ', ucfirst($mode)) }}</option>
        @endforeach
    </select>
    <input type="date" name="date_from" value="{{ request('date_from') }}"
        class="px-3 py-2 rounded-lg text-xs outline-none" style="background:#111118;border:1px solid rgba(255,255,255,.08);color:#e8e8f0">
    <input type="date" name="date_to" value="{{ request('date_to') }}"
        class="px-3 py-2 rounded-lg text-xs outline-none" style="background:#111118;border:1px solid rgba(255,255,255,.08);color:#e8e8f0">
    <button class="px-4 py-2 rounded-lg text-xs font-semibold" style="background:#00d4a0;color:#071311">Filter</button>
    <a href="{{ route('superadmin.quiz.analytics.index') }}" class="px-4 py-2 rounded-lg text-xs" style="border:1px solid rgba(255,255,255,.08);color:#e8e8f0;text-decoration:none">Clear</a>
</form>

<div class="grid grid-cols-1 md:grid-cols-5 gap-3 mb-5">
    @foreach([
        ['Attempts', (int) ($summary->attempts ?? 0)],
        ['Completed', (int) ($summary->completed ?? 0)],
        ['Flagged', (int) ($summary->flagged ?? 0)],
        ['Avg Accuracy', number_format((float) ($summary->avg_accuracy ?? 0), 1).'%'],
        ['Avg Score', number_format((float) ($summary->avg_score ?? 0), 1)],
    ] as [$label, $value])
        <div class="rounded-xl p-4" style="background:#111118;border:1px solid rgba(255,255,255,.07)">
            <div class="text-[10px] uppercase tracking-widest" style="color:#6b6b80">{{ $label }}</div>
            <div class="mt-2 text-2xl font-semibold" style="color:#e8e8f0">{{ $value }}</div>
        </div>
    @endforeach
</div>

<div class="grid grid-cols-1 xl:grid-cols-2 gap-5">
    <section class="rounded-xl overflow-hidden" style="background:#111118;border:1px solid rgba(255,255,255,.07)">
        <div class="px-4 py-3 text-xs font-semibold" style="color:#e8e8f0;border-bottom:1px solid rgba(255,255,255,.06)">Weak Topics</div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead style="background:#171720;color:#85859a"><tr><th class="p-3 text-left">Topic</th><th class="p-3 text-left">Grade / Subject</th><th class="p-3 text-right">Answers</th><th class="p-3 text-right">Accuracy</th></tr></thead>
                <tbody>
                    @forelse($weakTopics as $row)
                        <tr style="border-top:1px solid rgba(255,255,255,.05);color:#d7d7e0">
                            <td class="p-3">{{ $row->topic_name ?: ($row->chapter_name ?: 'Unmapped topic') }}</td>
                            <td class="p-3">{{ $row->class_name ?: 'Grade '.$row->class_id }} / {{ $row->subject_name ?: 'Subject '.$row->subject_id }}</td>
                            <td class="p-3 text-right">{{ $row->answers }}</td>
                            <td class="p-3 text-right">{{ number_format((float) $row->accuracy, 1) }}%</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="p-8 text-center" style="color:#6b6b80">No weak-topic signal yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="rounded-xl overflow-hidden" style="background:#111118;border:1px solid rgba(255,255,255,.07)">
        <div class="px-4 py-3 text-xs font-semibold" style="color:#e8e8f0;border-bottom:1px solid rgba(255,255,255,.06)">Grade Performance</div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead style="background:#171720;color:#85859a"><tr><th class="p-3 text-left">Grade / Subject</th><th class="p-3 text-right">Attempts</th><th class="p-3 text-right">Avg Accuracy</th><th class="p-3 text-right">Flagged</th></tr></thead>
                <tbody>
                    @forelse($classPerformance as $row)
                        <tr style="border-top:1px solid rgba(255,255,255,.05);color:#d7d7e0">
                            <td class="p-3">{{ $row->class_name ?: 'Grade '.$row->class_id }} / {{ $row->subject_name ?: 'Subject '.$row->subject_id }}</td>
                            <td class="p-3 text-right">{{ $row->attempts }}</td>
                            <td class="p-3 text-right">{{ number_format((float) $row->avg_accuracy, 1) }}%</td>
                            <td class="p-3 text-right">{{ $row->flagged }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="p-8 text-center" style="color:#6b6b80">No class performance yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="rounded-xl overflow-hidden" style="background:#111118;border:1px solid rgba(255,255,255,.07)">
        <div class="px-4 py-3 text-xs font-semibold" style="color:#e8e8f0;border-bottom:1px solid rgba(255,255,255,.06)">Difficulty Accuracy</div>
        <div class="p-4 space-y-2">
            @forelse($difficultyPerformance as $row)
                <div>
                    <div class="flex justify-between text-xs mb-1" style="color:#d7d7e0"><span>Difficulty {{ $row->difficulty_score }}</span><span>{{ number_format((float) $row->accuracy, 1) }}%</span></div>
                    <div class="h-2 rounded-full" style="background:#0b0b10"><div class="h-2 rounded-full" style="width:{{ min(100, max(0, (float) $row->accuracy)) }}%;background:#00d4a0"></div></div>
                </div>
            @empty
                <div class="py-8 text-center text-xs" style="color:#6b6b80">No difficulty data yet.</div>
            @endforelse
        </div>
    </section>

    <section class="rounded-xl overflow-hidden" style="background:#111118;border:1px solid rgba(255,255,255,.07)">
        <div class="px-4 py-3 text-xs font-semibold" style="color:#e8e8f0;border-bottom:1px solid rgba(255,255,255,.06)">Mode Performance</div>
        <div class="p-4 space-y-3">
            @forelse($modePerformance as $row)
                <div class="flex items-center justify-between text-xs" style="color:#d7d7e0">
                    <span>{{ str_replace('_', ' ', ucfirst($row->quiz_mode)) }}</span>
                    <span>{{ $row->attempts }} attempts · {{ number_format((float) $row->avg_accuracy, 1) }}%</span>
                </div>
            @empty
                <div class="py-8 text-center text-xs" style="color:#6b6b80">No mode data yet.</div>
            @endforelse
        </div>
    </section>
</div>
@endsection
