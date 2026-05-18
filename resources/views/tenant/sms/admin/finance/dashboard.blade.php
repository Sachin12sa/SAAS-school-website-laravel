@extends('tenant.sms.layouts.app')

@section('style')
<style>
    .finance-home {
        --finance-card: rgba(255, 255, 255, .72);
        --finance-border: rgba(15, 23, 42, .10);
        --finance-text: #0f172a;
        --finance-muted: #64748b;
        --finance-accent: #06b6d4;
        padding: 1rem 0 2rem;
    }

    html.dark .finance-home {
        --finance-card: rgba(15, 23, 42, .72);
        --finance-border: rgba(148, 163, 184, .18);
        --finance-text: #f8fafc;
        --finance-muted: #94a3b8;
    }

    .finance-hero,
    .finance-panel {
        background: var(--finance-card);
        border: 1px solid var(--finance-border);
        border-radius: 18px;
        box-shadow: 0 18px 45px rgba(15, 23, 42, .16);
        backdrop-filter: blur(18px);
        -webkit-backdrop-filter: blur(18px);
    }

    .finance-hero {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        padding: 1.4rem;
        margin-bottom: 1rem;
    }

    .finance-kicker {
        color: var(--finance-accent);
        font-size: .75rem;
        font-weight: 800;
        letter-spacing: .12em;
        text-transform: uppercase;
        margin-bottom: .35rem;
    }

    .finance-title {
        color: var(--finance-text);
        font-size: clamp(1.35rem, 2vw, 2rem);
        font-weight: 800;
        margin: 0;
    }

    .finance-copy {
        color: var(--finance-muted);
        margin: .35rem 0 0;
        max-width: 760px;
    }

    .finance-badge {
        display: inline-flex;
        align-items: center;
        gap: .45rem;
        border-radius: 999px;
        padding: .45rem .75rem;
        border: 1px solid rgba(6, 182, 212, .22);
        color: var(--finance-accent);
        background: rgba(6, 182, 212, .10);
        font-weight: 700;
        white-space: nowrap;
    }

    .finance-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 1rem;
    }

    .finance-panel {
        padding: 1.25rem;
        min-height: 100%;
    }

    .finance-panel.locked {
        opacity: .65;
    }

    .finance-panel-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        margin-bottom: 1rem;
    }

    .finance-module {
        display: flex;
        align-items: center;
        gap: .85rem;
    }

    .finance-icon {
        width: 48px;
        height: 48px;
        border-radius: 14px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        color: #fff;
        background: linear-gradient(135deg, #0f172a, #06b6d4);
        box-shadow: 0 12px 28px rgba(6, 182, 212, .22);
        flex: 0 0 auto;
    }

    .finance-module h4 {
        color: var(--finance-text);
        font-size: 1.1rem;
        font-weight: 800;
        margin: 0;
    }

    .finance-module p {
        color: var(--finance-muted);
        margin: .15rem 0 0;
        font-size: .9rem;
    }

    .finance-stat-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: .75rem;
        margin-bottom: 1rem;
    }

    .finance-stat {
        border: 1px solid var(--finance-border);
        border-radius: 14px;
        padding: .85rem;
        background: rgba(255, 255, 255, .26);
    }

    html.dark .finance-stat {
        background: rgba(255, 255, 255, .05);
    }

    .finance-stat span {
        display: block;
        color: var(--finance-muted);
        font-size: .76rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .05em;
    }

    .finance-stat strong {
        display: block;
        color: var(--finance-text);
        font-size: 1.05rem;
        margin-top: .2rem;
    }

    .finance-actions {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: .65rem;
    }

    .finance-action {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: .45rem;
        min-height: 42px;
        border-radius: 12px;
        border: 1px solid var(--finance-border);
        color: var(--finance-text);
        background: rgba(255, 255, 255, .40);
        text-decoration: none;
        font-weight: 700;
        transition: transform .18s ease, border-color .18s ease, color .18s ease;
    }

    html.dark .finance-action {
        background: rgba(255, 255, 255, .06);
    }

    .finance-action:hover {
        color: var(--finance-accent);
        border-color: rgba(6, 182, 212, .45);
        transform: translateY(-1px);
    }

    @media (max-width: 992px) {
        .finance-grid,
        .finance-stat-grid,
        .finance-actions {
            grid-template-columns: 1fr;
        }

        .finance-hero {
            align-items: flex-start;
            flex-direction: column;
        }
    }
</style>
@endsection

@section('content')
<div class="finance-home">
    <div class="finance-hero">
        <div>
            <div class="finance-kicker">Finance Workspace</div>
            <h1 class="finance-title">Finance Dashboard</h1>
            <p class="finance-copy">
                One clean starting page for Fee Management and Finance / Payroll. Office Accounting tools stay protected unless the school plan includes that module.
            </p>
        </div>
        <span class="finance-badge">
            <i class="bi bi-shield-check"></i>
            Plan-aware access
        </span>
    </div>

    <x-alert />

    <div class="finance-grid">
        <section class="finance-panel {{ $hasFeeManagement ? '' : 'locked' }}">
            <div class="finance-panel-head">
                <div class="finance-module">
                    <span class="finance-icon"><i class="bi bi-cash-coin"></i></span>
                    <div>
                        <h4>Fee Management</h4>
                        <p>Fee setup, allocations, student dues, collection and reports.</p>
                    </div>
                </div>
                <span class="badge {{ $hasFeeManagement ? 'bg-success' : 'bg-secondary' }}">
                    {{ $hasFeeManagement ? 'Available' : 'Locked' }}
                </span>
            </div>

            @if($hasFeeManagement)
                <div class="finance-stat-grid">
                    <div class="finance-stat"><span>Fee Types</span><strong>{{ number_format($feeStats['fee_types'] ?? 0) }}</strong></div>
                    <div class="finance-stat"><span>Assigned Fees</span><strong>{{ number_format($feeStats['assigned'] ?? 0) }}</strong></div>
                    <div class="finance-stat"><span>Collected</span><strong>Rs. {{ number_format($feeStats['collected'] ?? 0, 2) }}</strong></div>
                    <div class="finance-stat"><span>Pending</span><strong>Rs. {{ number_format($feeStats['pending'] ?? 0, 2) }}</strong></div>
                </div>
                <div class="finance-actions">
                    <a class="finance-action" href="{{ route('admin.fee_type.list') }}"><i class="bi bi-tags"></i>Fee Types</a>
                    <a class="finance-action" href="{{ route('admin.fee_group.list') }}"><i class="bi bi-diagram-3"></i>Fee Groups</a>
                    <a class="finance-action" href="{{ route('admin.fee.list') }}"><i class="bi bi-people"></i>Student Fees</a>
                    <a class="finance-action" href="{{ route('admin.fee.report') }}"><i class="bi bi-file-earmark-bar-graph"></i>Fee Report</a>
                </div>
            @else
                <p class="finance-copy mb-0">Enable Fee Management in the school plan to use fee setup, collections, and reports.</p>
            @endif
        </section>

        <section class="finance-panel {{ $hasOfficeAccounting ? '' : 'locked' }}">
            <div class="finance-panel-head">
                <div class="finance-module">
                    <span class="finance-icon"><i class="bi bi-bank"></i></span>
                    <div>
                        <h4>Finance / Payroll</h4>
                        <p>Office accounting, deposits, expenses, vouchers, payroll and payslips.</p>
                    </div>
                </div>
                <span class="badge {{ $hasOfficeAccounting ? 'bg-success' : 'bg-secondary' }}">
                    {{ $hasOfficeAccounting ? 'Available' : 'Locked' }}
                </span>
            </div>

            @if($hasOfficeAccounting)
                <div class="finance-stat-grid">
                    <div class="finance-stat"><span>Accounts</span><strong>{{ number_format($officeStats['accounts'] ?? 0) }}</strong></div>
                    <div class="finance-stat"><span>Transactions</span><strong>{{ number_format($officeStats['transactions'] ?? 0) }}</strong></div>
                    <div class="finance-stat"><span>Balance</span><strong>Rs. {{ number_format($officeStats['balance'] ?? 0, 2) }}</strong></div>
                    <div class="finance-stat"><span>Payslips</span><strong>{{ number_format($officeStats['payslips'] ?? 0) }}</strong></div>
                </div>
                <div class="finance-actions">
                    <a class="finance-action" href="{{ route('admin.finance.approvals.index') }}"><i class="bi bi-shield-check"></i>Approvals</a>
                    <a class="finance-action" href="{{ route('admin.office-accounting.dashboard') }}"><i class="bi bi-speedometer2"></i>Accounting</a>
                    <a class="finance-action" href="{{ route('admin.office-accounting.deposits') }}"><i class="bi bi-arrow-down-circle"></i>Deposit</a>
                    <a class="finance-action" href="{{ route('admin.office-accounting.expenses') }}"><i class="bi bi-arrow-up-circle"></i>Expense</a>
                    <a class="finance-action" href="{{ route('admin.payroll.templates') }}"><i class="bi bi-receipt"></i>Payroll</a>
                </div>
            @else
                <p class="finance-copy mb-0">Finance / Payroll is hidden for this plan. Fee Management can still be used from this dashboard when enabled.</p>
            @endif
        </section>
    </div>
</div>
@endsection
