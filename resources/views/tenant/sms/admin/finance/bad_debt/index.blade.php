@extends('tenant.sms.layouts.app')
@section('content')
<main class="app-main">
    <div class="app-content-header"><div class="container-fluid"><div class="row align-items-center py-1"><div class="col-sm-6"><h4 class="mb-0 fw-semibold"><i class="bi bi-x-circle-fill me-2 text-dark"></i>Bad Debt Ledger</h4></div><div class="col-sm-6 text-sm-end"><a href="{{ route('admin.finance.bad-debt.write-off-form') }}" class="btn btn-danger btn-sm"><i class="bi bi-x-circle me-1"></i>Write Off</a></div></div></div></div>
    <div class="app-content"><div class="container-fluid">
        @include('tenant.sms.admin.finance._alerts')

        <div class="row g-3 mb-3">
            <div class="col-md-4"><div class="card border-0 shadow-sm rounded-3"><div class="card-body text-center"><small class="text-muted">Total Written Off</small><div class="fs-5 fw-bold text-danger">Rs. {{ number_format($totalWrittenOff, 2) }}</div></div></div></div>
            <div class="col-md-4"><div class="card border-0 shadow-sm rounded-3"><div class="card-body text-center"><small class="text-muted">Total Recovered</small><div class="fs-5 fw-bold text-success">Rs. {{ number_format($totalRecovered, 2) }}</div></div></div></div>
            <div class="col-md-4"><div class="card border-0 shadow-sm rounded-3"><div class="card-body text-center"><small class="text-muted">Net Loss</small><div class="fs-5 fw-bold text-secondary">Rs. {{ number_format($totalWrittenOff - $totalRecovered, 2) }}</div></div></div></div>
        </div>

        <div class="card border-0 shadow-sm rounded-3"><div class="card-body p-0">
            <table class="table table-hover mb-0">
                <thead class="table-light"><tr><th>Student</th><th>Invoice</th><th>Write-off Date</th><th class="text-end">Written Off</th><th class="text-end">Recovered</th><th class="text-end">Remaining Loss</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody>
                    @forelse($records as $r)
                    <tr>
                        <td class="fw-semibold">{{ $r->student?->name }}<small class="text-muted d-block">{{ $r->student?->admission_number }}</small></td>
                        <td><a href="{{ route('admin.finance.invoices.show', $r->invoice) }}" class="text-decoration-none"><code>{{ $r->invoice?->invoice_no }}</code></a></td>
                        <td>{{ bs_date($r->write_off_date, 'd M Y') }}</td>
                        <td class="text-end text-danger fw-semibold">Rs. {{ number_format($r->written_off_amount, 2) }}</td>
                        <td class="text-end text-success">Rs. {{ number_format($r->recovered_amount, 2) }}</td>
                        <td class="text-end">Rs. {{ number_format($r->recoverable_amount, 2) }}</td>
                        <td><span class="badge bg-{{ $r->status==='fully_recovered' ? 'success' : ($r->status==='partially_recovered' ? 'warning text-dark' : 'danger') }}">{{ ucfirst(str_replace('_',' ',$r->status)) }}</span></td>
                        <td>
                            @if($r->recoverable_amount > 0)
                            <button class="btn btn-sm btn-outline-success" data-bs-toggle="modal" data-bs-target="#recoverModal{{ $r->id }}"><i class="bi bi-plus-circle"></i></button>
                            {{-- Recovery Modal --}}
                            <div class="modal fade" id="recoverModal{{ $r->id }}" tabindex="-1">
                                <div class="modal-dialog"><form action="{{ route('admin.finance.bad-debt.recover', $r) }}" method="POST">
                                    @csrf
                                    <div class="modal-content">
                                        <div class="modal-header"><h5 class="modal-title">Record Recovery</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                                        <div class="modal-body">
                                            <p class="text-muted small">Recoverable: Rs. {{ number_format($r->recoverable_amount, 2) }}</p>
                                            <div class="mb-3"><label class="form-label">Amount</label><input type="number" name="amount" class="form-control" step="0.01" max="{{ $r->recoverable_amount }}" required></div>
                                            <div class="mb-0"><label class="form-label">Payment Method</label><select name="payment_method_key" class="form-select"><option value="cash">Cash</option><option value="bank_transfer">Bank Transfer</option></select></div>
                                        </div>
                                        <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-success">Record Recovery</button></div>
                                    </div>
                                </form></div>
                            </div>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="8" class="text-center text-muted py-4">No bad debt records.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($records->hasPages())<div class="card-footer">{{ $records->links() }}</div>@endif
        </div>
    </div></div>
</main>
@endsection
