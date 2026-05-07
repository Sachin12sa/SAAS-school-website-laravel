@extends('tenant.sms.layouts.app')
@section('content')

<div class="app-content-header">
    <div class="container-fluid">
        <x-page-header
            title="Toggle Assignment Status"
            :breadcrumbs="[
                ['label' => 'Employees',                 'url' => url('admin/employees')],
                ['label' => 'Class Teacher Assignments', 'url' => url('admin/assign_class_teacher/list')],
                ['label' => 'Toggle Status',             'url' => '#'],
            ]"
        />
    </div>
</div>

<div class="app-content">
    <div class="container-fluid">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5">

                <x-alert />

                {{-- Info summary card --}}
                <div class="card border-0 shadow-sm rounded-3 mb-3">
                    <div class="card-header bg-white py-3 border-bottom">
                        <h5 class="card-title mb-0 fw-bold text-dark" style="font-size:1.05rem">
                            <i class="bi bi-info-circle-fill me-2 text-success"></i>Current Assignment
                        </h5>
                    </div>
                    <div class="card-body">
                        <table class="table table-sm table-borderless mb-0">
                            <tr>
                                <td class="text-muted small fw-semibold" style="width:100px">Teacher</td>
                                <td class="fw-semibold">
                                    {{ $getRecord->teacher->name ?? '—' }}
                                    {{ $getRecord->teacher->last_name ?? '' }}
                                </td>
                            </tr>
                            <tr>
                                <td class="text-muted small fw-semibold">Class</td>
                                <td>
                                    <span class="badge bg-success bg-opacity-10 text-success fw-semibold">
                                        {{ $getRecord->class->name ?? '—' }}
                                    </span>
                                </td>
                            </tr>
                            <tr>
                                <td class="text-muted small fw-semibold">Section</td>
                                <td class="text-muted">{{ $getRecord->section->name ?? 'All Sections' }}</td>
                            </tr>
                            <tr>
                                <td class="text-muted small fw-semibold">Status</td>
                                <td>
                                    @if($getRecord->status == 0)
                                        <span class="badge bg-success bg-opacity-10 text-success">
                                            <i class="bi bi-circle-fill me-1" style="font-size:.45rem;vertical-align:middle"></i>Active
                                        </span>
                                    @else
                                        <span class="badge bg-danger bg-opacity-10 text-danger">
                                            <i class="bi bi-circle-fill me-1" style="font-size:.45rem;vertical-align:middle"></i>Inactive
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        </table>
                    </div>
                </div>

                {{-- Status form --}}
                <x-form-card
                    title="Change Status"
                    action="{{ url('admin/assign_class_teacher/edit/' . $getRecord->id) }}"
                    method="POST"
                    cancelUrl="{{ url('admin/assign_class_teacher/list') }}"
                    color="success"
                >
                    {{-- Hidden fields to preserve assignment data --}}
                    <input type="hidden" name="class_id"     value="{{ $getRecord->class_id }}">
                    <input type="hidden" name="section_id"   value="{{ $getRecord->section_id }}">
                    <input type="hidden" name="teacher_id[]" value="{{ $getRecord->teacher_id }}">

                    <div class="col-12">
                        <label class="form-label fw-semibold small text-secondary mb-1">
                            <i class="bi bi-toggles me-1 text-success"></i>Set Status
                        </label>
                        <select name="status" class="form-select">
                            <option value="0" {{ $getRecord->status == 0 ? 'selected' : '' }}>Active</option>
                            <option value="1" {{ $getRecord->status == 1 ? 'selected' : '' }}>Inactive</option>
                        </select>
                        <div class="form-text">Inactive assignments are excluded from teacher scope checks.</div>
                    </div>

                </x-form-card>

            </div>
        </div>
    </div>
</div>
@endsection
