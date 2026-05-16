@extends('tenant.sms.layouts.app')

@section('content')
    <x-form-page title="Edit Batch" subtitle="Back to Batches"
        :back-url="route('admin.higher-ed.batches.index')"
        :action="route('admin.higher-ed.batches.update', $batch->id)"
        method="POST"
        http-method="PUT"
        icon="bi-collection-fill"
        icon-color="success"
        submit-text="Update Batch"
        submit-icon="bi-check-circle-fill"
        submit-color="btn-success">

        <div class="card border-0 shadow-sm">
            <div class="card-header border-bottom py-3 d-flex align-items-center gap-2">
                <i class="bi bi-collection-fill text-success" style="font-size:14px"></i>
                <h6 class="mb-0 fw-semibold">Batch Details — <span class="text-muted fw-normal">{{ $batch->program?->name }}</span></h6>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <x-form-input name="name" label="Batch Name" :value="old('name', $batch->name)" :required="true" />
                    </div>
                    <div class="col-md-3">
                        <x-form-input name="start_year" type="number" label="Start Year" :value="old('start_year', $batch->start_year)" :required="true" />
                    </div>
                    <div class="col-md-3">
                        <x-form-input name="end_year" type="number" label="End Year" :value="old('end_year', $batch->end_year)" />
                    </div>
                    <div class="col-md-6">
                        <x-form-select name="status" label="Status" :required="true" :selected="old('status', $batch->status)"
                            :options="[
                                ['id' => 'active',    'name' => 'Active'],
                                ['id' => 'upcoming',  'name' => 'Upcoming'],
                                ['id' => 'completed', 'name' => 'Completed'],
                            ]" />
                    </div>
                </div>
            </div>
        </div>
    </x-form-page>
@endsection
