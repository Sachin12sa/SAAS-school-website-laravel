@extends('tenant.sms.layouts.app')
@section('content')
<main class="app-main">
    <div class="app-content-header"><div class="container-fluid"><div class="row align-items-center py-1"><div class="col-sm-6"><h4 class="mb-0 fw-semibold"><i class="bi bi-file-minus-fill me-2 text-danger"></i>Credit Notes</h4></div><div class="col-sm-6 text-sm-end"><a href="{{ route('admin.finance.credit-notes.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-circle me-1"></i>New Credit Note</a></div></div></div></div>
    <div class="app-content"><div class="container-fluid">
        @include('tenant.sms.admin.finance._alerts')
        <div class="card border-0 shadow-sm rounded-3"><div class="card-body p-0">
            <table class="table table-hover mb-0">
                <thead class="table-light"><tr><th>CN #</th><th>Student</th><th>Invoice</th><th>Type</th><th class="text-end">Amount</th><th>Status</th><th>Created</th><th>Actions</th></tr></thead>
                <tbody>
                    @forelse($creditNotes as $cn)
                    <tr>
                        <td><code>{{ $cn->credit_note_no }}</code></td>
                        <td class="fw-semibold">{{ $cn->student?->name }}</td>
                        <td><code>{{ $cn->invoice?->invoice_no }}</code></td>
                        <td><span class="badge bg-secondary">{{ ucfirst($cn->type) }}</span></td>
                        <td class="text-end text-danger fw-semibold">Rs. {{ number_format($cn->amount, 2) }}</td>
                        <td><span class="badge bg-{{ $cn->status==='applied' ? 'success' : ($cn->status==='approved' ? 'info' : 'warning text-dark') }}">{{ ucfirst($cn->status) }}</span></td>
                        <td class="text-muted small">{{ bs_date($cn->created_at, 'd M Y') }}</td>
                        <td>
                            @if($cn->isDraft())
                            <form action="{{ route('admin.finance.credit-notes.approve', $cn) }}" method="POST" class="d-inline" onsubmit="return confirm('Approve and apply this credit note?')">
                                @csrf
                                <button class="btn btn-sm btn-outline-success"><i class="bi bi-check-circle"></i> Approve</button>
                            </form>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="8" class="text-center text-muted py-4">No credit notes issued.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($creditNotes->hasPages())<div class="card-footer">{{ $creditNotes->links() }}</div>@endif
        </div>
    </div></div>
</main>
@endsection
