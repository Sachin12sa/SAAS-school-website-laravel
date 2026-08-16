@extends('tenant.sms.layouts.app')

@section('style')
<style>
    .db-stat { border:1px solid var(--as-border); border-radius:10px; padding:.75rem .9rem; background:var(--as-card); height:100%; }
    .db-stat .n { font-size:1.5rem; font-weight:800; line-height:1; }
    .db-stat .l { font-size:.7rem; text-transform:uppercase; letter-spacing:.05em; color:var(--as-muted); margin-top:.25rem; }
    .db-stat.is-action { border-color:var(--as-info-bg); background:var(--as-info-bg); }
    .db-card .card-header { font-size:.78rem; font-weight:700; letter-spacing:.02em; }
    .db-row { font-size:.83rem; }
    .db-meta { font-size:.7rem; color:var(--as-muted); }
    .db-bar { height:5px; border-radius:99px; background:var(--as-border-soft); overflow:hidden; }
    .db-bar span { display:block; height:100%; background:var(--as-pass); }
    .db-empty { font-size:.78rem; color:var(--as-muted); padding:.9rem; text-align:center; }
    .db-null { color:var(--as-faint); }
</style>
@endsection

@section('content')
@php
    $c = fn ($k) => (int) ($counts[$k] ?? 0);
@endphp

<div class="container-fluid">

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            <h5 class="mb-0 fw-bold">Examination Dashboard</h5>
            <small class="text-muted">What is coming up, what needs entering, and what is waiting on you.</small>
        </div>
        <div class="d-flex gap-2">
            @can('manage-assessment-configuration')
                <a href="{{ route('admin.assessment.setup') }}" class="btn btn-sm btn-outline-secondary">Setup</a>
            @endcan
            <a href="{{ route('admin.assessment.ledger.comparative') }}" class="btn btn-sm btn-outline-secondary">Comparative</a>
            <a href="{{ route('admin.assessment.index') }}" class="btn btn-sm btn-outline-secondary">All assessments</a>
            @can('create', \App\Models\Assessment\Assessment::class)
                <a href="{{ route('admin.assessment.create') }}" class="btn btn-sm btn-primary">Create assessment</a>
            @endcan
        </div>
    </div>

    {{-- Counters, in the house stat-card. The two middle ones are work queues,
         so they get the attention colours rather than a bespoke highlight. --}}
    <div class="row g-2 mb-3">
        @foreach ([
            ['Draft',                 $c('draft'),      'blue'],
            ['Awaiting verification', $c('calculated'), 'amber'],
            ['Awaiting approval',     $c('verified'),   'amber'],
            ['Approved',              $c('approved'),   'purple'],
            ['Published',             $c('published'),  'green'],
            ['Withheld',              $c('withheld'),   'red'],
        ] as [$label, $value, $color])
            <div class="col-6 col-md">
                <x-stat-card :label="$label" :value="$value" :color="$color" />
            </div>
        @endforeach
    </div>

    <div class="row g-3">
        {{-- Marks entry progress --}}
        <div class="col-lg-6">
            <div class="card db-card">
                <div class="card-header py-2">Marks entry in progress</div>
                <ul class="list-group list-group-flush">
                    @forelse ($inProgress as $item)
                        @php $a = $item['assessment']; @endphp
                        <li class="list-group-item db-row">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <a href="{{ route('admin.assessment.show', $a->id) }}" class="fw-semibold text-decoration-none">
                                        {{ $a->name }}
                                    </a>
                                    <div class="db-meta">
                                        {{ $a->typeLabel() }} &middot; {{ $a->subjects_count }} subject(s)
                                        @if ($a->subjects_count === 0)
                                            &middot; <span class="text-warning">no subjects yet</span>
                                        @endif
                                    </div>
                                </div>
                                <span class="db-meta">{{ $item['done'] }}/{{ $item['total'] }}</span>
                            </div>
                            <div class="db-bar mt-2"><span style="width: {{ $item['percent'] }}%"></span></div>
                        </li>
                    @empty
                        <li class="db-empty">Nothing being entered right now.</li>
                    @endforelse
                </ul>
            </div>
        </div>

        {{-- Waiting on you --}}
        <div class="col-lg-6">
            <div class="card db-card mb-3">
                <div class="card-header py-2">Waiting for verification</div>
                <ul class="list-group list-group-flush">
                    @forelse ($pendingVerify as $a)
                        <li class="list-group-item db-row d-flex justify-content-between">
                            <a href="{{ route('admin.assessment.show', $a->id) }}" class="text-decoration-none">{{ $a->name }}</a>
                            <span class="db-meta">
                                {{ $a->calculated_at?->diffForHumans() ?? '' }}
                            </span>
                        </li>
                    @empty
                        <li class="db-empty">Nothing awaiting verification.</li>
                    @endforelse
                </ul>
            </div>

            <div class="card db-card">
                <div class="card-header py-2">Waiting for approval / publication</div>
                <ul class="list-group list-group-flush">
                    @forelse ($pendingApprove as $a)
                        <li class="list-group-item db-row d-flex justify-content-between">
                            <a href="{{ route('admin.assessment.show', $a->id) }}" class="text-decoration-none">{{ $a->name }}</a>
                            <span class="db-meta">{{ $a->status->label() }}</span>
                        </li>
                    @empty
                        <li class="db-empty">Nothing awaiting approval.</li>
                    @endforelse
                </ul>
            </div>
        </div>

        {{-- Upcoming --}}
        <div class="col-lg-6">
            <div class="card db-card">
                <div class="card-header py-2">Upcoming</div>
                <ul class="list-group list-group-flush">
                    @forelse ($upcoming as $a)
                        <li class="list-group-item db-row d-flex justify-content-between">
                            <div>
                                <a href="{{ route('admin.assessment.show', $a->id) }}" class="text-decoration-none">{{ $a->name }}</a>
                                <div class="db-meta">{{ $a->typeLabel() }}</div>
                            </div>
                            <span class="db-meta">{{ bs_date($a->start_date, 'd M Y') }}</span>
                        </li>
                    @empty
                        <li class="db-empty">No scheduled assessments.</li>
                    @endforelse
                </ul>
            </div>
        </div>

        {{-- Published --}}
        <div class="col-lg-6">
            <div class="card db-card">
                <div class="card-header py-2">Recently published</div>
                <ul class="list-group list-group-flush">
                    @forelse ($published as $item)
                        @php $a = $item['assessment']; @endphp
                        <li class="list-group-item db-row">
                            <div class="d-flex justify-content-between">
                                <a href="{{ route('admin.assessment.show', $a->id) }}" class="fw-semibold text-decoration-none">
                                    {{ $a->name }}
                                </a>
                                <span class="db-meta">{{ bs_date($a->published_at, 'd M Y') }}</span>
                            </div>
                            <div class="db-meta">
                                {{ $item['students'] }} student(s)
                                @if ($item['average'] !== null)
                                    &middot; avg {{ round((float) $item['average'], 1) }}%
                                @endif
                                {{-- Pass rate only where a pass rule produced one.
                                     A marks-only school has no pass rate, and
                                     showing 0% or 100% would both be wrong. --}}
                                @if ($item['pass_rate'] !== null)
                                    &middot; pass {{ $item['pass_rate'] }}%
                                @else
                                    &middot; <span class="db-null">no pass/fail</span>
                                @endif
                            </div>
                        </li>
                    @empty
                        <li class="db-empty">Nothing published yet.</li>
                    @endforelse
                </ul>
            </div>
        </div>

        @if ($withheld->isNotEmpty())
            <div class="col-12">
                <div class="card db-card border-danger">
                    <div class="card-header py-2 text-danger">Withheld — needs resolution</div>
                    <ul class="list-group list-group-flush">
                        @foreach ($withheld as $a)
                            <li class="list-group-item db-row">
                                <a href="{{ route('admin.assessment.show', $a->id) }}" class="text-decoration-none">{{ $a->name }}</a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
