@extends('tenant.sms.layouts.app')
@section('content')
@php $sessionId = $sessionId ?? $currentAcademicSessionId; @endphp
<main class="app-main">
    <div class="app-content-header"><div class="container-fluid"><div class="row align-items-center py-1">
        <div class="col-sm-6"><h4 class="mb-0 fw-semibold"><i class="bi bi-tags-fill me-2 text-info"></i>Revenue by Fee Category</h4></div>
        <div class="col-sm-6 text-sm-end"><a href="{{ route('admin.finance.reports.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Reports</a></div>
    </div></div></div>
    <div class="app-content"><div class="container-fluid">
        <div class="card border-0 shadow-sm rounded-3 mb-3"><div class="card-body py-2">
            <form class="row g-2 align-items-end">
                <div class="col-auto"><label class="form-label mb-0 small fw-semibold">Session</label>
                    <select name="session_id" class="form-select form-select-sm"><option value="">All Sessions</option>
                        @foreach($sessions as $s)<option value="{{ $s->id }}" @selected(request('session_id') == $s->id)>{{ $s->name }}</option>@endforeach</select></div>
                <div class="col-auto"><button class="btn btn-sm btn-primary"><i class="bi bi-funnel me-1"></i>Generate</button></div>
            </form>
        </div></div>

        <div class="card border-0 shadow-sm rounded-3"><div class="card-body p-0">
            <table class="table table-hover mb-0">
                <thead class="table-light"><tr><th>Fee Category</th><th class="text-end">Invoices</th><th class="text-end">Total Billed</th><th class="text-end">Discounts</th><th>Share</th></tr></thead>
                <tbody>
                    @php $grandTotal = $data->sum('total_billed'); @endphp
                    @forelse($data as $row)
                    @php $share = $grandTotal > 0 ? round(($row->total_billed / $grandTotal) * 100, 1) : 0; @endphp
                    <tr>
                        <td class="fw-semibold text-capitalize">{{ str_replace('_', ' ', $row->category) }}</td>
                        <td class="text-end">{{ number_format($row->invoice_count) }}</td>
                        <td class="text-end fw-semibold">Rs. {{ number_format($row->total_billed, 2) }}</td>
                        <td class="text-end text-warning">Rs. {{ number_format($row->total_discount, 2) }}</td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <div class="progress flex-grow-1" style="height:8px"><div class="progress-bar bg-info" style="width:{{ $share }}%"></div></div>
                                <small class="text-muted">{{ $share }}%</small>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="5" class="text-center text-muted py-4">No data. Publish invoices to generate revenue data.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div></div>
    </div></div>
</main>
@endsection
