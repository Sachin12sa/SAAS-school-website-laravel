@extends('tenant.sms.layouts.app')
@section('content')
@php $isEdit = $discount !== null; @endphp
<main class="app-main">
    <div class="app-content-header">
        <div class="container-fluid">
            <div class="row align-items-center py-1">
                <div class="col-sm-6">
                    <h4 class="mb-0 fw-semibold">
                        <i class="bi bi-{{ $isEdit ? 'pencil-square' : 'plus-circle' }} me-2 text-success"></i>
                        {{ $isEdit ? 'Edit' : 'Create' }} Discount
                    </h4>
                </div>
                <div class="col-sm-6 text-sm-end">
                    <a href="{{ route('admin.finance.discounts.index') }}" class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-arrow-left me-1"></i> Back
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="app-content">
        <div class="container-fluid">
            @include('tenant.sms.admin.finance._alerts')

            <form action="{{ $isEdit ? route('admin.finance.discounts.update', $discount) : route('admin.finance.discounts.store') }}" method="POST">
                @csrf
                @if($isEdit) @method('PUT') @endif

                <div class="row">
                    <div class="col-md-8">
                        <div class="card border-0 shadow-sm rounded-3 mb-3">
                            <div class="card-header bg-success bg-opacity-10 border-0">
                                <h6 class="mb-0 fw-semibold text-success">Discount Details</h6>
                            </div>
                            <div class="card-body">
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Name <span class="text-danger">*</span></label>
                                        <input type="text" name="name" class="form-control" value="{{ old('name', $discount?->name) }}" placeholder="e.g. Merit Scholarship 50%" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Category <span class="text-danger">*</span></label>
                                        <select name="discount_category" class="form-select" required>
                                            @foreach(['scholarship' => 'Scholarship', 'waiver' => 'Fee Waiver', 'sibling' => 'Sibling Discount', 'staff_child' => 'Staff Child', 'other' => 'Other'] as $k => $v)
                                                <option value="{{ $k }}" @selected(old('discount_category', $discount?->discount_category) === $k)>{{ $v }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <div class="col-md-4">
                                        <label class="form-label">Type <span class="text-danger">*</span></label>
                                        <select name="value_type" class="form-select" required>
                                            <option value="percent" @selected(old('value_type', $discount?->value_type) === 'percent')>Percentage (%)</option>
                                            <option value="flat" @selected(old('value_type', $discount?->value_type) === 'flat')>Flat Amount (Rs.)</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Value <span class="text-danger">*</span></label>
                                        <input type="number" name="value" class="form-control" step="0.01" min="0" value="{{ old('value', $discount?->value) }}" required>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Max Cap (Rs.)</label>
                                        <input type="number" name="max_cap_amount" class="form-control" step="0.01" min="0" value="{{ old('max_cap_amount', $discount?->max_cap_amount) }}" placeholder="No cap">
                                        <small class="text-muted">For percentage discounts only</small>
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Scope <span class="text-danger">*</span></label>
                                        <select name="scope" class="form-select" id="discountScope" required>
                                            <option value="global" @selected(old('scope', $discount?->scope) === 'global')>Global (All Fees)</option>
                                            <option value="fee_type_specific" @selected(old('scope', $discount?->scope) === 'fee_type_specific')>Specific Fee Types Only</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Combination Rule <span class="text-danger">*</span></label>
                                        <select name="combination_rule" class="form-select" required>
                                            <option value="stackable" @selected(old('combination_rule', $discount?->combination_rule) === 'stackable')>Stackable (adds with others)</option>
                                            <option value="highest_only" @selected(old('combination_rule', $discount?->combination_rule) === 'highest_only')>Highest Only (only if largest)</option>
                                            <option value="exclusive" @selected(old('combination_rule', $discount?->combination_rule) === 'exclusive')>Exclusive (blocks all others)</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="mb-3" id="feeTypeSelector" style="{{ old('scope', $discount?->scope) === 'fee_type_specific' ? '' : 'display:none' }}">
                                    <label class="form-label">Applicable Fee Types</label>
                                    <div class="row g-2">
                                        @foreach($feeTypes as $ft)
                                        <div class="col-md-4">
                                            <div class="form-check">
                                                <input type="checkbox" name="applicable_fee_type_ids[]" value="{{ $ft->id }}" class="form-check-input"
                                                    @checked(in_array($ft->id, old('applicable_fee_type_ids', $discount?->applicable_fee_type_ids ?? [])))>
                                                <label class="form-check-label">{{ $ft->name }}</label>
                                            </div>
                                        </div>
                                        @endforeach
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Notes</label>
                                    <textarea name="notes" class="form-control" rows="2">{{ old('notes', $discount?->notes) }}</textarea>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="card border-0 shadow-sm rounded-3 mb-3">
                            <div class="card-header bg-info bg-opacity-10 border-0">
                                <h6 class="mb-0 fw-semibold text-info">Validity & Priority</h6>
                            </div>
                            <div class="card-body">
                                <div class="mb-3">
                                    <label class="form-label">Valid From</label>
                                    <input type="date" name="valid_from" class="form-control" value="{{ old('valid_from', $discount?->valid_from?->format('Y-m-d')) }}">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Valid Until</label>
                                    <input type="date" name="valid_until" class="form-control" value="{{ old('valid_until', $discount?->valid_until?->format('Y-m-d')) }}">
                                    <small class="text-muted">Leave blank for permanent</small>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Priority</label>
                                    <input type="number" name="priority" class="form-control" min="0" value="{{ old('priority', $discount?->priority ?? 0) }}">
                                    <small class="text-muted">Higher = applied first in combination logic</small>
                                </div>

                                @if($isEdit)
                                <div class="form-check form-switch mb-0">
                                    <input type="hidden" name="is_active" value="0">
                                    <input type="checkbox" name="is_active" value="1" class="form-check-input" id="isActive"
                                        @checked(old('is_active', $discount->is_active))>
                                    <label class="form-check-label" for="isActive"><strong>Active</strong></label>
                                </div>
                                @endif
                            </div>
                        </div>

                        <div class="text-end">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-check-circle me-1"></i> {{ $isEdit ? 'Update' : 'Create' }} Discount
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
</main>

<script>
document.getElementById('discountScope').addEventListener('change', function() {
    document.getElementById('feeTypeSelector').style.display = this.value === 'fee_type_specific' ? '' : 'none';
});
</script>
@endsection
