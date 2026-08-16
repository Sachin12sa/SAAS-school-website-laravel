@extends('tenant.sms.layouts.app')

@section('style')
<style>
    .hb-card { border:1px solid var(--as-border); border-radius:10px; background:var(--as-card); margin-bottom:.75rem; }
    .hb-head { padding:.6rem .9rem; border-bottom:1px solid var(--as-border-soft); }
    .hb-meta { font-size:.7rem; color:var(--as-muted); }
    .hb-sub  { font-size:.82rem; padding:.5rem .9rem; border-bottom:1px solid var(--as-sunken); }
    .hb-sub:last-child { border-bottom:0; }
    .hb-bar { height:5px; border-radius:99px; background:var(--as-border-soft); overflow:hidden; width:120px; }
    .hb-bar span { display:block; height:100%; background:var(--as-pass); }
    .hb-bar.is-part span { background:var(--as-warn); }
    .hb-none { font-size:.7rem; color:var(--as-faint); font-style:italic; }
    .hb-empty { font-size:.82rem; color:var(--as-muted); padding:1.5rem; text-align:center; }
    .hb-flag { font-size:.68rem; padding:.1rem .4rem; border-radius:4px; background:var(--as-warn-bg); color:var(--as-warn); }
</style>
@endsection

@section('content')
<main class="app-main">
    <div class="app-content-header">
        <div class="container-fluid">
            <div class="row align-items-center mb-4">
                <div class="col-sm-6">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-3 bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center flex-shrink-0"
                             style="width:46px;height:46px;font-size:1.4rem;">
                            <i class="bi bi-pencil-square"></i>
                        </div>
                        <div>
                            <h4 class="mb-0 fw-semibold vs-page-title">Marks &amp; Evaluation</h4>
                            <span class="text-muted small">Everything still open for entry, most outstanding first</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="app-content">
        <div class="container-fluid">

    {{-- Entry starts here: pick the exam and the class, land on that class's
         subjects. Same three controls as the routine screen and the rest of
         the school, so moving between them does not mean learning a second
         way to choose a class. --}}
    <x-exam.selector
        :action="route('admin.assessment.marks')"
        :assessments="$assessments"
        :classes="$classes"
        title="Enter Marks"
        load-text="Open Marks Entry" />

    {{-- The filter sat inside an unclosed justify-content-end flex box, so the
         work queue below was laid out as flex children pinned to the right —
         two cards floating in a field of empty space. It is a plain header row
         now, and the queue is a grid. --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div class="hb-meta">
            {{ $queue->count() }} assessment(s) open for entry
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

    <div class="row g-3">
    @forelse ($queue as $item)
        @php $a = $item['assessment']; @endphp
        <div class="col-12 col-xl-6">
        <div class="hb-card h-100">
            <div class="hb-head d-flex justify-content-between align-items-start">
                <div>
                    <a href="{{ route('admin.assessment.show', $a->id) }}" class="fw-semibold text-decoration-none">{{ $a->name }}</a>
                    <div class="hb-meta">
                        {{ $a->typeLabel() }}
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
                <div class="hb-sub text-muted">
                    No subjects yet — they come from what this exam's classes study.
                </div>
            @endforelse
        </div>
        </div>
    @empty
        <div class="col-12">
            <div class="hb-card"><div class="hb-empty">Nothing is open for entry right now.</div></div>
        </div>
    @endforelse
    </div>

        </div>
    </div>
</main>
@endsection
