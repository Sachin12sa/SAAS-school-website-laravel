@extends('tenant.sms.layouts.app')
@section('content')
<main class="app-main">
    <div class="app-content-header"><div class="container-fluid"><div class="row align-items-center py-1"><div class="col-sm-6"><h4 class="mb-0 fw-semibold"><i class="bi bi-file-plus-fill me-2 text-warning"></i>Debit Notes</h4></div><div class="col-sm-6 text-sm-end"><a href="{{ route('admin.finance.debit-notes.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-circle me-1"></i>New Debit Note</a></div></div></div></div>
    <div class="app-content"><div class="container-fluid">
        @include('tenant.sms.admin.finance._alerts')
        <div class="card border-0 shadow-sm rounded-3"><div class="card-body p-0">
            <table class="table table-hover mb-0">
                <thead class="table-light"><tr><th>DN #</th><th>Student</th><th>Invoice</th><th>Description</th><th class="text-end">Amount</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody>
                    @forelse($debitNotes as $dn)
                    <tr>
                        <td><code>{{ $dn->debit_note_no }}</code></td>
                        <td class="fw-semibold">{{ $dn->student?->name }}</td>
                        <td><code>{{ $dn->invoice?->invoice_no }}</code></td>
                        <td>{{ $dn->description }}</td>
                        <td class="text-end text-warning fw-semibold">Rs. {{ number_format($dn->amount, 2) }}</td>
                        <td><span class="badge bg-{{ $dn->status==='applied' ? 'success' : ($dn->status==='approved' ? 'info' : 'warning text-dark') }}">{{ ucfirst($dn->status) }}</span></td>
                        <td>
                            @if($dn->isDraft())
                            <form action="{{ route('admin.finance.debit-notes.approve', $dn) }}" method="POST" class="d-inline" onsubmit="return confirm('Approve and apply this debit note to the invoice?')">
                                @csrf
                                <button class="btn btn-sm btn-outline-success"><i class="bi bi-check-circle"></i> Approve</button>
                            </form>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">No debit notes issued.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($debitNotes->hasPages())<div class="card-footer">{{ $debitNotes->links() }}</div>@endif
        </div>
    </div></div>
</main>
@endsection
