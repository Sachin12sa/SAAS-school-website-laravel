@extends('tenant.sms.layouts.app')

@section('content')
    <x-form-page title="Edit Program" subtitle="Back to Programs"
        :back-url="route('admin.higher-ed.programs.index')"
        :action="route('admin.higher-ed.programs.update', $program->id)"
        method="POST"
        http-method="PUT"
        icon="bi-mortarboard-fill"
        icon-color="success"
        submit-text="Update Program"
        submit-icon="bi-check-circle-fill"
        submit-color="btn-success">

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header border-bottom py-3 d-flex align-items-center gap-2">
                <i class="bi bi-mortarboard-fill text-success" style="font-size:14px"></i>
                <h6 class="mb-0 fw-semibold">Program Details</h6>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <x-form-input name="name" label="Program Name" :value="old('name', $program->name)" :required="true" />
                    </div>
                    <div class="col-md-3">
                        <x-form-input name="code" label="Short Code" :value="old('code', $program->code)" />
                    </div>
                    <div class="col-md-3">
                        <x-form-select name="status" label="Status" :required="true" :selected="old('status', $program->status)"
                            :options="[['id' => '1', 'name' => 'Active'], ['id' => '0', 'name' => 'Inactive']]" />
                    </div>

                    <div class="col-md-4">
                        <x-form-select name="faculty_id" label="Faculty" :selected="old('faculty_id', $program->faculty_id)"
                            :options="$faculties->map(fn($f) => ['id' => $f->id, 'name' => $f->name])->prepend(['id' => '', 'name' => '— Select Faculty —'])->toArray()" />
                    </div>
                    <div class="col-md-4">
                        <x-form-select name="degree_level" label="Degree Level" :required="true" :selected="old('degree_level', $program->degree_level)"
                            :options="[
                                ['id' => 'plus_two', 'name' => '+2 / Grade 11-12 (NEB)'],
                                ['id' => 'bachelor', 'name' => 'Bachelor'],
                                ['id' => 'master',   'name' => 'Master'],
                                ['id' => 'phd',      'name' => 'PhD'],
                                ['id' => 'diploma',  'name' => 'Diploma'],
                            ]" />
                    </div>
                    <div class="col-md-4">
                        <x-form-input name="affiliation" label="University Affiliation" :value="old('affiliation', $program->affiliation)" :required="true" />
                    </div>

                    <div class="col-md-4">
                        <x-form-input name="duration_years" type="number" label="Duration (years)" :required="true" :value="old('duration_years', $program->duration_years)" />
                    </div>
                    <div class="col-md-4">
                        <x-form-select name="grading_system" label="Grading System" :required="true" :selected="old('grading_system', $program->grading_system)"
                            :options="[
                                ['id' => 'gpa',        'name' => 'GPA (credit-hour weighted)'],
                                ['id' => 'percentage', 'name' => 'Percentage'],
                                ['id' => 'neb',        'name' => 'NEB Grades'],
                            ]" />
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-semibold small text-secondary mb-1">Description</label>
                        <textarea name="description" class="form-control shadow-sm" rows="2">{{ old('description', $program->description) }}</textarea>
                    </div>
                </div>
            </div>
        </div>

        <div class="alert alert-warning d-flex align-items-center gap-2 border-0 shadow-sm">
            <i class="bi bi-exclamation-triangle-fill"></i>
            <span>Changing <strong>academic system</strong> or <strong>total levels</strong> does not regenerate existing levels. To update levels, go to the program's <a href="{{ route('admin.higher-ed.programs.show', $program->id) }}">level settings</a>.</span>
        </div>
    </x-form-page>
@endsection
