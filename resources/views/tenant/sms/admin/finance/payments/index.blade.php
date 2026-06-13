@extends('tenant.sms.layouts.app')

@section('style')
<style>
.pay-page { padding:.5rem 0 2rem; }

/* Tab switcher */
.pay-tabs {
    display:flex;gap:0;background:#fff;border:1px solid #e2e8f0;
    border-radius:12px;padding:4px;margin-bottom:1rem;width:fit-content;
}
.pay-tab {
    padding:.45rem 1.25rem;border-radius:9px;font-size:.85rem;font-weight:600;
    cursor:pointer;border:none;background:transparent;color:#64748b;transition:.15s;
    text-decoration:none;display:inline-flex;align-items:center;gap:.4rem;
}
.pay-tab.active{background:#1d4ed8;color:#fff;box-shadow:0 2px 8px rgba(29,78,216,.3)}

/* Stats */
.pay-stats{display:grid;grid-template-columns:repeat(4,1fr);gap:.75rem;margin-bottom:1rem}
@media(max-width:768px){.pay-stats{grid-template-columns:repeat(2,1fr)}}
.pay-stat{background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:.85rem 1rem;display:flex;align-items:center;gap:.8rem}
.pay-stat-icon{width:40px;height:40px;border-radius:9px;display:flex;align-items:center;justify-content:center;font-size:1rem;flex-shrink:0}
.pay-stat-label{font-size:.7rem;color:#64748b;font-weight:600;text-transform:uppercase;letter-spacing:.05em}
.pay-stat-value{font-size:1.2rem;font-weight:800;line-height:1.1;margin-top:1px}

/* Collect button */
.btn-collect{
    background:#16a34a;color:#fff;border:none;border-radius:8px;
    padding:.38rem .9rem;font-size:.82rem;font-weight:700;
    display:inline-flex;align-items:center;gap:.35rem;transition:.12s;
    text-decoration:none;white-space:nowrap;
}
.btn-collect:hover{background:#15803d;color:#fff}

.pay-table th{background:#f8fafc;font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:#475569;padding:.6rem .9rem}
.pay-table td{padding:.65rem .9rem;font-size:.86rem;vertical-align:middle}
.pay-table tr.overdue-row{background:rgba(254,243,199,.3)}

.balance-badge{
    display:inline-flex;align-items:center;
    background:#fee2e2;color:#dc2626;
    border-radius:7px;padding:.15rem .6rem;
    font-size:.8rem;font-weight:700;
}
.paid-badge{background:#dcfce7;color:#16a34a}
</style>
@endsection

@section('content')
@php
    $sessionId = $sessionId ?? $currentAcademicSessionId;
    $tab = request('tab', 'collect'); // 'collect' | 'history'
@endphp
<main class="app-main">
    <div class="app-content-header">
        <div class="container-fluid">
            <div class="row align-items-center py-1">
                <div class="col">
                    <h4 class="mb-0 fw-semibold"><i class="bi bi-cash-coin me-2 text-success"></i>Payment</h4>
                    <small class="text-muted">Collect money against published invoices</small>
                </div>
                <div class="col-auto d-flex gap-2">
                    <a href="{{ route('admin.finance.payments.quick') }}" class="btn btn-success btn-sm fw-semibold">
                        <i class="bi bi-lightning-fill me-1"></i>Quick Payment
                    </a>
                    <a href="{{ route('admin.finance.invoices.index') }}" class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-file-earmark-text me-1"></i>Invoices
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="app-content">
        <div class="container-fluid pay-page">
            @include('tenant.sms.admin.finance._alerts')

            {{-- ══ STATS ══ --}}
            <div class="pay-stats">
                <div class="pay-stat">
                    <div class="pay-stat-icon" style="background:#fef9c3;color:#ca8a04"><i class="bi bi-hourglass-split"></i></div>
                    <div><div class="pay-stat-label">Awaiting Payment</div><div class="pay-stat-value" style="color:#ca8a04">{{ $unpaidCount }}</div></div>
                </div>
                <div class="pay-stat">
                    <div class="pay-stat-icon" style="background:#fee2e2;color:#dc2626"><i class="bi bi-exclamation-triangle-fill"></i></div>
                    <div><div class="pay-stat-label">Outstanding Balance</div><div class="pay-stat-value text-danger" style="font-size:.95rem">Rs.&nbsp;{{ number_format($totalOutstanding, 0) }}</div></div>
                </div>
                <div class="pay-stat">
                    <div class="pay-stat-icon" style="background:#dcfce7;color:#16a34a"><i class="bi bi-cash-stack"></i></div>
                    <div><div class="pay-stat-label">Collected Today</div><div class="pay-stat-value text-success" style="font-size:.95rem">Rs.&nbsp;{{ number_format($todayTotal, 0) }}</div></div>
                </div>
                <div class="pay-stat">
                    <div class="pay-stat-icon" style="background:#dbeafe;color:#1d4ed8"><i class="bi bi-graph-up-arrow"></i></div>
                    <div><div class="pay-stat-label">This Month</div><div class="pay-stat-value text-primary" style="font-size:.95rem">Rs.&nbsp;{{ number_format($monthTotal, 0) }}</div></div>
                </div>
            </div>

            {{-- ══ TAB SWITCHER ══ --}}
            <div class="pay-tabs">
                <a href="{{ route('admin.finance.payments.index', request()->except('tab')) }}"
                   class="pay-tab {{ $tab === 'collect' ? 'active' : '' }}">
                    <i class="bi bi-cash-coin"></i>
                    Collect Payment
                    @if($unpaidCount > 0)
                        <span class="badge bg-danger ms-1" style="font-size:.65rem">{{ $unpaidCount }}</span>
                    @endif
                </a>
                <a href="{{ route('admin.finance.payments.index', array_merge(request()->all(), ['tab'=>'history'])) }}"
                   class="pay-tab {{ $tab === 'history' ? 'active' : '' }}">
                    <i class="bi bi-clock-history"></i>
                    Payment History
                </a>
            </div>

            {{-- ══ TAB: COLLECT PAYMENT ══ --}}
            @if($tab === 'collect')

            {{-- Filters --}}
            <div class="card border-0 shadow-sm rounded-3 mb-3" style="border-left:3px solid #16a34a!important">
                <div class="card-body py-2">
                    <form method="GET" class="d-flex align-items-center gap-2 flex-wrap">
                        <input type="hidden" name="tab" value="collect">
                        <select name="session_id" class="form-select form-select-sm" style="max-width:130px" onchange="this.form.submit()">
                            @foreach($sessions as $s)
                                <option value="{{ $s->id }}" @selected($s->id == $sessionId)>{{ $s->name }}</option>
                            @endforeach
                        </select>
                        <select name="class_id" class="form-select form-select-sm" style="max-width:140px" onchange="this.form.submit()">
                            <option value="">All Classes</option>
                            @foreach($classes as $c)
                                <option value="{{ $c->id }}" @selected(request('class_id') == $c->id)>{{ $c->name }}</option>
                            @endforeach
                        </select>
                        <select name="inv_status" class="form-select form-select-sm" style="max-width:150px" onchange="this.form.submit()">
                            <option value="" @selected(!request('inv_status'))>Unpaid + Partial</option>
                            <option value="published" @selected(request('inv_status')==='published')>Unpaid Only</option>
                            <option value="partial" @selected(request('inv_status')==='partial')>Partial Only</option>
                        </select>
                        <input type="text" name="q" class="form-control form-control-sm" style="max-width:200px"
                               placeholder="Student name / adm. no." value="{{ request('q') }}">
                        <button class="btn btn-sm btn-outline-secondary"><i class="bi bi-funnel me-1"></i>Filter</button>
                        @if(request()->anyFilled(['class_id','inv_status','q']))
                            <a href="{{ route('admin.finance.payments.index', ['tab'=>'collect','session_id'=>$sessionId]) }}" class="btn btn-sm btn-link text-muted p-0">Clear</a>
                        @endif
                    </form>
                </div>
            </div>

            {{-- Unpaid invoices table --}}
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-header border-0 py-2 px-3 d-flex justify-content-between align-items-center" style="background:#f0fdf4">
                    <span class="small fw-semibold text-success"><i class="bi bi-cash-coin me-1"></i>{{ $pendingInvoices->total() }} invoice(s) awaiting payment</span>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover mb-0 pay-table">
                        <thead>
                            <tr>
                                <th>Invoice #</th>
                                <th>Student</th>
                                <th>Class</th>
                                <th class="text-end">Invoice Total</th>
                                <th class="text-end">Already Paid</th>
                                <th class="text-end">Balance Due</th>
                                <th>Due Date</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($pendingInvoices as $inv)
                            <tr class="{{ $inv->is_overdue ? 'overdue-row' : '' }}">
                                <td>
                                    <a href="{{ route('admin.finance.invoices.show', $inv) }}" class="fw-semibold text-decoration-none text-primary">{{ $inv->invoice_no }}</a>
                                </td>
                                <td>
                                    <div class="fw-semibold">{{ $inv->student?->name }}</div>
                                    <small class="text-muted">{{ $inv->student?->admission_number }}</small>
                                </td>
                                <td><small class="text-muted">{{ $inv->classModel?->name ?? '—' }}</small></td>
                                <td class="text-end">Rs.&nbsp;{{ number_format($inv->net_amount, 2) }}</td>
                                <td class="text-end">
                                    @if($inv->paid_amount > 0)
                                        <span class="paid-badge balance-badge">Rs.&nbsp;{{ number_format($inv->paid_amount, 2) }}</span>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <span class="balance-badge">Rs.&nbsp;{{ number_format($inv->balance, 2) }}</span>
                                </td>
                                <td>
                                    <span class="{{ $inv->is_overdue ? 'text-danger fw-semibold' : 'text-muted' }} small">
                                        {{ bs_date($inv->due_date, 'd M Y') ?? '—' }}
                                        @if($inv->is_overdue) <span class="badge bg-danger ms-1" style="font-size:.62rem">Overdue</span> @endif
                                    </span>
                                </td>
                                <td>
                                    <a href="{{ route('admin.finance.payments.collect', $inv) }}" class="btn-collect">
                                        <i class="bi bi-cash-coin"></i>Collect
                                    </a>
                                </td>
                            </tr>
                            @empty
                            <tr><td colspan="8">
                                <div style="text-align:center;padding:2.5rem 1rem;color:#94a3b8">
                                    <i class="bi bi-check-circle-fill d-block fs-2 mb-2 text-success opacity-50"></i>
                                    @if(request()->anyFilled(['class_id','inv_status','q']))
                                        No invoices match your filters.
                                    @else
                                        All invoices are paid up! 🎉
                                    @endif
                                </div>
                            </td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($pendingInvoices->hasPages())
                    <div class="p-3 border-top">{{ $pendingInvoices->links() }}</div>
                @endif
            </div>

            {{-- ══ TAB: PAYMENT HISTORY ══ --}}
            @else

            {{-- Filters --}}
            <div class="card border-0 shadow-sm rounded-3 mb-3">
                <div class="card-body py-2">
                    <form method="GET" class="d-flex align-items-center gap-2 flex-wrap">
                        <input type="hidden" name="tab" value="history">
                        <input type="date" name="date_from" class="form-control form-control-sm" style="max-width:140px" value="{{ request('date_from') }}">
                        <span class="text-muted small">to</span>
                        <input type="date" name="date_to" class="form-control form-control-sm" style="max-width:140px" value="{{ request('date_to') }}">
                        <select name="method" class="form-select form-select-sm" style="max-width:130px">
                            <option value="">All Methods</option>
                            @foreach($methods as $m)
                                <option value="{{ $m->method_key }}" @selected(request('method') === $m->method_key)>{{ $m->display_name }}</option>
                            @endforeach
                        </select>
                        <button class="btn btn-sm btn-outline-secondary"><i class="bi bi-funnel me-1"></i>Filter</button>
                    </form>
                </div>
            </div>

            <div class="card border-0 shadow-sm rounded-3">
                <div class="table-responsive">
                    <table class="table table-hover mb-0 pay-table">
                        <thead>
                            <tr>
                                <th>Receipt #</th>
                                <th>Student</th>
                                <th>Invoice</th>
                                <th>Date</th>
                                <th>Method</th>
                                <th class="text-end">Amount</th>
                                <th>Collected By</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($payments as $p)
                            <tr>
                                <td><code class="small">{{ $p->receipt_no }}</code></td>
                                <td>
                                    <a href="{{ route('admin.finance.invoices.billing-sheet', $p->student_id) }}" class="fw-semibold text-decoration-none text-dark">
                                        {{ $p->student?->name }}
                                    </a>
                                    <small class="text-muted d-block">{{ $p->student?->admission_number }}</small>
                                </td>
                                <td><a href="{{ route('admin.finance.invoices.show', $p->fee_invoice_id) }}" class="text-decoration-none"><code>{{ $p->invoice?->invoice_no }}</code></a></td>
                                <td class="text-muted small">{{ bs_date($p->payment_date, 'd M Y') }}</td>
                                <td><span class="badge bg-light text-dark border small">{{ $p->method_label }}</span></td>
                                <td class="text-end fw-semibold text-success">Rs.&nbsp;{{ number_format($p->amount, 2) }}</td>
                                <td class="text-muted small">{{ $p->collector?->name ?? '—' }}</td>
                                <td>
                                    <div class="d-flex gap-1">
                                        <a href="{{ route('admin.finance.payments.receipt', $p) }}" class="btn btn-sm btn-outline-secondary" title="View Receipt"><i class="bi bi-receipt"></i></a>
                                        <a href="{{ route('admin.finance.payments.receipt.print', $p) }}" class="btn btn-sm btn-outline-dark" target="_blank" title="Print"><i class="bi bi-printer"></i></a>
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr><td colspan="8" class="text-center text-muted py-5">No payment records found.</td></tr>
                            @endforelse
                        </tbody>
                        @if($payments->count())
                        <tfoot class="table-light">
                            <tr>
                                <td colspan="5" class="text-end fw-bold small">Page Total:</td>
                                <td class="text-end fw-bold text-success">Rs.&nbsp;{{ number_format($payments->sum('amount'), 2) }}</td>
                                <td colspan="2"></td>
                            </tr>
                        </tfoot>
                        @endif
                    </table>
                </div>
                @if($payments->hasPages())
                    <div class="p-3 border-top">{{ $payments->links() }}</div>
                @endif
            </div>
            @endif

        </div>
    </div>
</main>
@endsection
