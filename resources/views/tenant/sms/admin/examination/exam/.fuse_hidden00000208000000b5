@extends('tenant.sms.layouts.app')
@section('content')
    <main class="app-main">

        <div class="app-content-header">
            <div class="container-fluid">
                <div class="row align-items-center mb-4">
                    <div class="col-sm-6">
                        <div class="d-flex align-items-center gap-3">
                            <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
                                style="width:46px;height:46px;font-size:1.4rem;background:rgba(111,66,193,.1);color:#6f42c1;">
                                <i class="bi bi-mortarboard-fill"></i>
                            </div>
                            <div>
                                {{-- Fixed: title was "Add New Exam" but h3 was same --}}
                                <h4 class="mb-0 fw-semibold text-dark">Add New Exam</h4>
                                <span class="text-muted small">
                                    <i class="bi bi-arrow-left me-1"></i>
                                    <a href="{{ url('admin/examination/exam/list') }}"
                                        class="text-muted text-decoration-none">Back to Exam List</a>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="app-content">
            <div class="container-fluid">
                <x-alert />

                <div class="row justify-content-center">
                    <div class="col-md-6">
                        <div class="card border-0 shadow-sm">
                            <div class="card-header border-bottom py-3 d-flex align-items-center gap-2">
                                <i class="bi bi-mortarboard-fill" style="color:#6f42c1;"></i>
                                <h6 class="mb-0 fw-semibold">Exam Details</h6>
                            </div>

                            <form method="post" action="">
                                @csrf
                                <div class="card-body">
                                    <div class="row g-3">

                                        <div class="col-12">
                                            <label class="form-label fw-semibold small text-secondary">
                                                Exam Name <span class="text-danger">*</span>
                                            </label>
                                            <input type="text" name="name" value="{{ old('name') }}" required
                                                placeholder="e.g. Mid-Term 2025, Final Exam…"
                                                class="form-control @error('name') is-invalid @enderror">
                                            @error('name')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>

                                        <div class="col-md-6">
                                            <label class="form-label fw-semibold small text-secondary">Term</label>
                                            <select name="exam_term_id" class="form-select">
                                                <option value="">Select</option>
                                                @foreach (($terms ?? collect()) as $term)
                                                    <option value="{{ $term->id }}" @selected(old('exam_term_id') == $term->id)>{{ $term->name }}</option>
                                                @endforeach
                                            </select>
                                        </div>

                                        <div class="col-md-6">
                                            <label class="form-label fw-semibold small text-secondary">Exam Type</label>
                                            <select name="exam_type" class="form-select">
                                                <option value="neb_marks" @selected(old('exam_type') === 'neb_marks')>Marks</option>
                                                <option value="neb_marks_grade" @selected(old('exam_type', 'neb_marks_grade') === 'neb_marks_grade')>Marks And Grade</option>
                                                <option value="neb_gpa" @selected(old('exam_type') === 'neb_gpa')>GPA</option>
                                            </select>
                                        </div>

                                        <div class="col-12">
                                            <label class="form-label fw-semibold small text-secondary">Mark Distribution</label>
                                            <select name="mark_distribution" class="form-select">
                                                <option value="">Theory 75 / Internal-Practical 25</option>
                                                @foreach (($distributions ?? collect())->groupBy('component') as $component => $items)
                                                    @php $label = ucfirst($component) . ': ' . $items->pluck('name')->implode(' + ') . ' (' . rtrim(rtrim(number_format((float) $items->sum('full_marks'), 2), '0'), '.') . ')'; @endphp
                                                    <option value="{{ $label }}" @selected(old('mark_distribution') === $label)>{{ $label }}</option>
                                                @endforeach
                                            </select>
                                        </div>

                                        <div class="col-12">
                                            <label class="form-label fw-semibold small text-secondary">Note</label>
                                            <textarea name="note" rows="3" placeholder="Optional notes about this exam…"
                                                class="form-control @error('note') is-invalid @enderror">{{ old('note') }}</textarea>
                                            @error('note')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>

                                        <div class="col-12">
                                            <label class="form-check">
                                                <input class="form-check-input" type="checkbox" name="is_publish" value="1" @checked(old('is_publish'))>
                                                <span class="form-check-label">Publish</span>
                                            </label>
                                        </div>

                                    </div>
                                </div>

                                <div class="card-footer border-top d-flex justify-content-between align-items-center py-3">
                                    <span class="text-muted small"><i class="bi bi-info-circle me-1"></i>Fields marked <span
                                            class="text-danger">*</span> are required.</span>
                                    <div class="d-flex gap-2">
                                        <a href="{{ url('admin/examination/exam/list') }}"
                                            class="btn btn-outline-secondary px-4">
                                            <i class="bi bi-x-circle me-1"></i>Cancel
                                        </a>
                                        <button type="submit" class="btn px-4 fw-semibold text-white"
                                            style="background:#6f42c1;">
                                            <i class="bi bi-plus-circle-fill me-2"></i>Create Exam
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </main>
@endsection
