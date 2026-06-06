@extends('tenant.sms.layouts.app')
@section('content')
@php $sessionId = $sessionId ?? $currentAcademicSessionId; @endphp
<main class="app-main">
    <div class="app-content-header"><div class="container-fluid"><div class="row align-items-center py-1">
        <div class="col-sm-6"><h4 class="mb-0 fw-semibold"><i class="bi bi-building me-2 text-primary"></i>Revenue by Class</h4></div>
        <div class="col-sm-6 text-sm-end"><a href="{{ route('admin.finance.reports.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Reports</a></div>
    </div></div></div>
    <div class="app-content"><div class="container-fluid">
        @include('tenant.sms.admin.finance._alerts')
        <div class="card border-0 shadow-sm rounded-3 mb-3"><div class="card-body py-2">
            <form class="row g-2 align-items-end">
                <div class="col-auto"><label class="form-label mb-0 small fw-semibold">Session</label>
                    <select name="session_id" class="form-select form-select-sm"><option value="">All Sessions</option>
                        @foreach($sessions as $s)<option value="{{ $s->id }}" @selected(request('session_id') == $s->id)>{{ $s->name }}</option>@endforeach</select></div>
                <div class="col-auto"><label class="form-label mb-0 small fw-semibold">Fiscal Year</label>
                    <select name="fiscal_year_id" class="form-select form-select-sm"><option value="">All Years</option>
                        @foreach($fiscalYears as $fy)<option value="{{ $fy->id }}" @selected(request('fiscal_year_id') == $fy->id)>{{ $fy->name }}</option>@endforeach</select></div>
                <div class="col-auto"><button class="btn btn-sm btn-primary"><i class="bi bi-funnel me-1"></i>Generate</button></div>
            </form>
        </div></div>

        @if($data->isNotEmpty())
        @php $totals = ['billed' => $data->sum('total_billed'), 'collected' => $data->sum('total_collected'), 'discount' => $data->sum('total_discount'), 'outstanding' => $data->sum('total_outstanding')]; @endphp
        <div class="row g-2 mb-3">
            <div class="col-md-3"><div class="card border-0 shadow-sm rounded-3"><div class="card-body text-center py-2"><small class="text-muted">Total Billed</small><div class="fw-bold text-primary">Rs. {{ number_format($totals['billed'], 2) }}</div></div></div></div>
            <div class="col-md-3"><div class="card border-0 shadow-sm rounded-3"><div class="card-body text-center py-2"><small class="text-muted">Total Collected</small><div class="fw-bold text-success">Rs. {{ number_format($totals['collected'], 2) }}</div></div></div></div>
            <div class="col-md-3"><div class="card border-0 shadow-sm rounded-3"><div class="card-body text-center py-2"><small class="text-muted">Discounts Given</small><div class="fw-bold text-warning">Rs. {{ number_format($totals['discount'], 2) }}</div></div></div></div>
            <div class="col-md-3"><div class="card border-0 shadow-sm rounded-3"><div class="card-body text-center py-2"><small class="text-muted">Outstanding</small><div class="fw-bold text-danger">Rs. {{ number_format($totals['outstanding'], 2) }}</div></div></div></div>
        </div>
        <div class="card border-0 shadow-sm rounded-3"><div class="card-body p-0">
            <table class="table table-hover mb-0">
                <thead class="table-light"><tr><th>Class</th><th class="text-end">Invoices</th><th class="text-end">Billed</th><th class="text-end">Collected</th><th class="text-end">Discount</th><th class="text-end">Outstanding</th><th class="text-end">Collection %</th></tr></thead>
                <tbody>
                    @foreach($data as $row)
                    @php $rate = $row->total_billed > 0 ? round(($row->total_collected / $row->total_billed) * 100, 1) : 0; @endphp
                    <tr>
                        <td class="fw-semibold">{{ $row->class_name }}</td>
                        <td class="text-end">{{ number_format($row->invoice_count) }}</td>
                        <td class="text-end">Rs. {{ number_format($row->total_billed, 2) }}</td>
                        <td class="text-end text-success">Rs. {{ number_format($row->total_collected, 2) }}</td>
                        <td class="text-end text-warning">Rs. {{ number_format($row->total_discount, 2) }}</td>
                        <td class="text-end {{ $row->total_outstanding > 0 ? 'text-danger fw-semibold' : 'text-muted' }}">Rs. {{ number_format($row->total_outstanding, 2) }}</td>
                        <td class="text-end">
                            <div class="d-flex align-items-center justify-content-end gap-1">
                                <div class="progress" style="width:60px;height:6px"><div class="progress-bar bg-{{ $rate >= 80 ? 'success' : ($rate >= 50 ? 'warning' : 'danger') }}" style="width:{{ $rate }}%"></div></div>
                                <small>{{ $rate }}%</small>
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div></div>
        @else
        <div class="alert alert-info"><i class="bi bi-info-circle me-2"></i>No data. Select a session or fiscal year and click Generate.</div>
        @endif
    </div></div>
</main>
@endsection
