@extends('tenant.sms.layouts.app')

@section('content')
    <x-form-page title="Add Program" subtitle="Back to Programs"
        :back-url="route('admin.higher-ed.programs.index')"
        :action="route('admin.higher-ed.programs.store')"
        method="POST"
        icon="bi-mortarboard-fill"
        icon-color="success"
        submit-text="Create Program"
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
                        <x-form-input name="name" label="Program Name" placeholder="e.g. Bachelor of Business Studies" :required="true" />
                    </div>
                    <div class="col-md-3">
                        <x-form-input name="code" label="Short Code" placeholder="e.g. BBS, BBA, BSc-CSIT" />
                    </div>
                    <div class="col-md-3">
                        <x-form-select name="status" label="Status" :required="true" :selected="old('status', 1)"
                            :options="[['id' => '1', 'name' => 'Active'], ['id' => '0', 'name' => 'Inactive']]" />
                    </div>

                    <div class="col-md-4">
                        <x-form-select name="faculty_id" label="Faculty" :selected="old('faculty_id')"
                            :options="$faculties->map(fn($f) => ['id' => $f->id, 'name' => $f->name])->prepend(['id' => '', 'name' => '— Select Faculty —'])->toArray()" />
                    </div>
                    <div class="col-md-4">
                        <x-form-select name="degree_level" label="Degree Level" :required="true" :selected="old('degree_level', 'bachelor')"
                            :options="[
                                ['id' => 'plus_two', 'name' => '+2 / Grade 11-12 (NEB)'],
                                ['id' => 'bachelor', 'name' => 'Bachelor'],
                                ['id' => 'master',   'name' => 'Master'],
                                ['id' => 'phd',      'name' => 'PhD'],
                                ['id' => 'diploma',  'name' => 'Diploma'],
                            ]" />
                    </div>
                    <div class="col-md-4">
                        <x-form-input name="affiliation" label="University Affiliation" placeholder="e.g. TU, PU, KU" :required="true" :value="old('affiliation', 'TU')" />
                    </div>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header border-bottom py-3 d-flex align-items-center gap-2">
                <i class="bi bi-calendar3 text-info" style="font-size:14px"></i>
                <h6 class="mb-0 fw-semibold">Academic Structure</h6>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-3">
                        <x-form-input name="duration_years" type="number" label="Duration (years)" :required="true"
                            placeholder="e.g. 3 or 4" :value="old('duration_years', 4)" />
                    </div>
                    <div class="col-md-3">
                        <x-form-select name="academic_system" label="Academic System" :required="true" :selected="old('academic_system', 'semester')"
                            :options="[
                                ['id' => 'semester', 'name' => 'Semester-based'],
                                ['id' => 'annual',   'name' => 'Annual (Year-based)'],
                            ]" />
                    </div>
                    <div class="col-md-3">
                        <x-form-input name="total_levels" type="number" label="Total Semesters / Years" :required="true"
                            placeholder="e.g. 8 for 4yr semester" :value="old('total_levels', 8)" />
                        <div class="form-text">Levels will be auto-generated on save.</div>
                    </div>
                    <div class="col-md-3">
                        <x-form-select name="grading_system" label="Grading System" :required="true" :selected="old('grading_system', 'gpa')"
                            :options="[
                                ['id' => 'gpa',        'name' => 'GPA (credit-hour weighted)'],
                                ['id' => 'percentage', 'name' => 'Percentage'],
                                ['id' => 'neb',        'name' => 'NEB Grades'],
                            ]" />
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-semibold small text-secondary mb-1">Description <span class="text-muted fw-normal">(optional)</span></label>
                        <textarea name="description" class="form-control shadow-sm" rows="2"
                            placeholder="Brief description…">{{ old('description') }}</textarea>
                    </div>
                </div>
            </div>
        </div>

        <div class="alert alert-info d-flex align-items-center gap-2 border-0 shadow-sm">
            <i class="bi bi-info-circle-fill"></i>
            <span>Semester/Year levels will be <strong>auto-generated</strong> based on your academic system and total levels when you save.</span>
        </div>
    </x-form-page>
@endsection
