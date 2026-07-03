@extends('central.superadmin.layouts.app')
@section('heading', 'Quiz Readiness')
@section('subheading', 'Check question pool coverage before running practice, school competitions, or global championships')

@section('content')
@if($errors->any())
    <div class="mb-5 px-4 py-3 rounded-xl text-xs" style="background:rgba(255,77,77,.08);border:1px solid rgba(255,77,77,.2);color:#ff8a8a">
        {{ $errors->first() }}
    </div>
@endif

<form method="GET" class="mb-5 flex flex-wrap gap-2">
    <input name="tenant_id" value="{{ request('tenant_id') }}" placeholder="Tenant ID for school-private pools"
        class="px-3 py-2 rounded-lg text-xs outline-none min-w-[220px]" style="background:#111118;border:1px solid rgba(255,255,255,.08);color:#e8e8f0">
    <input type="number" min="1" max="10" name="class_id" value="{{ request('class_id') }}" placeholder="Grade"
        class="w-28 px-3 py-2 rounded-lg text-xs outline-none" style="background:#111118;border:1px solid rgba(255,255,255,.08);color:#e8e8f0">
    <input type="number" min="1" name="subject_id" value="{{ request('subject_id') }}" placeholder="Subject"
        class="w-32 px-3 py-2 rounded-lg text-xs outline-none" style="background:#111118;border:1px solid rgba(255,255,255,.08);color:#e8e8f0">
    <select name="mode" class="px-3 py-2 rounded-lg text-xs outline-none" style="background:#111118;border:1px solid rgba(255,255,255,.08);color:#e8e8f0">
        <option value="">All templates</option>
        @foreach(['practice','school_competition','global_championship'] as $mode)
            <option value="{{ $mode }}" @selected(request('mode') === $mode)>{{ str_replace('_', ' ', ucfirst($mode)) }}</option>
        @endforeach
    </select>
    <button class="px-4 py-2 rounded-lg text-xs font-semibold" style="background:#34c88e;color:#071311">Check</button>
    <a href="{{ route('superadmin.quiz.readiness.index') }}" class="px-4 py-2 rounded-lg text-xs" style="border:1px solid rgba(255,255,255,.08);color:#e8e8f0;text-decoration:none">Clear</a>
</form>

<div class="grid grid-cols-1 md:grid-cols-5 gap-3 mb-5">
    @foreach([
        ['Grade-Subject Pools', $summary['pairs']],
        ['Fully Ready', $summary['ready_pairs']],
        ['Needs Questions', $summary['blocked_pairs']],
        ['Published', $summary['published_questions']],
        ['Draft / Review', $summary['pending_questions']],
    ] as [$label, $value])
        <div class="rounded-xl p-4" style="background:#111118;border:1px solid rgba(255,255,255,.07)">
            <div class="text-[10px] uppercase tracking-widest" style="color:#6b6b80">{{ $label }}</div>
            <div class="mt-2 text-2xl font-semibold" style="color:#e8e8f0">{{ $value }}</div>
        </div>
    @endforeach
</div>

<div class="space-y-4">
    @forelse($coverage as $row)
        <section class="rounded-xl overflow-hidden" style="background:#111118;border:1px solid rgba(255,255,255,.07)">
            <div class="px-4 py-3 flex flex-col xl:flex-row xl:items-center justify-between gap-3" style="border-bottom:1px solid rgba(255,255,255,.06)">
                <div>
                    <div class="font-semibold text-sm" style="color:#e8e8f0">
                        {{ $row->class_name ?: 'Grade '.$row->class_id }} / {{ $row->subject_name ?: 'Subject '.$row->subject_id }}
                    </div>
                    <div class="text-[11px] mt-1" style="color:#6b6b80">
                        {{ $row->published_questions }} published · {{ $row->pending_questions }} draft/review · {{ $row->total_questions }} total
                    </div>
                </div>
                <div class="flex flex-wrap gap-1">
                    @for($difficulty = 1; $difficulty <= 10; $difficulty++)
                        <span class="px-2 py-1 rounded text-[10px] font-mono" style="background:#0b0b10;color:#a5b4fc;border:1px solid rgba(255,255,255,.05)">
                            D{{ $difficulty }}: {{ $row->difficulty_counts[$difficulty] ?? 0 }}
                        </span>
                    @endfor
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-xs">
                    <thead style="background:#171720;color:#85859a">
                        <tr>
                            <th class="p-3 text-left">Template</th>
                            <th class="p-3 text-left">Mode</th>
                            <th class="p-3 text-right">Questions</th>
                            <th class="p-3 text-left">Difficulty Coverage</th>
                            <th class="p-3 text-right">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($row->checks as $check)
                            <tr style="border-top:1px solid rgba(255,255,255,.05);color:#d7d7e0">
                                <td class="p-3 font-semibold">{{ $check['name'] }}</td>
                                <td class="p-3">{{ str_replace('_', ' ', ucfirst($check['mode'])) }}</td>
                                <td class="p-3 text-right">{{ $check['question_count'] }}</td>
                                <td class="p-3">
                                    <div class="flex flex-wrap gap-1">
                                        @foreach($check['shortages'] as $shortage)
                                            <span class="px-2 py-1 rounded text-[10px]" style="background:{{ $shortage['missing'] > 0 ? 'rgba(255,77,77,.12)' : 'rgba(52,200,142,.1)' }};color:{{ $shortage['missing'] > 0 ? '#ff8a8a' : '#34c88e' }}">
                                                {{ $shortage['range'] }}: {{ $shortage['available'] }}/{{ $shortage['needed'] }}
                                                @if($shortage['missing'] > 0)
                                                    missing {{ $shortage['missing'] }}
                                                @endif
                                            </span>
                                        @endforeach
                                    </div>
                                </td>
                                <td class="p-3 text-right">
                                    <span class="px-2 py-1 rounded text-[10px] font-semibold" style="background:{{ $check['ready'] ? 'rgba(52,200,142,.1)' : 'rgba(255,77,77,.12)' }};color:{{ $check['ready'] ? '#34c88e' : '#ff8a8a' }}">
                                        {{ $check['ready'] ? 'Ready' : 'Needs Questions' }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @empty
        <div class="rounded-xl px-4 py-16 text-center" style="background:#111118;border:1px solid rgba(255,255,255,.07);color:#6b6b80">
            No question pools found for this filter.
        </div>
    @endforelse
</div>
@endsection
