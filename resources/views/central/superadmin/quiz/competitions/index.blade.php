@extends('central.superadmin.layouts.app')
@section('heading', 'Global Championships')
@section('subheading', 'Create fixed master quiz sets for fair national ranking')

@section('content')
@if(session('success'))
    <div class="mb-5 px-4 py-3 rounded-xl text-xs font-mono" style="background:rgba(52,200,142,.08);border:1px solid rgba(52,200,142,.2);color:#34c88e">
        {{ session('success') }}
    </div>
@endif

<div class="mb-5 flex justify-end">
    <a href="{{ route('superadmin.quiz.competitions.create') }}" class="px-4 py-2 rounded-lg text-xs font-semibold"
        style="background:#818cf8;color:white;text-decoration:none">Create Championship</a>
</div>

<div class="rounded-xl overflow-hidden" style="background:#111118;border:1px solid rgba(255,255,255,.07)">
    <table class="w-full text-sm">
        <thead style="background:rgba(255,255,255,.03)">
            <tr>
                <th class="text-left px-4 py-3 text-[10px] uppercase tracking-widest" style="color:#6b6b80">Title</th>
                <th class="text-left px-4 py-3 text-[10px] uppercase tracking-widest" style="color:#6b6b80">Target</th>
                <th class="text-left px-4 py-3 text-[10px] uppercase tracking-widest" style="color:#6b6b80">Window</th>
                <th class="text-right px-4 py-3 text-[10px] uppercase tracking-widest" style="color:#6b6b80">Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse($competitions as $competition)
                <tr style="border-top:1px solid rgba(255,255,255,.05)">
                    <td class="px-4 py-3" style="color:#e8e8f0">
                        <div class="font-semibold">{{ $competition->title }}</div>
                        <div class="text-xs mt-1" style="color:#6b6b80">{{ $competition->questions()->count() }} questions</div>
                    </td>
                    <td class="px-4 py-3 font-mono text-xs" style="color:#a5b4fc">Grade {{ $competition->class_id }}<br>{{ app(\App\Services\Quiz\QuizSubjectCatalogService::class)->label((int) $competition->subject_id) }}</td>
                    <td class="px-4 py-3 text-xs" style="color:#e8e8f0">
                        {{ $competition->starts_at?->format('d M Y H:i') ?? 'Anytime' }}<br>
                        {{ $competition->ends_at?->format('d M Y H:i') ?? 'No end' }}
                    </td>
                    <td class="px-4 py-3 text-right">
                        <form method="POST" action="{{ route('superadmin.quiz.competitions.status', $competition) }}">
                            @csrf @method('PATCH')
                            <select name="status" onchange="this.form.submit()" class="px-2 py-1 rounded-md text-xs"
                                style="background:#16161f;border:1px solid rgba(255,255,255,.08);color:#e8e8f0">
                                @foreach(['draft','published','archived'] as $status)
                                    <option value="{{ $status }}" @selected($competition->status === $status)>{{ ucfirst($status) }}</option>
                                @endforeach
                            </select>
                        </form>
                        <div class="mt-2 flex justify-end gap-2">
                            <a href="{{ route('superadmin.quiz.competitions.show', $competition) }}" class="text-xs" style="color:#a5b4fc;text-decoration:none">View</a>
                            <a href="{{ route('superadmin.quiz.competitions.edit', $competition) }}" class="text-xs" style="color:#34c88e;text-decoration:none">Edit</a>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="px-4 py-10 text-center text-sm" style="color:#6b6b80">No championships yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<x-quiz.pagination :paginator="$competitions" />
@endsection
