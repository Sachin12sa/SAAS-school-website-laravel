@extends('tenant.sms.layouts.app')
@section('content')
@php $isEdit = $feeType !== null; @endphp
<main class="app-main">
    <div class="app-content-header">
        <div class="container-fluid">
            <div class="row align-items-center py-1">
                <div class="col-sm-6">
                    <h4 class="mb-0 fw-semibold">
                        <i class="bi bi-{{ $isEdit ? 'pencil-square' : 'plus-circle' }} me-2 text-primary"></i>
                        {{ $isEdit ? 'Edit' : 'Create' }} Fee Type
                    </h4>
                </div>
                <div class="col-sm-6 text-sm-end">
                    <a href="{{ route('admin.finance.fee-types.index') }}" class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-arrow-left me-1"></i> Back
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="app-content">
        <div class="container-fluid">
            @include('tenant.sms.admin.finance._alerts')

            <form action="{{ $isEdit ? route('admin.finance.fee-types.update', $feeType->id) : route('admin.finance.fee-types.store') }}" method="POST">
                @csrf
                @if($isEdit) @method('PUT') @endif

                <div class="row">
                    {{-- Left: Core Fields --}}
                    <div class="col-md-8">
                        <div class="card border-0 shadow-sm rounded-3 mb-3">
                            <div class="card-header bg-primary bg-opacity-10 border-0">
                                <h6 class="mb-0 fw-semibold text-primary">Fee Details</h6>
                            </div>
                            <div class="card-body">
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Fee Name <span class="text-danger">*</span></label>
                                        <input type="text" name="name" class="form-control" value="{{ old('name', $feeType?->name) }}" required>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label">Default Amount <span class="text-danger">*</span></label>
                                        <input type="number" name="amount" class="form-control" step="0.01" min="0" value="{{ old('amount', $feeType?->amount) }}" required>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label">Frequency <span class="text-danger">*</span></label>
                                        <select name="frequency" class="form-select" required>
                                            @foreach(['monthly' => 'Monthly', 'quarterly' => 'Quarterly', 'yearly' => 'Yearly', 'one_time' => 'One Time'] as $k => $v)
                                                <option value="{{ $k }}" @selected(old('frequency', $feeType?->frequency) === $k)>{{ $v }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div class="col-md-4">
                                        <label class="form-label">Category</label>
                                        <select name="fee_category" class="form-select">
                                            @foreach(['academic', 'transport', 'hostel', 'library', 'coaching', 'canteen', 'other'] as $cat)
                                                <option value="{{ $cat }}" @selected(old('fee_category', $feeType?->fee_category ?? 'academic') === $cat)>{{ ucfirst($cat) }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Late Fee Per Day (Rs.)</label>
                                        <input type="number" name="late_fee_per_day" class="form-control" step="0.01" min="0" value="{{ old('late_fee_per_day', $feeType?->late_fee_per_day) }}">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Revenue Account</label>
                                        <select name="chart_account_id" class="form-select">
                                            <option value="">— Default (Fee Revenue) —</option>
                                            @foreach($accounts as $acc)
                                                <option value="{{ $acc->id }}" @selected(old('chart_account_id', $feeType?->chart_account_id) == $acc->id)>{{ $acc->code }} — {{ $acc->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Description</label>
                                    <textarea name="description" class="form-control" rows="2">{{ old('description', $feeType?->description) }}</textarea>
                                </div>

                                @unless($isEdit)
                                <div class="mb-0">
                                    <label class="form-label">Assign to Fee Group</label>
                                    <select name="fee_group_id" class="form-select">
                                        <option value="">— None —</option>
                                        @foreach($feeGroups as $grp)
                                            <option value="{{ $grp->id }}">{{ $grp->name }}</option>
                                        @endforeach
                                    </select>
                                    <small class="text-muted">Optionally assign this fee type to an existing group during creation.</small>
                                </div>
                                @endunless
                            </div>
                        </div>
                    </div>

                    {{-- Right: Behavior Flags --}}
                    <div class="col-md-4">
                        <div class="card border-0 shadow-sm rounded-3 mb-3">
                            <div class="card-header bg-success bg-opacity-10 border-0">
                                <h6 class="mb-0 fw-semibold text-success">Billing Behavior</h6>
                            </div>
                            <div class="card-body">
                                <div class="form-check form-switch mb-3">
                                    <input type="hidden" name="is_recurring" value="0">
                                    <input type="checkbox" name="is_recurring" value="1" class="form-check-input" id="isRecurring"
                                        @checked(old('is_recurring', $feeType?->is_recurring ?? false))>
                                    <label class="form-check-label" for="isRecurring">
                                        <strong>Is Recurring</strong>
                                        <small class="text-muted d-block">Auto-generate this fee every billing cycle</small>
                                    </label>
                                </div>

                                <div class="form-check form-switch mb-3">
                                    <input type="hidden" name="is_discountable" value="0">
                                    <input type="checkbox" name="is_discountable" value="1" class="form-check-input" id="isDiscountable"
                                        @checked(old('is_discountable', $feeType?->is_discountable ?? true))>
                                    <label class="form-check-label" for="isDiscountable">
                                        <strong>Is Discountable</strong>
                                        <small class="text-muted d-block">Scholarships & waivers can reduce this fee</small>
                                    </label>
                                </div>

                                <div class="form-check form-switch mb-0">
                                    <input type="hidden" name="is_advanceable" value="0">
                                    <input type="checkbox" name="is_advanceable" value="1" class="form-check-input" id="isAdvanceable"
                                        @checked(old('is_advanceable', $feeType?->is_advanceable ?? false))>
                                    <label class="form-check-label" for="isAdvanceable">
                                        <strong>Is Advanceable</strong>
                                        <small class="text-muted d-block">Parents can pay months ahead for this fee</small>
                                    </label>
                                </div>
                            </div>
                        </div>

                        <div class="text-end">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-check-circle me-1"></i> {{ $isEdit ? 'Update' : 'Create' }} Fee Type
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
</main>
@endsection
