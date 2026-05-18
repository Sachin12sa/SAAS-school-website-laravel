@extends('tenant.sms.layouts.app')

@section('content')
    <x-form-page title="Edit Enrollment" subtitle="Back to Enrollments"
        :back-url="route('admin.higher-ed.enrollments.index')"
        :action="route('admin.higher-ed.enrollments.update', $enrollment->id)"
        method="POST"
        http-method="PUT"
        icon="bi-person-fill"
        icon-color="primary"
        submit-text="Update Enrollment"
        submit-icon="bi-check-circle-fill"
        submit-color="btn-primary">

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header border-bottom py-3 d-flex align-items-center gap-2">
                <i class="bi bi-person-fill text-primary" style="font-size:14px"></i>
                <h6 class="mb-0 fw-semibold">
                    {{ $enrollment->student?->name }}
                    <span class="text-muted fw-normal">— {{ $enrollment->program?->name }} / {{ $enrollment->batch?->name }}</span>
                </h6>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <x-form-input name="enrollment_number" label="Enrollment / Roll Number"
                            :value="old('enrollment_number', $enrollment->enrollment_number)" />
                    </div>
                    <div class="col-md-6">
                        <x-form-input name="enrollment_date" type="date" label="Enrollment Date"
                            :value="old('enrollment_date', $enrollment->enrollment_date?->toDateString())" />
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small text-secondary mb-1">Section</label>
                        <select name="he_section_id" class="form-select shadow-sm">
                            <option value="">— No Section / General —</option>
                            @foreach($sections as $sec)
                                <option value="{{ $sec->id }}" {{ old('he_section_id', $enrollment->he_section_id) == $sec->id ? 'selected' : '' }}>
                                    {{ $sec->name }}{{ $sec->capacity ? ' (max '.$sec->capacity.')' : '' }}
                                </option>
                            @endforeach
                        </select>
                        @if($sections->isEmpty())
                            <div class="form-text text-muted">No sections set up for this program's first level + batch.</div>
                        @endif
                    </div>
                    <div class="col-md-6">
                        <x-form-select name="status" label="Status" :required="true" :selected="old('status', $enrollment->status)"
                            :options="[
                                ['id' => 'active',       'name' => 'Active'],
                                ['id' => 'completed',    'name' => 'Completed'],
                                ['id' => 'dropped',      'name' => 'Dropped'],
                                ['id' => 'transferred',  'name' => 'Transferred'],
                            ]" />
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold small text-secondary mb-1">Remarks</label>
                        <textarea name="remarks" class="form-control shadow-sm" rows="2">{{ old('remarks', $enrollment->remarks) }}</textarea>
                    </div>
                </div>
            </div>
        </div>
    </x-form-page>
@endsection
