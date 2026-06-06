@extends('tenant.sms.layouts.app')
@section('content')
<main class="app-main">
    <div class="app-content-header"><div class="container-fluid"><div class="row align-items-center py-1">
        <div class="col">
            <h4 class="mb-0 fw-semibold"><i class="bi bi-wallet-fill me-2 text-primary"></i>Cash &amp; Bank Position</h4>
            <small class="text-muted">Each real account's ledger balance reconciled to its cash book — verify against your bank statements</small>
        </div>
        <div class="col-auto d-flex gap-2">
            <a href="{{ route('admin.office-accounting.accounts') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-gear me-1"></i>Manage Accounts</a>
            <a href="{{ route('admin.office-accounting.command-center') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Command Center</a>
            <button onclick="window.print()" class="btn btn-outline-dark btn-sm"><i class="bi bi-printer"></i></button>
        </div>
    </div></div></div>

    <div class="app-content"><div class="container-fluid">
        @if($position['totals']['reconciled'])
            <div class="alert alert-success py-2 d-flex align-items-center"><i class="bi bi-check-circle-fill me-2"></i><strong>All accounts reconciled.</strong>&nbsp;Ledger balances match the cash book.</div>
        @else
            <div class="alert alert-warning py-2 d-flex align-items-center"><i class="bi bi-exclamation-triangle-fill me-2"></i>Some accounts have a variance between the ledger and the cash book — review the highlighted rows.</div>
        @endif

        <div class="card border-0 shadow-sm rounded-3">
            <div class="card-header bg-white border-0 py-2 px-3" style="border-bottom:1px solid #f1f5f9!important">
                <h6 class="mb-0 fw-bold">Account-wise Position</h6>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0" style="font-size:.88rem">
                    <thead class="table-light">
                        <tr>
                            <th>Account</th>
                            <th>GL Code</th>
                            <th class="text-end text-success">Money In</th>
                            <th class="text-end text-danger">Money Out</th>
                            <th class="text-end">Ledger Balance</th>
                            <th class="text-end">Cash Book</th>
                            <th class="text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($position['accounts'] as $a)
                        <tr class="{{ $a['reconciled'] ? '' : 'table-warning' }}">
                            <td class="fw-semibold">{{ $a['name'] }}@if($a['account_no'])<small class="text-muted d-block">A/C {{ $a['account_no'] }}</small>@endif</td>
                            <td><span class="badge bg-light text-dark border">{{ $a['gl_code'] ?? '—' }}</span></td>
                            <td class="text-end text-success">Rs. {{ number_format($a['in'], 2) }}</td>
                            <td class="text-end text-danger">Rs. {{ number_format($a['out'], 2) }}</td>
                            <td class="text-end fw-bold">Rs. {{ number_format($a['gl_balance'], 2) }}</td>
                            <td class="text-end">Rs. {{ number_format($a['book_balance'], 2) }}</td>
                            <td class="text-center">
                                @if($a['reconciled'])
                                    <span class="badge bg-success"><i class="bi bi-check"></i> OK</span>
                                @else
                                    <span class="badge bg-warning text-dark" title="Variance">Δ Rs. {{ number_format(abs($a['variance']), 2) }}</span>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">No cash/bank accounts set up yet. <a href="{{ route('admin.office-accounting.accounts') }}">Add one →</a></td></tr>
                        @endforelse
                    </tbody>
                    @if(count($position['accounts']))
                    <tfoot class="table-light">
                        <tr class="fw-bold">
                            <td colspan="4" class="text-end">Total</td>
                            <td class="text-end text-primary">Rs. {{ number_format($position['totals']['gl_balance'], 2) }}</td>
                            <td class="text-end">Rs. {{ number_format($position['totals']['book_balance'], 2) }}</td>
                            <td class="text-center">{!! $position['totals']['reconciled'] ? '<span class="badge bg-success">Reconciled</span>' : '<span class="badge bg-warning text-dark">Variance</span>' !!}</td>
                        </tr>
                    </tfoot>
                    @endif
                </table>
            </div>
        </div>

        <div class="alert alert-light border small mt-3 mb-0">
            <i class="bi bi-info-circle me-1 text-primary"></i>
            <strong>Ledger Balance</strong> = money in − money out from the General Ledger (fees, salaries, office, inventory).
            <strong>Cash Book</strong> = the running balance recorded on the account.
            They should match; a variance points to a transaction recorded in one place but not the other.
        </div>
    </div></div>
</main>
@endsection
