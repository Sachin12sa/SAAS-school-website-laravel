@extends('tenant.sms.layouts.app')
@section('content')
<main class="app-main">
    <div class="app-content-header"><div class="container-fluid"><div class="row align-items-center py-1">
        <div class="col-sm-6"><h4 class="mb-0 fw-semibold"><i class="bi bi-graph-up-arrow me-2 text-primary"></i>Collection Efficiency</h4></div>
        <div class="col-sm-6 text-sm-end"><a href="{{ route('admin.finance.reports.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Reports</a></div>
    </div></div></div>
    <div class="app-content"><div class="container-fluid">
        <div class="card border-0 shadow-sm rounded-3 mb-3"><div class="card-body py-2">
            <form class="row g-2 align-items-end">
                <div class="col-auto"><label class="form-label mb-0 small fw-semibold">From</label>
                    <input type="date" name="date_from" class="form-control form-control-sm" value="{{ $dateFrom }}"></div>
                <div class="col-auto"><label class="form-label mb-0 small fw-semibold">To</label>
                    <input type="date" name="date_to" class="form-control form-control-sm" value="{{ $dateTo }}"></div>
                <div class="col-auto"><button class="btn btn-sm btn-primary"><i class="bi bi-funnel me-1"></i>Generate</button></div>
            </form>
        </div></div>

        @if($data->isNotEmpty())
        <div class="card border-0 shadow-sm rounded-3"><div class="card-body p-0">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr><th>Period</th><th class="text-end">Invoices</th><th class="text-end">Billed</th><th class="text-end">Collected</th><th class="text-end">Outstanding</th><th>Collection Rate</th></tr>
                </thead>
                <tbody>
                    @foreach($data as $row)
                    @php
                        $rateColor = $row->collection_rate >= 80 ? 'success' : ($row->collection_rate >= 50 ? 'warning' : 'danger');
                    @endphp
                    <tr>
                        <td class="fw-semibold">{{ $row->period_label }}</td>
                        <td class="text-end">{{ number_format($row->invoice_count) }}</td>
                        <td class="text-end">Rs. {{ number_format($row->total_billed, 2) }}</td>
                        <td class="text-end text-success">Rs. {{ number_format($row->total_collected, 2) }}</td>
                        <td class="text-end {{ $row->total_outstanding > 0 ? 'text-danger' : 'text-muted' }}">Rs. {{ number_format($row->total_outstanding, 2) }}</td>
                        <td style="min-width:160px">
                            <div class="d-flex align-items-center gap-2">
                                <div class="progress flex-grow-1" style="height:10px">
                                    <div class="progress-bar bg-{{ $rateColor }}" style="width:{{ $row->collection_rate }}%"></div>
                                </div>
                                <span class="fw-bold text-{{ $rateColor }} small" style="min-width:42px">{{ $row->collection_rate }}%</span>
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
                <tfoot class="table-light">
                    @php
                        $totalBilled     = $data->sum('total_billed');
                        $totalCollected  = $data->sum('total_collected');
                        $avgRate = $totalBilled > 0 ? round(($totalCollected / $totalBilled) * 100, 1) : 0;
                    @endphp
                    <tr>
                        <td class="fw-bold">TOTAL / AVG</td>
                        <td class="text-end fw-bold">{{ number_format($data->sum('invoice_count')) }}</td>
                        <td class="text-end fw-bold">Rs. {{ number_format($totalBilled, 2) }}</td>
                        <td class="text-end fw-bold text-success">Rs. {{ number_format($totalCollected, 2) }}</td>
                        <td class="text-end fw-bold text-danger">Rs. {{ number_format($data->sum('total_outstanding'), 2) }}</td>
                        <td><span class="fw-bold text-{{ $avgRate >= 80 ? 'success' : ($avgRate >= 50 ? 'warning' : 'danger') }}">{{ $avgRate }}% overall</span></td>
                    </tr>
                </tfoot>
            </table>
        </div></div>
        @else
        <div class="alert alert-info"><i class="bi bi-info-circle me-2"></i>No data in the selected date range.</div>
        @endif
    </div></div>
</main>
@endsection
