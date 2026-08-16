@extends('tenant.sms.layouts.app')

@section('style')
<style>
    .rt-row { font-size:.84rem; }
    .rt-meta { font-size:.7rem; color:var(--as-muted); }
    .rt-badge { font-size:.62rem; font-weight:700; padding:.1rem .45rem; border-radius:999px; background:var(--as-warn-bg); color:var(--as-warn); }
    .rt-fail { color:var(--as-fail); }
</style>
@endsection

@section('content')
<div class="container-fluid">

    @if (session('success')) <div class="alert alert-success py-2">{{ session('success') }}</div> @endif
    @if (session('error'))   <div class="alert alert-danger py-2">{{ session('error') }}</div>   @endif

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            <h5 class="mb-0 fw-bold">Supplementary &amp; Improvement</h5>
            <div class="rt-meta">
                {{ $assessment->name }}
                @if ($parent) — a {{ $assessment->retake_kind }} of “{{ $parent->name }}” @endif
            </div>
        </div>
        <a href="{{ route('admin.assessment.show', $assessment->id) }}" class="btn btn-sm btn-outline-secondary">Back</a>
    </div>

    @if ($assessment->isRetake())
        {{-- This IS a retake: show who needs it and the reconcile action. --}}
        <div class="card mb-3">
            <div class="card-header py-2 fw-semibold small">
                Students eligible
                <span class="rt-meta fw-normal">
                    — {{ $assessment->retake_kind === 'improvement' ? 'passed the original' : 'failed the original, and only the subjects they failed' }}
                </span>
            </div>
            <div class="table-responsive">
                <table class="table table-sm mb-0 rt-row">
                    <thead class="table-light">
                        <tr><th>Student</th><th>Original</th><th>Subjects to resit</th></tr>
                    </thead>
                    <tbody>
                    @forelse ($eligible as $row)
                        <tr>
                            <td>
                                {{ trim(($row['student']->name ?? '').' '.($row['student']->last_name ?? '')) }}
                                <div class="rt-meta">Roll {{ $row['student']->roll_number ?? '—' }}</div>
                            </td>
                            <td class="{{ $row['original']->is_pass === false ? 'rt-fail' : '' }}">
                                {{ $row['original']->percentage !== null ? $row['original']->percentage.'%' : '—' }}
                                <span class="rt-meta">{{ $row['original']->grade }}</span>
                            </td>
                            <td class="rt-meta">
                                {{ $row['subjects']->map(fn ($s) => $s->subject->name ?? ('Subject #'.$s->subject_id))->implode(' · ') ?: 'all subjects' }}
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="text-center text-muted py-4">Nobody is eligible — the original had no matching results.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if ($canReconcile)
            <div class="card">
                <div class="card-body">
                    <div class="fw-semibold small mb-1">Reconcile against the original</div>
                    <div class="rt-meta mb-2">
                        Policy: <strong>{{ $policies[$assessment->retake_policy] ?? $assessment->retake_policy }}</strong>.
                        The original sitting is marked superseded and stays on the transcript — nothing is deleted.
                        Publish this retake first.
                    </div>
                    <form method="POST" action="{{ route('admin.assessment.retake.reconcile', $assessment->id) }}"
                          onsubmit="return confirm('Reconcile this retake against the original sitting?');">
                        @csrf
                        <button class="btn btn-sm btn-warning">Reconcile results</button>
                    </form>
                </div>
            </div>
        @endif
    @else
        {{-- A first sitting: offer to create a retake from it. --}}
        @if ($retakes->isNotEmpty())
            <div class="card mb-3">
                <div class="card-header py-2 fw-semibold small">Existing retakes</div>
                <ul class="list-group list-group-flush">
                    @foreach ($retakes as $retake)
                        <li class="list-group-item rt-row d-flex justify-content-between">
                            <a href="{{ route('admin.assessment.show', $retake->id) }}" class="text-decoration-none">
                                {{ $retake->name }}
                            </a>
                            <span>
                                <span class="rt-badge">{{ strtoupper($retake->retake_kind) }}</span>
                                <span class="rt-meta">{{ $retake->status->label() }}</span>
                            </span>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($canManage)
            <div class="card">
                <div class="card-header py-2 fw-semibold small">Create a retake sitting</div>
                <div class="card-body">
                    @unless ($assessment->isPublished())
                        <div class="rt-meta mb-2">
                            Publish this assessment first — a retake follows a published result.
                        </div>
                    @endunless
                    <form method="POST" action="{{ route('admin.assessment.retake.store', $assessment->id) }}">
                        @csrf
                        <div class="row g-2 align-items-end">
                            <div class="col-md-4">
                                <label class="form-label small mb-1">Kind</label>
                                <select name="kind" class="form-select form-select-sm">
                                    @foreach ($kinds as $value => $label)
                                        <option value="{{ $value }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small mb-1">How it supersedes</label>
                                <select name="policy" class="form-select form-select-sm">
                                    <option value="">Default for the kind</option>
                                    @foreach ($policies as $value => $label)
                                        <option value="{{ $value }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <button class="btn btn-sm btn-primary w-100" @disabled(! $assessment->isPublished())>
                                    Create retake
                                </button>
                            </div>
                        </div>
                        <div class="rt-meta mt-2">
                            It inherits the same subjects, components and result rules — a resit graded
                            differently from the paper it repeats would be indefensible. Ranking is not
                            inherited: ranking a handful of resitting students is meaningless.
                        </div>
                    </form>
                </div>
            </div>
        @endif
    @endif
</div>
@endsection
