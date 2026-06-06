@extends('tenant.sms.layouts.app')
@section('content')
@php $sessionId = $sessionId ?? $currentAcademicSessionId; @endphp
<main class="app-main">
    <div class="app-content-header">
        <div class="container-fluid">
            <div class="row align-items-center py-1">
                <div class="col-sm-6">
                    <h4 class="mb-0 fw-semibold"><i class="bi bi-pencil-square me-2 text-warning"></i>Bulk Fee Editor</h4>
                    <small class="text-muted">Mass-edit pending/unpaid fees safely — paid or partially paid fees are always protected</small>
                </div>
            </div>
        </div>
    </div>

    <div class="app-content">
        <div class="container-fluid">
            @include('tenant.sms.admin.finance._alerts')

            {{-- Filter Bar --}}
            <div class="card border-0 shadow-sm rounded-3 mb-3">
                <div class="card-header bg-warning bg-opacity-10 border-0"><h6 class="mb-0 fw-semibold text-warning">Filter Fees</h6></div>
                <div class="card-body">
                    <form method="GET" class="row g-2 align-items-end">
                        <div class="col-md-2">
                            <label class="form-label small fw-semibold">Session</label>
                            <select name="academic_session_id" class="form-select form-select-sm">
                                <option value="">All Sessions</option>
                                @foreach($sessions as $s)
                                    <option value="{{ $s->id }}" @selected(request('academic_session_id') == $s->id)>{{ $s->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small fw-semibold">Class</label>
                            <select name="class_id" class="form-select form-select-sm">
                                <option value="">All Classes</option>
                                @foreach($classes as $c)
                                    <option value="{{ $c->id }}" @selected(request('class_id') == $c->id)>{{ $c->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small fw-semibold">Fee Type</label>
                            <select name="fee_type_id" class="form-select form-select-sm">
                                <option value="">All Fee Types</option>
                                @foreach($feeTypes as $ft)
                                    <option value="{{ $ft->id }}" @selected(request('fee_type_id') == $ft->id)>{{ $ft->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small fw-semibold">Fee Group</label>
                            <select name="fee_group_id" class="form-select form-select-sm">
                                <option value="">All Groups</option>
                                @foreach($groups as $g)
                                    <option value="{{ $g->id }}" @selected(request('fee_group_id') == $g->id)>{{ $g->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-auto">
                            <button type="submit" name="filter" value="1" class="btn btn-warning btn-sm text-dark">
                                <i class="bi bi-funnel me-1"></i>Load Fees
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            @if(request()->has('filter') && $fees->isEmpty())
                <div class="alert alert-info"><i class="bi bi-info-circle me-2"></i>No editable (pending/unpaid) fees match your filters.</div>
            @endif

            @if($fees->isNotEmpty())
            {{-- Action Bar --}}
            <div class="row g-2 mb-3" id="actionBar">
                {{-- Set Amount --}}
                <div class="col-md-4">
                    <div class="card border-0 shadow-sm rounded-2">
                        <div class="card-body p-2">
                            <form action="{{ route('admin.finance.bulk-edit.update-amount') }}" method="POST" id="amountForm">
                                @csrf
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text fw-semibold">Rs.</span>
                                    <input type="number" name="new_amount" class="form-control" placeholder="New amount" step="0.01" min="0.01" required>
                                    <button type="submit" class="btn btn-primary" onclick="return injectChecked('amountForm') && confirm('Update amount for selected fees?')">
                                        <i class="bi bi-pencil me-1"></i>Set Amount
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                {{-- Apply Discount --}}
                <div class="col-md-4">
                    <div class="card border-0 shadow-sm rounded-2">
                        <div class="card-body p-2">
                            <form action="{{ route('admin.finance.bulk-edit.apply-discount') }}" method="POST" id="discountForm">
                                @csrf
                                <div class="input-group input-group-sm">
                                    <select name="discount_type" class="form-select form-select-sm" style="max-width:90px">
                                        <option value="percent">%</option>
                                        <option value="flat">Rs.</option>
                                    </select>
                                    <input type="number" name="discount_value" class="form-control" placeholder="Value" step="0.01" min="0.01" required>
                                    <button type="submit" class="btn btn-success" onclick="return injectChecked('discountForm') && confirm('Apply discount to selected fees?')">
                                        <i class="bi bi-percent me-1"></i>Discount
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                {{-- Set Due Date --}}
                <div class="col-md-4">
                    <div class="card border-0 shadow-sm rounded-2">
                        <div class="card-body p-2">
                            <form action="{{ route('admin.finance.bulk-edit.update-due-date') }}" method="POST" id="dueDateForm">
                                @csrf
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text"><i class="bi bi-calendar"></i></span>
                                    <input type="date" name="new_due_date" class="form-control" required>
                                    <button type="submit" class="btn btn-info text-white" onclick="return injectChecked('dueDateForm') && confirm('Update due date for selected fees?')">
                                        Set Due Date
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Fee Grid --}}
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-header bg-light border-0 d-flex justify-content-between align-items-center">
                    <span class="fw-semibold">{{ $fees->count() }} editable fee(s)</span>
                    <div>
                        <button class="btn btn-sm btn-outline-secondary" onclick="toggleAll(true)">Select All</button>
                        <button class="btn btn-sm btn-outline-secondary ms-1" onclick="toggleAll(false)">Clear</button>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover table-sm mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th width="35"><input type="checkbox" class="form-check-input" onchange="toggleAll(this.checked)"></th>
                                    <th>Student</th>
                                    <th>Class</th>
                                    <th>Fee Type</th>
                                    <th class="text-end">Amount</th>
                                    <th class="text-end">Discount</th>
                                    <th class="text-end">Final</th>
                                    <th>Due Date</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($fees as $fee)
                                <tr>
                                    <td><input type="checkbox" class="form-check-input fee-check" value="{{ $fee->id }}"></td>
                                    <td>
                                        <span class="fw-semibold">{{ $fee->student?->name }}</span>
                                        <small class="text-muted d-block">{{ $fee->student?->admission_number }}</small>
                                    </td>
                                    <td><small>{{ $fee->student?->myClass?->name ?? '—' }}</small></td>
                                    <td>{{ $fee->feeType?->name }}</td>
                                    <td class="text-end">Rs. {{ number_format($fee->amount, 2) }}</td>
                                    <td class="text-end text-danger">
                                        @if($fee->discount_value)
                                            {{ $fee->discount_type === 'percent' ? $fee->discount_value.'%' : 'Rs. '.number_format($fee->discount_value,2) }}
                                        @else —
                                        @endif
                                    </td>
                                    <td class="text-end fw-semibold">Rs. {{ number_format($fee->final_amount, 2) }}</td>
                                    <td>
                                        @if($fee->due_date)
                                            <span class="{{ $fee->isOverdue ? 'text-danger' : '' }}">
                                                {{ $fee->due_date->format('Y-m-d') }}
                                            </span>
                                        @else —
                                        @endif
                                    </td>
                                    <td>
                                        <span class="badge bg-{{ $fee->status === 'overdue' ? 'danger' : 'warning text-dark' }}">
                                            {{ ucfirst($fee->status) }}
                                        </span>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            @endif
        </div>
    </div>
</main>

<script>
function toggleAll(checked) {
    document.querySelectorAll('.fee-check').forEach(cb => cb.checked = checked);
}

function injectChecked(formId) {
    const checked = [...document.querySelectorAll('.fee-check:checked')].map(cb => cb.value);
    if (checked.length === 0) {
        alert('Please select at least one fee to edit.');
        return false;
    }
    const form = document.getElementById(formId);
    // Remove old hidden inputs
    form.querySelectorAll('input[name="fee_ids[]"]').forEach(el => el.remove());
    // Add new ones
    checked.forEach(id => {
        const inp = document.createElement('input');
        inp.type = 'hidden'; inp.name = 'fee_ids[]'; inp.value = id;
        form.appendChild(inp);
    });
    return true;
}
</script>
@endsection
