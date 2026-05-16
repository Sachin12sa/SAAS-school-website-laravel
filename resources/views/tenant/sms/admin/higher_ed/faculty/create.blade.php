@extends('tenant.sms.layouts.app')

@section('content')
    <x-form-page title="Add Faculty" subtitle="Back to Faculty List"
        :back-url="route('admin.higher-ed.faculties.index')"
        :action="route('admin.higher-ed.faculties.store')"
        method="POST"
        icon="bi-diagram-3-fill"
        icon-color="primary"
        submit-text="Create Faculty"
        submit-icon="bi-check-circle-fill"
        submit-color="btn-primary">

        <div class="card border-0 shadow-sm">
            <div class="card-header border-bottom py-3 d-flex align-items-center gap-2">
                <i class="bi bi-diagram-3-fill text-primary" style="font-size:14px"></i>
                <h6 class="mb-0 fw-semibold">Faculty Details</h6>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-8">
                        <x-form-input name="name" label="Faculty Name" placeholder="e.g. Management, Science, Humanities" :required="true" />
                    </div>
                    <div class="col-md-4">
                        <x-form-select name="status" label="Status" :required="true" :selected="old('status', 1)"
                            :options="[['id' => '1', 'name' => 'Active'], ['id' => '0', 'name' => 'Inactive']]" />
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold small text-secondary mb-1">Description <span class="text-muted fw-normal">(optional)</span></label>
                        <textarea name="description" class="form-control shadow-sm" rows="3"
                            placeholder="Brief description of this faculty…">{{ old('description') }}</textarea>
                    </div>
                </div>
            </div>
        </div>
    </x-form-page>
@endsection
