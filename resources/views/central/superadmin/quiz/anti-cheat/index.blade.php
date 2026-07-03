@extends('central.superadmin.layouts.app')
@section('heading', 'Quiz Anti-Cheat')
@section('subheading', 'Review flagged attempts, suspicious events, IP address, and device details')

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

<form method="GET" class="mb-5 flex flex-wrap gap-2">
    <input name="tenant_id" value="{{ request('tenant_id') }}" placeholder="Tenant ID"
        class="px-3 py-2 rounded-lg text-xs outline-none" style="background:#111118;border:1px solid rgba(255,255,255,.08);color:#e8e8f0">
    <input type="number" min="1" name="student_id" value="{{ request('student_id') }}" placeholder="Student ID"
        class="w-28 px-3 py-2 rounded-lg text-xs outline-none" style="background:#111118;border:1px solid rgba(255,255,255,.08);color:#e8e8f0">
    <select name="quiz_mode" class="px-3 py-2 rounded-lg text-xs outline-none" style="background:#111118;border:1px solid rgba(255,255,255,.08);color:#e8e8f0">
        <option value="">All modes</option>
        @foreach(['practice','school_competition','global_championship'] as $mode)
            <option value="{{ $mode }}" @selected(request('quiz_mode') === $mode)>{{ str_replace('_', ' ', ucfirst($mode)) }}</option>
        @endforeach
    </select>
    <select name="flagged" class="px-3 py-2 rounded-lg text-xs outline-none" style="background:#111118;border:1px solid rgba(255,255,255,.08);color:#e8e8f0">
        <option value="">Flagged only</option>
        <option value="1" @selected(request('flagged') === '1')>Flagged</option>
        <option value="0" @selected(request('flagged') === '0')>Cleared</option>
    </select>
    <button class="px-4 py-2 rounded-lg text-xs font-semibold" style="background:#34c88e;color:#071311">Filter</button>
    <a href="{{ route('superadmin.quiz.anti-cheat.index') }}" class="px-4 py-2 rounded-lg text-xs" style="border:1px solid rgba(255,255,255,.08);color:#e8e8f0;text-decoration:none">Clear</a>
</form>

<div class="space-y-4">
    @forelse($attempts as $attempt)
        <section class="rounded-xl p-5" style="background:#111118;border:1px solid rgba(255,255,255,.07)">
            <div class="flex flex-col xl:flex-row gap-5 justify-between">
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap gap-2 text-[10px] font-mono mb-2">
                        <span class="px-2 py-1 rounded" style="background:rgba(129,140,248,.1);color:#a5b4fc">Attempt #{{ $attempt->id }}</span>
                        <span class="px-2 py-1 rounded" style="background:rgba(129,140,248,.1);color:#a5b4fc">Tenant {{ $attempt->tenant_id ?? 'global' }}</span>
                        <span class="px-2 py-1 rounded" style="background:rgba(129,140,248,.1);color:#a5b4fc">Student {{ $attempt->student_id }}</span>
                        <span class="px-2 py-1 rounded" style="background:{{ $attempt->is_flagged ? 'rgba(255,77,77,.12)' : 'rgba(52,200,142,.1)' }};color:{{ $attempt->is_flagged ? '#ff8a8a' : '#34c88e' }}">{{ $attempt->is_flagged ? 'Flagged' : 'Cleared' }}</span>
                    </div>
                    <div class="font-semibold text-sm" style="color:#e8e8f0">{{ str_replace('_', ' ', ucfirst($attempt->quiz_mode)) }} · {{ $attempt->masterSet?->title ?? 'Practice quiz' }}</div>
                    <div class="mt-2 grid grid-cols-1 md:grid-cols-4 gap-2 text-xs" style="color:#9ca3af">
                        <div>Score: {{ $attempt->score }} / {{ $attempt->max_score }}</div>
                        <div>Accuracy: {{ $attempt->accuracy }}%</div>
                        <div>IP: {{ $attempt->ip_address ?: 'N/A' }}</div>
                        <div>{{ $attempt->created_at?->format('d M Y H:i') }}</div>
                    </div>
                    <div class="mt-2 text-[10px] font-mono break-all" style="color:#6b6b80">{{ $attempt->user_agent ?: 'No user agent captured' }}</div>

                    <div class="mt-4 rounded-lg overflow-hidden" style="border:1px solid rgba(255,255,255,.06)">
                        @forelse($attempt->events as $event)
                            <div class="px-3 py-2 text-xs" style="background:#0b0b10;border-bottom:1px solid rgba(255,255,255,.04);color:#e8e8f0">
                                <span class="font-mono" style="color:#a5b4fc">{{ $event->event_type }}</span>
                                <span style="color:#6b6b80"> · {{ $event->created_at?->format('H:i:s') }} · {{ $event->ip_address ?: 'no-ip' }}</span>
                                @if($event->payload_json)
                                    <div class="mt-1 font-mono break-all" style="color:#6b6b80">{{ json_encode($event->payload_json) }}</div>
                                @endif
                            </div>
                        @empty
                            <div class="px-3 py-4 text-xs text-center" style="background:#0b0b10;color:#6b6b80">No anti-cheat events recorded.</div>
                        @endforelse
                    </div>
                </div>

                <form method="POST" action="{{ route('superadmin.quiz.anti-cheat.review', $attempt) }}" class="xl:w-72 shrink-0 space-y-3">
                    @csrf @method('PATCH')
                    <textarea name="review_note" rows="3" placeholder="Optional review note"
                        class="w-full px-3 py-2 rounded-lg text-xs outline-none" style="background:#0b0b10;border:1px solid rgba(255,255,255,.08);color:#e8e8f0"></textarea>
                    <button name="action" value="keep_flagged" class="w-full px-4 py-2 rounded-lg text-xs" style="border:1px solid rgba(255,77,77,.35);color:#ff8a8a">Keep Flagged</button>
                    <button name="action" value="clear_flag" class="w-full px-4 py-2 rounded-lg text-xs font-semibold" style="background:#34c88e;color:#071311">Clear Flag</button>
                </form>
            </div>
        </section>
    @empty
        <div class="rounded-xl px-4 py-16 text-center" style="background:#111118;border:1px solid rgba(255,255,255,.07);color:#6b6b80">
            No attempts match this anti-cheat filter.
        </div>
    @endforelse
</div>

<x-quiz.pagination :paginator="$attempts" />
@endsection
