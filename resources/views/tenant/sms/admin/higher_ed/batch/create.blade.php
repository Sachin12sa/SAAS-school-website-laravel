@extends('tenant.sms.layouts.app')

@section('content')
    <x-form-page title="Add Batch" subtitle="Back to Batches"
        :back-url="route('admin.higher-ed.batches.index')"
        :action="route('admin.higher-ed.batches.store')"
        method="POST"
        icon="bi-collection-fill"
        icon-color="success"
        submit-text="Create Batch"
        submit-icon="bi-check-circle-fill"
        submit-color="btn-success">

        <div class="card border-0 shadow-sm">
            <div class="card-header border-bottom py-3 d-flex align-items-center gap-2">
                <i class="bi bi-collection-fill text-success" style="font-size:14px"></i>
                <h6 class="mb-0 fw-semibold">Batch Details</h6>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <x-form-select name="program_id" label="Program" :required="true" :selected="old('program_id', request('program_id'))"
                            :options="$programs->map(fn($p) => ['id' => $p->id, 'name' => $p->name])->prepend(['id' => '', 'name' => '— Select Program —'])->toArray()" />
                    </div>
                    <div class="col-md-6">
                        <x-form-input name="name" label="Batch Name" placeholder="e.g. BBS 2081, BCA 2080 Morning" :required="true" />
                    </div>
                    <div class="col-md-3">
                        <x-form-input name="start_year" type="number" label="Start Year" placeholder="e.g. 2081" :required="true"
                            :value="old('start_year', date('Y'))" />
                    </div>
                    <div class="col-md-3">
                        <x-form-input name="end_year" type="number" label="End Year" placeholder="e.g. 2084 (leave blank if ongoing)"
                            :value="old('end_year')" />
                    </div>
                    <div class="col-md-6">
                        <x-form-select name="status" label="Status" :required="true" :selected="old('status', 'active')"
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
