@extends('tenant.sms.layouts.app')
@section('content')
<main class="app-main">
    <div class="app-content-header"><div class="container-fluid"><div class="row align-items-center py-1">
        <div class="col-sm-6"><h4 class="mb-0 fw-semibold"><i class="bi bi-hourglass-split me-2 text-danger"></i>Outstanding Summary</h4></div>
        <div class="col-sm-6 text-sm-end"><a href="{{ route('admin.finance.reports.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Reports</a></div>
    </div></div></div>
    <div class="app-content"><div class="container-fluid">
        <div class="card border-0 shadow-sm rounded-3 mb-3"><div class="card-body py-2">
            <form class="row g-2 align-items-end">
                <div class="col-auto"><label class="form-label mb-0 small fw-semibold">As of Date (A.D.)</label>
                    <input type="date" name="as_of_date" class="form-control form-control-sm" value="{{ $asOfDate }}"></div>
                <div class="col-auto"><button class="btn btn-sm btn-danger"><i class="bi bi-funnel me-1"></i>Generate</button></div>
            </form>
        </div></div>

        @if($bsDate['year'] > 0)
        <div class="alert alert-light border mb-3 small">
            <strong>As of A.D.:</strong> {{ $asOfDate }} &nbsp;|&nbsp;
            <strong>B.S.:</strong> {{ $bsDate['year'] }} {{ $bsDate['month_name'] }} {{ $bsDate['day'] }}
        </div>
        @endif

        @if($data->isNotEmpty())
        @php $grandOutstanding = $data->sum('total_outstanding'); $grandOverdue = $data->sum('overdue_amount'); @endphp
        <div class="row g-2 mb-3">
            <div class="col-md-4"><div class="card border-0 shadow-sm rounded-3"><div class="card-body text-center py-2"><small class="text-muted">Total Outstanding</small><div class="fw-bold text-danger fs-5">Rs. {{ number_format($grandOutstanding, 2) }}</div></div></div></div>
            <div class="col-md-4"><div class="card border-0 shadow-sm rounded-3"><div class="card-body text-center py-2"><small class="text-muted">Overdue Amount</small><div class="fw-bold text-dark fs-5">Rs. {{ number_format($grandOverdue, 2) }}</div></div></div></div>
            <div class="col-md-4"><div class="card border-0 shadow-sm rounded-3"><div class="card-body text-center py-2"><small class="text-muted">Overdue Invoices</small><div class="fw-bold text-dark fs-5">{{ number_format($data->sum('overdue_count')) }}</div></div></div></div>
        </div>
        <div class="card border-0 shadow-sm rounded-3"><div class="card-body p-0">
            <table class="table table-hover mb-0">
                <thead class="table-light"><tr><th>Class</th><th class="text-end">Students</th><th class="text-end">Invoices</th><th class="text-end">Outstanding</th><th class="text-end">Overdue</th><th>Overdue %</th></tr></thead>
                <tbody>
                    @foreach($data as $row)
                    @php $overdueRate = $row->total_outstanding > 0 ? round(($row->overdue_amount / $row->total_outstanding) * 100, 1) : 0; @endphp
                    <tr>
                        <td class="fw-semibold">{{ $row->class_name }}</td>
                        <td class="text-end">{{ $row->student_count }}</td>
                        <td class="text-end">{{ $row->invoice_count }}</td>
                        <td class="text-end fw-semibold text-danger">Rs. {{ number_format($row->total_outstanding, 2) }}</td>
                        <td class="text-end text-dark">Rs. {{ number_format($row->overdue_amount, 2) }}</td>
                        <td>
                            <div class="d-flex align-items-center gap-1">
                                <div class="progress" style="width:60px;height:6px"><div class="progress-bar bg-danger" style="width:{{ $overdueRate }}%"></div></div>
                                <small>{{ $overdueRate }}%</small>
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div></div>
        @else
        <div class="alert alert-success mt-3"><i class="bi bi-check-circle me-2"></i>No outstanding balances as of {{ $asOfDate }}. All invoices are cleared!</div>
        @endif
    </div></div>
</main>
@endsection
