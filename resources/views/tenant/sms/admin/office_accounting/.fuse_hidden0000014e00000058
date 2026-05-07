@extends('tenant.sms.layouts.app')

@section('style') @include('tenant.sms.admin.office_accounting._styles') @endsection

@section('content')
<div class="office-shell">
    <div class="office-hero">
        <div class="office-title">
            <div class="office-icon"><i class="bi bi-graph-up-arrow"></i></div>
            <div>
                <h3>Finance Dashboard</h3>
                <p>Live cash flow, account balances, voucher heads, and recent office movement.</p>
            </div>
        </div>
        <a href="{{ route('admin.office-accounting.deposits') }}" class="btn btn-success"><i class="bi bi-plus-circle me-1"></i> New Deposit</a>
    </div>

    <x-alert />
    @include('tenant.sms.admin.office_accounting.partials.tabs', ['active' => 'dashboard'])

    <div class="office-grid">
        <div class="office-stat"><span class="stat-icon"><i class="bi bi-wallet2"></i></span><div><span>Balance</span><strong>Rs. {{ number_format($totals['balance'], 2) }}</strong></div></div>
        <div class="office-stat"><span class="stat-icon"><i class="bi bi-arrow-down-circle"></i></span><div><span>Total Income</span><strong>Rs. {{ number_format($totals['deposit'], 2) }}</strong></div></div>
        <div class="office-stat"><span class="stat-icon"><i class="bi bi-arrow-up-circle"></i></span><div><span>Total Expense</span><strong>Rs. {{ number_format($totals['expense'], 2) }}</strong></div></div>
    </div>
    <div class="office-grid">
        <div class="office-stat"><span class="stat-icon"><i class="bi bi-bank"></i></span><div><span>Accounts</span><strong>{{ number_format($totals['accounts']) }}</strong></div></div>
        <div class="office-stat"><span class="stat-icon"><i class="bi bi-tags"></i></span><div><span>Voucher Heads</span><strong>{{ number_format($totals['heads']) }}</strong></div></div>
        <div class="office-stat"><span class="stat-icon"><i class="bi bi-receipt"></i></span><div><span>Transactions</span><strong>{{ number_format($totals['transactions']) }}</strong></div></div>
    </div>

    <div class="row g-4">
        <div class="col-xl-8">
            <div class="office-panel">
                <div class="panel-head"><h6 class="panel-title"><i class="bi bi-bar-chart"></i>Income vs Expense</h6></div>
                <div class="panel-body"><canvas id="financeFlowChart" height="120"></canvas></div>
            </div>
        </div>
        <div class="col-xl-4">
            <div class="office-panel">
                <div class="panel-head"><h6 class="panel-title"><i class="bi bi-pie-chart"></i>Account Balances</h6></div>
                <div class="panel-body"><canvas id="accountBalanceChart" height="230"></canvas></div>
            </div>
        </div>
    </div>

    <div class="row g-4 mt-1">
        <div class="col-xl-5">
            <div class="office-panel">
                <div class="panel-head"><h6 class="panel-title"><i class="bi bi-tags"></i>Top Expense Heads</h6></div>
                <div class="table-responsive">
                    <table class="table office-table">
                        <thead><tr><th class="ps-3">Head</th><th class="text-end pe-3">Amount</th></tr></thead>
                        <tbody>
                            @forelse($expenseHeads as $row)
                                <tr><td class="ps-3 fw-bold">{{ $row->voucherHead?->name ?? 'Unassigned' }}</td><td class="text-end pe-3 fw-bold">Rs. {{ number_format($row->total, 2) }}</td></tr>
                            @empty
                                <tr><td colspan="2" class="office-empty">No expenses recorded.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-xl-7">
            <div class="office-panel">
                <div class="panel-head"><h6 class="panel-title"><i class="bi bi-clock-history"></i>Recent Transactions</h6></div>
                <div class="table-responsive">
                    <table class="table office-table">
                        <thead><tr><th class="ps-3">Date</th><th>Head</th><th>Account</th><th class="text-end pe-3">Amount</th></tr></thead>
                        <tbody>
                            @forelse($recentTransactions as $row)
                                <tr>
                                    <td class="ps-3">{{ optional($row->transaction_date)->format('d M Y') }}</td>
                                    <td><span class="office-badge" style="background:{{ $row->type === 'deposit' ? 'rgba(34,197,94,.14)' : 'rgba(239,68,68,.14)' }};color:{{ $row->type === 'deposit' ? '#15803d' : '#b91c1c' }}">{{ ucfirst($row->type) }}</span> {{ $row->voucherHead?->name }}</td>
                                    <td>{{ $row->account?->account_name ?? '-' }}</td>
                                    <td class="text-end pe-3 fw-bold">Rs. {{ number_format($row->amount, 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="office-empty">No transactions found.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('script')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    const financeMonthly = @json($monthly);
    const accountBalances = @json($accountBalances->map(fn($a) => ['name' => $a->account_name, 'balance' => (float) $a->current_balance])->values());

    new Chart(document.getElementById('financeFlowChart'), {
        type: 'bar',
        data: {
            labels: financeMonthly.labels,
            datasets: [
                { label: 'Income', data: financeMonthly.deposit, backgroundColor: '#22c55e', borderRadius: 8 },
                { label: 'Expense', data: financeMonthly.expense, backgroundColor: '#ef4444', borderRadius: 8 }
            ]
        },
        options: { responsive: true, plugins: { legend: { position: 'bottom' } }, scales: { y: { beginAtZero: true } } }
    });

    new Chart(document.getElementById('accountBalanceChart'), {
        type: 'doughnut',
        data: {
            labels: accountBalances.map(row => row.name),
            datasets: [{ data: accountBalances.map(row => row.balance), backgroundColor: ['#22c55e', '#06b6d4', '#6366f1', '#f59e0b', '#ef4444', '#14b8a6', '#84cc16', '#a855f7'] }]
        },
        options: { plugins: { legend: { position: 'bottom' } }, cutout: '62%' }
    });
</script>
@endsection
