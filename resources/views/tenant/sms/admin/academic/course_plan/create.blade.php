@extends('tenant.sms.layouts.app')
@section('content')
<div class="app-content-header">
    <div class="container-fluid">

        <div class="row align-items-center mb-4">
            <div class="col-sm-8">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
                         style="width:46px;height:46px;font-size:1.4rem;background:rgba(13,148,136,.1);color:#0d9488;">
                        <i class="bi bi-journal-plus"></i>
                    </div>
                    <div>
                        <h4 class="mb-0 fw-semibold text-dark">New Course Plan</h4>
                        <span class="text-muted small">Pick the class-subject, then add chapters/themes on the next step</span>
                    </div>
                </div>
            </div>
            <div class="col-sm-4 text-end">
                <a href="{{ route('admin.academic.course-plans.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
            </div>
        </div>

        @include('tenant.sms.admin.academic._flash')

        <form method="POST" action="{{ route('admin.academic.course-plans.store') }}">
            @csrf
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header border-bottom py-3"><h6 class="mb-0 fw-semibold"><i class="bi bi-info-circle me-2 text-secondary"></i>Plan Details</h6></div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Class &amp; Subject <span class="text-danger">*</span></label>
                            <select name="class_subject_id" class="form-select" required>
                                <option value="">Select Class — Subject</option>
                                @foreach($classSubjects as $cs)
                                    <option value="{{ $cs->id }}" {{ old('class_subject_id') == $cs->id ? 'selected' : '' }}>
                                        {{ $cs->classModel?->name }} — {{ $cs->subject?->name }}
                                    </option>
                                @endforeach
                            </select>
                            <small class="text-muted">The level track (Pre-School / Primary / Secondary) is auto-detected from the class.</small>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Academic Session <span class="text-danger">*</span></label>
                            <select name="academic_session_id" class="form-select" required>
                                @foreach($sessions as $s)
                                    <option value="{{ $s->id }}" {{ old('academic_session_id', $currentSession?->id) == $s->id ? 'selected' : '' }}>{{ $s->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-12">
                            <label class="form-label small fw-semibold">Plan Title <span class="text-danger">*</span></label>
                            <input type="text" name="title" class="form-control" value="{{ old('title') }}" placeholder="e.g. Compulsory Mathematics — Class 10 (2083)" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Total Planned Periods</label>
                            <input type="number" min="1" name="total_planned_periods" class="form-control" value="{{ old('total_planned_periods') }}" placeholder="auto-summed from units later">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Total Weightage (marks)</label>
                            <input type="number" min="0" max="100" name="total_weightage_marks" class="form-control" value="{{ old('total_weightage_marks') }}">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Description / Overview</label>
                            <textarea name="description" class="form-control" rows="2">{{ old('description') }}</textarea>
                        </div>
                    </div>
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2 mb-5">
                <a href="{{ route('admin.academic.course-plans.index') }}" class="btn btn-outline-secondary px-4">Cancel</a>
                <button type="submit" class="btn btn-secondary px-5 fw-semibold"><i class="bi bi-arrow-right me-2"></i>Create &amp; Add Units</button>
            </div>
        </form>

    </div>
</div>
@endsection
