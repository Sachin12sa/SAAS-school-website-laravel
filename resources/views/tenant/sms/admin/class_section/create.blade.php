@extends('tenant.sms.layouts.app')

@section('content')
    <x-form-page title="Add Section" subtitle="Back to Section List" :back-url="route('admin.sms.sections.index')"
        :action="route('admin.sms.sections.store')" method="POST" icon="bi-diagram-3-fill" icon-color="success"
        submit-text="Create Section" submit-icon="bi-check-circle-fill" submit-color="btn-success">

        <div class="card border-0 shadow-sm">
            <div class="card-header border-bottom py-3 d-flex align-items-center gap-2">
                <i class="bi bi-grid-fill text-success" style="font-size:14px"></i>
                <h6 class="mb-0 fw-semibold">Section Details</h6>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label for="class_id" class="form-label fw-semibold small text-secondary mb-1">
                                Class <span class="text-danger ms-1">*</span>
                            </label>
                            <select name="class_id" id="class_id" required
                                class="form-select {{ $errors->has('class_id') ? 'is-invalid border-danger' : 'shadow-sm' }}">
                                <option value="">-- Select Class --</option>
                                @foreach($getClass as $class)
                                    <option value="{{ $class->id }}"
                                        {{ old('class_id', $selectedClassId) == $class->id ? 'selected' : '' }}>
                                        {{ $class->name }}{{ $class->status == 1 ? ' (Inactive)' : '' }}
                                    </option>
                                @endforeach
                            </select>
                            @error('class_id')
                                <div class="invalid-feedback d-block fw-medium small mt-1">
                                    <i class="bi bi-exclamation-circle me-1"></i>{{ $message }}
                                </div>
                            @enderror
                        </div>
                    </div>
                    <div class="col-md-4">
                        <x-form-input name="name" label="Section Name" placeholder="e.g. A, B, Red, Blue"
                            :required="true" />
                    </div>
                    <div class="col-md-4">
                        <x-form-input name="capacity" label="Capacity" placeholder="Enter capacity" type="number"
                            :required="true" min="1" />
                    </div>
                </div>
            </div>
        </div>
    </x-form-page>
@endsection
