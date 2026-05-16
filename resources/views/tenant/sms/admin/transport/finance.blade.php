@extends('tenant.sms.layouts.app')
@php $header_title = 'Transport Finance'; @endphp

@section('content')
<div class="container-fluid py-3">

    {{-- Page Header --}}
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-0"><i class="bi bi-bus-front-fill me-2 text-primary"></i>Transport Finance</h4>
            <p class="text-muted small mb-0">Manage monthly transport fee collections</p>
        </div>
        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#generateModal">
            <i class="bi bi-lightning-fill me-1"></i>Generate Invoices
        </button>
    </div>

    {{-- Filter Bar --}}
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body py-2">
            <form method="GET" action="{{ route('admin.transport.finance') }}" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small fw-semibold mb-1">Month</label>
                    <input type="month" name="month" class="form-control form-control-sm" value="{{ $month }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold mb-1">Bus</label>
                    <select name="bus_id" class="form-select form-select-sm">
                        <option value="">All Buses</option>
                        @foreach($buses as $b)
                            <option value="{{ $b->id }}" {{ request('bus_id') == $b->id ? 'selected' : '' }}>{{ $b->bus_number }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold mb-1">Status</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="">All</option>
                        <option value="pending"  {{ request('status') === 'pending'  ? 'selected' : '' }}>Pending</option>
                        <option value="partial"  {{ request('status') === 'partial'  ? 'selected' : '' }}>Partial</option>
                        <option value="paid"     {{ request('status') === 'paid'     ? 'selected' : '' }}>Paid</option>
                        <option value="waived"   {{ request('status') === 'waived'   ? 'selected' : '' }}>Waived</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-outline-primary btn-sm me-2">
                        <i class="bi bi-funnel-fill me-1"></i>Filter
                    </button>
                    <a href="{{ route('admin.transport.finance') }}" class="btn btn-outline-secondary btn-sm">Clear</a>
                </div>
            </form>
        </div>
    </div>

    {{-- Summary Cards --}}
    <div class="row g-3 mb-4">
        <div class="col-md col-6">
            <div class="card border-0 shadow-sm p-3">
                <div class="d-flex align-items-center gap-2">
                    <div class="rounded-circle d-flex align-items-center justify-content-center"
                         style="width:38px;height:38px;background:rgba(13,110,253,.12);">
                        <i class="bi bi-receipt-cutoff text-primary"></i>
                    </div>
                    <div>
                        <div class="small text-muted">Total Billed</div>
                        <div class="fw-bold">{{ number_format($summary['total_billed'], 2) }}</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md col-6">
            <div class="card border-0 shadow-sm p-3">
                <div class="d-flex align-items-center gap-2">
                    <div class="rounded-circle d-flex align-items-center justify-content-center"
                         style="width:38px;height:38px;background:rgba(25,135,84,.12);">
                        <i class="bi bi-cash-stack text-success"></i>
                    </div>
                    <div>
                        <div class="small text-muted">Collected</div>
                        <div class="fw-bold text-success">{{ number_format($summary['total_collected'], 2) }}</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md col-6">
            <div class="card border-0 shadow-sm p-3">
                <div class="d-flex align-items-center gap-2">
                    <div class="rounded-circle d-flex align-items-center justify-content-center"
                         style="width:38px;height:38px;background:rgba(220,53,69,.12);">
                        <i class="bi bi-exclamation-circle-fill text-danger"></i>
                    </div>
                    <div>
                        <div class="small text-muted">Pending Amount</div>
                        <div class="fw-bold text-danger">{{ number_format($summary['total_pending'], 2) }}</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md col-6">
            <div class="card border-0 shadow-sm p-3">
                <div class="d-flex align-items-center gap-2">
                    <div class="rounded-circle d-flex align-items-center justify-content-center"
                         style="width:38px;height:38px;background:rgba(25,135,84,.12);">
                        <i class="bi bi-check-circle-fill text-success"></i>
                    </div>
                    <div>
                        <div class="small text-muted">Paid Count</div>
                        <div class="fw-bold text-success">{{ $summary['count_paid'] }}</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md col-6">
            <div class="card border-0 shadow-sm p-3">
                <div class="d-flex align-items-center gap-2">
                    <div class="rounded-circle d-flex align-items-center justify-content-center"
                         style="width:38px;height:38px;background:rgba(255,193,7,.12);">
                        <i class="bi bi-hourglass-split text-warning"></i>
                    </div>
                    <div>
                        <div class="small text-muted">Pending Count</div>
                        <div class="fw-bold text-warning">{{ $summary['count_pending'] }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Table --}}
    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">#</th>
                            <th>Student</th>
                            <th>Bus</th>
                            <th>Route</th>
                            <th>Billing Month</th>
                            <th class="text-end">Amount</th>
                            <th class="text-end">Paid</th>
                            <th class="text-end">Balance</th>
                            <th>Status</th>
                            <th class="text-center pe-4">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($collections as $col)
                        <tr>
                            <td class="ps-4 text-muted small">{{ $loop->iteration }}</td>
                            <td class="fw-semibold">
                                {{ trim(($col->student->name ?? '') . ' ' . ($col->student->last_name ?? '')) }}
                                <div class="small text-muted">{{ $col->student->admission_number ?? '' }}</div>
                            </td>
                            <td>{{ $col->bus->bus_number ?? '—' }}</td>
                            <td>{{ $col->route->route_name ?? '—' }}</td>
                            <td>{{ $col->billing_month ? $col->billing_month->format('M Y') : '—' }}</td>
                            <td class="text-end">{{ number_format($col->amount, 2) }}</td>
                            <td class="text-end text-success">{{ number_format($col->paid_amount, 2) }}</td>
                            <td class="text-end text-danger">{{ number_format($col->balance, 2) }}</td>
                            <td>
                                @if($col->status === 'paid')
                                    <span class="badge bg-success">Paid</span>
                                @elseif($col->status === 'partial')
                                    <span class="badge bg-warning text-dark">Partial</span>
                                @elseif($col->status === 'waived')
                                    <span class="badge bg-secondary">Waived</span>
                                @else
                                    <span class="badge bg-danger">Pending</span>
                                @endif
                            </td>
                            <td class="text-center pe-4">
                                @if($col->status !== 'paid' && $col->status !== 'waived')
                                <button class="btn btn-sm btn-outline-primary py-0 px-2"
                                    onclick="openCollectModal({{ $col->id }}, '{{ addslashes(trim(($col->student->name ?? '') . ' ' . ($col->student->last_name ?? ''))) }}', {{ $col->balance }})">
                                    <i class="bi bi-cash-coin me-1"></i>Collect
                                </button>
                                @else
                                <span class="text-muted small">—</span>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="10" class="text-center py-5 text-muted">
                                <i class="bi bi-inbox fs-3 d-block mb-2"></i>
                                No invoices found for this month. Use "Generate Invoices" to create them.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

{{-- Generate Invoices Modal --}}
<div class="modal fade" id="generateModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-lightning-fill me-2 text-primary"></i>Generate Monthly Invoices</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Billing Month <span class="text-danger">*</span></label>
                    <input type="month" id="genMonth" class="form-control" value="{{ $month }}">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Route (optional)</label>
                    <select id="genRoute" class="form-select">
                        <option value="">All Active Routes</option>
                        @foreach($routes as $r)
                            <option value="{{ $r->id }}">{{ $r->route_name }}</option>
                        @endforeach
                    </select>
                </div>
                <p class="text-muted small">This will create invoices for all currently active allotments. Already-existing invoices for this month and route will be skipped.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="btnGenerate">
                    <span id="genSpinner" class="spinner-border spinner-border-sm me-1 d-none"></span>
                    Generate
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Collect Payment Modal --}}
<div class="modal fade" id="collectModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-cash-coin me-2 text-success"></i>Collect Payment</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="fw-semibold mb-3" id="collectStudentName"></p>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Amount <span class="text-danger">*</span></label>
                    <input type="number" id="paymentAmount" class="form-control" step="0.01" min="0.01" placeholder="0.00">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Payment Method <span class="text-danger">*</span></label>
                    <select id="paymentMethod" class="form-select">
                        <option value="cash">Cash</option>
                        <option value="bank">Bank Transfer</option>
                        <option value="cheque">Cheque</option>
                        <option value="online">Online</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Payment Date <span class="text-danger">*</span></label>
                    <input type="date" id="paymentDate" class="form-control" value="{{ today()->toDateString() }}">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Receipt No</label>
                    <input type="text" id="receiptNo" class="form-control" placeholder="Optional">
                </div>
                <div class="mb-2">
                    <label class="form-label fw-semibold">Remarks</label>
                    <textarea id="collectRemarks" class="form-control" rows="2" placeholder="Optional"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-success" id="btnCollect">
                    <span id="collectSpinner" class="spinner-border spinner-border-sm me-1 d-none"></span>
                    Record Payment
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Toast --}}
<div class="position-fixed bottom-0 end-0 p-3" style="z-index:1100">
    <div id="toastMsg" class="toast align-items-center border-0" role="alert">
        <div class="d-flex">
            <div class="toast-body fw-semibold" id="toastText"></div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
const CSRF = document.querySelector('meta[name="csrf-token"]')?.content ?? '';

function showToast(message, type = 'success') {
    const toast = document.getElementById('toastMsg');
    const text  = document.getElementById('toastText');
    text.textContent = message;
    toast.className = `toast align-items-center border-0 text-white bg-${type === 'success' ? 'success' : 'danger'}`;
    new bootstrap.Toast(toast, { delay: 4000 }).show();
}

// Generate Invoices
document.getElementById('btnGenerate').addEventListener('click', async () => {
    const month = document.getElementById('genMonth').value;
    const route = document.getElementById('genRoute').value;
    if (!month) { showToast('Please select a billing month.', 'danger'); return; }

    const spinner = document.getElementById('genSpinner');
    spinner.classList.remove('d-none');

    try {
        const res  = await fetch('{{ route("admin.transport.finance.generate") }}', {
            method:  'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
            body:    JSON.stringify({ billing_month: month, bus_route_id: route || null }),
        });
        const data = await res.json();
        if (data.success) {
            showToast(data.message);
            bootstrap.Modal.getInstance(document.getElementById('generateModal')).hide();
            setTimeout(() => location.reload(), 1200);
        } else {
            showToast(data.message || 'Generation failed.', 'danger');
        }
    } catch (e) {
        showToast('Network error.', 'danger');
    } finally {
        spinner.classList.add('d-none');
    }
});

// Collect Payment
let currentCollectId = null;

function openCollectModal(id, name, balance) {
    currentCollectId = id;
    document.getElementById('collectStudentName').textContent = 'Student: ' + name;
    document.getElementById('paymentAmount').value = balance > 0 ? balance.toFixed(2) : '';
    document.getElementById('paymentAmount').max = balance;
    document.getElementById('receiptNo').value = '';
    document.getElementById('collectRemarks').value = '';
    new bootstrap.Modal(document.getElementById('collectModal')).show();
}

document.getElementById('btnCollect').addEventListener('click', async () => {
    if (!currentCollectId) return;
    const amount = document.getElementById('paymentAmount').value;
    const method = document.getElementById('paymentMethod').value;
    const date   = document.getElementById('paymentDate').value;
    if (!amount || !method || !date) { showToast('Please fill all required fields.', 'danger'); return; }

    const spinner = document.getElementById('collectSpinner');
    spinner.classList.remove('d-none');

    try {
        const res  = await fetch(`{{ url('admin/transport/finance') }}/${currentCollectId}/collect`, {
            method:  'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
            body:    JSON.stringify({
                payment_amount: amount,
                payment_method: method,
                payment_date:   date,
                receipt_no:     document.getElementById('receiptNo').value || null,
                remarks:        document.getElementById('collectRemarks').value || null,
            }),
        });
        const data = await res.json();
        if (data.success) {
            showToast(data.message);
            bootstrap.Modal.getInstance(document.getElementById('collectModal')).hide();
            setTimeout(() => location.reload(), 1200);
        } else {
            showToast(data.message || 'Payment failed.', 'danger');
        }
    } catch (e) {
        showToast('Network error.', 'danger');
    } finally {
        spinner.classList.add('d-none');
    }
});
</script>
@endpush
