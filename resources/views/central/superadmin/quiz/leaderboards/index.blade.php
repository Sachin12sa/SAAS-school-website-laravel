@extends('central.superadmin.layouts.app')
@section('heading', 'Global Leaderboard')
@section('subheading', 'Public ranking for global championships across all schools')

@section('content')
<form method="GET" class="mb-5 flex flex-wrap gap-2">
    <select name="event_id" class="px-3 py-2 rounded-lg text-xs outline-none" style="background:#111118;border:1px solid rgba(255,255,255,.08);color:#e8e8f0">
        @foreach($events as $item)
            <option value="{{ $item->id }}" @selected((int) $eventId === (int) $item->id)>{{ $item->title }}</option>
        @endforeach
    </select>
    <button class="px-4 py-2 rounded-lg text-xs font-semibold" style="background:#34c88e;color:#071311">View</button>
</form>

<div class="rounded-xl overflow-hidden" style="background:#111118;border:1px solid rgba(255,255,255,.07)">
    <div class="px-5 py-4" style="border-bottom:1px solid rgba(255,255,255,.06)">
        <div class="font-semibold text-sm" style="color:#e8e8f0">{{ $event?->title ?? 'Global leaderboard' }}</div>
        <div class="text-xs mt-1" style="color:#6b6b80">Period: {{ $periodKey }}</div>
    </div>
    <table class="w-full text-sm">
        <thead style="background:rgba(255,255,255,.03)">
            <tr>
                <th class="text-left px-4 py-3 text-[10px] uppercase tracking-widest" style="color:#6b6b80">Rank</th>
                <th class="text-left px-4 py-3 text-[10px] uppercase tracking-widest" style="color:#6b6b80">Student</th>
                <th class="text-left px-4 py-3 text-[10px] uppercase tracking-widest" style="color:#6b6b80">School</th>
                <th class="text-left px-4 py-3 text-[10px] uppercase tracking-widest" style="color:#6b6b80">Score</th>
                <th class="text-left px-4 py-3 text-[10px] uppercase tracking-widest" style="color:#6b6b80">Accuracy</th>
                <th class="text-left px-4 py-3 text-[10px] uppercase tracking-widest" style="color:#6b6b80">Time</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $row)
                @php $snapshot = $row->public_snapshot_json ?? []; @endphp
                <tr style="border-top:1px solid rgba(255,255,255,.05)">
                    <td class="px-4 py-3 font-mono" style="color:#34c88e">#{{ $row->rank }}</td>
                    <td class="px-4 py-3" style="color:#e8e8f0">{{ $snapshot['student_name'] ?? 'Student '.$row->student_id }}</td>
                    <td class="px-4 py-3" style="color:#a5b4fc">{{ $snapshot['school_name'] ?? 'School' }}</td>
                    <td class="px-4 py-3 font-mono" style="color:#e8e8f0">{{ $row->score }}</td>
                    <td class="px-4 py-3 font-mono" style="color:#e8e8f0">{{ $row->accuracy }}%</td>
                    <td class="px-4 py-3 font-mono" style="color:#e8e8f0">{{ gmdate('i:s', $row->time_taken) }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-4 py-12 text-center" style="color:#6b6b80">No leaderboard results yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<x-quiz.pagination :paginator="$rows" />
@endsection
