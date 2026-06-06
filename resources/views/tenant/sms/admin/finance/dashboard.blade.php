@extends('tenant.sms.layouts.app')

@section('style')
<style>
/* ── Finance Dashboard v2 ────────────────────────────────────────────────── */
.fd {
    --fd-bg:      rgba(255,255,255,.76);
    --fd-border:  rgba(15,23,42,.10);
    --fd-text:    #0f172a;
    --fd-muted:   #64748b;
    --fd-accent:  #1d4ed8;
    padding: .5rem 0 2.5rem;
}
html.dark .fd {
    --fd-bg:     rgba(15,23,42,.76);
    --fd-border: rgba(148,163,184,.18);
    --fd-text:   #f8fafc;
    --fd-muted:  #94a3b8;
}

/* Hero bar */
.fd-hero {
    background: var(--fd-bg);
    border: 1px solid var(--fd-border);
    border-radius: 16px;
    backdrop-filter: blur(16px);
    padding: 1.2rem 1.5rem;
    margin-bottom: 1.5rem;
    display: flex;
    align-items: center;
    gap: 1rem;
}
.fd-hero-title { font-size: clamp(1.3rem,2vw,1.9rem); font-weight: 800; color: var(--fd-text); margin: 0; }
.fd-hero-sub   { color: var(--fd-muted); font-size: .88rem; margin: .25rem 0 0; }
.fd-kicker     { font-size:.7rem; font-weight:800; letter-spacing:.12em; text-transform:uppercase; color: var(--fd-accent); margin-bottom:.3rem; }

/* Today bar */
.fd-today {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: .75rem;
    margin-bottom: 1.5rem;
}
.fd-today-card {
    background: var(--fd-bg);
    border: 1px solid var(--fd-border);
    border-radius: 12px;
    backdrop-filter: blur(12px);
    padding: 1rem 1.25rem;
    display: flex;
    align-items: center;
    gap: .9rem;
}
.fd-today-icon {
    width: 42px; height: 42px; border-radius: 10px;
    display: flex; align-items: center; justify-content: center;
    font-size: 1.15rem; flex-shrink: 0;
}
.fd-today-label { font-size: .72rem; color: var(--fd-muted); font-weight: 600; text-transform: uppercase; letter-spacing: .05em; }
.fd-today-value { font-size: 1.2rem; font-weight: 800; color: var(--fd-text); line-height: 1.1; }

/* Section grid */
.fd-sections {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 1rem;
}
@media(max-width: 900px) { .fd-sections { grid-template-columns: 1fr; } .fd-today { grid-template-columns: repeat(2,1fr); } }
@media(max-width: 500px) { .fd-today { grid-template-columns: 1fr; } }

/* Section cards */
.fd-card {
    background: var(--fd-bg);
    border: 1px solid var(--fd-border);
    border-radius: 16px;
    backdrop-filter: blur(14px);
    overflow: hidden;
    display: flex;
    flex-direction: column;
}
.fd-card.locked { opacity: .55; pointer-events: none; }
.fd-card-head {
    padding: 1rem 1.25rem .75rem;
    display: flex; align-items: center; justify-content: space-between;
    border-bottom: 1px solid var(--fd-border);
}
.fd-card-icon {
    width: 38px; height: 38px; border-radius: 9px;
    display: flex; align-items: center; justify-content: center;
    font-size: 1.1rem; flex-shrink: 0;
}
.fd-card-title  { font-size: 1rem; font-weight: 700; color: var(--fd-text); margin: 0 0 .15rem; }
.fd-card-desc   { font-size: .78rem; color: var(--fd-muted); margin: 0; }

/* Stats inside card */
.fd-stats {
    display: grid; grid-template-columns: repeat(3, 1fr);
    gap: 0;
    border-bottom: 1px solid var(--fd-border);
}
.fd-stat {
    padding: .75rem 1rem;
    border-right: 1px solid var(--fd-border);
    text-align: center;
}
.fd-stat:last-child { border-right: none; }
.fd-stat-label { font-size: .68rem; color: var(--fd-muted); font-weight: 600; text-transform: uppercase; letter-spacing: .04em; }
.fd-stat-value { font-size: 1.05rem; font-weight: 800; color: var(--fd-text); line-height: 1.2; margin-top: .15rem; }
.fd-stat-value.good  { color: #16a34a; }
.fd-stat-value.warn  { color: #d97706; }
.fd-stat-value.danger{ color: #dc2626; }
.fd-stat-value.info  { color: #0891b2; }

/* Action links */
.fd-actions {
    padding: .85rem 1rem;
    display: flex; flex-wrap: wrap; gap: .45rem;
    margin-top: auto;
}
.fd-btn {
    display: inline-flex; align-items: center; gap: .4rem;
    font-size: .78rem; font-weight: 600; padding: .38rem .75rem;
    border-radius: 7px; text-decoration: none; transition: all .15s;
    border: 1px solid var(--fd-border);
    color: var(--fd-text); background: rgba(255,255,255,.5);
}
html.dark .fd-btn { background: rgba(255,255,255,.07); }
.fd-btn:hover { background: var(--fd-accent); color: #fff; border-color: var(--fd-accent); }
.fd-btn i { font-size: .85rem; }

/* Alert pill */
.fd-pill {
    display: inline-flex; align-items: center; gap: .3rem;
    font-size: .7rem; font-weight: 700; padding: .2rem .6rem;
    border-radius: 999px;
}
.fd-pill-warn   { background: rgba(217,119,6,.12);  color: #b45309; border: 1px solid rgba(217,119,6,.25); }
.fd-pill-danger { background: rgba(220,38,38,.12);  color: #dc2626; border: 1px solid rgba(220,38,38,.25); }
.fd-pill-info   { background: rgba(8,145,178,.12);  color: #0891b2; border: 1px solid rgba(8,145,178,.25); }
.fd-pill-ok     { background: rgba(22,163,74,.12);  color: #16a34a; border: 1px solid rgba(22,163,74,.25); }
</style>
@endsection

@section('content')
<div class="fd container-fluid py-3">

    {{-- ── Hero ── --}}
    <div class="fd-hero">
        <div class="flex-grow-1">
            <div class="fd-kicker">Finance Workspace</div>
            <h1 class="fd-hero-title">Finance Dashboard</h1>
            <p class="fd-hero-sub">Central hub for Fee Management, Adjustments, Accounting &amp; Payroll.</p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            @if($hasFeeManagement)
            <a href="{{ route('admin.finance.invoices.index') }}" class="btn btn-sm btn-primary"><i class="bi bi-file-earmark-text me-1"></i>New Invoice</a>
            <a href="{{ route('admin.finance.payments.index') }}" class="btn btn-sm btn-outline-success"><i class="bi bi-cash-coin me-1"></i>Payments</a>
            @endif
        </div>
    </div>

    {{-- ── Today Quick Stats ── --}}
    @if($hasFeeManagement)
    <div class="fd-today">
        <div class="fd-today-card">
            <div class="fd-today-icon" style="background:rgba(29,78,216,.12);color:#1d4ed8"><i class="bi bi-cash-stack"></i></div>
            <div>
                <div class="fd-today-label">Collected Today</div>
                <div class="fd-today-value">Rs. {{ number_format($todayCollected, 2) }}</div>
            </div>
        </div>
        <div class="fd-today-card">
            <div class="fd-today-icon" style="background:rgba(22,163,74,.12);color:#16a34a"><i class="bi bi-graph-up-arrow"></i></div>
            <div>
                <div class="fd-today-label">This Month</div>
                <div class="fd-today-value">Rs. {{ number_format($monthCollected, 2) }}</div>
            </div>
        </div>
        <div class="fd-today-card">
            <div class="fd-today-icon" style="background:rgba(220,38,38,.12);color:#dc2626"><i class="bi bi-hourglass-split"></i></div>
            <div>
                <div class="fd-today-label">Outstanding</div>
                <div class="fd-today-value">Rs. {{ number_format($invoiceStats['totalOutstanding'] ?? 0, 2) }}</div>
            </div>
        </div>
        <div class="fd-today-card">
            <div class="fd-today-icon" style="background:rgba(217,119,6,.12);color:#d97706"><i class="bi bi-exclamation-triangle"></i></div>
            <div>
                <div class="fd-today-label">Overdue Invoices</div>
                <div class="fd-today-value">{{ number_format($invoiceStats['overdueCount'] ?? 0) }}</div>
            </div>
        </div>
    </div>
    @endif

    <div class="fd-sections">

        {{-- ══ 1. FEE MANAGEMENT ══ --}}
        @if($hasFeeManagement)
        <div class="fd-card">
            <div class="fd-card-head">
                <div class="d-flex align-items-center gap-2">
                    <div class="fd-card-icon" style="background:rgba(29,78,216,.12);color:#1d4ed8"><i class="bi bi-file-earmark-text-fill"></i></div>
                    <div>
                        <p class="fd-card-title">Fee Management</p>
                        <p class="fd-card-desc">Invoices, payments, fee structure &amp; discounts</p>
                    </div>
                </div>
                <div class="d-flex gap-1 flex-wrap">
                    @if(($invoiceStats['overdueCount'] ?? 0) > 0)
                        <span class="fd-pill fd-pill-danger"><i class="bi bi-exclamation-circle"></i>{{ $invoiceStats['overdueCount'] }} Overdue</span>
                    @endif
                    @if(($invoiceStats['draftCount'] ?? 0) > 0)
                        <span class="fd-pill fd-pill-warn"><i class="bi bi-pencil"></i>{{ $invoiceStats['draftCount'] }} Drafts</span>
                    @endif
                </div>
            </div>

            <div class="fd-stats">
                <div class="fd-stat">
                    <div class="fd-stat-label">Published</div>
                    <div class="fd-stat-value info">{{ number_format($invoiceStats['totalPublished'] ?? 0) }}</div>
                </div>
                <div class="fd-stat">
                    <div class="fd-stat-label">Paid</div>
                    <div class="fd-stat-value good">{{ number_format($invoiceStats['totalPaid'] ?? 0) }}</div>
                </div>
                <div class="fd-stat">
                    <div class="fd-stat-label">Outstanding</div>
                    <div class="fd-stat-value {{ ($invoiceStats['totalOutstanding'] ?? 0) > 0 ? 'danger' : 'good' }}">Rs. {{ number_format($invoiceStats['totalOutstanding'] ?? 0, 0) }}</div>
                </div>
            </div>

            <div class="fd-actions">
                <a class="fd-btn" href="{{ route('admin.finance.invoices.index') }}"><i class="bi bi-file-earmark-text"></i>Invoices</a>
                <a class="fd-btn" href="{{ route('admin.finance.payments.index') }}"><i class="bi bi-cash-coin"></i>Payments</a>
                <a class="fd-btn" href="{{ route('admin.finance.fee-types.index') }}"><i class="bi bi-tags-fill"></i>Fee Types</a>
                <a class="fd-btn" href="{{ route('admin.finance.fee-structure.index') }}"><i class="bi bi-grid-3x3"></i>Matrix</a>
                <a class="fd-btn" href="{{ route('admin.finance.discounts.index') }}"><i class="bi bi-percent"></i>Scholarships</a>
            </div>
        </div>

        {{-- ══ 2. ADJUSTMENTS ══ --}}
        <div class="fd-card">
            <div class="fd-card-head">
                <div class="d-flex align-items-center gap-2">
                    <div class="fd-card-icon" style="background:rgba(8,145,178,.12);color:#0891b2"><i class="bi bi-sliders"></i></div>
                    <div>
                        <p class="fd-card-title">Adjustment Ledger</p>
                        <p class="fd-card-desc">Advances, credit &amp; debit notes, bad debt</p>
                    </div>
                </div>
                <div class="d-flex gap-1 flex-wrap">
                    @if(($adjustmentStats['pendingCreditNotes'] ?? 0) > 0)
                        <span class="fd-pill fd-pill-warn"><i class="bi bi-file-minus"></i>{{ $adjustmentStats['pendingCreditNotes'] }} CN pending</span>
                    @endif
                    @if(($adjustmentStats['pendingDebitNotes'] ?? 0) > 0)
                        <span class="fd-pill fd-pill-warn"><i class="bi bi-file-plus"></i>{{ $adjustmentStats['pendingDebitNotes'] }} DN pending</span>
                    @endif
                </div>
            </div>

            <div class="fd-stats">
                <div class="fd-stat">
                    <div class="fd-stat-label">Advance Held</div>
                    <div class="fd-stat-value info">Rs. {{ number_format($adjustmentStats['advanceBalance'] ?? 0, 0) }}</div>
                </div>
                <div class="fd-stat">
                    <div class="fd-stat-label">Bad Debt</div>
                    <div class="fd-stat-value danger">Rs. {{ number_format($adjustmentStats['badDebtTotal'] ?? 0, 0) }}</div>
                </div>
                <div class="fd-stat">
                    <div class="fd-stat-label">Recovered</div>
                    <div class="fd-stat-value good">Rs. {{ number_format($adjustmentStats['badDebtRecovered'] ?? 0, 0) }}</div>
                </div>
            </div>

            <div class="fd-actions">
                <a class="fd-btn" href="{{ route('admin.finance.advance-deposits.index') }}"><i class="bi bi-piggy-bank-fill"></i>Advance Deposits</a>
                <a class="fd-btn" href="{{ route('admin.finance.credit-notes.index') }}"><i class="bi bi-file-minus-fill"></i>Credit Notes</a>
                <a class="fd-btn" href="{{ route('admin.finance.debit-notes.index') }}"><i class="bi bi-file-plus-fill"></i>Debit Notes</a>
                <a class="fd-btn" href="{{ route('admin.finance.bad-debt.index') }}"><i class="bi bi-x-circle-fill"></i>Bad Debt</a>
            </div>
        </div>

        {{-- ══ 3. FEE SETUP & CONFIG ══ --}}
        <div class="fd-card">
            <div class="fd-card-head">
                <div class="d-flex align-items-center gap-2">
                    <div class="fd-card-icon" style="background:rgba(124,58,237,.12);color:#7c3aed"><i class="bi bi-gear-wide-connected"></i></div>
                    <div>
                        <p class="fd-card-title">Fee Setup & Configuration</p>
                        <p class="fd-card-desc">Fee types, structure matrix, fiscal years, templates</p>
                    </div>
                </div>
            </div>

            <div class="fd-stats">
                <div class="fd-stat">
                    <div class="fd-stat-label">Fee Types</div>
                    <div class="fd-stat-value">{{ number_format($feeConfigStats['feeTypes'] ?? 0) }}</div>
                </div>
                <div class="fd-stat">
                    <div class="fd-stat-label">Matrix Entries</div>
                    <div class="fd-stat-value">{{ number_format($feeConfigStats['matrixEntries'] ?? 0) }}</div>
                </div>
                <div class="fd-stat">
                    <div class="fd-stat-label">Active Discounts</div>
                    <div class="fd-stat-value info">{{ number_format($feeConfigStats['scholarships'] ?? 0) }}</div>
                </div>
            </div>

            <div class="fd-actions">
                <a class="fd-btn" href="{{ route('admin.finance.setup.index') }}"><i class="bi bi-gear-wide-connected"></i>Setup Hub</a>
                <a class="fd-btn" href="{{ route('admin.finance.fiscal-years.index') }}"><i class="bi bi-calendar-range"></i>Fiscal Years</a>
                <a class="fd-btn" href="{{ route('admin.finance.payment-periods.index') }}"><i class="bi bi-clock-history"></i>Pay Periods</a>
                <a class="fd-btn" href="{{ route('admin.finance.chart-of-accounts.index') }}"><i class="bi bi-journal-text"></i>Chart of Accounts</a>
                <a class="fd-btn" href="{{ route('admin.finance.config.index') }}"><i class="bi bi-toggles"></i>System Config</a>
                <a class="fd-btn" href="{{ route('admin.finance.templates.index') }}"><i class="bi bi-layout-text-window"></i>Templates</a>
            </div>
        </div>
        @endif

        {{-- ══ 4. OFFICE ACCOUNTING ══ --}}
        @if($hasOfficeAccounting)
        <div class="fd-card">
            <div class="fd-card-head">
                <div class="d-flex align-items-center gap-2">
                    <div class="fd-card-icon" style="background:rgba(5,150,105,.12);color:#059669"><i class="bi bi-bank2"></i></div>
                    <div>
                        <p class="fd-card-title">Office Accounting</p>
                        <p class="fd-card-desc">Accounts, deposits, expenses, vouchers</p>
                    </div>
                </div>
                <span class="fd-pill fd-pill-ok"><i class="bi bi-check-circle-fill"></i>Active</span>
            </div>

            <div class="fd-stats">
                <div class="fd-stat">
                    <div class="fd-stat-label">Accounts</div>
                    <div class="fd-stat-value">{{ number_format($officeStats['accounts'] ?? 0) }}</div>
                </div>
                <div class="fd-stat">
                    <div class="fd-stat-label">Balance</div>
                    <div class="fd-stat-value good">Rs. {{ number_format($officeStats['balance'] ?? 0, 0) }}</div>
                </div>
                <div class="fd-stat">
                    <div class="fd-stat-label">Transactions</div>
                    <div class="fd-stat-value">{{ number_format($officeStats['transactions'] ?? 0) }}</div>
                </div>
            </div>

            <div class="fd-actions">
                <a class="fd-btn" href="{{ route('admin.office-accounting.dashboard') }}"><i class="bi bi-speedometer2"></i>Dashboard</a>
                <a class="fd-btn" href="{{ route('admin.office-accounting.deposits') }}"><i class="bi bi-arrow-down-circle"></i>Deposit</a>
                <a class="fd-btn" href="{{ route('admin.office-accounting.expenses') }}"><i class="bi bi-arrow-up-circle"></i>Expense</a>
                <a class="fd-btn" href="{{ route('admin.office-accounting.transactions') }}"><i class="bi bi-list-ol"></i>Transactions</a>
                <a class="fd-btn" href="{{ route('admin.office-accounting.accounts') }}"><i class="bi bi-bank"></i>Accounts</a>
                <a class="fd-btn" href="{{ route('admin.finance.approvals.index') }}"><i class="bi bi-shield-check"></i>Approvals</a>
            </div>
        </div>

        {{-- ══ 5. PAYROLL & HR ══ --}}
        <div class="fd-card">
            <div class="fd-card-head">
                <div class="d-flex align-items-center gap-2">
                    <div class="fd-card-icon" style="background:rgba(245,158,11,.12);color:#d97706"><i class="bi bi-receipt-cutoff"></i></div>
                    <div>
                        <p class="fd-card-title">Payroll & HR</p>
                        <p class="fd-card-desc">Salary, payslips, leaves, loans, advances</p>
                    </div>
                </div>
                @if(($payrollStats['payslipsThisMonth'] ?? 0) > 0)
                    <span class="fd-pill fd-pill-info"><i class="bi bi-receipt"></i>{{ $payrollStats['payslipsThisMonth'] }} this month</span>
                @endif
            </div>

            <div class="fd-stats">
                <div class="fd-stat">
                    <div class="fd-stat-label">This Month</div>
                    <div class="fd-stat-value info">{{ number_format($payrollStats['payslipsThisMonth'] ?? 0) }} slips</div>
                </div>
                <div class="fd-stat">
                    <div class="fd-stat-label">Total Payslips</div>
                    <div class="fd-stat-value">{{ number_format($payrollStats['totalPayslips'] ?? 0) }}</div>
                </div>
                <div class="fd-stat">
                    <div class="fd-stat-label">Reports</div>
                    <div class="fd-stat-value">—</div>
                </div>
            </div>

            <div class="fd-actions">
                <a class="fd-btn" href="{{ route('admin.payroll.runs.index') }}"><i class="bi bi-play-circle-fill"></i>Payroll Runs</a>
                <a class="fd-btn" href="{{ route('admin.payroll.payments') }}"><i class="bi bi-cash-stack"></i>Salary Payment</a>
                <a class="fd-btn" href="{{ route('admin.staff-payslips.index') }}"><i class="bi bi-receipt-cutoff"></i>Payslips</a>
                <a class="fd-btn" href="{{ route('admin.payroll.advances') }}"><i class="bi bi-cash-coin"></i>Advances</a>
                <a class="fd-btn" href="{{ route('admin.staff.loans.index') }}"><i class="bi bi-bank"></i>Staff Loans</a>
                <a class="fd-btn" href="{{ route('admin.payroll.leaves') }}"><i class="bi bi-calendar2-check"></i>Leaves</a>
            </div>
        </div>
        @endif

        {{-- ══ 6. OTHER COLLECTIONS ══ --}}
        @if($hasFeeManagement)
        <div class="fd-card">
            <div class="fd-card-head">
                <div class="d-flex align-items-center gap-2">
                    <div class="fd-card-icon" style="background:rgba(236,72,153,.12);color:#db2777"><i class="bi bi-collection-fill"></i></div>
                    <div>
                        <p class="fd-card-title">Other Collections</p>
                        <p class="fd-card-desc">Hostel, transport, coaching, canteen &amp; library</p>
                    </div>
                </div>
            </div>

            <div class="fd-actions" style="padding: 1.1rem 1rem;">
                <a class="fd-btn" href="{{ route('admin.fee.other.hostel') }}"><i class="bi bi-building-fill"></i>Hostel Finance</a>
                <a class="fd-btn" href="{{ route('admin.fee.other.transport') }}"><i class="bi bi-bus-front-fill"></i>Transport</a>
                <a class="fd-btn" href="{{ route('admin.fee.other.coaching') }}"><i class="bi bi-mortarboard-fill"></i>Coaching</a>
                <a class="fd-btn" href="{{ route('admin.fee.other.canteen') }}"><i class="bi bi-cup-hot-fill"></i>Canteen Wallet</a>
                <a class="fd-btn" href="{{ route('admin.fee.recurring') }}"><i class="bi bi-arrow-repeat"></i>Recurring Billing</a>
                <a class="fd-btn" href="{{ route('admin.library.fine.list') }}"><i class="bi bi-book-fill"></i>Library Fines</a>
            </div>
        </div>

        {{-- ══ 7. REPORTS ══ --}}
        <div class="fd-card">
            <div class="fd-card-head">
                <div class="d-flex align-items-center gap-2">
                    <div class="fd-card-icon" style="background:rgba(99,102,241,.12);color:#6366f1"><i class="bi bi-graph-up-arrow"></i></div>
                    <div>
                        <p class="fd-card-title">Reports & Analytics</p>
                        <p class="fd-card-desc">Payment reports, audit trail, advanced finance reports</p>
                    </div>
                </div>
            </div>

            <div class="fd-actions" style="padding: 1.1rem 1rem;">
                <a class="fd-btn" href="{{ route('admin.fee.report') }}"><i class="bi bi-bar-chart-line-fill"></i>Payment Report</a>
                <a class="fd-btn" href="{{ route('admin.finance-report.index') }}"><i class="bi bi-graph-up-arrow"></i>Advanced Report</a>
                <a class="fd-btn" href="{{ route('admin.finance.payments.index') }}"><i class="bi bi-list-columns-reverse"></i>Payment Ledger</a>
                <a class="fd-btn" href="{{ route('admin.finance.invoices.index', ['status' => 'paid']) }}"><i class="bi bi-check2-all"></i>Paid Invoices</a>
                <a class="fd-btn" href="{{ route('admin.finance.invoices.index', ['overdue' => 1]) }}"><i class="bi bi-exclamation-triangle-fill"></i>Overdue</a>
            </div>
        </div>
        @endif

    </div>{{-- /fd-sections --}}
</div>
@endsection
