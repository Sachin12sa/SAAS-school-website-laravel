@extends('tenant.sms.layouts.app')

@section('content')
    <x-form-page title="Edit Section" subtitle="Back to Section List" :back-url="route('admin.sms.sections.index')"
        :action="route('admin.sms.sections.update', $section->id)" method="PUT" icon="bi-diagram-3-fill"
        icon-color="warning" submit-text="Save Changes" submit-color="btn-warning" :record="$section">

        <div class="card border-0 shadow-sm">
            <div class="card-header border-bottom py-3 d-flex align-items-center gap-2">
                <i class="bi bi-grid-fill text-warning" style="font-size:14px"></i>
                <h6 class="mb-0 fw-semibold">Section Details</h6>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-3">
                        <div class="mb-3">
                            <label for="class_id" class="form-label fw-semibold small text-secondary mb-1">
                                Class <span class="text-danger ms-1">*</span>
                            </label>
                            <select name="class_id" id="class_id" required
                                class="form-select {{ $errors->has('class_id') ? 'is-invalid border-danger' : 'shadow-sm' }}">
                                <option value="">-- Select Class --</option>
                                @foreach($getClass as $class)
                                    <option value="{{ $class->id }}"
                                        {{ old('class_id', $section->class_id) == $class->id ? 'selected' : '' }}>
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
                    <div class="col-md-3">
                        <x-form-input name="name" label="Section Name" :value="$section->name" :required="true" />
                    </div>
                    <div class="col-md-3">
                        <x-form-input name="capacity" label="Capacity" type="number" :value="$section->capacity"
                            :required="true" min="1" />
                    </div>
                    <div class="col-md-3">
                        <x-form-select name="status" label="Status" :required="true" :selected="old('status', $section->status)"
                            :options="[['id' => '0', 'name' => 'Active'], ['id' => '1', 'name' => 'Inactive']]" />
                    </div>
                </div>
            </div>
        </div>
    </x-form-page>
@endsection
