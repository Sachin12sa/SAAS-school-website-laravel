@php
    $months = collect(range(1, 12))->mapWithKeys(fn($m) => [$m => \Carbon\Carbon::createFromDate(2024, $m, 1)->format('F')]);
    $currentYear = now()->year;
    $years = range($currentYear - 2, $currentYear + 1);
    $earnings = count($earnings ?? []) ? $earnings : [['title' => 'Allowance', 'amount' => '']];
    $deductions = count($deductions ?? []) ? $deductions : [['title' => 'Tax', 'amount' => '']];
@endphp

<div class="row g-4">
    <div class="col-xl-8">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-transparent py-3">
                <h6 class="mb-0 fw-semibold"><i class="bi bi-person-badge me-2 text-success"></i>Employee & Pay Period</h6>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Employee <span class="text-danger">*</span></label>
                        <select name="employee_id" id="payslip_employee_id" class="form-select @error('employee_id') is-invalid @enderror" required>
                            <option value="">Select employee</option>
                            @foreach ($employees as $employee)
                                <option value="{{ $employee->id }}" {{ old('employee_id', $record->employee_id ?? request('employee_id')) == $employee->id ? 'selected' : '' }}>
                                    {{ $employee->name }} {{ $employee->last_name }}{{ $employee->designationModel()?->name ? ' - '.$employee->designationModel()?->name : '' }}
                                </option>
                            @endforeach
                        </select>
                        @error('employee_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold small">Payslip No <span class="text-danger">*</span></label>
                        <input type="text" name="payslip_no" class="form-control @error('payslip_no') is-invalid @enderror"
                            value="{{ old('payslip_no', $record->payslip_no) }}" required>
                        @error('payslip_no')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold small">Status <span class="text-danger">*</span></label>
                        <select name="status" class="form-select">
                            @foreach (['draft' => 'Draft', 'generated' => 'Generated', 'paid' => 'Paid', 'cancelled' => 'Cancelled'] as $value => $label)
                                <option value="{{ $value }}" {{ old('status', $record->status ?? 'generated') === $value ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold small">Year <span class="text-danger">*</span></label>
                        <select name="salary_year" id="salary_year" class="form-select" required>
                            @foreach ($years as $year)
                                <option value="{{ $year }}" {{ old('salary_year', $record->salary_year ?? now()->year) == $year ? 'selected' : '' }}>{{ $year }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold small">Month <span class="text-danger">*</span></label>
                        <select name="salary_month" id="salary_month" class="form-select" required>
                            @foreach ($months as $value => $label)
                                <option value="{{ $value }}" {{ old('salary_month', $record->salary_month ?? now()->month) == $value ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold small">From</label>
                        <input type="date" name="salary_from" id="salary_from" class="form-control" value="{{ old('salary_from', optional($record->salary_from)->format('Y-m-d')) }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold small">To</label>
                        <input type="date" name="salary_to" id="salary_to" class="form-control" value="{{ old('salary_to', optional($record->salary_to)->format('Y-m-d')) }}">
                    </div>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-header bg-transparent py-3 d-flex justify-content-between align-items-center">
                <h6 class="mb-0 fw-semibold"><i class="bi bi-calculator me-2 text-success"></i>Salary Breakdown</h6>
                <span class="badge bg-success bg-opacity-10 text-success">Auto calculated</span>
            </div>
            <div class="card-body">
                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <label class="form-label fw-semibold small">Basic Salary <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" min="0" name="basic_salary" id="basic_salary"
                            class="form-control calc-input @error('basic_salary') is-invalid @enderror"
                            value="{{ old('basic_salary', $record->basic_salary ?? 0) }}" required>
                        @error('basic_salary')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold small">Payment Date</label>
                        <input type="date" name="payment_date" class="form-control" value="{{ old('payment_date', optional($record->payment_date)->format('Y-m-d')) }}">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold small">Payment Method</label>
                        <select name="payment_method" class="form-select">
                            <option value="">Select method</option>
                            @foreach (['cash' => 'Cash', 'bank' => 'Bank Transfer', 'cheque' => 'Cheque', 'online' => 'Online'] as $value => $label)
                                <option value="{{ $value }}" {{ old('payment_method', $record->payment_method) === $value ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold small">Transaction / Cheque No</label>
                        <input type="text" name="transaction_id" class="form-control" value="{{ old('transaction_id', $record->transaction_id) }}">
                    </div>
                    <div class="col-md-8">
                        <label class="form-label fw-semibold small">Remarks</label>
                        <input type="text" name="remarks" class="form-control" value="{{ old('remarks', $record->remarks) }}" placeholder="Optional note">
                    </div>
                </div>

                <div class="row g-4">
                    <div class="col-md-6">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <label class="fw-semibold small text-success mb-0">Earnings</label>
                            <button type="button" class="btn btn-sm btn-outline-success" onclick="addPayslipRow('earnings')"><i class="bi bi-plus-lg"></i></button>
                        </div>
                        <div id="earningsRows">
                            @foreach ($earnings as $i => $item)
                                <div class="input-group mb-2 payslip-row">
                                    <input type="text" name="earnings[{{ $i }}][title]" class="form-control" value="{{ $item['title'] ?? '' }}" placeholder="Earning title">
                                    <input type="number" step="0.01" min="0" name="earnings[{{ $i }}][amount]" class="form-control calc-input" value="{{ $item['amount'] ?? '' }}" placeholder="Amount">
                                    <button type="button" class="btn btn-outline-secondary" onclick="removePayslipRow(this)"><i class="bi bi-x-lg"></i></button>
                                </div>
                            @endforeach
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <label class="fw-semibold small text-danger mb-0">Deductions</label>
                            <button type="button" class="btn btn-sm btn-outline-danger" onclick="addPayslipRow('deductions')"><i class="bi bi-plus-lg"></i></button>
                        </div>
                        <div id="deductionsRows">
                            @foreach ($deductions as $i => $item)
                                <div class="input-group mb-2 payslip-row">
                                    <input type="text" name="deductions[{{ $i }}][title]" class="form-control" value="{{ $item['title'] ?? '' }}" placeholder="Deduction title">
                                    <input type="number" step="0.01" min="0" name="deductions[{{ $i }}][amount]" class="form-control calc-input" value="{{ $item['amount'] ?? '' }}" placeholder="Amount">
                                    <button type="button" class="btn btn-outline-secondary" onclick="removePayslipRow(this)"><i class="bi bi-x-lg"></i></button>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-4">
        <div class="card border-0 shadow-sm sticky-top" style="top: 1rem;">
            <div class="card-header bg-transparent py-3">
                <h6 class="mb-0 fw-semibold"><i class="bi bi-receipt me-2 text-primary"></i>Pay Summary</h6>
            </div>
            <div class="card-body">
                <div class="d-flex justify-content-between py-2 border-bottom">
                    <span class="text-muted small">Basic Salary</span>
                    <strong id="sumBasic">Rs. 0.00</strong>
                </div>
                <div class="d-flex justify-content-between py-2 border-bottom">
                    <span class="text-muted small">Extra Earnings</span>
                    <strong id="sumExtra" class="text-success">Rs. 0.00</strong>
                </div>
                <div class="d-flex justify-content-between py-2 border-bottom">
                    <span class="text-muted small">Deductions</span>
                    <strong id="sumDeduction" class="text-danger">Rs. 0.00</strong>
                </div>
                <div class="d-flex justify-content-between align-items-center mt-3 p-3 rounded-3 bg-primary bg-opacity-10">
                    <span class="fw-semibold text-primary">Net Salary</span>
                    <strong id="sumNet" class="fs-5 text-primary">Rs. 0.00</strong>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
let rowCounters = {
    earnings: {{ count($earnings) }},
    deductions: {{ count($deductions) }}
};
const payrollData = @json($employeePayrollData ?? []);
const hasOldInput = @json(old('employee_id') !== null);
const hasPayrollData = Object.keys(payrollData).length > 0;

function money(value) {
    return 'Rs. ' + Number(value || 0).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2});
}

function sumInputs(selector) {
    return Array.from(document.querySelectorAll(selector)).reduce((total, input) => total + Number(input.value || 0), 0);
}

function calculatePayslip() {
    const basic = Number(document.getElementById('basic_salary')?.value || 0);
    const extra = sumInputs('input[name^="earnings"][name$="[amount]"]');
    const deduction = sumInputs('input[name^="deductions"][name$="[amount]"]');
    const net = Math.max(basic + extra - deduction, 0);

    document.getElementById('sumBasic').textContent = money(basic);
    document.getElementById('sumExtra').textContent = money(extra);
    document.getElementById('sumDeduction').textContent = money(deduction);
    document.getElementById('sumNet').textContent = money(net);
}

function addPayslipRow(type) {
    const wrap = document.getElementById(type + 'Rows');
    const i = rowCounters[type]++;
    const placeholder = type === 'earnings' ? 'Earning title' : 'Deduction title';
    const html = `<div class="input-group mb-2 payslip-row">
        <input type="text" name="${type}[${i}][title]" class="form-control" placeholder="${placeholder}">
        <input type="number" step="0.01" min="0" name="${type}[${i}][amount]" class="form-control calc-input" placeholder="Amount">
        <button type="button" class="btn btn-outline-secondary" onclick="removePayslipRow(this)"><i class="bi bi-x-lg"></i></button>
    </div>`;
    wrap.insertAdjacentHTML('beforeend', html);
    wrap.querySelector('.payslip-row:last-child .calc-input').addEventListener('input', calculatePayslip);
}

function rowHtml(type, item, index) {
    const placeholder = type === 'earnings' ? 'Earning title' : 'Deduction title';
    return `<div class="input-group mb-2 payslip-row">
        <input type="text" name="${type}[${index}][title]" class="form-control" value="${escapeHtml(item.title || '')}" placeholder="${placeholder}">
        <input type="number" step="0.01" min="0" name="${type}[${index}][amount]" class="form-control calc-input" value="${Number(item.amount || 0)}" placeholder="Amount">
        <button type="button" class="btn btn-outline-secondary" onclick="removePayslipRow(this)"><i class="bi bi-x-lg"></i></button>
    </div>`;
}

function escapeHtml(value) {
    return String(value).replace(/[&<>"']/g, (char) => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    }[char]));
}

function renderPayslipRows(type, items) {
    const wrap = document.getElementById(type + 'Rows');
    const fallback = type === 'earnings'
        ? [{title: 'Allowance', amount: ''}]
        : [{title: 'Tax', amount: ''}];
    const rows = (items && items.length ? items : fallback);
    wrap.innerHTML = rows.map((item, index) => rowHtml(type, item, index)).join('');
    rowCounters[type] = rows.length;
}

function setPeriodDates() {
    const year = Number(document.getElementById('salary_year')?.value || new Date().getFullYear());
    const month = Number(document.getElementById('salary_month')?.value || (new Date().getMonth() + 1));
    const from = new Date(year, month - 1, 1);
    const to = new Date(year, month, 0);
    const format = date => `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
    const fromInput = document.getElementById('salary_from');
    const toInput = document.getElementById('salary_to');
    if (fromInput) fromInput.value = format(from);
    if (toInput) toInput.value = format(to);
}

function applyEmployeeTemplate(force = false) {
    if (!hasPayrollData) {
        return;
    }

    if (hasOldInput && !force) {
        return;
    }

    const employeeId = document.getElementById('payslip_employee_id')?.value;
    const data = payrollData[employeeId];

    if (!data) {
        document.getElementById('basic_salary').value = 0;
        renderPayslipRows('earnings', []);
        renderPayslipRows('deductions', []);
        calculatePayslip();
        return;
    }

    document.getElementById('basic_salary').value = Number(data.basic_salary || 0);
    renderPayslipRows('earnings', data.earnings || []);
    renderPayslipRows('deductions', data.deductions || []);
    setPeriodDates();
    calculatePayslip();
}

function removePayslipRow(button) {
    button.closest('.payslip-row').remove();
    calculatePayslip();
}

document.addEventListener('input', function (event) {
    if (event.target.classList.contains('calc-input')) {
        calculatePayslip();
    }
});
document.addEventListener('DOMContentLoaded', calculatePayslip);
document.addEventListener('DOMContentLoaded', function () {
    if (hasPayrollData) {
        document.getElementById('payslip_employee_id')?.addEventListener('change', () => applyEmployeeTemplate(true));
    }
    document.getElementById('salary_year')?.addEventListener('change', setPeriodDates);
    document.getElementById('salary_month')?.addEventListener('change', setPeriodDates);
    if (hasPayrollData && document.getElementById('payslip_employee_id')?.value && !hasOldInput) {
        applyEmployeeTemplate(false);
    }
});
</script>
@endpush
