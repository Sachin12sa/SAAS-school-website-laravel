@extends('tenant.sms.layouts.app')

@section('style')
<style>
.inv-page { padding:.5rem 0 2rem; }

/* Hero search */
.inv-hero { background:linear-gradient(135deg,#1d4ed8,#1e40af); border-radius:16px; padding:1.3rem 1.5rem; margin-bottom:1.2rem; color:#fff; position:relative; overflow:visible; }
.inv-hero h5 { color:#fff; font-weight:700; margin:0 0 .25rem }
.inv-hero p  { color:rgba(255,255,255,.72); font-size:.83rem; margin:0 0 .85rem }
.inv-search-row { display:flex; gap:.65rem; align-items:center; flex-wrap:wrap }
.inv-search-wrap { flex:1; min-width:240px; position:relative }
.inv-search-input { width:100%; height:42px; border-radius:10px; border:2px solid rgba(255,255,255,.3); background:rgba(255,255,255,.14); color:#fff; padding:0 12px 0 40px; font-size:.88rem; transition:.15s }
.inv-search-input::placeholder { color:rgba(255,255,255,.55) }
.inv-search-input:focus { outline:none; border-color:rgba(255,255,255,.8); background:rgba(255,255,255,.2) }
.inv-s-icon { position:absolute; left:12px; top:50%; transform:translateY(-50%); color:rgba(255,255,255,.65); pointer-events:none }
.inv-cls-sel { height:42px; border-radius:10px; border:2px solid rgba(255,255,255,.3); background:rgba(255,255,255,.14); color:#fff; padding:0 10px; font-size:.83rem; min-width:145px }
.inv-cls-sel option { background:#1e3a8a }
.inv-results { position:absolute; top:calc(100% + 8px); left:0; right:0; background:#fff; border-radius:12px; box-shadow:0 10px 36px rgba(0,0,0,.16); max-height:270px; overflow-y:auto; z-index:9999; display:none }
.inv-ri { display:flex; align-items:center; justify-content:space-between; padding:.55rem .9rem; border-bottom:1px solid #f1f5f9; text-decoration:none; transition:.1s }
.inv-ri:hover { background:#f0f9ff }
.inv-rn { font-weight:600; color:#0f172a; font-size:.86rem }
.inv-ra { color:#64748b; font-size:.73rem }
.inv-rc { background:#e0f2fe; color:#0369a1; border-radius:6px; padding:2px 8px; font-size:.7rem; font-weight:600 }

/* Stats */
.inv-stats { display:grid; grid-template-columns:repeat(4,1fr); gap:.7rem; margin-bottom:1rem }
@media(max-width:700px){.inv-stats{grid-template-columns:repeat(2,1fr)}}
.inv-stat { background:#fff; border:1px solid #e2e8f0; border-radius:12px; padding:.8rem 1rem; display:flex; align-items:center; gap:.75rem }
.inv-si { width:38px; height:38px; border-radius:9px; display:flex; align-items:center; justify-content:center; font-size:.95rem; flex-shrink:0 }
.inv-sl { font-size:.68rem; color:#64748b; font-weight:600; text-transform:uppercase; letter-spacing:.05em }
.inv-sv { font-size:1.2rem; font-weight:800; line-height:1.1; margin-top:1px }

/* Filter bar */
.inv-filter { background:#fff; border:1px solid #e2e8f0; border-radius:12px; padding:.5rem .9rem; margin-bottom:1rem; display:flex; align-items:center; gap:.45rem; flex-wrap:wrap }
.inv-filter select { border:1px solid #e2e8f0; border-radius:7px; padding:.27rem .55rem; font-size:.8rem; background:#f8fafc }
.inv-filter select:focus { outline:none; border-color:#1d4ed8 }

/* Status pills */
.sp { display:inline-flex; align-items:center; padding:.16rem .55rem; border-radius:999px; font-size:.7rem; font-weight:700 }
.sp-draft    { background:#f1f5f9; color:#475569 }
.sp-published{ background:#dbeafe; color:#1d4ed8 }
.sp-partial  { background:#fef9c3; color:#92400e }
.sp-paid     { background:#dcfce7; color:#166534 }
.sp-cancelled{ background:#fee2e2; color:#991b1b }
.sp-overdue  { background:#fef3c7; color:#b45309 }

/* Table */
.inv-table th { background:#f8fafc; font-size:.69rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:#475569; padding:.55rem .85rem }
.inv-table td { padding:.6rem .85rem; font-size:.84rem; vertical-align:middle }
.inv-table tr.overdue-row { background:rgba(254,243,199,.28) }
.inv-table .cb-col { width:38px; text-align:center }
.inv-table input[type=checkbox],
#selectAllTop,
#selectAllHeader {
    width:16px; height:16px; cursor:pointer;
    border:2px solid #94a3b8 !important;
    border-radius:4px !important;
    background-color:#fff !important;
    appearance:auto;
}
.inv-table input[type=checkbox]:checked,
#selectAllTop:checked,
#selectAllHeader:checked {
    background-color:#1d4ed8 !important;
    border-color:#1d4ed8 !important;
}
.inv-table input[type=checkbox]:hover,
#selectAllTop:hover,
#selectAllHeader:hover {
    border-color:#1d4ed8 !important;
}

/* ═══ BULK ACTION BAR — inline top bar ═══ */
.bulk-bar {
    display:none;
    background:#0f172a;
    border-radius:12px;
    padding:.6rem 1rem;
    margin-bottom:.75rem;
    align-items:center;
    gap:.6rem;
    flex-wrap:wrap;
}
.bulk-bar.visible { display:flex }
.bulk-count {
    font-weight:800; font-size:.82rem; white-space:nowrap;
    color:#38bdf8; background:rgba(56,189,248,.12);
    padding:.25rem .7rem; border-radius:6px;
    border:1px solid rgba(56,189,248,.25);
}
.bulk-actions { display:flex; gap:.4rem; flex-wrap:wrap; align-items:center }
.bulk-btn {
    border:none; border-radius:7px; padding:.32rem .75rem; font-size:.77rem;
    font-weight:700; cursor:pointer; display:inline-flex; align-items:center; gap:.3rem;
    transition:.12s; white-space:nowrap;
}
.bulk-btn:hover { filter:brightness(1.12) }
.bulk-btn-publish  { background:#16a34a; color:#fff }
.bulk-btn-fee      { background:#1d4ed8; color:#fff }
.bulk-btn-discount { background:#7c3aed; color:#fff }
.bulk-btn-date     { background:#0891b2; color:#fff }
.bulk-btn-void     { background:#dc2626; color:#fff }
.bulk-btn-close    { background:rgba(255,255,255,.08); color:#94a3b8; border:1px solid rgba(255,255,255,.1) }
.bulk-divider { width:1px; height:20px; background:rgba(255,255,255,.12); flex-shrink:0 }

/* Modal input style */
.modal-field { background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:.45rem .7rem; font-size:.88rem; width:100% }
.modal-field:focus { outline:none; border-color:#1d4ed8; background:#fff }

.inv-empty { text-align:center; padding:3rem 1rem; color:#94a3b8 }
.inv-empty i { font-size:2.2rem; display:block; margin-bottom:.55rem; opacity:.4 }
</style>
@endsection

@section('content')
@php $sessionId = $sessionId ?? $currentAcademicSessionId; @endphp
<main class="app-main">
    <div class="app-content">
        <div class="container-fluid inv-page">
            @include('tenant.sms.admin.finance._alerts')

            {{-- ══ HERO SEARCH ══ --}}
            <div class="inv-hero">
                <h5><i class="bi bi-file-earmark-text-fill me-2"></i>Invoices</h5>
                <p>Draft, edit and manage invoice documents. Once published → collect from <a href="{{ route('admin.finance.payments.index') }}" class="fw-bold text-white">Payment section</a>.</p>
                <div class="inv-search-row">
                    <div class="inv-search-wrap">
                        <i class="bi bi-search inv-s-icon"></i>
                        <input type="text" id="studentSearchInput" class="inv-search-input" placeholder="Search student name or admission no..." autocomplete="off">
                        <div class="inv-results" id="studentResults"></div>
                    </div>
                    <select id="classQuickFilter" class="inv-cls-sel">
                        <option value="">All Classes</option>
                        @foreach($classes as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach
                    </select>
                    <a href="{{ route('admin.finance.invoices.quick') }}" class="btn btn-warning btn-sm fw-bold text-dark"><i class="bi bi-lightning-fill me-1"></i>Quick Invoice</a>
                    <a href="{{ route('admin.finance.fee-structure.invoice-hub') }}" class="btn btn-light btn-sm fw-semibold"><i class="bi bi-people-fill me-1"></i>Bulk Generate</a>
                </div>
            </div>

            {{-- ══ STATS ══ --}}
            <div class="inv-stats">
                <div class="inv-stat">
                    <div class="inv-si" style="background:#dbeafe;color:#1d4ed8"><i class="bi bi-file-earmark-text"></i></div>
                    <div><div class="inv-sl">Total</div><div class="inv-sv text-primary">{{ $invoices->total() }}</div></div>
                </div>
                <div class="inv-stat">
                    <div class="inv-si" style="background:#f1f5f9;color:#475569"><i class="bi bi-pencil-square"></i></div>
                    <div><div class="inv-sl">Draft</div><div class="inv-sv" style="color:#475569">{{ $stats['draft'] ?? 0 }}</div></div>
                </div>
                <div class="inv-stat">
                    <div class="inv-si" style="background:#dbeafe;color:#1d4ed8"><i class="bi bi-send-check-fill"></i></div>
                    <div><div class="inv-sl">Published</div><div class="inv-sv text-primary">{{ ($stats['published']??0) + ($stats['partial']??0) }}</div></div>
                </div>
                <div class="inv-stat">
                    <div class="inv-si" style="background:#dcfce7;color:#16a34a"><i class="bi bi-check-circle-fill"></i></div>
                    <div><div class="inv-sl">Fully Paid</div><div class="inv-sv text-success">{{ $stats['paid'] ?? 0 }}</div></div>
                </div>
            </div>

            {{-- ══ FILTER BAR ══ --}}
            <form method="GET" class="inv-filter" id="filterForm">
                @if(request('student_id'))
                    <span class="d-inline-flex align-items-center gap-1 px-2 py-1 rounded-3" style="background:#dbeafe;color:#1d4ed8;font-size:.8rem;font-weight:600">
                        <i class="bi bi-person-fill"></i>{{ $selectedStudentName ?? 'Student' }}
                        <button type="button" onclick="clearStudent()" style="background:none;border:none;color:#1d4ed8;cursor:pointer;padding:0;font-size:.85rem">×</button>
                    </span>
                    <input type="hidden" name="student_id" id="stuField" value="{{ request('student_id') }}">
                @else
                    <input type="hidden" name="student_id" id="stuField" value="">
                @endif

                <select name="status" onchange="this.form.submit()">
                    <option value="">All Statuses</option>
                    @foreach(['draft'=>'Draft','published'=>'Published','partial'=>'Partial','paid'=>'Paid','cancelled'=>'Cancelled'] as $k=>$v)
                        <option value="{{ $k }}" @selected(request('status')===$k)>{{ $v }}</option>
                    @endforeach
                </select>
                <select name="session_id" onchange="this.form.submit()">
                    @foreach($sessions as $s)
                        <option value="{{ $s->id }}" @selected($s->id==$sessionId)>{{ $s->name }}</option>
                    @endforeach
                </select>
                <select name="class_id" onchange="this.form.submit()">
                    <option value="">All Classes</option>
                    @foreach($classes as $c)
                        <option value="{{ $c->id }}" @selected(request('class_id')==$c->id)>{{ $c->name }}</option>
                    @endforeach
                </select>
                <label class="d-flex align-items-center gap-1" style="font-size:.8rem;color:#374151;cursor:pointer">
                    <input type="checkbox" name="overdue" value="1" @checked(request('overdue')) onchange="this.form.submit()"> Overdue
                </label>
                @if(request()->anyFilled(['status','class_id','overdue','student_id']))
                    <a href="{{ route('admin.finance.invoices.index') }}" style="font-size:.76rem;color:#94a3b8;text-decoration:none"><i class="bi bi-x-circle me-1"></i>Clear</a>
                @endif
            </form>

            {{-- ══ BULK ACTION BAR — appears here when items are selected ══ --}}
            <form action="{{ route('admin.finance.invoices.bulk-action') }}" method="POST" id="bulkForm">
            @csrf
            <div id="bulkBar" class="bulk-bar">
                <span class="bulk-count"><span id="bulkCount">0</span>&nbsp;selected</span>
                <div class="bulk-divider"></div>
                <div class="bulk-actions">
                    <button type="button" class="bulk-btn bulk-btn-publish" onclick="bulkAction('publish')">
                        <i class="bi bi-send-check-fill"></i>Publish
                    </button>
                    <button type="button" class="bulk-btn bulk-btn-fee" onclick="openModal('feeModal')">
                        <i class="bi bi-plus-circle-fill"></i>Add Fee
                    </button>
                    <button type="button" class="bulk-btn bulk-btn-discount" onclick="openModal('discModal')">
                        <i class="bi bi-percent"></i>Add Discount
                    </button>
                    <button type="button" class="bulk-btn bulk-btn-date" onclick="openModal('dateModal')">
                        <i class="bi bi-calendar-check"></i>Set Due Date
                    </button>
                    <div class="bulk-divider"></div>
                    <button type="button" class="bulk-btn bulk-btn-void" onclick="bulkAction('void')">
                        <i class="bi bi-trash-fill"></i>Void Drafts
                    </button>
                </div>
                <button type="button" class="bulk-btn bulk-btn-close ms-auto" onclick="clearSelection()">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>
            <input type="hidden" name="action"               id="bulkActionField">
            <div id="bulkIdsContainer"></div>
            <input type="hidden" name="fee_type_id"          id="bulkFeeTypeId">
            <input type="hidden" name="fee_amount_override"  id="bulkFeeAmountOverride">
            <input type="hidden" name="discount_registry_id" id="bulkDiscRegistryId">
            <input type="hidden" name="due_date"             id="bulkDueDate">
            </form>

            {{-- ══ INVOICE TABLE ══ --}}
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-header border-0 py-2 px-3 d-flex justify-content-between align-items-center" style="background:#fff;border-bottom:1px solid #f1f5f9!important">
                    <div class="d-flex align-items-center gap-2">
                        <input type="checkbox" id="selectAllTop" class="form-check-input" style="width:15px;height:15px" title="Select all on this page">
                        <span class="small text-muted">{{ $invoices->total() }} invoice(s)</span>
                    </div>
                    <small class="text-muted"><i class="bi bi-info-circle me-1"></i>Select invoices to bulk-act. To collect money → <a href="{{ route('admin.finance.payments.index') }}" class="text-primary fw-semibold">Payments →</a></small>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover mb-0 inv-table">
                        <thead>
                            <tr>
                                <th class="cb-col"><input type="checkbox" id="selectAllHeader" class="form-check-input" style="width:15px;height:15px"></th>
                                <th>Invoice #</th>
                                <th>Student</th>
                                <th>Class</th>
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
                            @forelse($invoices as $inv)
                            <tr class="{{ $inv->is_overdue ? 'overdue-row' : '' }}" data-id="{{ $inv->id }}">
                                <td class="cb-col">
                                    <input type="checkbox" class="row-check form-check-input"
                                           value="{{ $inv->id }}"
                                           data-status="{{ $inv->status }}"
                                           style="width:15px;height:15px">
                                </td>
                                <td>
                                    <a href="{{ $inv->isDraft() ? route('admin.finance.invoices.edit', $inv) : route('admin.finance.invoices.show', $inv) }}"
                                       class="fw-semibold text-decoration-none text-primary">
                                        {{ $inv->invoice_no }}
                                    </a>
                                </td>
                                <td>
                                    <a href="{{ route('admin.finance.invoices.billing-sheet', $inv->student_id) }}" class="fw-semibold text-decoration-none text-dark">
                                        {{ $inv->student?->name }}
                                    </a>
                                    @if($inv->student?->admission_number)
                                        <small class="text-muted d-block">{{ $inv->student->admission_number }}</small>
                                    @endif
                                </td>
                                <td><small class="text-muted">{{ $inv->classModel?->name ?? '—' }}</small></td>
                                <td><small class="text-muted">{{ $inv->paymentPeriod?->name ?? '—' }}</small></td>
                                <td class="text-end">Rs.&nbsp;{{ number_format($inv->net_amount, 2) }}</td>
                                <td class="text-end {{ $inv->paid_amount > 0 ? 'text-success' : 'text-muted' }}">
                                    Rs.&nbsp;{{ number_format($inv->paid_amount, 2) }}
                                </td>
                                <td class="text-end {{ $inv->balance > 0 ? 'text-danger fw-semibold' : 'text-muted' }}">
                                    Rs.&nbsp;{{ number_format($inv->balance, 2) }}
                                </td>
                                <td>
                                    <span class="{{ $inv->is_overdue ? 'text-danger fw-semibold' : 'text-muted' }} small">
                                        {{ bs_date($inv->due_date, 'd M Y') ?? '—' }}
                                    </span>
                                </td>
                                <td>
                                    @php $cls = match($inv->status){ 'draft'=>'sp-draft','published'=>'sp-published','partial'=>'sp-partial','paid'=>'sp-paid','cancelled'=>'sp-cancelled',default=>'sp-draft'}; @endphp
                                    <span class="sp {{ $cls }}">{{ ucfirst($inv->status) }}</span>
                                    @if($inv->is_overdue)<span class="sp sp-overdue ms-1">Overdue</span>@endif
                                </td>
                                <td>
                                    <div class="d-flex gap-1">
                                        @if($inv->isDraft())
                                            <a href="{{ route('admin.finance.invoices.edit', $inv) }}" class="btn btn-sm btn-outline-primary" title="Edit"><i class="bi bi-pencil"></i></a>
                                        @else
                                            <a href="{{ route('admin.finance.invoices.show', $inv) }}" class="btn btn-sm btn-outline-secondary" title="View"><i class="bi bi-eye"></i></a>
                                            <a href="{{ route('admin.finance.invoices.print', $inv) }}" class="btn btn-sm btn-outline-dark" target="_blank" title="Print"><i class="bi bi-printer"></i></a>
                                        @endif
                                        <a href="{{ route('admin.finance.invoices.billing-sheet', $inv->student_id) }}" class="btn btn-sm btn-outline-info" title="Student Sheet"><i class="bi bi-person-lines-fill"></i></a>
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr><td colspan="11">
                                <div class="inv-empty">
                                    <i class="bi bi-file-earmark-x"></i>
                                    @if(request()->anyFilled(['status','class_id','overdue','student_id']))
                                        No invoices match your filters.
                                        <div class="mt-2"><a href="{{ route('admin.finance.invoices.index') }}" class="btn btn-sm btn-outline-secondary">Clear filters</a></div>
                                    @else
                                        No invoices yet.
                                        <div class="mt-1 small">Search a student above, or use <a href="{{ route('admin.finance.fee-structure.invoice-hub') }}" class="fw-semibold">Bulk Generate</a>.</div>
                                    @endif
                                </div>
                            </td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($invoices->hasPages())
                    <div class="p-3 border-top">{{ $invoices->links() }}</div>
                @endif
            </div>

        </div>
    </div>
</main>

{{-- Add Fee Modal --}}
<div class="modal fade" id="feeModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header border-0 pb-0">
                <h6 class="modal-title fw-bold"><i class="bi bi-plus-circle-fill text-primary me-2"></i>Add Custom Fee</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body pt-2">
                <p class="text-muted small mb-3">Select a fee type from your system. It will be added as a new line to every selected invoice.</p>
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Fee Type <span class="text-danger">*</span></label>
                    <select id="feeTypeSelect" class="modal-field">
                        <option value="">— Select Fee Type —</option>
                        @foreach($feeTypesForModal as $ft)
                            <option value="{{ $ft->id }}" data-amount="{{ $ft->amount }}" data-category="{{ $ft->fee_category }}">
                                {{ $ft->name }}
                                @if($ft->amount > 0) — Rs. {{ number_format($ft->amount, 0) }} @endif
                                <span class="text-muted">({{ ucfirst($ft->fee_category) }})</span>
                            </option>
                        @endforeach
                    </select>
                    @if($feeTypesForModal->isEmpty())
                        <small class="text-warning mt-1 d-block"><i class="bi bi-exclamation-triangle me-1"></i>No fee types set up. <a href="{{ route('admin.finance.fee-types.index') }}">Create fee types →</a></small>
                    @endif
                </div>
                <div class="mb-0">
                    <label class="form-label fw-semibold small">Amount Override (Rs.)</label>
                    <input type="number" id="feeAmtOverride" class="modal-field" step="0.01" min="0" placeholder="Leave blank to use fee type's default amount">
                    <small class="text-muted">Optional — only fill if you want a different amount than the default.</small>
                </div>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="submitFeeModal()">
                    <i class="bi bi-plus-circle me-1"></i>Add to Selected Invoices
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Discount Modal --}}
<div class="modal fade" id="discModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header border-0 pb-0">
                <h6 class="modal-title fw-bold"><i class="bi bi-percent text-purple me-2" style="color:#7c3aed"></i>Apply Discount</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body pt-2">
                <p class="text-muted small mb-3">
                    Select a discount from your <strong>Discount Registry</strong>. It will be applied to all discountable fee lines on every selected invoice.
                </p>
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Discount / Scholarship <span class="text-danger">*</span></label>
                    <select id="discRegistrySelect" class="modal-field">
                        <option value="">— Select Discount —</option>
                        @foreach($discountsForModal as $disc)
                            <option value="{{ $disc->id }}">
                                {{ $disc->name }} —
                                @if($disc->value_type === 'percent')
                                    {{ $disc->value }}% off
                                @else
                                    Rs. {{ number_format($disc->value, 0) }} flat
                                @endif
                                ({{ $disc->scope === 'global' ? 'All fees' : 'Specific fees' }})
                            </option>
                        @endforeach
                    </select>
                    @if($discountsForModal->isEmpty())
                        <div class="alert alert-warning small mt-2 py-2 mb-0">
                            <i class="bi bi-exclamation-triangle me-1"></i>
                            No discounts in registry.
                            <a href="{{ route('admin.finance.discounts.create') }}" class="fw-semibold">Create a discount first →</a>
                        </div>
                    @else
                        <small class="text-muted d-block mt-1">Only applies to fee lines where the fee type has "Discountable" enabled.</small>
                    @endif
                </div>
                <div class="mb-0">
                    <a href="{{ route('admin.finance.discounts.index') }}" class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-gear me-1"></i>Manage Discount Registry
                    </a>
                </div>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn" style="background:#7c3aed;color:#fff" onclick="submitDiscModal()" {{ $discountsForModal->isEmpty() ? 'disabled' : '' }}>
                    <i class="bi bi-percent me-1"></i>Apply to Selected
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Due Date Modal --}}
<div class="modal fade" id="dateModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header border-0 pb-0">
                <h6 class="modal-title fw-bold"><i class="bi bi-calendar-check text-info me-2"></i>Set Due Date</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body pt-2">
                <p class="text-muted small mb-3">Sets the payment due date on all selected invoices.</p>
                <input type="date" id="dateInput" class="modal-field">
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-info text-white" onclick="submitDateModal()">
                    <i class="bi bi-check-circle me-1"></i>Set Date
                </button>
            </div>
        </div>
    </div>
</div>

<script>
// ── Selection ─────────────────────────────────────────────────────────────────
const selected = new Set();

function updateBar() {
    const n = selected.size;
    document.getElementById('bulkCount').textContent = n;
    document.getElementById('bulkBar').classList.toggle('visible', n > 0);
}

function toggleRow(cb) {
    const id = parseInt(cb.value);
    if (cb.checked) selected.add(id); else selected.delete(id);
    cb.closest('tr').classList.toggle('table-active', cb.checked);
    updateBar();
}

// Header checkboxes
['selectAllTop','selectAllHeader'].forEach(id => {
    document.getElementById(id)?.addEventListener('change', function() {
        document.querySelectorAll('.row-check').forEach(cb => {
            cb.checked = this.checked;
            const rid = parseInt(cb.value);
            if (this.checked) selected.add(rid); else selected.delete(rid);
            cb.closest('tr').classList.toggle('table-active', this.checked);
        });
        updateBar();
    });
});

// Row checkboxes
document.querySelectorAll('.row-check').forEach(cb => {
    cb.addEventListener('change', () => toggleRow(cb));
    cb.closest('tr').addEventListener('click', function(e) {
        if (e.target.closest('a,button,input,select')) return;
        cb.checked = !cb.checked; toggleRow(cb);
    });
});

function clearSelection() {
    selected.clear();
    document.querySelectorAll('.row-check').forEach(cb => { cb.checked = false; cb.closest('tr').classList.remove('table-active'); });
    ['selectAllTop','selectAllHeader'].forEach(id => { const el = document.getElementById(id); if(el) el.checked = false; });
    updateBar();
}

// ── Build form and submit ─────────────────────────────────────────────────────
function injectIds() {
    const container = document.getElementById('bulkIdsContainer');
    container.innerHTML = '';
    selected.forEach(id => {
        const inp = document.createElement('input');
        inp.type = 'hidden'; inp.name = 'invoice_ids[]'; inp.value = id;
        container.appendChild(inp);
    });
}

function bulkAction(action, extra = {}) {
    if (selected.size === 0) { alert('Select at least one invoice.'); return; }

    // Confirm destructive actions
    if (action === 'void' && !confirm(`Permanently void ${selected.size} draft invoice(s)? This cannot be undone.`)) return;
    if (action === 'publish' && !confirm(`Publish ${selected.size} invoice(s)? Published invoices cannot be edited.`)) return;

    document.getElementById('bulkActionField').value = action;
    Object.entries(extra).forEach(([k,v]) => {
        const el = document.getElementById('bulk' + k.charAt(0).toUpperCase() + k.slice(1));
        if (el) el.value = v;
    });
    injectIds();
    document.getElementById('bulkForm').submit();
}

function openModal(id) {
    if (selected.size === 0) { alert('Select at least one invoice first.'); return; }
    new bootstrap.Modal(document.getElementById(id)).show();
}

// ── Fee type selector: auto-fill amount preview
document.getElementById('feeTypeSelect')?.addEventListener('change', function() {
    const opt = this.selectedOptions[0];
    const amt = opt?.dataset.amount;
    const override = document.getElementById('feeAmtOverride');
    if (amt && parseFloat(amt) > 0 && !override.value) {
        override.placeholder = 'Default: Rs. ' + parseFloat(amt).toLocaleString();
    }
});

function submitFeeModal() {
    const feeTypeId = document.getElementById('feeTypeSelect').value;
    const override  = document.getElementById('feeAmtOverride').value;
    if (!feeTypeId) { alert('Select a fee type from the list.'); return; }

    document.getElementById('bulkFeeTypeId').value        = feeTypeId;
    document.getElementById('bulkFeeAmountOverride').value = override || '';
    bootstrap.Modal.getInstance(document.getElementById('feeModal'))?.hide();
    document.getElementById('bulkActionField').value = 'add_fee';
    injectIds();
    document.getElementById('bulkForm').submit();
}

function submitDiscModal() {
    const registryId = document.getElementById('discRegistrySelect').value;
    if (!registryId) { alert('Select a discount from the registry.'); return; }

    document.getElementById('bulkDiscRegistryId').value = registryId;
    bootstrap.Modal.getInstance(document.getElementById('discModal'))?.hide();
    document.getElementById('bulkActionField').value = 'add_discount';
    injectIds();
    document.getElementById('bulkForm').submit();
}

function submitDateModal() {
    const dt = document.getElementById('dateInput').value;
    if (!dt) { alert('Select a date.'); return; }
    bootstrap.Modal.getInstance(document.getElementById('dateModal'))?.hide();
    bulkAction('set_due_date', { DueDate: dt });
}

// ── Student search ────────────────────────────────────────────────────────────
const SEARCH_URL = '{{ route("admin.finance.invoices.student-search") }}';
let timer = null;
const inp = document.getElementById('studentSearchInput');
const res = document.getElementById('studentResults');
const cls = document.getElementById('classQuickFilter');

function search() {
    const q = inp.value.trim(), cid = cls.value;
    if (!q && !cid) { res.style.display='none'; return; }
    const p = new URLSearchParams();
    if (q) p.append('q', q);
    if (cid) p.append('class_id', cid);
    fetch(SEARCH_URL + '?' + p).then(r => r.json()).then(students => {
        res.innerHTML = students.length
            ? students.map(s => `<a class="inv-ri" href="/admin/finance/invoices/students/${s.id}/billing-sheet">
                <div><div class="inv-rn">${s.name}</div>${s.admission_number ? `<div class="inv-ra">${s.admission_number}</div>` : ''}</div>
                ${s.class_name ? `<span class="inv-rc">${s.class_name}</span>` : ''}
              </a>`).join('')
            : '<div style="padding:.9rem;text-align:center;color:#94a3b8;font-size:.82rem">No students found</div>';
        res.style.display = 'block';
    });
}
inp.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(search, 280); });
cls.addEventListener('change', () => { clearTimeout(timer); timer = setTimeout(search, 100); });
document.addEventListener('click', e => { if (!e.target.closest('#studentSearchInput') && !e.target.closest('#studentResults')) res.style.display='none'; });

function clearStudent() {
    document.getElementById('stuField').value = '';
    document.getElementById('filterForm').submit();
}
</script>
@endsection
