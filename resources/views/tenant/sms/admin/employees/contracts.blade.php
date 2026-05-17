@extends('tenant.sms.layouts.app')

@php
    $header_title = 'Staff Contracts';
    $availabilityByWeek = $selectedStaff?->staffAvailabilities?->keyBy('week_id') ?? collect();
@endphp

@section('style')
    @include('tenant.sms.admin.smart_timetable._styles')
@endsection

@section('content')
<div class="container-fluid py-3 smart-tt">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h4 class="fw-bold mb-1"><i class="bi bi-person-vcard-fill text-primary me-2"></i>Staff Contracts & Availability</h4>
            <p class="text-muted small mb-0">Define employment rules, weekly availability, duties and payroll adjustments from one staff section.</p>
        </div>
        <a href="{{ route('admin.employees.index') }}" class="btn btn-outline-secondary stable-action"><i class="bi bi-people-fill me-1"></i>Staff List</a>
    </div>

    <x-alert />

    <div class="row g-3">
        <div class="col-xl-5">
            <form method="POST" action="{{ route('admin.staff.contracts.store') }}" class="smart-panel h-100 js-ajax-form">
                @csrf
                <div class="panel-head"><h6 class="panel-title"><i class="bi bi-file-earmark-text-fill text-success me-1"></i>Contract Rules</h6></div>
                <div class="panel-body">
                    <div class="alert alert-danger d-none js-form-errors"></div>
                    <div class="row g-2">
                        <div class="col-md-6">
                            <label class="form-label">Staff</label>
                            <select name="staff_id" class="form-select" required>
                                <option value="">Select staff</option>
                                @foreach($staff as $person)
                                    <option value="{{ $person->id }}" @selected(old('staff_id', $selectedStaff?->id) == $person->id)>{{ trim($person->name.' '.$person->last_name) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Type</label>
                            <select name="employment_type" class="form-select" onchange="toggleHEFields(this)">
                                <option value="full_time" @selected(old('employment_type') === 'full_time')>Full-time</option>
                                <option value="part_time" @selected(old('employment_type') === 'part_time')>Part-time</option>
                                <option value="hourly" @selected(old('employment_type') === 'hourly')>Hourly</option>
                                <option value="visiting" @selected(old('employment_type') === 'visiting')>Visiting</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Payroll Mode</label>
                            <select name="payroll_mode" class="form-select">
                                <option value="fixed" @selected(old('payroll_mode') === 'fixed')>Fixed</option>
                                <option value="pro_rata" @selected(old('payroll_mode') === 'pro_rata')>Pro-rata</option>
                                <option value="hourly" @selected(old('payroll_mode') === 'hourly')>Hourly</option>
                            </select>
                        </div>
                        {{-- HE Faculty toggle --}}
                        <div class="col-md-6">
                            <label class="form-label d-block">&nbsp;</label>
                            <div class="form-check form-switch pt-2">
                                <input class="form-check-input" type="checkbox" name="is_he_faculty" value="1"
                                       id="isHeFaculty" @checked(old('is_he_faculty')) onchange="toggleHEFacultyFields(this)">
                                <label class="form-check-label fw-semibold" for="isHeFaculty">
                                    Higher Education Faculty <span class="badge bg-primary ms-1" style="font-size:.65rem">HE</span>
                                </label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Start</label>
                            <input type="date" name="contract_start_date" class="form-control" value="{{ old('contract_start_date', now()->toDateString()) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">End</label>
                            <input type="date" name="contract_end_date" class="form-control" value="{{ old('contract_end_date') }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Base Salary (Rs.)</label>
                            <input type="number" name="base_salary" class="form-control" min="0" step="0.01" value="{{ old('base_salary', 0) }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Hourly Rate (Rs.)</label>
                            <input type="number" name="hourly_rate" class="form-control" min="0" step="0.01" value="{{ old('hourly_rate', 0) }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Work Days/Week</label>
                            <input type="number" name="working_days_count" class="form-control" min="1" max="7" value="{{ old('working_days_count', 6) }}">
                        </div>

                        {{-- HE Flex Hours: min/max range instead of fixed target --}}
                        <div class="col-md-4">
                            <label class="form-label">Min Hours/Week</label>
                            <input type="number" name="min_hours_per_week" class="form-control" min="0" step="0.5"
                                   value="{{ old('min_hours_per_week') }}" placeholder="0">
                            <div class="form-text">Minimum guaranteed</div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Target Hours/Week</label>
                            <input type="number" name="target_hours_per_week" class="form-control" min="0" step="0.25" value="{{ old('target_hours_per_week', 40) }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Max Hours/Week</label>
                            <input type="number" name="max_hours_per_week" class="form-control" min="0" step="0.5"
                                   value="{{ old('max_hours_per_week') }}" placeholder="No cap">
                            <div class="form-text">Leave blank = no cap</div>
                        </div>

                        {{-- HE Faculty Pay Basis (shown when is_he_faculty checked) --}}
                        <div id="he-faculty-fields" class="{{ old('is_he_faculty') ? '' : 'd-none' }} col-12">
                            <div class="p-3 bg-primary bg-opacity-5 rounded-3 border border-primary border-opacity-25">
                                <div class="fw-semibold small text-primary mb-3">
                                    <i class="bi bi-mortarboard-fill me-1"></i>Higher Education Pay Configuration
                                </div>
                                <div class="row g-3">
                                    <div class="col-md-4">
                                        <label class="form-label fw-semibold small">Pay Basis <span class="text-danger">*</span></label>
                                        <select name="payment_basis" class="form-select form-select-sm" id="paymentBasis" onchange="togglePayRates(this)">
                                            <option value="fixed"       @selected(old('payment_basis') === 'fixed')>Fixed Salary</option>
                                            <option value="per_lecture" @selected(old('payment_basis') === 'per_lecture')>Per Lecture</option>
                                            <option value="hourly"      @selected(old('payment_basis') === 'hourly')>Hourly</option>
                                            <option value="credit_hour" @selected(old('payment_basis') === 'credit_hour')>Per Credit Hour</option>
                                        </select>
                                        <div class="form-text">How this teacher is paid for HE lectures</div>
                                    </div>
                                    <div class="col-md-4" id="per-lecture-rate-col">
                                        <label class="form-label fw-semibold small">Per Lecture Rate (Rs.)</label>
                                        <input type="number" name="per_lecture_rate" class="form-control form-control-sm" min="0" step="0.01"
                                               value="{{ old('per_lecture_rate', 0) }}" placeholder="e.g. 2000">
                                        <div class="form-text">Paid per conducted lecture</div>
                                    </div>
                                    <div class="col-md-4" id="credit-hour-rate-col">
                                        <label class="form-label fw-semibold small">Per Credit Hour Rate (Rs.)</label>
                                        <input type="number" name="credit_hour_rate" class="form-control form-control-sm" min="0" step="0.01"
                                               value="{{ old('credit_hour_rate', 0) }}" placeholder="e.g. 5000">
                                        <div class="form-text">Paid per credit hour taught</div>
                                    </div>
                                </div>
                                <div class="mt-2 small text-muted">
                                    <i class="bi bi-info-circle me-1"></i>
                                    The <strong>Workload & Payroll</strong> page will auto-calculate pay from conducted lectures and push to payroll.
                                </div>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Overtime x</label>
                            <input type="number" name="overtime_multiplier" class="form-control" min="0" step="0.1" value="{{ old('overtime_multiplier', 1) }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Status</label>
                            <select name="status" class="form-select">
                                <option value="active" @selected(old('status') === 'active')>Active</option>
                                <option value="paused" @selected(old('status') === 'paused')>Paused</option>
                                <option value="ended" @selected(old('status') === 'ended')>Ended</option>
                            </select>
                        </div>
                        <div class="col-md-4"></div>
                        <div class="col-12">
                            <label class="form-label">Notes</label>
                            <textarea name="notes" rows="2" class="form-control" placeholder="Optional contract note">{{ old('notes') }}</textarea>
                        </div>
                    </div>
                    <button class="btn btn-primary stable-action mt-3"><i class="bi bi-save-fill me-1"></i>Save Contract</button>
                </div>
            </form>
        </div>

        <div class="col-xl-7">
            <div class="smart-panel h-100">
                <div class="panel-head">
                    <h6 class="panel-title"><i class="bi bi-calendar-week-fill text-info me-1"></i>Weekly Availability</h6>
                </div>
                <div class="panel-body">
                    <form method="GET" action="{{ route('admin.staff.contracts.index') }}" class="row g-2 align-items-end mb-3">
                        <div class="col-md-8">
                            <label class="form-label">Staff</label>
                            <select name="staff_id" class="form-select">
                                @foreach($staff as $person)
                                    <option value="{{ $person->id }}" @selected($selectedStaff?->id === $person->id)>{{ trim($person->name.' '.$person->last_name) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <button class="btn btn-outline-primary stable-action w-100"><i class="bi bi-funnel-fill me-1"></i>Load</button>
                        </div>
                    </form>

                    @if($selectedStaff)
                        <form method="POST" action="{{ route('admin.staff.contracts.availability', $selectedStaff->id) }}">
                            @csrf
                            <div class="table-responsive">
                                <table class="table align-middle mb-0">
                                    <thead>
                                        <tr>
                                            <th>Day</th>
                                            <th>Available</th>
                                            <th>From</th>
                                            <th>To</th>
                                            <th>Max Periods</th>
                                            <th>Note</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($weeks as $week)
                                            @php $row = $availabilityByWeek->get($week->id); @endphp
                                            <tr>
                                                <td class="fw-semibold">{{ $week->name }}</td>
                                                <td>
                                                    <input type="hidden" name="availability[{{ $week->id }}][is_available]" value="0">
                                                    <input class="form-check-input" type="checkbox" name="availability[{{ $week->id }}][is_available]" value="1" @checked($row?->is_available ?? false)>
                                                </td>
                                                <td><input type="time" name="availability[{{ $week->id }}][start_time]" class="form-control" value="{{ $row?->start_time }}"></td>
                                                <td><input type="time" name="availability[{{ $week->id }}][end_time]" class="form-control" value="{{ $row?->end_time }}"></td>
                                                <td><input type="number" name="availability[{{ $week->id }}][max_periods_per_day]" class="form-control" min="1" max="20" value="{{ $row?->max_periods_per_day }}"></td>
                                                <td><input name="availability[{{ $week->id }}][notes]" class="form-control" value="{{ $row?->notes }}" placeholder="Optional"></td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                            <button class="btn btn-primary stable-action mt-3"><i class="bi bi-save-fill me-1"></i>Save Availability</button>
                        </form>
                    @else
                        <div class="text-muted small">Add staff first to manage availability.</div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mt-1">
        <div class="col-xl-4">
            <form method="POST" action="{{ route('admin.staff.contracts.duty') }}" class="smart-panel h-100">
                @csrf
                <div class="panel-head"><h6 class="panel-title"><i class="bi bi-clipboard-check-fill text-warning me-1"></i>Non-Teaching Duty</h6></div>
                <div class="panel-body">
                    <div class="row g-2">
                        <div class="col-12">
                            <label class="form-label">Title</label>
                            <input name="title" class="form-control" placeholder="Exam invigilation, gate duty..." required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Staff</label>
                            <select name="staff_id" class="form-select">
                                <option value="">Unassigned</option>
                                @foreach($staff as $person)
                                    <option value="{{ $person->id }}">{{ trim($person->name.' '.$person->last_name) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Type</label>
                            <select name="duty_type" class="form-select">
                                <option value="exam_invigilation">Exam</option>
                                <option value="gate">Gate</option>
                                <option value="hostel">Hostel</option>
                                <option value="transport">Transport</option>
                                <option value="administrative">Administrative</option>
                                <option value="other">Other</option>
                            </select>
                        </div>
                        <div class="col-md-6"><label class="form-label">Date</label><input type="date" name="duty_date" class="form-control" value="{{ now()->toDateString() }}" required></div>
                        <div class="col-md-3"><label class="form-label">From</label><input type="time" name="start_time" class="form-control"></div>
                        <div class="col-md-3"><label class="form-label">To</label><input type="time" name="end_time" class="form-control"></div>
                        <div class="col-md-4"><label class="form-label">Minutes</label><input type="number" name="minutes" class="form-control" min="0" value="0"></div>
                        <div class="col-md-4"><label class="form-label">Weight</label><input type="number" name="workload_weight" class="form-control" min="0" step="0.1" value="1"></div>
                        <div class="col-md-4"><label class="form-label">Payable</label><input type="number" name="payable_amount" class="form-control" min="0" step="0.01" value="0"></div>
                        <div class="col-12">
                            <label class="form-label">Status</label>
                            <select name="status" class="form-select">
                                <option value="scheduled">Scheduled</option>
                                <option value="completed">Completed</option>
                                <option value="cancelled">Cancelled</option>
                            </select>
                        </div>
                    </div>
                    <button class="btn btn-primary stable-action mt-3"><i class="bi bi-plus-circle-fill me-1"></i>Add Duty</button>
                </div>
            </form>
        </div>

        <div class="col-xl-8">
            <div class="smart-panel h-100">
                <div class="panel-head"><h6 class="panel-title"><i class="bi bi-info-circle-fill text-primary me-1"></i>Payroll Flow</h6></div>
                <div class="panel-body">
                    <p class="text-muted mb-2">This page now keeps only staff rules, availability, and duties. Money approval has moved to Finance so payroll work stays clean.</p>
                    <a href="{{ route('admin.payroll.adjustments.index') }}" class="btn btn-outline-primary stable-action">
                        <i class="bi bi-cash-coin me-1"></i>Open Payroll Adjustments
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="smart-panel mt-3">
        <div class="panel-head"><h6 class="panel-title"><i class="bi bi-list-check text-primary me-1"></i>Recent Contracts</h6></div>
        <div class="panel-body table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Staff</th>
                        <th>Type</th>
                        <th>Payroll</th>
                        <th>Target</th>
                        <th>Base</th>
                        <th>Hourly</th>
                        <th>Status</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($contracts as $contract)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ trim($contract->staff?->name.' '.$contract->staff?->last_name) }}</div>
                                <div class="text-muted small">{{ $contract->staff?->designation?->name }}</div>
                            </td>
                            <td>{{ str_replace('_', ' ', ucfirst($contract->employment_type)) }}</td>
                            <td>{{ str_replace('_', ' ', ucfirst($contract->payroll_mode)) }}</td>
                            <td>{{ number_format($contract->target_hours_per_week, 2) }} h/week</td>
                            <td>{{ number_format((float) $contract->base_salary, 2) }}</td>
                            <td>{{ number_format((float) $contract->hourly_rate, 2) }}</td>
                            <td><span class="badge text-bg-{{ $contract->status === 'active' ? 'success' : 'secondary' }}">{{ ucfirst($contract->status) }}</span></td>
                            <td class="text-end">
                                <button class="btn btn-sm btn-outline-primary stable-action" type="button" data-bs-toggle="collapse" data-bs-target="#contractEdit{{ $contract->id }}">
                                    <i class="bi bi-pencil-square"></i>
                                </button>
                            </td>
                        </tr>
                        <tr class="collapse" id="contractEdit{{ $contract->id }}">
                            <td colspan="8" class="bg-body-tertiary">
                                <form method="POST" action="{{ route('admin.staff.contracts.update', $contract) }}" class="row g-2 align-items-end js-ajax-form">
                                    @csrf @method('PUT')
                                    <div class="col-12"><div class="alert alert-danger d-none js-form-errors mb-0"></div></div>
                                    <div class="col-md-3">
                                        <label class="form-label">Staff</label>
                                        <select name="staff_id" class="form-select" required>
                                            @foreach($staff as $person)
                                                <option value="{{ $person->id }}" @selected($contract->staff_id === $person->id)>{{ trim($person->name.' '.$person->last_name) }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label">Type</label>
                                        <select name="employment_type" class="form-select">
                                            <option value="full_time" @selected($contract->employment_type === 'full_time')>Full-time</option>
                                            <option value="part_time" @selected($contract->employment_type === 'part_time')>Part-time</option>
                                            <option value="hourly" @selected($contract->employment_type === 'hourly')>Hourly</option>
                                            <option value="visiting" @selected($contract->employment_type === 'visiting')>Visiting</option>
                                        </select>
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label">Payroll</label>
                                        <select name="payroll_mode" class="form-select">
                                            <option value="fixed" @selected($contract->payroll_mode === 'fixed')>Fixed</option>
                                            <option value="pro_rata" @selected($contract->payroll_mode === 'pro_rata')>Pro-rata</option>
                                            <option value="hourly" @selected($contract->payroll_mode === 'hourly')>Hourly</option>
                                        </select>
                                    </div>
                                    <div class="col-md-2"><label class="form-label">Start</label><input type="date" name="contract_start_date" class="form-control" value="{{ $contract->contract_start_date?->toDateString() }}"></div>
                                    <div class="col-md-2"><label class="form-label">End</label><input type="date" name="contract_end_date" class="form-control" value="{{ $contract->contract_end_date?->toDateString() }}"></div>
                                    <div class="col-md-1"><label class="form-label">Days</label><input type="number" name="working_days_count" class="form-control" min="1" max="7" value="{{ $contract->working_days_count }}"></div>
                                    <div class="col-md-2"><label class="form-label">Base Salary</label><input type="number" name="base_salary" class="form-control" min="0" step="0.01" value="{{ $contract->base_salary }}"></div>
                                    <div class="col-md-2"><label class="form-label">Target Hours</label><input type="number" name="target_hours_per_week" class="form-control" min="0" step="0.25" value="{{ $contract->target_hours_per_week }}"></div>
                                    <div class="col-md-2"><label class="form-label">Hourly Rate</label><input type="number" name="hourly_rate" class="form-control" min="0" step="0.01" value="{{ $contract->hourly_rate }}"></div>
                                    <div class="col-md-2"><label class="form-label">Overtime x</label><input type="number" name="overtime_multiplier" class="form-control" min="0" step="0.1" value="{{ $contract->overtime_multiplier }}"></div>
                                    <div class="col-md-2">
                                        <label class="form-label">Status</label>
                                        <select name="status" class="form-select">
                                            <option value="active" @selected($contract->status === 'active')>Active</option>
                                            <option value="paused" @selected($contract->status === 'paused')>Paused</option>
                                            <option value="ended" @selected($contract->status === 'ended')>Ended</option>
                                        </select>
                                    </div>
                                    <div class="col-md-10"><label class="form-label">Notes</label><input name="notes" class="form-control" value="{{ $contract->notes }}"></div>
                                    <div class="col-md-2"><button class="btn btn-primary stable-action w-100"><i class="bi bi-save-fill me-1"></i>Update</button></div>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-muted small">No contracts added yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="mt-3">{{ $contracts->links() }}</div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.querySelectorAll('.js-ajax-form').forEach(form => {
    form.addEventListener('submit', async event => {
        event.preventDefault();
        const errorBox = form.querySelector('.js-form-errors');
        if (errorBox) {
            errorBox.classList.add('d-none');
            errorBox.innerHTML = '';
        }

        const submitButton = form.querySelector('button[type="submit"], button:not([type])');
        if (submitButton) submitButton.disabled = true;

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: new FormData(form)
            });

            if (response.status === 422) {
                const data = await response.json();
                const messages = Object.values(data.errors || {}).flat();
                if (errorBox) {
                    errorBox.innerHTML = messages.map(message => `<div>${message}</div>`).join('');
                    errorBox.classList.remove('d-none');
                }
                return;
            }

            if (!response.ok) {
                throw new Error('Request failed');
            }

            window.location.reload();
        } catch (error) {
            if (errorBox) {
                errorBox.textContent = 'Something went wrong. Please check the form and try again.';
                errorBox.classList.remove('d-none');
            }
        } finally {
            if (submitButton) submitButton.disabled = false;
        }
    });
});

// ── HE Faculty contract field visibility ──────────────────────────
function toggleHEFacultyFields(cb) {
    const panel = document.getElementById('he-faculty-fields');
    if (panel) panel.classList.toggle('d-none', !cb.checked);
    if (cb.checked) {
        const basis = document.getElementById('paymentBasis');
        if (basis) togglePayRates(basis);
    }
}

function togglePayRates(sel) {
    const perLecture  = document.getElementById('per-lecture-rate-col');
    const creditHour  = document.getElementById('credit-hour-rate-col');
    if (!perLecture || !creditHour) return;
    perLecture.classList.toggle('d-none',  sel.value !== 'per_lecture');
    creditHour.classList.toggle('d-none',  sel.value !== 'credit_hour');
}

// On page load, initialise visibility for any pre-selected values (old() re-render)
document.addEventListener('DOMContentLoaded', function () {
    const heCb = document.getElementById('isHeFaculty');
    if (heCb && heCb.checked) toggleHEFacultyFields(heCb);
    const pb = document.getElementById('paymentBasis');
    if (pb) togglePayRates(pb);
});
</script>
@endpush
