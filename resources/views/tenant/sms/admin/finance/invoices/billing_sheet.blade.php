@extends('tenant.sms.layouts.app')
@section('content')
@php
    $isEditor   = isset($invoice) && $invoice !== null;
    $studentObj = $isEditor ? ($invoice->student ?? null) : ($student ?? null);
@endphp
<main class="app-main">
    {{-- ── Header ── --}}
    <div class="app-content-header">
        <div class="container-fluid">
            <div class="row align-items-center py-1">
                <div class="col">
                    <h4 class="mb-0 fw-semibold">
                        <i class="bi bi-person-lines-fill me-2 text-primary"></i>
                        {{ $studentObj?->name ?? 'Billing Sheet' }}
                    </h4>
                    @if($studentObj)
                        <small class="text-muted">
                            @if($studentObj->admission_number) Adm: {{ $studentObj->admission_number }} &bull; @endif
                            {{ $studentObj->myClass?->name ?? 'No Class' }}
                        </small>
                    @endif
                </div>
                <div class="col-auto d-flex gap-1">
                    @if(!$isEditor && $studentObj)
                        <form action="{{ route('admin.finance.invoices.create-draft', $studentObj->id) }}" method="POST">
                            @csrf
                            <button class="btn btn-primary btn-sm"><i class="bi bi-plus-circle me-1"></i>New Invoice</button>
                        </form>
                    @endif
                    <a href="{{ route('admin.finance.invoices.index') }}" class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-arrow-left me-1"></i>All Invoices
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="app-content">
        <div class="container-fluid">
            @include('tenant.sms.admin.finance._alerts')

            @if($isEditor)
            {{-- ══════════════════════════════════════════════════════════════
                 DRAFT INVOICE EDITOR
            ══════════════════════════════════════════════════════════════ --}}

            <div class="alert alert-primary d-flex align-items-center mb-3 py-2">
                <i class="bi bi-file-earmark-text-fill me-2 fs-5 flex-shrink-0"></i>
                <div class="flex-grow-1">
                    Editing draft <strong>{{ $invoice->invoice_no }}</strong> for
                    <strong>{{ $studentObj?->name }}</strong>
                    &bull; {{ $studentObj?->myClass?->name }}
                </div>
                <span class="badge bg-secondary ms-2">DRAFT</span>
            </div>

            <div class="row g-3">

                {{-- ── LEFT: Invoice Lines ── --}}
                <div class="col-lg-7">
                    <div class="card border-0 shadow-sm rounded-3 mb-3">
                        <div class="card-header bg-primary bg-opacity-10 border-0 d-flex justify-content-between align-items-center">
                            <h6 class="mb-0 fw-semibold text-primary">Invoice Lines</h6>
                            <small class="text-muted">{{ $invoice->lines->count() }} item(s)</small>
                        </div>
                        <div class="card-body p-0">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Description</th>
                                        <th>Type</th>
                                        <th class="text-end">Amount</th>
                                        <th class="text-end text-danger">Discount</th>
                                        <th class="text-end">Net</th>
                                        <th width="42"></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($invoice->lines as $line)
                                    <tr>
                                        <td class="fw-semibold">{{ $line->description }}</td>
                                        <td>
                                            <span class="badge bg-{{ match($line->line_type) {
                                                'regular'  => 'light text-dark border',
                                                'additional' => 'info text-dark',
                                                'custom'   => 'warning text-dark',
                                                'late_fee' => 'danger',
                                                default    => 'secondary'
                                            } }}">{{ ucfirst($line->line_type) }}</span>
                                        </td>
                                        <td class="text-end">Rs.&nbsp;{{ number_format($line->unit_amount, 2) }}</td>
                                        <td class="text-end text-danger small">
                                            {{ $line->discount_amount > 0 ? '−'.number_format($line->discount_amount,2) : '—' }}
                                        </td>
                                        <td class="text-end fw-semibold">Rs.&nbsp;{{ number_format($line->net_amount, 2) }}</td>
                                        <td>
                                            <form action="{{ route('admin.finance.invoices.lines.remove', [$invoice, $line->id]) }}" method="POST"
                                                  onsubmit="return confirm('Remove this line?')">
                                                @csrf @method('DELETE')
                                                <button class="btn btn-sm btn-outline-danger border-0"><i class="bi bi-x-lg"></i></button>
                                            </form>
                                        </td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="6" class="text-center text-muted py-4">
                                            <i class="bi bi-inbox fs-3 d-block mb-1"></i>
                                            No lines yet. Use the panels on the right to add fees.
                                        </td>
                                    </tr>
                                    @endforelse
                                </tbody>
                                @if($invoice->lines->isNotEmpty())
                                <tfoot class="table-light">
                                    @if($invoice->discount_total > 0)
                                    <tr>
                                        <td colspan="4" class="text-end text-danger small">Total Discount:</td>
                                        <td class="text-end text-danger small">−Rs.&nbsp;{{ number_format($invoice->discount_total, 2) }}</td>
                                        <td></td>
                                    </tr>
                                    @endif
                                    <tr>
                                        <td colspan="4" class="text-end fw-bold">Net Payable:</td>
                                        <td class="text-end fw-bold text-success fs-5">Rs.&nbsp;{{ number_format($invoice->net_amount, 2) }}</td>
                                        <td></td>
                                    </tr>
                                </tfoot>
                                @endif
                            </table>
                        </div>
                    </div>

                    {{-- Publish strip --}}
                    @if($invoice->lines->isNotEmpty())
                    <div class="card border-0 shadow-sm rounded-3" style="border-left:4px solid #16a34a !important">
                        <div class="card-body py-2 d-flex align-items-center justify-content-between gap-2 flex-wrap">
                            <div>
                                <span class="fw-bold text-success">Ready to publish?</span>
                                <small class="text-muted ms-2">Invoice will be locked once published.</small>
                            </div>
                            <form action="{{ route('admin.finance.invoices.publish', $invoice) }}" method="POST"
                                  onsubmit="return confirm('Publish this invoice? Lines cannot be changed after publishing.')">
                                @csrf
                                <button class="btn btn-success">
                                    <i class="bi bi-send-check me-1"></i>Publish Invoice
                                </button>
                            </form>
                        </div>
                    </div>
                    @endif
                </div>

                {{-- ── RIGHT: Add Panels ── --}}
                <div class="col-lg-5">

                    {{-- Panel 1: Add Fee Type --}}
                    <div class="card border-0 shadow-sm rounded-3 mb-2">
                        <div class="card-header bg-success bg-opacity-10 border-0 py-2"
                             style="cursor:pointer" data-bs-toggle="collapse" data-bs-target="#panelFeeType">
                            <h6 class="mb-0 fw-semibold text-success small">
                                <i class="bi bi-tags me-1"></i>Add Fee Type
                                <i class="bi bi-chevron-down float-end small mt-1"></i>
                            </h6>
                        </div>
                        <div class="collapse show" id="panelFeeType">
                            <div class="card-body pt-2 pb-3">
                                <form action="{{ route('admin.finance.invoices.lines.add', $invoice) }}" method="POST">
                                    @csrf
                                    <div class="mb-2">
                                        <select name="fee_type_id" class="form-select form-select-sm" required>
                                            <option value="">— Select Fee Type —</option>
                                            @foreach($feeTypes as $ft)
                                                <option value="{{ $ft->id }}">
                                                    {{ $ft->name }}
                                                    @if($ft->amount > 0) — Rs.&nbsp;{{ number_format($ft->amount, 0) }} @endif
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="row g-1 mb-2">
                                        <div class="col-7">
                                            <input type="number" name="amount" class="form-control form-control-sm"
                                                   placeholder="Amount (blank = auto-fill)" step="0.01" min="0">
                                        </div>
                                        @if($periods->isNotEmpty())
                                        <div class="col-5">
                                            <select name="period_id" class="form-select form-select-sm">
                                                <option value="">No Period</option>
                                                @foreach($periods as $p)
                                                    <option value="{{ $p->id }}">{{ $p->name }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        @endif
                                    </div>
                                    <button class="btn btn-sm btn-success w-100">
                                        <i class="bi bi-plus me-1"></i>Add Line
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>

                    {{-- Panel 2: Add Entire Fee Group --}}
                    @if($feeGroups->isNotEmpty())
                    <div class="card border-0 shadow-sm rounded-3 mb-2">
                        <div class="card-header bg-info bg-opacity-10 border-0 py-2"
                             style="cursor:pointer" data-bs-toggle="collapse" data-bs-target="#panelGroup">
                            <h6 class="mb-0 fw-semibold text-info small">
                                <i class="bi bi-collection me-1"></i>Add Entire Fee Group
                                <i class="bi bi-chevron-down float-end small mt-1"></i>
                            </h6>
                        </div>
                        <div class="collapse" id="panelGroup">
                            <div class="card-body pt-2 pb-3">
                                <p class="text-muted small mb-2">Adds all fee types in a group as separate lines at once.</p>
                                @foreach($feeGroups as $grp)
                                <div class="border rounded p-2 mb-2 d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="fw-semibold small">{{ $grp->name }}</div>
                                        <small class="text-muted">
                                            {{ $grp->items->count() }} item(s) &bull;
                                            Rs.&nbsp;{{ number_format($grp->items->sum('amount'), 0) }}
                                        </small>
                                    </div>
                                    <form action="{{ route('admin.finance.invoices.add-group', $invoice) }}" method="POST">
                                        @csrf
                                        <input type="hidden" name="fee_group_id" value="{{ $grp->id }}">
                                        <button class="btn btn-sm btn-outline-info">Add All</button>
                                    </form>
                                </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                    @endif

                    {{-- Panel 3: Custom Fee --}}
                    <div class="card border-0 shadow-sm rounded-3 mb-2">
                        <div class="card-header bg-warning bg-opacity-10 border-0 py-2"
                             style="cursor:pointer" data-bs-toggle="collapse" data-bs-target="#panelCustom">
                            <h6 class="mb-0 fw-semibold text-warning small">
                                <i class="bi bi-pencil-square me-1"></i>Add Custom Fee
                                <i class="bi bi-chevron-down float-end small mt-1"></i>
                            </h6>
                        </div>
                        <div class="collapse" id="panelCustom">
                            <div class="card-body pt-2 pb-3">
                                <form action="{{ route('admin.finance.invoices.lines.add-custom', $invoice) }}" method="POST">
                                    @csrf
                                    <div class="mb-2">
                                        <input type="text" name="description" class="form-control form-control-sm"
                                               placeholder="e.g. Library fine, Equipment damage" required>
                                    </div>
                                    <div class="mb-2">
                                        <div class="input-group input-group-sm">
                                            <span class="input-group-text">Rs.</span>
                                            <input type="number" name="amount" class="form-control"
                                                   placeholder="Amount" step="0.01" min="0.01" required>
                                        </div>
                                    </div>
                                    <button class="btn btn-sm btn-warning text-dark w-100">
                                        <i class="bi bi-plus me-1"></i>Add Custom Line
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>

                    {{-- Panel 4: Active Discounts --}}
                    @if(isset($activeDiscounts) && $activeDiscounts->isNotEmpty())
                    <div class="card border-0 shadow-sm rounded-3 mb-2">
                        <div class="card-header bg-danger bg-opacity-10 border-0 py-2"
                             style="cursor:pointer" data-bs-toggle="collapse" data-bs-target="#panelDiscount">
                            <h6 class="mb-0 fw-semibold text-danger small">
                                <i class="bi bi-percent me-1"></i>Active Discounts for This Student
                                <span class="badge bg-success ms-1">{{ $activeDiscounts->count() }}</span>
                                <i class="bi bi-chevron-down float-end small mt-1"></i>
                            </h6>
                        </div>
                        <div class="collapse" id="panelDiscount">
                            <div class="card-body pt-2 pb-3">
                                <p class="text-muted small mb-2">These auto-apply when you add discountable fee types above.</p>
                                @foreach($activeDiscounts as $sd)
                                <div class="border rounded p-2 mb-1 d-flex justify-content-between align-items-center">
                                    <div class="small">
                                        <div class="fw-semibold">{{ $sd->discountRegistry?->name }}</div>
                                        <span class="text-success">
                                            @if($sd->discountRegistry?->value_type === 'percent')
                                                {{ $sd->discountRegistry->value }}% off
                                            @else
                                                Rs.&nbsp;{{ number_format($sd->discountRegistry->value, 0) }} off
                                            @endif
                                        </span>
                                    </div>
                                    <span class="badge bg-success">Active</span>
                                </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                    @endif

                </div>{{-- /right col --}}
            </div>{{-- /row --}}

            @else
            {{-- ══════════════════════════════════════════════════════════════
                 STUDENT OVERVIEW — All invoices for a student
            ══════════════════════════════════════════════════════════════ --}}

            {{-- Summary Cards --}}
            <div class="row g-2 mb-3">
                <div class="col-6 col-md-3">
                    <div class="card border-0 shadow-sm rounded-3">
                        <div class="card-body text-center py-2">
                            <small class="text-muted d-block">Total Billed</small>
                            <div class="fw-bold text-primary">Rs.&nbsp;{{ number_format($totalBilled ?? 0, 2) }}</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card border-0 shadow-sm rounded-3">
                        <div class="card-body text-center py-2">
                            <small class="text-muted d-block">Total Paid</small>
                            <div class="fw-bold text-success">Rs.&nbsp;{{ number_format($totalPaid ?? 0, 2) }}</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card border-0 shadow-sm rounded-3">
                        <div class="card-body text-center py-2">
                            <small class="text-muted d-block">Outstanding</small>
                            <div class="fw-bold text-danger">Rs.&nbsp;{{ number_format($totalOutstanding ?? 0, 2) }}</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card border-0 shadow-sm rounded-3">
                        <div class="card-body text-center py-2">
                            <small class="text-muted d-block">Overdue</small>
                            <div class="fw-bold text-warning">{{ $overdueCount ?? 0 }}</div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Invoice History --}}
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-header bg-primary bg-opacity-10 border-0 d-flex justify-content-between align-items-center">
                    <h6 class="mb-0 fw-semibold text-primary">Invoice History</h6>
                    @if($studentObj)
                    <form action="{{ route('admin.finance.invoices.create-draft', $studentObj->id) }}" method="POST">
                        @csrf
                        <button class="btn btn-sm btn-primary"><i class="bi bi-plus-circle me-1"></i>New Invoice</button>
                    </form>
                    @endif
                </div>
                <div class="card-body p-0">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Invoice #</th>
                                <th>Period</th>
                                <th class="text-end">Amount</th>
                                <th class="text-end">Paid</th>
                                <th class="text-end">Balance</th>
                                <th>Due Date</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($invoices ?? [] as $inv)
                            <tr class="{{ $inv->is_overdue ? 'table-warning' : '' }}">
                                <td class="fw-semibold">{{ $inv->invoice_no }}</td>
                                <td><small class="text-muted">{{ $inv->paymentPeriod?->name ?? '—' }}</small></td>
                                <td class="text-end">Rs.&nbsp;{{ number_format($inv->net_amount, 2) }}</td>
                                <td class="text-end text-success">Rs.&nbsp;{{ number_format($inv->paid_amount, 2) }}</td>
                                <td class="text-end {{ $inv->balance > 0 ? 'text-danger fw-semibold' : 'text-muted' }}">
                                    Rs.&nbsp;{{ number_format($inv->balance, 2) }}
                                </td>
                                <td>
                                    <span class="{{ $inv->is_overdue ? 'text-danger fw-semibold small' : 'text-muted small' }}">
                                        {{ bs_date($inv->due_date, 'd M Y') ?? '—' }}
                                    </span>
                                </td>
                                <td>
                                    {!! $inv->status_badge !!}
                                    @if($inv->is_overdue)
                                        <span class="badge bg-danger ms-1">Overdue</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="d-flex gap-1">
                                        @if($inv->isDraft())
                                            <a href="{{ route('admin.finance.invoices.edit', $inv) }}"
                                               class="btn btn-sm btn-outline-primary" title="Edit">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                        @else
                                            <a href="{{ route('admin.finance.invoices.show', $inv) }}"
                                               class="btn btn-sm btn-outline-secondary" title="View">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                            @if($inv->isPayable())
                                                <a href="{{ route('admin.finance.payments.collect', $inv) }}"
                                                   class="btn btn-sm btn-success" title="Collect Payment">
                                                    <i class="bi bi-cash-coin me-1"></i>Pay
                                                </a>
                                            @endif
                                            <a href="{{ route('admin.finance.invoices.print', $inv) }}"
                                               class="btn btn-sm btn-outline-dark" target="_blank" title="Print">
                                                <i class="bi bi-printer"></i>
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted py-5">
                                    <i class="bi bi-file-earmark-x fs-2 d-block mb-2"></i>
                                    No invoices yet for this student.
                                    @if($studentObj)
                                    <div class="mt-2">
                                        <form action="{{ route('admin.finance.invoices.create-draft', $studentObj->id) }}" method="POST" class="d-inline">
                                            @csrf
                                            <button class="btn btn-primary btn-sm">
                                                <i class="bi bi-plus-circle me-1"></i>Create First Invoice
                                            </button>
                                        </form>
                                    </div>
                                    @endif
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @endif

        </div>
    </div>
</main>
@endsection
