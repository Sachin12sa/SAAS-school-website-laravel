@extends('tenant.sms.layouts.app')
@section('content')
<main class="app-main">
    <div class="app-content-header"><div class="container-fluid"><div class="row align-items-center py-1">
        <div class="col-sm-6"><h4 class="mb-0 fw-semibold"><i class="bi bi-journal-text me-2 text-dark"></i>Trial Balance</h4></div>
        <div class="col-sm-6 text-sm-end"><a href="{{ route('admin.finance.reports.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Reports</a></div>
    </div></div></div>
    <div class="app-content"><div class="container-fluid">
        <div class="card border-0 shadow-sm rounded-3 mb-3"><div class="card-body py-2">
            <form class="row g-2 align-items-end">
                <div class="col-auto"><label class="form-label mb-0 small fw-semibold">Fiscal Year</label>
                    <select name="fiscal_year_id" class="form-select form-select-sm"><option value="">All Periods</option>
                        @foreach($fiscalYears as $fy)<option value="{{ $fy->id }}" @selected($fiscalYearId == $fy->id)>{{ $fy->name }}</option>@endforeach</select></div>
                <div class="col-auto"><button class="btn btn-sm btn-dark"><i class="bi bi-funnel me-1"></i>Generate</button></div>
            </form>
        </div></div>

        @if($data->isNotEmpty())
        <div class="card border-0 shadow-sm rounded-3 mb-2">
            <div class="card-header d-flex justify-content-between bg-dark text-white border-0">
                <span class="fw-bold">Trial Balance</span>
                <span class="{{ abs($totalDebits - $totalCredits) < 0.01 ? 'badge bg-success' : 'badge bg-danger' }}">
                    {{ abs($totalDebits - $totalCredits) < 0.01 ? '✓ Balanced' : '✗ Not Balanced' }}
                </span>
            </div>
        </div>

        @php $typeGroups = $data->groupBy('type'); $typeColors = ['asset'=>'primary','liability'=>'danger','equity'=>'success','revenue'=>'info','expense'=>'warning']; @endphp
        @foreach(['asset','liability','equity','revenue','expense'] as $type)
        @if($typeGroups->has($type))
        <div class="card border-0 shadow-sm rounded-3 mb-2">
            <div class="card-header bg-{{ $typeColors[$type] }} bg-opacity-10 border-0 py-2">
                <h6 class="mb-0 fw-semibold text-{{ $typeColors[$type] }} text-capitalize">{{ $type }}s</h6>
            </div>
            <div class="card-body p-0">
                <table class="table table-sm mb-0">
                    <thead class="table-light"><tr><th>Code</th><th>Account</th><th class="text-end">Debit</th><th class="text-end">Credit</th><th class="text-end">Balance</th></tr></thead>
                    <tbody>
                        @foreach($typeGroups[$type] as $row)
                        <tr>
                            <td><code>{{ $row->code }}</code></td>
                            <td>{{ $row->name }}</td>
                            <td class="text-end">{{ $row->total_debit > 0 ? 'Rs. '.number_format($row->total_debit, 2) : '—' }}</td>
                            <td class="text-end">{{ $row->total_credit > 0 ? 'Rs. '.number_format($row->total_credit, 2) : '—' }}</td>
                            <td class="text-end fw-semibold">Rs. {{ number_format($row->balance, 2) }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif
        @endforeach

        <div class="card border-0 shadow-sm rounded-3 mt-2">
            <div class="card-body py-2">
                <div class="row">
                    <div class="col-6 text-end fw-bold">Total Debits: <span class="text-primary">Rs. {{ number_format($totalDebits, 2) }}</span></div>
                    <div class="col-6 text-end fw-bold">Total Credits: <span class="text-success">Rs. {{ number_format($totalCredits, 2) }}</span></div>
                </div>
            </div>
        </div>
        @else
        <div class="alert alert-info"><i class="bi bi-info-circle me-2"></i>No journal entries found. Start recording financial transactions to generate a trial balance.</div>
        @endif
    </div></div>
</main>
@endsection
