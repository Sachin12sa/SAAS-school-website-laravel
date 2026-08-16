@extends('tenant.sms.layouts.app')

{{--
    The correction queue.

    A worklist, not an archive: anything still pending sorts to the top, and
    every row carries the whole story — which mark, what it is now, what is
    being asked for, and why — so a reviewer can decide without opening the
    marks grid to go and look.
--}}

@section('style')
<style>
    .cr-card    { border:1px solid var(--as-border); border-radius:10px; background:var(--as-card); margin-bottom:.6rem; }
    .cr-meta    { font-size:.72rem; color:var(--as-muted); }
    .cr-change  { font-family:ui-monospace, SFMono-Regular, Menlo, monospace; font-size:.9rem; font-weight:700; }
    .cr-reason  { font-size:.83rem; color:var(--as-text); font-style:italic; }
    .cr-pending { border-left:3px solid var(--as-warn); }
    .cr-done    { opacity:.7; }
    .cr-pill    { font-size:.68rem; padding:.12rem .45rem; border-radius:5px; font-weight:700; letter-spacing:.02em; }
</style>
@endsection

@section('content')
<main class="app-main">
    <div class="app-content-header">
        <div class="container-fluid">
            <div class="row align-items-center mb-4">
                <div class="col-sm-8">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-3 bg-warning bg-opacity-10 text-warning d-flex align-items-center justify-content-center flex-shrink-0"
                             style="width:46px;height:46px;font-size:1.4rem;">
                            <i class="bi bi-pencil-square"></i>
                        </div>
                        <div>
                            <h4 class="mb-0 fw-semibold vs-page-title">Correction Requests</h4>
                            <span class="text-muted small">
                                Marks questioned after entry closed &middot;
                                {{ $pending }} waiting for review
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="app-content">
        <div class="container-fluid">

            @if (session('success')) <div class="alert alert-success py-2">{{ session('success') }}</div> @endif
            @if (session('error'))   <div class="alert alert-danger py-2">{{ session('error') }}</div>   @endif

            <form method="GET" class="d-flex flex-wrap gap-2 mb-3">
                <select name="status" class="form-select form-select-sm" style="max-width:170px" onchange="this.form.submit()">
                    <option value="">All requests</option>
                    @foreach (['pending' => 'Waiting', 'approved' => 'Approved', 'rejected' => 'Rejected'] as $v => $l)
                        <option value="{{ $v }}" @selected(($filters['status'] ?? '') === $v)>{{ $l }}</option>
                    @endforeach
                </select>
                <select name="assessment" class="form-select form-select-sm" style="max-width:240px" onchange="this.form.submit()">
                    <option value="">All assessments</option>
                    @foreach ($assessments as $a)
                        <option value="{{ $a->id }}" @selected((int) ($filters['assessment'] ?? 0) === (int) $a->id)>{{ $a->name }}</option>
                    @endforeach
                </select>
            </form>

            @forelse ($corrections as $c)
                <div class="cr-card {{ $c->isPending() ? 'cr-pending' : 'cr-done' }}">
                    <div class="card-body py-2">
                        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
                            <div class="flex-grow-1">
                                <div class="d-flex flex-wrap align-items-center gap-2">
                                    <span class="fw-semibold">
                                        {{ trim(($c->student->name ?? 'Student').' '.($c->student->last_name ?? '')) }}
                                    </span>
                                    <span class="cr-meta">
                                        {{ $c->student->admission_number ?? '' }}
                                        @if ($c->student?->roll_number) &middot; roll {{ $c->student->roll_number }} @endif
                                    </span>
                                    @if ($c->isPending())
                                        <span class="cr-pill bg-warning-subtle text-warning-emphasis">WAITING</span>
                                    @elseif ($c->status === \App\Models\Assessment\ResultCorrection::STATUS_APPROVED)
                                        <span class="cr-pill bg-success-subtle text-success-emphasis">APPLIED</span>
                                    @else
                                        <span class="cr-pill bg-danger-subtle text-danger-emphasis">REJECTED</span>
                                    @endif
                                </div>

                                <div class="cr-meta">
                                    {{ $c->assessment->name ?? 'Assessment' }} &middot;
                                    {{ $c->subject->subject->name ?? 'Subject' }}
                                    @if ($c->component) &middot; {{ $c->component->name }} @endif
                                </div>

                                {{-- The change itself, spelled out. A reviewer
                                     should not have to open the grid to see
                                     what is being asked. --}}
                                <div class="cr-change mt-1">{{ $c->summary() }}</div>

                                <div class="cr-reason mt-1">“{{ $c->reason }}”</div>

                                <div class="cr-meta mt-1">
                                    asked by {{ trim(($c->requester->name ?? 'Someone').' '.($c->requester->last_name ?? '')) }}
                                    &middot; @bsDate($c->created_at, 'd M Y')
                                    @if (! $c->isPending())
                                        <br>reviewed by {{ trim(($c->reviewer->name ?? 'Someone').' '.($c->reviewer->last_name ?? '')) }}
                                        &middot; @bsDate($c->reviewed_at, 'd M Y')
                                        @if ($c->review_note) — “{{ $c->review_note }}” @endif
                                    @endif
                                </div>
                            </div>

                            @if ($c->isPending() && $canReview)
                                <div class="d-flex flex-column gap-1 flex-shrink-0" style="min-width:180px">
                                    {{-- Approving APPLIES the mark and re-freezes a
                                         published result, so it says so. --}}
                                    <form method="POST" action="{{ route('admin.assessment.corrections.approve', $c->id) }}"
                                          onsubmit="return confirm('Apply this mark? A published result will be recalculated and re-issued.');">
                                        @csrf
                                        <button class="btn btn-sm btn-success w-100">
                                            <i class="bi bi-check2 me-1"></i>Approve &amp; apply
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.assessment.corrections.reject', $c->id) }}">
                                        @csrf
                                        <input type="text" name="review_note" class="form-control form-control-sm mb-1"
                                               placeholder="Why not?" required minlength="5">
                                        <button class="btn btn-sm btn-outline-danger w-100">Reject</button>
                                    </form>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                <div class="cr-card">
                    <div class="card-body text-center text-muted py-4 small">
                        Nothing here. Corrections appear when a teacher questions a mark after entry has closed.
                    </div>
                </div>
            @endforelse

            {{ $corrections->links() }}

        </div>
    </div>
</main>
@endsection
