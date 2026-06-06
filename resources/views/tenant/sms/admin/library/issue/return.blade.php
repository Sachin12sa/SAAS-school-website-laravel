@extends('tenant.sms.layouts.app')
@section('content')

<div class="app-content-header">
    <div class="container-fluid">
        <x-page-header title="Return Book"
            :breadcrumbs="[['label'=>'Issues','url'=>url('admin/library/issue/list')],['label'=>'Return #'.$getRecord->id,'url'=>'#']]"/>
    </div>
</div>

<div class="app-content">
    <div class="container-fluid">
        <div class="row justify-content-center">
            <div class="col-lg-7">
                <x-alert />

                {{-- Current issue info --}}
                <div class="card border-0 shadow-sm rounded-3 mb-3">
                    <div class="card-header py-3 border-bottom">
                        <h6 class="mb-0 fw-semibold"><i class="bi bi-book me-2 text-success"></i>Issue Details</h6>
                    </div>
                    <div class="card-body">
                        <table class="table table-sm table-borderless mb-0">
                            <tr>
                                <td class="text-muted small fw-semibold" style="width:130px">Book</td>
                                <td class="fw-semibold">{{ $getRecord->book->title ?? '—' }}</td>
                            </tr>
                            <tr>
                                <td class="text-muted small fw-semibold">Member</td>
                                <td>{{ $getRecord->member->name ?? '—' }} {{ $getRecord->member->last_name ?? '' }}</td>
                            </tr>
                            <tr>
                                <td class="text-muted small fw-semibold">Issue Date</td>
                                <td>{{ \Carbon\Carbon::parse($getRecord->issue_date)->format('Y-m-d') }}</td>
                            </tr>
                            <tr>
                                <td class="text-muted small fw-semibold">Due Date</td>
                                <td class="{{ $getRecord->status=='overdue'?'text-danger fw-semibold':'' }}">
                                    {{ \Carbon\Carbon::parse($getRecord->due_date)->format('Y-m-d') }}
                                    @if($getRecord->status=='overdue')
                                        <span class="badge bg-danger bg-opacity-10 text-danger ms-1">Overdue</span>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td class="text-muted small fw-semibold">Fine Rate</td>
                                <td>Rs.{{ $getRecord->fine_per_day }}/day</td>
                            </tr>
                        </table>
                    </div>
                </div>

                <x-form-card title="Process Return"
                    action="{{ url('admin/library/issue/return/'.$getRecord->id) }}"
                    cancelUrl="{{ url('admin/library/issue/list') }}"
                    color="success">

                    <div class="col-md-6">
                        <label class="form-label fw-semibold small text-secondary">
                            <i class="bi bi-calendar-check me-1 text-success"></i>Return Date <span class="text-danger">*</span>
                        </label>
                        <input type="date" name="return_date" id="return_date" class="form-control"
                               value="{{ date('Y-m-d') }}" required onchange="calcFine()">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold small text-secondary">
                            <i class="bi bi-clipboard-check me-1 text-success"></i>Book Condition on Return
                        </label>
                        <select name="book_condition" id="book_condition" class="form-select" onchange="calcFine()">
                            <option value="good"    {{ old('book_condition') === 'good'    ? 'selected' : '' }}>Good — back to stock</option>
                            <option value="damaged" {{ old('book_condition') === 'damaged' ? 'selected' : '' }}>Damaged — back to stock + damage charge</option>
                            <option value="torn"    {{ old('book_condition') === 'torn'    ? 'selected' : '' }}>Torn — removed from stock</option>
                            <option value="lost"    {{ old('book_condition') === 'lost'    ? 'selected' : '' }}>Lost — removed from stock</option>
                        </select>
                        <div class="form-text text-muted small mt-1">
                            <i class="bi bi-info-circle me-1"></i>
                            <strong>Damaged</strong> = copy returned to shelf + extra damage charge.<br>
                            <strong>Torn / Lost</strong> = copy permanently removed from catalog.
                        </div>
                    </div>

                    {{-- Damage charge — shown only when condition = 'damaged' --}}
                    <div class="col-md-6" id="damageRow" style="display:none">
                        <label class="form-label fw-semibold small text-secondary">
                            <i class="bi bi-exclamation-triangle me-1 text-warning"></i>Damage Charge (Rs.) <span class="text-danger">*</span>
                        </label>
                        <div class="input-group">
                            <span class="input-group-text text-muted small">Rs.</span>
                            <input type="number" step="0.01" name="damage_charge" id="damage_charge" class="form-control"
                                   value="{{ old('damage_charge', 0) }}" min="0" onchange="calcFine()" oninput="calcFine()">
                        </div>
                        <div class="form-text text-muted small">Extra charge for book damage beyond normal wear.</div>
                    </div>

                    {{-- Damage / condition note — shown for damaged/torn/lost --}}
                    <div class="col-md-6" id="damageNoteRow" style="display:none">
                        <label class="form-label fw-semibold small text-secondary">
                            <i class="bi bi-pencil me-1"></i>Condition Note
                        </label>
                        <input type="text" name="damage_note" class="form-control"
                               value="{{ old('damage_note') }}"
                               placeholder="Describe the damage or reason for removal…">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold small text-secondary">Note</label>
                        <input type="text" name="note" class="form-control" placeholder="Optional note">
                    </div>

                    {{-- Live fine calculator --}}
                    <div class="col-12">
                        <div class="rounded-3 p-3 border" id="fineCalc">
                            <div class="row g-2 text-center">
                                <div class="col-4">
                                    <div class="small text-muted fw-semibold">Days Late</div>
                                    <div class="fw-bold fs-5 text-danger" id="daysLateDisp">0</div>
                                </div>
                                <div class="col-4">
                                    <div class="small text-muted fw-semibold">Late Fine</div>
                                    <div class="fw-bold fs-5 text-warning" id="lateFineDisp">Rs. 0</div>
                                </div>
                                <div class="col-4">
                                    <div class="small text-muted fw-semibold">Total Fine</div>
                                    <div class="fw-bold fs-5 text-danger" id="totalFineDisp">Rs. 0</div>
                                </div>
                            </div>
                            <div class="text-center mt-2" id="fineMsg">
                                <span class="badge bg-success bg-opacity-10 text-success">On time — no fine</span>
                            </div>
                        </div>
                    </div>

                </x-form-card>
            </div>
        </div>
    </div>
</div>

<script>
const dueDate     = '{{ \Carbon\Carbon::parse($getRecord->due_date)->format("Y-m-d") }}';
const finePerDay  = {{ (int)$getRecord->fine_per_day }};

function calcFine() {
    const returnDate   = document.getElementById('return_date').value;
    const condition    = document.getElementById('book_condition').value;
    const damageCharge = parseFloat(document.getElementById('damage_charge').value) || 0;
    const showDamage   = condition === 'damaged';
    document.getElementById('damageRow').style.display     = showDamage ? '' : 'none';
    document.getElementById('damageNoteRow').style.display = (showDamage || condition==='torn'||condition==='lost') ? '' : 'none';

    let daysLate = 0, lateFine = 0;
    if (returnDate && dueDate) {
        const due = new Date(dueDate), ret = new Date(returnDate);
        const diff = Math.floor((ret - due) / 86400000);
        daysLate = Math.max(0, diff);
        lateFine = daysLate * finePerDay;
    }
    const totalFine = lateFine + (showDamage ? damageCharge : 0);

    document.getElementById('daysLateDisp').textContent = daysLate;
    document.getElementById('lateFineDisp').textContent = 'Rs. ' + lateFine.toFixed(2);
    document.getElementById('totalFineDisp').textContent= 'Rs. ' + totalFine.toFixed(2);

    const msg = document.getElementById('fineMsg');
    if (daysLate === 0 && totalFine === 0) {
        msg.innerHTML = '<span class="badge bg-success bg-opacity-10 text-success">On time — no fine</span>';
    } else {
        msg.innerHTML = '<span class="badge bg-danger bg-opacity-10 text-danger">Fine will be recorded as unpaid</span>';
    }
}

document.getElementById('book_condition').addEventListener('change', calcFine);
calcFine();
</script>
@endsection
