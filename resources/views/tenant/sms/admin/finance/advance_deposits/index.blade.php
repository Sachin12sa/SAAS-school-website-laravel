@extends('tenant.sms.layouts.app')
@section('content')
<main class="app-main">
    <div class="app-content-header">
        <div class="container-fluid">
            <div class="row align-items-center py-1">
                <div class="col-sm-6"><h4 class="mb-0 fw-semibold"><i class="bi bi-piggy-bank-fill me-2 text-info"></i>Advance Deposits</h4></div>
                <div class="col-sm-6 text-sm-end"><a href="{{ route('admin.finance.advance-deposits.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-circle me-1"></i>Record Deposit</a></div>
            </div>
        </div>
    </div>
    <div class="app-content">
        <div class="container-fluid">
            @include('tenant.sms.admin.finance._alerts')

            <div class="row g-3 mb-3">
                <div class="col-md-4"><div class="card border-0 shadow-sm rounded-3"><div class="card-body text-center"><small class="text-muted">Total Held (Available)</small><div class="fs-5 fw-bold text-info">Rs. {{ number_format($totalHeld, 2) }}</div></div></div></div>
            </div>

            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body p-0">
                    <table class="table table-hover mb-0">
                        <thead class="table-light"><tr><th>Student</th><th>Date</th><th>Deposited</th><th>Applied</th><th>Remaining</th><th>Method</th><th>Status</th><th></th></tr></thead>
                        <tbody>
                            @forelse($deposits as $d)
                            <tr>
                                <td class="fw-semibold">{{ $d->student?->name }}<small class="text-muted d-block">{{ $d->student?->admission_number }}</small></td>
                                <td>{{ bs_date($d->payment_date, 'd M Y') }}</td>
                                <td>Rs. {{ number_format($d->deposit_amount, 2) }}</td>
                                <td class="text-success">Rs. {{ number_format($d->applied_amount, 2) }}</td>
                                <td class="{{ $d->remaining_amount > 0 ? 'text-info fw-semibold' : 'text-muted' }}">Rs. {{ number_format($d->remaining_amount, 2) }}</td>
                                <td><span class="badge bg-light text-dark border">{{ ucfirst($d->payment_method_key) }}</span></td>
                                <td><span class="badge bg-{{ $d->status === 'held' ? 'info' : ($d->status === 'fully_applied' ? 'success' : 'warning text-dark') }}">{{ ucfirst(str_replace('_',' ',$d->status)) }}</span></td>
                                <td><a href="{{ route('admin.finance.advance-deposits.show', $d) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-eye"></i></a></td>
                            </tr>
                            @empty
                            <tr><td colspan="8" class="text-center text-muted py-4">No advance deposits recorded.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($deposits->hasPages())<div class="card-footer">{{ $deposits->links() }}</div>@endif
            </div>
        </div>
    </div>
</main>
@endsection
