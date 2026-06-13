@extends('tenant.sms.layouts.app')

@section('style')
<style>
    .finance-report {
        --fr-bg:
            radial-gradient(circle at top left, rgba(244, 231, 205, .62), transparent 34%),
            linear-gradient(135deg, #9eb9ad 0%, #72aaa6 45%, #bdeaf0 100%);
        --fr-card: rgba(255, 255, 255, .70);
        --fr-head: rgba(255, 255, 255, .36);
        --fr-border: rgba(255, 255, 255, .78);
        --fr-text: #172033;
        --fr-muted: #64748b;
        --fr-table: rgba(255, 255, 255, .88);
        --fr-table-head: rgba(241, 245, 249, .92);
        --fr-shadow: 0 18px 38px rgba(15, 23, 42, .18);
        --fr-green: #22c55e;
        --fr-teal: #0ea5a3;
        --fr-red: #ef4444;
        min-height: calc(100vh - 120px);
        padding: 22px;
        background: var(--fr-bg);
    }

    html.dark .finance-report {
        --fr-bg:
            radial-gradient(circle at top left, rgba(20, 184, 166, .24), transparent 32%),
            radial-gradient(circle at bottom right, rgba(34, 197, 94, .16), transparent 34%),
            linear-gradient(135deg, #0f172a 0%, #102235 46%, #053233 100%);
        --fr-card: rgba(15, 23, 42, .78);
        --fr-head: rgba(255, 255, 255, .06);
        --fr-border: rgba(255, 255, 255, .12);
        --fr-text: rgba(255, 255, 255, .92);
        --fr-muted: rgba(226, 232, 240, .68);
        --fr-table: rgba(15, 23, 42, .64);
        --fr-table-head: rgba(2, 6, 23, .42);
        --fr-shadow: 0 18px 42px rgba(0, 0, 0, .35);
    }

    .fr-hero {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 18px;
        margin-bottom: 20px;
        color: #fff;
    }

    .fr-title {
        display: flex;
        align-items: center;
        gap: 14px;
    }

    .fr-icon {
        width: 58px;
        height: 58px;
        border-radius: 16px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background: rgba(255, 255, 255, .22);
        color: #13885d;
        font-size: 1.55rem;
    }

    html.dark .fr-icon { color: #86efac; background: rgba(255, 255, 255, .10); }

    .fr-title h3 {
        margin: 0;
        font-size: 1.75rem;
        font-weight: 800;
        letter-spacing: 0;
    }

    .fr-title p {
        margin: 4px 0 0;
        color: rgba(255, 255, 255, .88);
        font-weight: 600;
    }

    .fr-panel,
    .fr-stat {
        background: var(--fr-card);
        border: 1px solid var(--fr-border);
        border-radius: 18px;
        box-shadow: var(--fr-shadow);
        backdrop-filter: blur(18px);
        -webkit-backdrop-filter: blur(18px);
        overflow: hidden;
    }

    .fr-panel { margin-bottom: 22px; }

    .fr-panel-head {
        padding: 16px 20px;
        background: var(--fr-head);
        border-bottom: 1px solid var(--fr-border);
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
    }

    .fr-panel-title {
        margin: 0;
        color: var(--fr-text);
        font-weight: 800;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .fr-panel-body { padding: 20px; }

    .fr-filter .form-label {
        color: var(--fr-text);
        font-weight: 800;
        font-size: .86rem;
    }

    .fr-filter .form-control {
        min-height: 48px;
        border-radius: 12px;
        background: rgba(255, 255, 255, .86);
        border: 1px solid rgba(148, 163, 184, .45);
        color: #172033;
    }

    html.dark .fr-filter .form-control {
        background: rgba(15, 23, 42, .82);
        border-color: rgba(148, 163, 184, .28);
        color: var(--fr-text);
    }

    .fr-stats {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 16px;
        margin-bottom: 22px;
    }

    .fr-stat {
        padding: 18px;
        display: flex;
        gap: 14px;
        align-items: center;
    }

    .fr-stat-icon {
        width: 50px;
        height: 50px;
        border-radius: 14px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        color: #fff;
        font-size: 1.25rem;
        flex: 0 0 50px;
    }

    .fr-stat span {
        display: block;
        color: var(--fr-muted);
        font-size: .82rem;
        font-weight: 800;
    }

    .fr-stat strong {
        display: block;
        color: var(--fr-text);
        font-size: 1.12rem;
        margin-top: 2px;
    }

    .fr-grid-2 {
        display: grid;
        grid-template-columns: 1.35fr .65fr;
        gap: 18px;
        margin-bottom: 22px;
    }

    .trend-row {
        display: grid;
        grid-template-columns: 92px 1fr 1fr 92px;
        gap: 12px;
        align-items: center;
        margin-bottom: 12px;
        color: var(--fr-text);
        font-weight: 700;
        font-size: .86rem;
    }

    .trend-bar {
        height: 12px;
        border-radius: 999px;
        background: rgba(148, 163, 184, .22);
        overflow: hidden;
    }

    .trend-fill {
        height: 100%;
        border-radius: 999px;
    }

    .break-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        padding: 10px 0;
        border-bottom: 1px solid var(--fr-border);
        color: var(--fr-text);
    }

    .break-row:last-child { border-bottom: 0; }

    .fr-table {
        width: 100%;
        margin: 0;
        color: var(--fr-text);
    }

    .fr-table thead th {
        background: var(--fr-table-head);
        color: var(--fr-muted);
        font-size: .76rem;
        text-transform: uppercase;
        letter-spacing: .04em;
        white-space: nowrap;
        border-color: var(--fr-border);
    }

    .fr-table tbody td {
        background: var(--fr-table);
        color: var(--fr-text);
        border-color: var(--fr-border);
        vertical-align: middle;
    }

    .fr-money { font-variant-numeric: tabular-nums; }
    .fr-muted { color: var(--fr-muted) !important; }

    @media (max-width: 1200px) {
        .fr-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .fr-grid-2 { grid-template-columns: 1fr; }
    }

    @media (max-width: 768px) {
        .finance-report { padding: 16px; }
        .fr-hero { align-items: flex-start; flex-direction: column; }
        .fr-stats { grid-template-columns: 1fr; }
        .trend-row { grid-template-columns: 1fr; }
    }
</style>
@endsection

@section('content')
@php
    $fmt = fn ($value) => 'Rs. '.number_format((float) $value, 2);
    $maxTrend = max(1, collect($trend)->max(fn ($row) => max($row['inflow'], $row['outflow'])));
    $maxFeeMethod = max(1, collect($breakdowns['fee_methods'])->max('total') ?: 1);
    $maxPayroll = max(1, collect($breakdowns['payroll_status'])->max('total') ?: 1);
    $maxOffice = max(1, collect($breakdowns['office_heads'])->max('total') ?: 1);
@endphp

<div class="finance-report">
    <div class="fr-hero">
        <div class="fr-title">
            <div class="fr-icon"><i class="bi bi-graph-up-arrow"></i></div>
            <div>
                <h3>Advanced Finance Report</h3>
                <p>Combined view of fees, staff payslips, and office accounting.</p>
            </div>
        </div>
        <a href="{{ route('admin.staff-payslips.index') }}" class="btn btn-success px-4 shadow-sm"><i class="bi bi-receipt-cutoff me-2"></i>Payslips</a>
    </div>

    <x-alert />

    <div class="fr-panel fr-filter">
        <div class="fr-panel-head">
            <h6 class="fr-panel-title"><i class="bi bi-funnel-fill text-success"></i>Report Filter</h6>
            <span class="badge bg-success bg-opacity-10 text-success">{{ bs_date($from, 'd M Y') }} - {{ bs_date($to, 'd M Y') }}</span>
        </div>
        <div class="fr-panel-body">
            <form method="GET" action="{{ route('admin.finance-report.index') }}" class="row g-3 align-items-end">
                <div class="col-md-5"><label class="form-label">From</label><input name="date_from" type="date" class="form-control" value="{{ $from->toDateString() }}"></div>
                <div class="col-md-5"><label class="form-label">To</label><input name="date_to" type="date" class="form-control" value="{{ $to->toDateString() }}"></div>
                <div class="col-md-2"><button class="btn btn-success w-100" style="min-height:48px;border-radius:12px;"><i class="bi bi-search me-1"></i>Run Report</button></div>
            </form>
        </div>
    </div>

    <div class="fr-stats">
        <div class="fr-stat"><span class="fr-stat-icon bg-success"><i class="bi bi-arrow-down-circle"></i></span><div><span>Total Cash In</span><strong>{{ $fmt($summary['cashIn']) }}</strong><small class="fr-muted">Fees + hostel + transport + office</small></div></div>
        <div class="fr-stat"><span class="fr-stat-icon bg-danger"><i class="bi bi-arrow-up-circle"></i></span><div><span>Total Cash Out</span><strong>{{ $fmt($summary['cashOut']) }}</strong><small class="fr-muted">Payroll + office expenses</small></div></div>
        <div class="fr-stat"><span class="fr-stat-icon {{ $summary['grossProfit'] >= 0 ? 'bg-success' : 'bg-danger' }}"><i class="bi bi-graph-up-arrow"></i></span><div><span>Net Profit / Loss</span><strong>{{ $fmt($summary['grossProfit']) }}</strong><small class="fr-muted">{{ $summary['profitMargin'] }}% margin {{ $summary['grossProfit'] >= 0 ? '▲ Profit' : '▼ Loss' }}</small></div></div>
        <div class="fr-stat"><span class="fr-stat-icon bg-info"><i class="bi bi-bank"></i></span><div><span>Office Balance</span><strong>{{ $fmt($summary['officeBalance']) }}</strong><small class="fr-muted">All accounts</small></div></div>
        <div class="fr-stat"><span class="fr-stat-icon bg-success"><i class="bi bi-cash-coin"></i></span><div><span>Fee Collected</span><strong>{{ $fmt($summary['feeCollected']) }}</strong><small class="fr-muted">{{ $summary['collectionRate'] }}% of assigned due</small></div></div>
        <div class="fr-stat"><span class="fr-stat-icon bg-warning"><i class="bi bi-hourglass-split"></i></span><div><span>Fee Receivable</span><strong>{{ $fmt($summary['feePending']) }}</strong><small class="fr-muted">Overdue {{ $fmt($summary['feeOverdue']) }}</small></div></div>
        <div class="fr-stat"><span class="fr-stat-icon bg-pink" style="background:rgba(190,24,93,.18)!important;color:#be185d!important"><i class="bi bi-houses-fill"></i></span><div><span>Hostel Collected</span><strong>{{ $fmt($summary['hostelCollected']) }}</strong><small class="fr-muted">{{ $fmt($summary['hostelPending']) }} pending</small></div></div>
        <div class="fr-stat"><span class="fr-stat-icon" style="background:rgba(6,182,212,.18)!important;color:#0891b2!important"><i class="bi bi-bus-front-fill"></i></span><div><span>Transport Collected</span><strong>{{ $fmt($summary['transportCollected']) }}</strong><small class="fr-muted">{{ $fmt($summary['transportPending']) }} pending</small></div></div>
        <div class="fr-stat"><span class="fr-stat-icon bg-danger"><i class="bi bi-person-badge"></i></span><div><span>Payroll Paid</span><strong>{{ $fmt($summary['payrollPaid']) }}</strong><small class="fr-muted">{{ $summary['payrollCoverage'] }}% of inflow</small></div></div>
        <div class="fr-stat"><span class="fr-stat-icon bg-secondary"><i class="bi bi-receipt"></i></span><div><span>Payroll Pending</span><strong>{{ $fmt($summary['payrollPending']) }}</strong><small class="fr-muted">Generated or draft</small></div></div>
    </div>

    {{-- ── P&L Summary Card ───────────────────────────────────────────────────── --}}
    <div class="fr-panel" style="margin-bottom:22px;">
        <div class="fr-panel-head">
            <h6 class="fr-panel-title"><i class="bi bi-graph-up-arrow text-success"></i>Profit & Loss Statement</h6>
            <span class="badge {{ $summary['grossProfit'] >= 0 ? 'bg-success' : 'bg-danger' }} bg-opacity-15" style="{{ $summary['grossProfit'] >= 0 ? 'color:#22c55e' : 'color:#ef4444' }}">
                {{ $summary['grossProfit'] >= 0 ? '▲ PROFIT' : '▼ LOSS' }} {{ $summary['profitMargin'] }}%
            </span>
        </div>
        <div class="fr-panel-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <h6 style="color:var(--fr-muted);font-size:.72rem;letter-spacing:.08em;text-transform:uppercase;margin-bottom:10px;">Income Breakdown</h6>
                    @foreach([
                        ['Academic Fees',    $summary['feeCollected'],      'bi-cash-coin',      '#22c55e'],
                        ['Hostel Fees',      $summary['hostelCollected'],   'bi-houses-fill',    '#be185d'],
                        ['Transport Fees',   $summary['transportCollected'],'bi-bus-front-fill', '#0891b2'],
                        ['Office Deposits',  $summary['officeIncome'],      'bi-bank',           '#8b5cf6'],
                    ] as [$label, $amount, $icon, $color])
                    @php $pct = $summary['totalIncome'] > 0 ? round(($amount / $summary['totalIncome']) * 100, 1) : 0; @endphp
                    <div style="display:flex;align-items:center;gap:10px;padding:8px 0;border-bottom:1px solid rgba(255,255,255,.06)">
                        <i class="bi {{ $icon }}" style="color:{{ $color }};font-size:.95rem;width:18px;text-align:center;"></i>
                        <span style="flex:1;font-size:.84rem;">{{ $label }}</span>
                        <div style="width:80px;height:6px;border-radius:99px;background:rgba(255,255,255,.08);margin-right:8px;overflow:hidden;">
                            <div style="width:{{ $pct }}%;height:100%;background:{{ $color }};border-radius:99px;"></div>
                        </div>
                        <strong style="font-size:.84rem;min-width:90px;text-align:right;">{{ $fmt($amount) }}</strong>
                        <span style="font-size:.72rem;color:var(--fr-muted);min-width:36px;text-align:right;">{{ $pct }}%</span>
                    </div>
                    @endforeach
                    <div style="display:flex;justify-content:space-between;padding:10px 0 0;font-weight:700;">
                        <span>Total Income</span><strong style="color:#22c55e;">{{ $fmt($summary['totalIncome']) }}</strong>
                    </div>
                </div>
                <div class="col-md-6">
                    <h6 style="color:var(--fr-muted);font-size:.72rem;letter-spacing:.08em;text-transform:uppercase;margin-bottom:10px;">Expense Breakdown</h6>
                    @foreach([
                        ['Payroll',          $summary['payrollPaid'],   'bi-person-badge',  '#ef4444'],
                        ['Office Expenses',  $summary['officeExpense'], 'bi-wallet2',       '#f97316'],
                    ] as [$label, $amount, $icon, $color])
                    @php $pct = $summary['totalExpense'] > 0 ? round(($amount / $summary['totalExpense']) * 100, 1) : 0; @endphp
                    <div style="display:flex;align-items:center;gap:10px;padding:8px 0;border-bottom:1px solid rgba(255,255,255,.06)">
                        <i class="bi {{ $icon }}" style="color:{{ $color }};font-size:.95rem;width:18px;text-align:center;"></i>
                        <span style="flex:1;font-size:.84rem;">{{ $label }}</span>
                        <div style="width:80px;height:6px;border-radius:99px;background:rgba(255,255,255,.08);margin-right:8px;overflow:hidden;">
                            <div style="width:{{ $pct }}%;height:100%;background:{{ $color }};border-radius:99px;"></div>
                        </div>
                        <strong style="font-size:.84rem;min-width:90px;text-align:right;">{{ $fmt($amount) }}</strong>
                        <span style="font-size:.72rem;color:var(--fr-muted);min-width:36px;text-align:right;">{{ $pct }}%</span>
                    </div>
                    @endforeach
                    <div style="display:flex;justify-content:space-between;padding:10px 0 0;font-weight:700;">
                        <span>Total Expense</span><strong style="color:#ef4444;">{{ $fmt($summary['totalExpense']) }}</strong>
                    </div>
                    <div style="margin-top:14px;padding:12px 16px;border-radius:12px;background:{{ $summary['grossProfit'] >= 0 ? 'rgba(34,197,94,.12)' : 'rgba(239,68,68,.12)' }};border:1px solid {{ $summary['grossProfit'] >= 0 ? 'rgba(34,197,94,.25)' : 'rgba(239,68,68,.25)' }}">
                        <div style="font-size:.75rem;font-weight:700;letter-spacing:.08em;text-transform:uppercase;opacity:.7;margin-bottom:4px;">Net {{ $summary['grossProfit'] >= 0 ? 'Profit' : 'Loss' }}</div>
                        <div style="font-size:1.4rem;font-weight:800;color:{{ $summary['grossProfit'] >= 0 ? '#22c55e' : '#ef4444' }};">{{ $fmt(abs($summary['grossProfit'])) }}</div>
                        <div style="font-size:.75rem;opacity:.6;margin-top:2px;">{{ $summary['profitMargin'] }}% profit margin on total income</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="fr-grid-2">
        <div class="fr-panel">
            <div class="fr-panel-head"><h6 class="fr-panel-title"><i class="bi bi-bar-chart-fill text-success"></i>Six Month Cash Trend</h6></div>
            <div class="fr-panel-body">
                @foreach($trend as $row)
                    <div class="trend-row">
                        <div>{{ $row['label'] }}</div>
                        <div class="trend-bar" title="Inflow {{ $fmt($row['inflow']) }}"><div class="trend-fill bg-success" style="width: {{ max(3, ($row['inflow'] / $maxTrend) * 100) }}%"></div></div>
                        <div class="trend-bar" title="Outflow {{ $fmt($row['outflow']) }}"><div class="trend-fill bg-danger" style="width: {{ max(3, ($row['outflow'] / $maxTrend) * 100) }}%"></div></div>
                        <div class="text-end {{ $row['net'] >= 0 ? 'text-success' : 'text-danger' }}">{{ $fmt($row['net']) }}</div>
                    </div>
                @endforeach
                <div class="d-flex gap-3 mt-3 small fw-semibold"><span class="text-success">Inflow</span><span class="text-danger">Outflow</span><span class="fr-muted">Right value is net.</span></div>
            </div>
        </div>

        <div class="fr-panel">
            <div class="fr-panel-head"><h6 class="fr-panel-title"><i class="bi bi-speedometer2 text-success"></i>Finance Health</h6></div>
            <div class="fr-panel-body">
                <div class="break-row"><span>Collection Rate</span><strong>{{ $summary['collectionRate'] }}%</strong></div>
                <div class="break-row"><span>Payroll Coverage</span><strong>{{ $summary['payrollCoverage'] }}%</strong></div>
                <div class="break-row"><span>Office Income</span><strong class="text-success">{{ $fmt($summary['officeIncome']) }}</strong></div>
                <div class="break-row"><span>Office Expense</span><strong class="text-danger">{{ $fmt($summary['officeExpense']) }}</strong></div>
                <div class="break-row"><span>Assigned Fees Due</span><strong>{{ $fmt($summary['feeAssigned']) }}</strong></div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-xl-4">
            <div class="fr-panel h-100"><div class="fr-panel-head"><h6 class="fr-panel-title"><i class="bi bi-credit-card text-success"></i>Fee Payment Methods</h6></div><div class="fr-panel-body">
                @forelse($breakdowns['fee_methods'] as $row)
                    <div class="break-row"><span>{{ $row['label'] }}</span><strong>{{ $fmt($row['total']) }}</strong></div>
                    <div class="trend-bar mb-2"><div class="trend-fill bg-success" style="width: {{ max(4, ($row['total'] / $maxFeeMethod) * 100) }}%"></div></div>
                @empty <div class="fr-muted fw-semibold">No fee payments in this period.</div> @endforelse
            </div></div>
        </div>
        <div class="col-xl-4">
            <div class="fr-panel h-100"><div class="fr-panel-head"><h6 class="fr-panel-title"><i class="bi bi-person-lines-fill text-success"></i>Payroll Status</h6></div><div class="fr-panel-body">
                @forelse($breakdowns['payroll_status'] as $row)
                    <div class="break-row"><span>{{ $row['label'] }}</span><strong>{{ $fmt($row['total']) }}</strong></div>
                    <div class="trend-bar mb-2"><div class="trend-fill bg-info" style="width: {{ max(4, ($row['total'] / $maxPayroll) * 100) }}%"></div></div>
                @empty <div class="fr-muted fw-semibold">No payroll records in this period.</div> @endforelse
            </div></div>
        </div>
        <div class="col-xl-4">
            <div class="fr-panel h-100"><div class="fr-panel-head"><h6 class="fr-panel-title"><i class="bi bi-tags text-success"></i>Office Voucher Heads</h6></div><div class="fr-panel-body">
                @forelse($breakdowns['office_heads'] as $row)
                    <div class="break-row"><span>{{ $row['label'] }}</span><strong>{{ $fmt($row['total']) }}</strong></div>
                    <div class="trend-bar mb-2"><div class="trend-fill bg-warning" style="width: {{ max(4, ($row['total'] / $maxOffice) * 100) }}%"></div></div>
                @empty <div class="fr-muted fw-semibold">No office transactions in this period.</div> @endforelse
            </div></div>
        </div>
    </div>

    <div class="fr-panel">
        <div class="fr-panel-head"><h6 class="fr-panel-title"><i class="bi bi-cash-stack text-success"></i>Recent Fee Collections</h6></div>
        <div class="table-responsive"><table class="table fr-table"><thead><tr><th class="ps-3">Student</th><th>Fee Type</th><th>Method</th><th>Date</th><th class="text-end pe-3">Amount</th></tr></thead><tbody>
            @forelse($recentFeePayments as $payment)
                <tr><td class="ps-3 fw-bold">{{ $payment->studentFee?->student?->name }} {{ $payment->studentFee?->student?->last_name }}</td><td>{{ $payment->studentFee?->feeType?->name ?? '-' }}</td><td>{{ ucfirst($payment->payment_method ?? '-') }}</td><td>{{ bs_date($payment->payment_date, 'd M Y') }}</td><td class="text-end pe-3 fr-money fw-bold">{{ $fmt($payment->amount) }}</td></tr>
            @empty <tr><td colspan="5" class="text-center fr-muted py-4">No fee collections found.</td></tr> @endforelse
        </tbody></table></div>
    </div>

    <div class="fr-panel">
        <div class="fr-panel-head"><h6 class="fr-panel-title"><i class="bi bi-receipt-cutoff text-success"></i>Recent Payslips</h6></div>
        <div class="table-responsive"><table class="table fr-table"><thead><tr><th class="ps-3">Payslip</th><th>Employee</th><th>Period</th><th>Status</th><th class="text-end pe-3">Net Salary</th></tr></thead><tbody>
            @forelse($recentPayslips as $payslip)
                <tr><td class="ps-3 fw-bold">{{ $payslip->payslip_no }}</td><td>{{ $payslip->employee?->name }} {{ $payslip->employee?->last_name }}<div class="small fr-muted">{{ $payslip->employee?->designation?->name ?? 'Staff' }}</div></td><td>{{ $payslip->month_name }}</td><td><span class="badge bg-{{ $payslip->status === 'paid' ? 'success' : ($payslip->status === 'cancelled' ? 'danger' : 'info') }}">{{ ucfirst($payslip->status) }}</span></td><td class="text-end pe-3 fr-money fw-bold">{{ $fmt($payslip->net_salary) }}</td></tr>
            @empty <tr><td colspan="5" class="text-center fr-muted py-4">No payslips found.</td></tr> @endforelse
        </tbody></table></div>
    </div>

    <div class="fr-panel mb-0">
        <div class="fr-panel-head"><h6 class="fr-panel-title"><i class="bi bi-wallet2 text-success"></i>Recent Office Transactions</h6></div>
        <div class="table-responsive"><table class="table fr-table"><thead><tr><th class="ps-3">Account</th><th>Type</th><th>Voucher Head</th><th>Pay Via</th><th>Date</th><th class="text-end pe-3">Amount</th></tr></thead><tbody>
            @forelse($recentOfficeTransactions as $transaction)
                <tr><td class="ps-3 fw-bold">{{ $transaction->account?->account_name ?? '-' }}</td><td><span class="badge bg-{{ $transaction->type === 'deposit' ? 'success' : 'danger' }}">{{ ucfirst($transaction->type) }}</span></td><td>{{ $transaction->voucherHead?->name ?? '-' }}</td><td>{{ $transaction->pay_via ?? '-' }}</td><td>{{ bs_date($transaction->transaction_date, 'd M Y') }}</td><td class="text-end pe-3 fr-money fw-bold">{{ $fmt($transaction->amount) }}</td></tr>
            @empty <tr><td colspan="6" class="text-center fr-muted py-4">No office transactions found.</td></tr> @endforelse
        </tbody></table></div>
    </div>
</div>
@endsection
