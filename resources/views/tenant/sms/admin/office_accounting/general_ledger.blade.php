@extends('tenant.sms.layouts.app')
@section('content')
<main class="app-main">
    <div class="app-content-header"><div class="container-fluid"><div class="row align-items-center py-1">
        <div class="col"><h4 class="mb-0 fw-semibold"><i class="bi bi-journals me-2 text-dark"></i>General Ledger</h4><small class="text-muted">Every transaction from every module, consolidated</small></div>
        <div class="col-auto"><a href="{{ route('admin.office-accounting.command-center') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Command Center</a></div>
    </div></div></div>
    <div class="app-content"><div class="container-fluid">
        {{-- Filters --}}
        <div class="card border-0 shadow-sm rounded-3 mb-3"><div class="card-body py-2">
            <form method="GET" class="d-flex gap-2 align-items-end flex-wrap">
                <div><label class="small fw-semibold d-block mb-1">From</label><input type="date" name="from" value="{{ $from }}" class="form-control form-control-sm"></div>
                <div><label class="small fw-semibold d-block mb-1">To</label><input type="date" name="to" value="{{ $to }}" class="form-control form-control-sm"></div>
                <div><label class="small fw-semibold d-block mb-1">Direction</label>
                    <select name="direction" class="form-select form-select-sm">
                        <option value="">All</option>
                        <option value="in" @selected($direction==='in')>Money In</option>
                        <option value="out" @selected($direction==='out')>Money Out</option>
                    </select>
                </div>
                <button class="btn btn-primary btn-sm"><i class="bi bi-funnel me-1"></i>Filter</button>
            </form>
        </div></div>

        {{-- Totals --}}
        <div class="row g-2 mb-3">
            <div class="col-md-4"><div class="card border-0 shadow-sm rounded-3"><div class="card-body py-2 text-center"><small class="text-muted">Total In</small><div class="fw-bold text-success">Rs. {{ number_format($totalIn,2) }}</div></div></div></div>
            <div class="col-md-4"><div class="card border-0 shadow-sm rounded-3"><div class="card-body py-2 text-center"><small class="text-muted">Total Out</small><div class="fw-bold text-danger">Rs. {{ number_format($totalOut,2) }}</div></div></div></div>
            <div class="col-md-4"><div class="card border-0 shadow-sm rounded-3"><div class="card-body py-2 text-center"><small class="text-muted">Net</small><div class="fw-bold text-primary">Rs. {{ number_format($totalIn-$totalOut,2) }}</div></div></div></div>
        </div>

        <div class="card border-0 shadow-sm rounded-3">
            <div class="card-header bg-white border-0 py-2 px-3"><span class="small fw-semibold text-muted">{{ $rows->count() }} transaction(s)</span></div>
            <div class="table-responsive"><table class="table table-hover mb-0" style="font-size:.84rem">
                <thead class="table-light"><tr><th>Date</th><th>Source</th><th>Ref</th><th>Head</th><th>Account</th><th>Description</th><th class="text-end">In</th><th class="text-end">Out</th></tr></thead>
                <tbody>
                    @forelse($rows as $r)
                    <tr>
                        <td class="text-muted">{{ $r->date ? \Carbon\Carbon::parse($r->date)->format('d M Y') : '—' }}</td>
                        <td><span class="badge bg-{{ match($r->source){'Fee'=>'success','Office'=>'primary',default=>'secondary'} }}">{{ $r->source }}</span></td>
                        <td><code class="small">{{ $r->ref }}</code></td>
                        <td><small>{{ $r->head }}</small></td>
                        <td><small class="text-muted">{{ $r->account }}</small></td>
                        <td><small>{{ Str::limit($r->desc, 40) }}</small></td>
                        <td class="text-end {{ $r->in>0?'text-success fw-semibold':'text-muted' }}">{{ $r->in>0 ? 'Rs. '.number_format($r->in,2) : '—' }}</td>
                        <td class="text-end {{ $r->out>0?'text-danger fw-semibold':'text-muted' }}">{{ $r->out>0 ? 'Rs. '.number_format($r->out,2) : '—' }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="8" class="text-center text-muted py-4">No transactions found in this period.</td></tr>
                    @endforelse
                </tbody>
            </table></div>
        </div>
    </div></div>
</main>
@endsection
