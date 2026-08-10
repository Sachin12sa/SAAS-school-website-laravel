@extends('tenant.sms.layouts.app')

@section('style')
<style>
    .db-stat { border:1px solid #e2e8f0; border-radius:10px; padding:.75rem .9rem; background:#fff; height:100%; }
    .db-stat .n { font-size:1.5rem; font-weight:800; line-height:1; }
    .db-stat .l { font-size:.7rem; text-transform:uppercase; letter-spacing:.05em; color:#94a3b8; margin-top:.25rem; }
    .db-stat.is-action { border-color:#bfdbfe; background:#eff6ff; }
    .db-card .card-header { font-size:.78rem; font-weight:700; letter-spacing:.02em; }
    .db-row { font-size:.83rem; }
    .db-meta { font-size:.7rem; color:#94a3b8; }
    .db-bar { height:5px; border-radius:99px; background:#f1f5f9; overflow:hidden; }
    .db-bar span { display:block; height:100%; background:#22c55e; }
    .db-empty { font-size:.78rem; color:#94a3b8; padding:.9rem; text-align:center; }
    .db-null { color:#cbd5e1; }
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

    {{-- Counters. The two middle ones are work queues, so they are highlighted. --}}
    <div class="row g-2 mb-3">
        <div class="col-6 col-md">
            <div class="db-stat"><div class="n">{{ $c('draft') }}</div><div class="l">Draft</div></div>
        </div>
        <div class="col-6 col-md">
            <div class="db-stat {{ $c('calculated') ? 'is-action' : '' }}">
                <div class="n">{{ $c('calculated') }}</div><div class="l">Awaiting verification</div>
            </div>
        </div>
        <div class="col-6 col-md">
            <div class="db-stat {{ $c('verified') ? 'is-action' : '' }}">
                <div class="n">{{ $c('verified') }}</div><div class="l">Awaiting approval</div>
            </div>
        </div>
        <div class="col-6 col-md">
            <div class="db-stat"><div class="n">{{ $c('approved') }}</div><div class="l">Approved</div></div>
        </div>
        <div class="col-6 col-md">
            <div class="db-stat"><div class="n">{{ $c('published') }}</div><div class="l">Published</div></div>
        </div>
        <div class="col-6 col-md">
            <div class="db-stat"><div class="n">{{ $c('withheld') }}</div><div class="l">Withheld</div></div>
        </div>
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
                                        {{ $a->type->label() }} &middot; {{ $a->subjects_count }} subject(s)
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
                                <div class="db-meta">{{ $a->type->label() }}</div>
                            </div>
                            <span class="db-meta">{{ $a->start_date?->format('d M Y') }}</span>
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
                                <span class="db-meta">{{ $a->published_at?->format('d M Y') }}</span>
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
