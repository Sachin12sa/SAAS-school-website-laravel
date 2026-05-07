<div class="office-tabs">
    <a href="{{ route('admin.office-accounting.dashboard') }}" class="{{ $active === 'dashboard' ? 'active' : '' }}"><i class="bi bi-speedometer2"></i>Dashboard</a>
    <a href="{{ route('admin.office-accounting.accounts') }}" class="{{ $active === 'accounts' ? 'active' : '' }}"><i class="bi bi-wallet2"></i>Accounts</a>
    <a href="{{ route('admin.office-accounting.deposits') }}" class="{{ $active === 'deposits' ? 'active' : '' }}"><i class="bi bi-arrow-down-circle"></i>New Deposit</a>
    <a href="{{ route('admin.office-accounting.expenses') }}" class="{{ $active === 'expenses' ? 'active' : '' }}"><i class="bi bi-arrow-up-circle"></i>New Expense</a>
    <a href="{{ route('admin.office-accounting.transactions') }}" class="{{ $active === 'transactions' ? 'active' : '' }}"><i class="bi bi-list-ol"></i>All Transactions</a>
    <a href="{{ route('admin.office-accounting.voucher-heads') }}" class="{{ $active === 'voucher-heads' ? 'active' : '' }}"><i class="bi bi-tags"></i>Voucher Head</a>
</div>
