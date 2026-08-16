@extends('tenant.sms.layouts.app')

@section('style')
<style>
    .sr-row { font-size:.84rem; }
    .sr-meta { font-size:.7rem; color:var(--as-muted); }
    .sr-base { background:var(--as-info-bg); }
    .sr-badge { font-size:.62rem; font-weight:700; padding:.1rem .45rem; border-radius:999px; background:var(--as-info-bg); color:var(--as-info); }
    .sr-warn { font-size:.72rem; color:var(--as-warn); }
    .sr-form .form-label { font-size:.7rem; margin-bottom:.15rem; color:var(--as-sub); }
</style>
@endsection

@section('content')
<div class="container-fluid">

    @if (session('success')) <div class="alert alert-success py-2">{{ session('success') }}</div> @endif
    @if (session('error'))   <div class="alert alert-danger py-2">{{ session('error') }}</div>   @endif

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            <h5 class="mb-0 fw-bold">Combined Assessment Sources</h5>
            <div class="sr-meta">{{ $assessment->name }} — this assessment has no marks of its own; it folds the results below.</div>
        </div>
        <a href="{{ route('admin.assessment.show', $assessment->id) }}" class="btn btn-sm btn-outline-secondary">Back</a>
    </div>

    <form method="POST" action="{{ route('admin.assessment.sources.update', $assessment->id) }}">
        @csrf @method('PUT')

        <div class="card mb-3">
            <div class="card-body py-2">
                <div class="row g-2 align-items-end">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold mb-1">Combination method</label>
                        <select name="combination_method" class="form-select form-select-sm" @disabled(! $canManage)>
                            @foreach ($methods as $value => $label)
                                <option value="{{ $value }}" @selected(($assessment->combination_method ?? 'weighted') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6 sr-meta">
                        Weights are read only by the <strong>weighted</strong> method. Every method works on each
                        source's percentage, so papers with different full marks combine sensibly.
                    </div>
                </div>
            </div>
        </div>

        <div class="card mb-3">
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0 sr-row">
                    <thead class="table-light">
                        <tr><th>Source assessment</th><th>Status</th><th style="width:140px">Weight</th><th class="text-end">&nbsp;</th></tr>
                    </thead>
                    <tbody>
                    @forelse ($sources as $source)
                        <tr class="{{ $source->is_base ? 'sr-base' : '' }}">
                            <td>
                                {{ $source->sourceAssessment->name ?? '—' }}
                                @if ($source->is_base) <span class="sr-badge">BASE</span> @endif
                            </td>
                            <td class="sr-meta">{{ $source->sourceAssessment?->status?->label() }}</td>
                            <td>
                                <input type="number" step="0.01" min="0" class="form-control form-control-sm"
                                       name="weights[{{ $source->id }}]" value="{{ $source->weight }}"
                                       placeholder="—" @disabled(! $canManage)>
                            </td>
                            <td class="text-end">
                                @if ($canManage)
                                    <button form="rm{{ $source->id }}" class="btn btn-sm btn-link text-danger p-0 sr-meta">remove</button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted py-4">No sources yet — add the first one below.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if ($canManage && $sources->isNotEmpty())
            <div class="d-flex align-items-center gap-3 mb-3">
                <button class="btn btn-sm btn-primary">Save combination</button>
                @if (($assessment->combination_method ?? 'weighted') === 'weighted' && $totalWeight > 0 && abs($totalWeight - 100) > 0.01)
                    <span class="sr-warn">
                        Weights total {{ rtrim(rtrim(number_format($totalWeight, 2), '0'), '.') }}, not 100 —
                        allowed, but the result is a weighted mean rather than a percentage split.
                    </span>
                @endif
            </div>
        @endif
    </form>

    {{-- Remove forms live outside the weights form so they do not nest. --}}
    @foreach ($sources as $source)
        <form id="rm{{ $source->id }}" method="POST" class="d-none"
              action="{{ route('admin.assessment.sources.destroy', [$assessment->id, $source->id]) }}"
              onsubmit="return confirm('Remove this source?');">
            @csrf @method('DELETE')
        </form>
    @endforeach

    @if ($canManage)
        <div class="card sr-form">
            <div class="card-header py-2 fw-semibold small">Add a source</div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.assessment.sources.store', $assessment->id) }}">
                    @csrf
                    <div class="row g-2 align-items-end">
                        <div class="col-md-5">
                            <label class="form-label">Assessment</label>
                            <select name="source_assessment_id" class="form-select form-select-sm" required>
                                <option value="">— choose —</option>
                                @forelse ($available as $option)
                                    <option value="{{ $option->id }}">{{ $option->name }} ({{ $option->status->label() }})</option>
                                @empty
                                    <option value="" disabled>No eligible assessments</option>
                                @endforelse
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Weight <span class="text-muted">(weighted only)</span></label>
                            <input type="number" step="0.01" min="0" name="weight" class="form-control form-control-sm" placeholder="optional">
                        </div>
                        <div class="col-md-2">
                            <div class="form-check">
                                <input type="hidden" name="is_base" value="0">
                                <input class="form-check-input" type="checkbox" name="is_base" value="1" id="isBase">
                                <label class="form-check-label small" for="isBase">Base exam</label>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <button class="btn btn-sm btn-primary w-100">Add source</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
@endsection
