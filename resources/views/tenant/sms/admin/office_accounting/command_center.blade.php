@extends('tenant.sms.layouts.app')

@section('style')
<style>
.cc-hero { background:linear-gradient(135deg,#0f172a,#1e293b); border-radius:16px; padding:1.4rem 1.6rem; margin-bottom:1.2rem; color:#fff; }
.cc-hero h5 { color:#fff; font-weight:800; margin:0 0 .2rem; }
.cc-hero p { color:rgba(255,255,255,.6); font-size:.83rem; margin:0; }
.kpi { background:#fff; border:1px solid #e2e8f0; border-radius:14px; padding:1rem 1.1rem; height:100%; }
.kpi-label { font-size:.68rem; text-transform:uppercase; letter-spacing:.05em; color:#64748b; font-weight:700; }
.kpi-val { font-size:1.5rem; font-weight:800; line-height:1.15; margin-top:.2rem; }
.kpi-sub { font-size:.72rem; color:#94a3b8; }
.mod-card { background:#fff; border:1px solid #e2e8f0; border-radius:12px; padding:.85rem 1rem; display:flex; align-items:center; gap:.8rem; text-decoration:none; transition:.12s; height:100%; }
.mod-card:hover { border-color:#1d4ed8; transform:translateY(-1px); }
.mod-ic { width:40px; height:40px; border-radius:10px; display:flex; align-items:center; justify-content:center; font-size:1.1rem; flex-shrink:0; }
.pl-row { display:flex; justify-content:space-between; padding:.3rem 0; font-size:.86rem; border-bottom:1px dashed #f1f5f9; }
.pl-row:last-child { border-bottom:none; }
</style>
@endsection

@section('content')
@php
    use App\Helpers\NepaliCalendar;
@endphp
<main class="app-main">
    <div class="app-content"><div class="container-fluid" style="padding-top:.5rem">

        {{-- Hero --}}
        <div class="cc-hero d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h5><i class="bi bi-bank2 me-2"></i>Financial Command Center</h5>
                <p>Every rupee in and out of the school — fees, payroll, inventory &amp; office — consolidated (cash basis).</p>
            </div>
            <form method="GET" class="d-flex gap-2 align-items-end">
                <div><label class="d-block" style="font-size:.65rem;color:rgba(255,255,255,.6);text-transform:uppercase">From</label>
                    <input type="date" name="from" value="{{ $from }}" class="form-control form-control-sm"></div>
                <div><label class="d-block" style="font-size:.65rem;color:rgba(255,255,255,.6);text-transform:uppercase">To</label>
                    <input type="date" name="to" value="{{ $to }}" class="form-control form-control-sm"></div>
                <button class="btn btn-light btn-sm fw-semibold">Apply</button>
            </form>
        </div>

        {{-- KPI ROW --}}
        <div class="row g-2 mb-3">
            <div class="col-md-3"><div class="kpi">
                <div class="kpi-label">Total Income</div>
                <div class="kpi-val text-success">Rs. {{ number_format($pl['total_income'], 0) }}</div>
                <div class="kpi-sub">{{ \Carbon\Carbon::parse($pl['from'])->format('d M Y') }} → {{ \Carbon\Carbon::parse($pl['to'])->format('d M Y') }}</div>
            </div></div>
            <div class="col-md-3"><div class="kpi">
                <div class="kpi-label">Total Expense</div>
                <div class="kpi-val text-danger">Rs. {{ number_format($pl['total_expense'], 0) }}</div>
                <div class="kpi-sub">All modules combined</div>
            </div></div>
            <div class="col-md-3"><div class="kpi">
                <div class="kpi-label">Net {{ $pl['is_surplus'] ? 'Surplus' : 'Deficit' }}</div>
                <div class="kpi-val {{ $pl['is_surplus'] ? 'text-primary' : 'text-danger' }}">Rs. {{ number_format(abs($pl['net']), 0) }}</div>
                <div class="kpi-sub">{{ $pl['is_surplus'] ? 'Income exceeds expense' : 'Expense exceeds income' }}</div>
            </div></div>
            <div class="col-md-3"><div class="kpi">
                <div class="kpi-label">Cash &amp; Bank Balance</div>
                <div class="kpi-val text-dark">Rs. {{ number_format($cash['total_balance'], 0) }}</div>
                <div class="kpi-sub">{{ $cash['accounts']->count() }} account(s)</div>
            </div></div>
        </div>

        {{-- MODULE BREAKDOWN --}}
        <h6 class="fw-bold text-muted mb-2" style="font-size:.78rem;text-transform:uppercase;letter-spacing:.05em">Connected Modules</h6>
        <div class="row g-2 mb-4">
            <div class="col-md-3"><a href="{{ route('admin.finance.payments.index') }}" class="mod-card">
                <div class="mod-ic" style="background:#dcfce7;color:#16a34a"><i class="bi bi-mortarboard-fill"></i></div>
                <div><div class="kpi-label">Fee Management</div><div class="fw-bold text-success">Rs. {{ number_format($modules['fee']['collected'], 0) }}</div><div class="kpi-sub">{{ $modules['fee']['count'] }} collections</div></div>
            </a></div>
            <div class="col-md-3"><a href="{{ route('admin.fee.other.hostel') }}" class="mod-card" onclick="return true">
                <div class="mod-ic" style="background:#fee2e2;color:#dc2626"><i class="bi bi-people-fill"></i></div>
                <div><div class="kpi-label">Payroll Paid</div><div class="fw-bold text-danger">Rs. {{ number_format($modules['payroll']['paid'], 0) }}</div><div class="kpi-sub">{{ $modules['payroll']['count'] }} payslips</div></div>
            </a></div>
            <div class="col-md-3"><a href="#" class="mod-card">
                <div class="mod-ic" style="background:#fef9c3;color:#ca8a04"><i class="bi bi-box-seam-fill"></i></div>
                <div><div class="kpi-label">Inventory</div><div class="fw-bold" style="color:#ca8a04">Rs. {{ number_format($modules['inventory']['purchased'], 0) }}</div><div class="kpi-sub">purchased · Rs. {{ number_format($modules['inventory']['sold'],0) }} sold</div></div>
            </a></div>
            <div class="col-md-3"><a href="{{ route('admin.office-accounting.transactions') }}" class="mod-card">
                <div class="mod-ic" style="background:#dbeafe;color:#1d4ed8"><i class="bi bi-journal-text"></i></div>
                <div><div class="kpi-label">Office Cash Book</div><div class="fw-bold text-primary">Rs. {{ number_format($modules['office']['expense'], 0) }}</div><div class="kpi-sub">expense · Rs. {{ number_format($modules['office']['income'],0) }} income</div></div>
            </a></div>
        </div>

        <div class="row g-3">
            {{-- P&L SUMMARY --}}
            <div class="col-lg-7">
                <div class="card border-0 shadow-sm rounded-3 h-100">
                    <div class="card-header bg-white border-0 d-flex justify-content-between align-items-center py-2 px-3" style="border-bottom:1px solid #f1f5f9!important">
                        <h6 class="mb-0 fw-bold">Income Statement (P&amp;L)</h6>
                        <a href="{{ route('admin.office-accounting.income-statement', ['from'=>$from,'to'=>$to]) }}" class="btn btn-sm btn-outline-primary">Full Report</a>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-6 border-end">
                                <div class="kpi-label text-success mb-1">Income</div>
                                @forelse(array_slice($pl['income'],0,6) as $r)
                                <div class="pl-row"><span class="text-truncate" style="max-width:65%">{{ $r['label'] }}</span><span class="fw-semibold">{{ number_format($r['amount'],0) }}</span></div>
                                @empty<div class="text-muted small py-2">No income recorded.</div>@endforelse
                            </div>
                            <div class="col-6">
                                <div class="kpi-label text-danger mb-1">Expense</div>
                                @forelse(array_slice($pl['expense'],0,6) as $r)
                                <div class="pl-row"><span class="text-truncate" style="max-width:65%">{{ $r['label'] }}</span><span class="fw-semibold">{{ number_format($r['amount'],0) }}</span></div>
                                @empty<div class="text-muted small py-2">No expense recorded.</div>@endforelse
                            </div>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between fw-bold">
                            <span>Net {{ $pl['is_surplus'] ? 'Surplus' : 'Deficit' }}</span>
                            <span class="{{ $pl['is_surplus'] ? 'text-success' : 'text-danger' }}">Rs. {{ number_format(abs($pl['net']),2) }}</span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- CASH FLOW CHART --}}
            <div class="col-lg-5">
                <div class="card border-0 shadow-sm rounded-3 h-100">
                    <div class="card-header bg-white border-0 d-flex justify-content-between align-items-center py-2 px-3" style="border-bottom:1px solid #f1f5f9!important">
                        <h6 class="mb-0 fw-bold">Cash Flow (6 months)</h6>
                        <a href="{{ route('admin.office-accounting.cash-flow') }}" class="btn btn-sm btn-outline-secondary">Details</a>
                    </div>
                    <div class="card-body"><canvas id="cfChart" height="200"></canvas></div>
                </div>
            </div>
        </div>

        {{-- Quick links --}}
        <div class="d-flex gap-2 mt-3 flex-wrap">
            <a href="{{ route('admin.office-accounting.general-ledger', ['from'=>$from,'to'=>$to]) }}" class="btn btn-dark btn-sm"><i class="bi bi-journals me-1"></i>General Ledger</a>
            <a href="{{ route('admin.office-accounting.accounts') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-wallet2 me-1"></i>Cash &amp; Bank Accounts</a>
            <a href="{{ route('admin.office-accounting.expenses') }}" class="btn btn-outline-danger btn-sm"><i class="bi bi-cash-stack me-1"></i>Record Expense</a>
            <a href="{{ route('admin.office-accounting.deposits') }}" class="btn btn-outline-success btn-sm"><i class="bi bi-cash-coin me-1"></i>Record Income</a>
            <a href="{{ route('admin.finance.reports.balance-sheet') }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-bank2 me-1"></i>Balance Sheet</a>
            <a href="{{ route('admin.finance.reports.trial-balance') }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-clipboard-data me-1"></i>Trial Balance</a>
        </div>

    </div></div>
</main>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4"></script>
<script>
new Chart(document.getElementById('cfChart'), {
    type: 'bar',
    data: {
        labels: @json($cashflow['labels']),
        datasets: [
            { label: 'Inflow',  data: @json($cashflow['inflow']),  backgroundColor: '#16a34a' },
            { label: 'Outflow', data: @json($cashflow['outflow']), backgroundColor: '#dc2626' },
        ]
    },
    options: { responsive:true, plugins:{legend:{position:'bottom'}}, scales:{y:{beginAtZero:true}} }
});
</script>
@endsection
