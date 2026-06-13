@extends('tenant.sms.layouts.app')
@section('content')
<main class="app-main">
    <div class="app-content-header"><div class="container-fluid"><div class="row align-items-center py-1">
        <div class="col">
            <h4 class="mb-0 fw-semibold"><i class="bi bi-bank2 me-2 text-primary"></i>Balance Sheet</h4>
            <small class="text-muted">Assets = Liabilities + Equity · as of {{ bs_date(now(), 'd M Y') }}</small>
        </div>
        <div class="col-auto d-flex gap-2">
            <a href="{{ route('admin.office-accounting.command-center') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Command Center</a>
            <button onclick="window.print()" class="btn btn-outline-dark btn-sm"><i class="bi bi-printer"></i></button>
        </div>
    </div></div></div>

    <div class="app-content"><div class="container-fluid">

        @if($bs['balanced'])
            <div class="alert alert-success py-2 d-flex align-items-center"><i class="bi bi-check-circle-fill me-2"></i><strong>Balanced.</strong>&nbsp;Assets equal Liabilities + Equity — the books are in order.</div>
        @else
            <div class="alert alert-warning py-2 d-flex align-items-center"><i class="bi bi-exclamation-triangle-fill me-2"></i>Out of balance by Rs. {{ number_format(abs($bs['total_assets'] - ($bs['total_liabilities']+$bs['total_equity'])),2) }} — some opening balances may be unposted.</div>
        @endif

        <div class="row g-3">
            {{-- ASSETS --}}
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm rounded-3 h-100">
                    <div class="card-header bg-primary bg-opacity-10 border-0"><h6 class="mb-0 fw-bold text-primary"><i class="bi bi-wallet2 me-1"></i>Assets</h6></div>
                    <div class="card-body p-0"><table class="table table-sm mb-0">
                        <tbody>
                            @forelse($bs['assets'] as $a)
                            <tr><td><small class="text-muted">{{ $a['code'] }}</small> {{ $a['name'] }}</td><td class="text-end fw-semibold">Rs. {{ number_format($a['balance'],2) }}</td></tr>
                            @empty<tr><td colspan="2" class="text-center text-muted py-3">No asset balances.</td></tr>@endforelse
                        </tbody>
                        <tfoot class="table-light"><tr class="fw-bold"><td>Total Assets</td><td class="text-end text-primary">Rs. {{ number_format($bs['total_assets'],2) }}</td></tr></tfoot>
                    </table></div>
                </div>
            </div>

            {{-- LIABILITIES + EQUITY --}}
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm rounded-3 mb-3">
                    <div class="card-header bg-danger bg-opacity-10 border-0"><h6 class="mb-0 fw-bold text-danger"><i class="bi bi-credit-card me-1"></i>Liabilities</h6></div>
                    <div class="card-body p-0"><table class="table table-sm mb-0">
                        <tbody>
                            @forelse($bs['liabilities'] as $l)
                            <tr><td><small class="text-muted">{{ $l['code'] }}</small> {{ $l['name'] }}</td><td class="text-end fw-semibold">Rs. {{ number_format($l['balance'],2) }}</td></tr>
                            @empty<tr><td colspan="2" class="text-center text-muted py-3">No liabilities.</td></tr>@endforelse
                        </tbody>
                        <tfoot class="table-light"><tr class="fw-bold"><td>Total Liabilities</td><td class="text-end text-danger">Rs. {{ number_format($bs['total_liabilities'],2) }}</td></tr></tfoot>
                    </table></div>
                </div>
                <div class="card border-0 shadow-sm rounded-3">
                    <div class="card-header bg-success bg-opacity-10 border-0"><h6 class="mb-0 fw-bold text-success"><i class="bi bi-graph-up me-1"></i>Equity</h6></div>
                    <div class="card-body p-0"><table class="table table-sm mb-0">
                        <tbody>
                            @forelse($bs['equity'] as $e)
                            <tr><td><small class="text-muted">{{ $e['code'] }}</small> {{ $e['name'] }}</td><td class="text-end fw-semibold {{ $e['balance']<0?'text-danger':'' }}">Rs. {{ number_format($e['balance'],2) }}</td></tr>
                            @empty<tr><td colspan="2" class="text-center text-muted py-3">No equity.</td></tr>@endforelse
                        </tbody>
                        <tfoot class="table-light"><tr class="fw-bold"><td>Total Equity</td><td class="text-end text-success">Rs. {{ number_format($bs['total_equity'],2) }}</td></tr></tfoot>
                    </table></div>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm rounded-3 mt-3"><div class="card-body d-flex justify-content-between align-items-center">
            <h6 class="mb-0 fw-bold">Liabilities + Equity</h6>
            <h5 class="mb-0 fw-bold text-dark">Rs. {{ number_format($bs['total_liabilities'] + $bs['total_equity'],2) }}</h5>
        </div></div>
    </div></div>
</main>
@endsection
