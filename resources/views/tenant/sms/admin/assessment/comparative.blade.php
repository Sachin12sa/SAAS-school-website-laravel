@extends('tenant.sms.layouts.app')

@section('style')
<style>
    .cp-row { font-size:.82rem; }
    .cp-meta { font-size:.7rem; color:var(--as-muted); }
    .cp-null { color:var(--as-faint); }
    .cp-up   { color:var(--as-pass); font-weight:700; }
    .cp-down { color:var(--as-fail); font-weight:700; }
    .cp-grid thead th { background:var(--as-sunken); font-size:.68rem; text-transform:uppercase; color:var(--as-sub); }
</style>
@endsection

@section('content')
<div class="container-fluid">

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            <h5 class="mb-0 fw-bold">Comparative Ledger</h5>
            <small class="text-muted">The same students across assessments — who is sliding while their marks still look acceptable.</small>
        </div>
        <a href="{{ route('admin.assessment.dashboard') }}" class="btn btn-sm btn-outline-secondary">Dashboard</a>
    </div>

    {{-- Pick the assessments to compare --}}
    <form method="GET" class="card card-body py-2 mb-3">
        <div class="d-flex flex-wrap gap-3 align-items-center">
            @forelse ($available as $option)
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="ids[]" value="{{ $option->id }}"
                           id="cmp{{ $option->id }}" @checked(in_array($option->id, $selected))>
                    <label class="form-check-label small" for="cmp{{ $option->id }}">
                        {{ $option->name }} <span class="cp-meta">({{ $option->status->label() }})</span>
                    </label>
                </div>
            @empty
                <span class="cp-meta">No calculated assessments to compare yet.</span>
            @endforelse
            @if ($available->isNotEmpty())
                <button class="btn btn-sm btn-primary">Compare</button>
            @endif
        </div>
    </form>

    @if ($assessments->isNotEmpty())
        <div class="card">
            <div class="table-responsive">
                <table class="table table-sm cp-grid mb-0">
                    <thead>
                        <tr>
                            <th>Student</th>
                            @foreach ($assessments as $a)
                                <th class="text-end">{{ $a->name }}</th>
                            @endforeach
                            <th class="text-end">Movement</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse ($rows as $row)
                        <tr class="cp-row">
                            <td>
                                {{ trim(($row['student']->name ?? 'Student').' '.($row['student']->last_name ?? '')) }}
                                <div class="cp-meta">Roll {{ $row['student']->roll_number ?? '—' }}</div>
                            </td>
                            @foreach ($row['series'] as $result)
                                <td class="text-end">
                                    @if ($result === null || $result->percentage === null)
                                        <span class="cp-null">—</span>
                                    @else
                                        {{ $result->percentage }}%
                                        <div class="cp-meta">
                                            {{ $result->grade }}
                                            @if ($result->rank) &middot; #{{ $result->rank }} @endif
                                        </div>
                                    @endif
                                </td>
                            @endforeach
                            <td class="text-end">
                                @if ($row['delta'] === null)
                                    <span class="cp-null">—</span>
                                @elseif ($row['delta'] > 0)
                                    <span class="cp-up">▲ {{ $row['delta'] }}</span>
                                @elseif ($row['delta'] < 0)
                                    <span class="cp-down">▼ {{ abs($row['delta']) }}</span>
                                @else
                                    <span class="cp-meta">0</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ 2 + $assessments->count() }}" class="text-center text-muted py-4">No shared students in the chosen assessments.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
@endsection
