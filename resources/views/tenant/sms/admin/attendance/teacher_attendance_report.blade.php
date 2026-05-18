@extends('tenant.sms.layouts.app')

@section('content')
<x-attendance.styles />
<div class="attendance-page">
    <div class="app-content-header">
        <div class="container-fluid">
            <div class="row align-items-center mb-4">
                <div class="col-sm-6">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-3 bg-info bg-opacity-10 text-info d-flex align-items-center justify-content-center flex-shrink-0"
                             style="width:46px;height:46px;font-size:1.4rem;">
                            <i class="bi bi-bar-chart-fill"></i>
                        </div>
                        <div>
                            <h4 class="mb-0 fw-semibold text-dark">Employee Attendance Report</h4>
                            <span class="text-muted small">{{ $getRecord->total() }} {{ Str::plural('record', $getRecord->total()) }} found</span>
                        </div>
                    </div>
                </div>
                <div class="col-sm-6 text-end">
                    <a href="{{ route('admin.attendance.employee') }}" class="btn btn-primary btn-sm fw-semibold">
                        <i class="bi bi-person-check-fill me-1"></i>Take Attendance
                    </a>
                </div>
            </div>

            {{-- Filters --}}
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header border-bottom d-flex align-items-center justify-content-between gap-3 py-3">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-funnel-fill text-info"></i>
                        <h6 class="mb-0 fw-semibold">Filter Records</h6>
                    </div>
                    <x-export-actions :export-url="route('admin.attendance.employee.export')" />
                </div>
                <div class="card-body bg-light bg-opacity-50">
                    <form method="GET" action="{{ route('admin.attendance.employee.report') }}">
                        <div class="row g-3 align-items-end">

                            <div class="col-md-3">
                                <label class="form-label fw-semibold small text-secondary">Employee Name</label>
                                <input type="text" class="form-control" name="teacher_name"
                                       value="{{ request('teacher_name') }}"
                                       placeholder="Search employee…">
                            </div>

                            <div class="col-md-2">
                                <label class="form-label fw-semibold small text-secondary">Department</label>
                                <select name="department_id" class="form-select">
                                    <option value="">All Departments</option>
                                    @foreach($departments ?? [] as $dept)
                                        <option value="{{ $dept->id }}" {{ request('department_id') == $dept->id ? 'selected' : '' }}>
                                            {{ $dept->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-2">
                                <label class="form-label fw-semibold small text-secondary">From</label>
                                <input type="date" class="form-control" name="start_date" value="{{ request('start_date') }}">
                            </div>

                            <div class="col-md-2">
                                <label class="form-label fw-semibold small text-secondary">To</label>
                                <input type="date" class="form-control" name="end_date" value="{{ request('end_date') }}">
                            </div>

                            <div class="col-md-1">
                                <label class="form-label fw-semibold small text-secondary">Type</label>
                                <select name="attendance_type" class="form-select">
                                    <option value="">All</option>
                                    <option value="1" {{ request('attendance_type') == 1 ? 'selected' : '' }}>Present</option>
                                    <option value="2" {{ request('attendance_type') == 2 ? 'selected' : '' }}>Absent</option>
                                    <option value="3" {{ request('attendance_type') == 3 ? 'selected' : '' }}>Late</option>
                                    <option value="4" {{ request('attendance_type') == 4 ? 'selected' : '' }}>Half Day</option>
                                </select>
                            </div>

                            <div class="col-md-2 d-flex gap-2">
                                <button type="submit" class="btn btn-info text-white flex-fill fw-semibold">
                                    <i class="bi bi-search me-1"></i>Search
                                </button>
                                <a href="{{ route('admin.attendance.employee.report') }}"
                                   class="btn btn-outline-secondary flex-fill">
                                    <i class="bi bi-arrow-counterclockwise"></i>
                                </a>
                            </div>

                        </div>
                    </form>
                </div>
            </div>

            <x-attendance.summary-cards :summary="$summary" :types="$attendanceTypes" />

        </div>
    </div>

    <div class="app-content">
        <div class="container-fluid">
            <x-alert />

            <div class="card border-0 shadow-sm">
                <div class="card-header border-bottom d-flex align-items-center gap-2 py-3">
                    <i class="bi bi-table text-info"></i>
                    <h6 class="mb-0 fw-semibold">Attendance Records</h6>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light text-secondary text-uppercase"
                                   style="font-size:.72rem;letter-spacing:.04em;">
                                <tr>
                                    <th class="ps-4">#</th>
                                    <th style="min-width:200px;">Employee</th>
                                    <th>Department</th>
                                    <th>Status</th>
                                    <th>Remarks</th>
                                    <th>Attendance Date</th>
                                    <th>Marked By</th>
                                    <th class="text-center">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($getRecord as $value)
                                    <tr>
                                        <td class="ps-4 text-muted small">{{ $getRecord->firstItem() + $loop->index }}</td>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <div class="rounded-circle bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center fw-bold flex-shrink-0"
                                                     style="width:36px;height:36px;font-size:.76rem;">
                                                    {{ strtoupper(substr($value->teacher_name,0,1)) }}{{ strtoupper(substr($value->teacher_last_name??'',0,1)) }}
                                                </div>
                                                <div>
                                                    <div class="fw-semibold small text-dark">
                                                        {{ $value->teacher_name }} {{ $value->teacher_last_name }}
                                                    </div>
                                                    <div class="text-muted" style="font-size:.72rem;">{{ $value->teacher_email }}</div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="text-muted small">{{ $value->dept_name ?? '—' }}</td>
                                        <td>
                                            <x-attendance.status-badge :type="$value->attendance_type" />
                                        </td>
                                        <td class="small text-muted" style="max-width:180px;">
                                            @if($value->remarks)
                                                <span data-bs-toggle="tooltip" title="{{ $value->remarks }}">
                                                    <i class="bi bi-chat-left-text-fill me-1 text-info"></i>
                                                    {{ Str::limit($value->remarks, 40) }}
                                                </span>
                                            @else
                                                <span class="text-secondary">—</span>
                                            @endif
                                        </td>
                                        <td class="small">
                                            {{ \Carbon\Carbon::parse($value->attendance_date)->format('d M Y') }}
                                            <div class="text-muted" style="font-size:.7rem;">
                                                {{ \Carbon\Carbon::parse($value->attendance_date)->format('l') }}
                                            </div>
                                        </td>
                                        <td class="small text-muted">
                                            {{ $value->created_name }} {{ $value->created_last_name }}
                                        </td>
                                        <td class="text-center">
                                            <a href="{{ route('admin.attendance.employee', ['attendance_date' => $value->attendance_date->format('Y-m-d')]) }}"
                                               class="btn btn-sm btn-outline-primary fw-semibold"
                                               title="Edit attendance for this date">
                                                <i class="bi bi-pencil-fill"></i>
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="text-center py-5">
                                            <i class="bi bi-bar-chart d-block mb-2 text-muted" style="font-size:2rem;opacity:.3;"></i>
                                            <div class="fw-semibold small text-muted">No attendance records found</div>
                                            <div class="text-muted" style="font-size:.78rem;">Try adjusting your search filters</div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="card-footer border-top d-flex justify-content-between align-items-center py-3 px-4">
                    <span class="text-muted small">
                        Showing {{ $getRecord->firstItem() }}–{{ $getRecord->lastItem() }} of {{ $getRecord->total() }}
                    </span>
                    {{ $getRecord->appends(request()->query())->links() }}
                </div>
            </div>

        </div>
    </div>
</div>
@endsection

@section('script')
<script>
    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(el => new bootstrap.Tooltip(el, { trigger: 'hover' }));
</script>
@endsection
