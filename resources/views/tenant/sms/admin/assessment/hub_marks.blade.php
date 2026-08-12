@extends('tenant.sms.layouts.app')

@section('style')
<style>
    .hb-card { border:1px solid #e2e8f0; border-radius:10px; background:#fff; margin-bottom:.75rem; }
    .hb-head { padding:.6rem .9rem; border-bottom:1px solid #f1f5f9; }
    .hb-meta { font-size:.7rem; color:#94a3b8; }
    .hb-sub  { font-size:.82rem; padding:.5rem .9rem; border-bottom:1px solid #f8fafc; }
    .hb-sub:last-child { border-bottom:0; }
    .hb-bar { height:5px; border-radius:99px; background:#f1f5f9; overflow:hidden; width:120px; }
    .hb-bar span { display:block; height:100%; background:#22c55e; }
    .hb-bar.is-part span { background:#f59e0b; }
    .hb-none { font-size:.7rem; color:#cbd5e1; font-style:italic; }
    .hb-empty { font-size:.82rem; color:#94a3b8; padding:1.5rem; text-align:center; }
    .hb-flag { font-size:.68rem; padding:.1rem .4rem; border-radius:4px; background:#fef3c7; color:#92400e; }
</style>
@endsection

@section('content')
<div class="container-fluid">

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            <h5 class="mb-0 fw-bold">Marks &amp; Evaluation</h5>
            <small class="text-muted">Everything still open for entry, most outstanding first.</small>
        </div>
        <form class="d-flex gap-2" method="GET">
            <input type="text" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control form-control-sm"
                   style="max-width:180px" placeholder="Search name">
            <select name="type" class="form-select form-select-sm" style="max-width:170px">
                <option value="">All types</option>
                @foreach ($types as $v => $l)
                    <option value="{{ $v }}" @selected(($filters['type'] ?? '') === $v)>{{ $l }}</option>
                @endforeach
            </select>
            <button class="btn btn-sm btn-outline-secondary">Filter</button>
        </form>
    </div>

    {{-- Evaluation work. CAS is an assessment TYPE, not a separate module, so
         its daily screens belong to the item whose job they do — this one. --}}
    <div class="hb-card">
        <div class="hb-head d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <span class="fw-semibold">Continuous assessment (CAS / Evaluation)</span>
                <div class="hb-meta">Rate students against learning outcomes, and see who needs support.</div>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('admin.cas.assess') }}" class="btn btn-sm btn-outline-primary py-0">Assessment entry</a>
                <a href="{{ route('admin.cas.remedial') }}" class="btn btn-sm btn-outline-secondary py-0">Remedial worklist</a>
            </div>
        </div>
    </div>

    @forelse ($queue as $item)
        @php $a = $item['assessment']; @endphp
        <div class="hb-card">
            <div class="hb-head d-flex justify-content-between align-items-start">
                <div>
                    <a href="{{ route('admin.assessment.show', $a->id) }}" class="fw-semibold text-decoration-none">{{ $a->name }}</a>
                    <div class="hb-meta">
                        {{ $a->type->label() }}
                        @if ($a->term) &middot; {{ $a->term->name ?? '' }} @endif
                        &middot; {{ $a->status->label() }}
                    </div>
                </div>
                <div class="text-end">
                    @if ($item['outstanding'] > 0)
                        <span class="hb-flag">{{ $item['outstanding'] }} cell(s) left</span>
                    @endif
                    @if ($item['untouched'] > 0)
                        <span class="hb-flag">{{ $item['untouched'] }} subject(s) not started</span>
                    @endif
                </div>
            </div>

            @forelse ($item['subjects'] as $s)
                <div class="hb-sub d-flex justify-content-between align-items-center gap-2">
                    <a href="{{ route('admin.assessment.entry', $a->id) }}?subject={{ $s['subject']->id }}"
                       class="text-decoration-none flex-grow-1">{{ $s['name'] }}</a>

                    {{-- A subject nobody has opened has no entry rows at all.
                         "Not started" is not 0% of a started job, so it is said
                         in words rather than drawn as an empty bar. --}}
                    @if (! $s['started'])
                        <span class="hb-none">not started</span>
                    @else
                        <span class="hb-meta">{{ $s['done'] }}/{{ $s['total'] }}</span>
                        <div class="hb-bar {{ $s['percent'] < 100 ? 'is-part' : '' }}">
                            <span style="width: {{ $s['percent'] }}%"></span>
                        </div>
                    @endif
                </div>
            @empty
                <div class="hb-sub text-muted">No subjects added yet.</div>
            @endforelse
        </div>
    @empty
        <div class="hb-card"><div class="hb-empty">Nothing is open for entry right now.</div></div>
    @endforelse

</div>
@endsection
