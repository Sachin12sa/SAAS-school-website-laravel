@extends('tenant.sms.layouts.app')

@section('style')
<style>
    .hb-card { border:1px solid var(--as-border); border-radius:10px; background:var(--as-card); margin-bottom:.75rem; }
    .hb-head { padding:.55rem .9rem; border-bottom:1px solid var(--as-border-soft); font-size:.78rem;
               font-weight:700; letter-spacing:.02em; text-transform:uppercase; color:var(--as-sub); }
    .hb-head.is-action { background:var(--as-info-bg); color:var(--as-info); border-color:var(--as-info-bg); }
    .hb-row  { font-size:.83rem; padding:.5rem .9rem; border-bottom:1px solid var(--as-sunken); }
    .hb-row:last-child { border-bottom:0; }
    .hb-meta { font-size:.7rem; color:var(--as-muted); }
    .hb-empty { font-size:.78rem; color:var(--as-faint); padding:.75rem .9rem; }
</style>
@endsection

@section('content')
<main class="app-main">
    <div class="app-content-header">
        <div class="container-fluid">
            <div class="row align-items-center mb-4">
                <div class="col-sm-6">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-3 bg-success bg-opacity-10 text-success d-flex align-items-center justify-content-center flex-shrink-0"
                             style="width:46px;height:46px;font-size:1.4rem;">
                            <i class="bi bi-patch-check-fill"></i>
                        </div>
                        <div>
                            <h4 class="mb-0 fw-semibold vs-page-title">Results</h4>
                            <span class="text-muted small">Calculate → verify → approve → publish, grouped by what each needs next</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="app-content">
        <div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div class="hb-meta">Grouped by what each assessment needs next</div>
        <a href="{{ route('admin.assessment.dashboard') }}" class="btn btn-sm btn-outline-secondary">Dashboard</a>
    </div>

    @unless ($hasAnyAction)
        <div class="alert alert-light border py-2 px-3" style="font-size:.82rem">
            Nothing here is waiting on you. You can still open any result to read it.
        </div>
    @endunless

    <div class="row g-3">
        @foreach ($groups as $status => $group)
            @php $actionable = collect($group['rows'])->contains(fn ($r) => in_array(true, $r['can'], true)); @endphp
            <div class="col-lg-6">
                <div class="hb-card">
                    <div class="hb-head {{ $actionable ? 'is-action' : '' }}">
                        {{ $group['label'] }} ({{ count($group['rows']) }})
                    </div>

                    @forelse ($group['rows'] as $row)
                        @php $a = $row['assessment']; $can = $row['can']; @endphp
                        <div class="hb-row d-flex justify-content-between align-items-center gap-2">
                            <div class="flex-grow-1">
                                <a href="{{ route('admin.assessment.show', $a->id) }}" class="text-decoration-none">{{ $a->name }}</a>
                                <div class="hb-meta">
                                    {{ $a->typeLabel() }}
                                    @if ($a->published_at) &middot; published {{ bs_date($a->published_at, 'd M Y') }} @endif
                                </div>
                            </div>

                            {{-- Buttons come from the policy, which checks the
                                 right AND the lifecycle. A reader who may not
                                 act simply sees the row. --}}
                            <div class="d-flex gap-1">
                                @if ($can['calculate'])
                                    <form method="POST" action="{{ route('admin.assessment.calculate', $a->id) }}">
                                        @csrf<button class="btn btn-sm btn-outline-primary py-0">Calculate</button>
                                    </form>
                                @endif
                                @if ($can['verify'])
                                    <form method="POST" action="{{ route('admin.assessment.verify', $a->id) }}">
                                        @csrf<button class="btn btn-sm btn-outline-primary py-0">Verify</button>
                                    </form>
                                @endif
                                @if ($can['approve'])
                                    <form method="POST" action="{{ route('admin.assessment.approve', $a->id) }}">
                                        @csrf<button class="btn btn-sm btn-outline-primary py-0">Approve</button>
                                    </form>
                                @endif
                                @if ($can['publish'])
                                    <form method="POST" action="{{ route('admin.assessment.publish', $a->id) }}">
                                        @csrf<button class="btn btn-sm btn-primary py-0">Publish</button>
                                    </form>
                                @endif
                                @if ($can['withhold'])
                                    <form method="POST" action="{{ route('admin.assessment.withhold', $a->id) }}">
                                        @csrf<button class="btn btn-sm btn-outline-danger py-0">Withhold</button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="hb-empty">None.</div>
                    @endforelse
                </div>
            </div>
        @endforeach
    </div>

        </div>
    </div>
</main>
@endsection
