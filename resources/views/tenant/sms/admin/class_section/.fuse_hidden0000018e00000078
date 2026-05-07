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
                        <x-form-select name="class_id" label="Class" :required="true" :options="$getClass"
                            :selected="old('class_id', $selectedClassId)" placeholder="-- Select Class --" />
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
