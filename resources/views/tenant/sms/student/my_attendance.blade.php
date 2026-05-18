@extends('tenant.sms.layouts.app')
@section('content')
    <main class="app-main">

        <div class="app-content-header">
            <div class="container-fluid">
                <div class="row align-items-center mb-4">
                    <div class="col-sm-6">
                        <div class="d-flex align-items-center gap-3">
                            <div class="rounded-3 bg-info bg-opacity-10 text-info d-flex align-items-center justify-content-center flex-shrink-0"
                                style="width:46px;height:46px;font-size:1.4rem;">
                                <i class="bi bi-person-check-fill"></i>
                            </div>
                            <div>
                                <h4 class="mb-0 fw-semibold text-dark">My Attendance</h4>
                                <span class="text-muted small">
                                    <i class="bi bi-collection me-1"></i>
                                    {{ $getRecord->total() }} {{ Str::plural('record', $getRecord->total()) }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Overall Summary Stats --}}
                @if(($overallTotal ?? 0) > 0)
                <div class="row g-3 mb-4">
                    @php
                        $attPct = $attendancePercent ?? 0;
                        $statusColor = $attPct >= 75 ? 'success' : ($attPct >= 50 ? 'warning' : 'danger');
                    @endphp
                    <div class="col-sm-6 col-md-3">
                        <div class="card border-0 shadow-sm rounded-3 h-100">
                            <div class="card-body d-flex align-items-center gap-3 p-3">
                                <div class="rounded-3 bg-success bg-opacity-10 text-success d-flex align-items-center justify-content-center flex-shrink-0" style="width:44px;height:44px;font-size:1.15rem;"><i class="bi bi-check-circle-fill"></i></div>
                                <div>
                                    <div class="fw-bold fs-4 text-success lh-1">{{ $overallPresent ?? 0 }}</div>
                                    <div class="text-muted small mt-1">Present</div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-6 col-md-3">
                        <div class="card border-0 shadow-sm rounded-3 h-100">
                            <div class="card-body d-flex align-items-center gap-3 p-3">
                                <div class="rounded-3 bg-danger bg-opacity-10 text-danger d-flex align-items-center justify-content-center flex-shrink-0" style="width:44px;height:44px;font-size:1.15rem;"><i class="bi bi-x-circle-fill"></i></div>
                                <div>
                                    <div class="fw-bold fs-4 text-danger lh-1">{{ $overallAbsent ?? 0 }}</div>
                                    <div class="text-muted small mt-1">Absent</div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-6 col-md-3">
                        <div class="card border-0 shadow-sm rounded-3 h-100">
                            <div class="card-body d-flex align-items-center gap-3 p-3">
                                <div class="rounded-3 bg-warning bg-opacity-10 text-warning d-flex align-items-center justify-content-center flex-shrink-0" style="width:44px;height:44px;font-size:1.15rem;"><i class="bi bi-clock-fill"></i></div>
                                <div>
                                    <div class="fw-bold fs-4 lh-1" style="color:#b45309;">{{ $overallLate ?? 0 }}</div>
                                    <div class="text-muted small mt-1">Late</div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-6 col-md-3">
                        <div class="card border-0 shadow-sm rounded-3 h-100">
                            <div class="card-body p-3">
                                <div class="d-flex align-items-center gap-2 mb-2">
                                    <div class="rounded-3 bg-{{ $statusColor }} bg-opacity-10 text-{{ $statusColor }} d-flex align-items-center justify-content-center flex-shrink-0" style="width:44px;height:44px;font-size:1.15rem;"><i class="bi bi-percent"></i></div>
                                    <div>
                                        <div class="fw-bold fs-4 text-{{ $statusColor }} lh-1">{{ $attPct }}%</div>
                                        <div class="text-muted small mt-1">Attendance Rate</div>
                                    </div>
                                </div>
                                <div class="progress" style="height:5px;border-radius:3px;">
                                    <div class="progress-bar bg-{{ $statusColor }}" style="width:{{ $attPct }}%"></div>
                                </div>
                                <div class="mt-1" style="font-size:.7rem;color:var(--bs-{{ $statusColor }},#888)">
                                    {{ $attPct >= 75 ? '✓ Meeting requirement' : 'Min. 75% required' }}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Monthly Breakdown --}}
                @if(!empty($monthlySummary) && $monthlySummary->isNotEmpty())
                <div class="card border-0 shadow-sm rounded-3 mb-4">
                    <div class="card-header bg-transparent border-bottom py-3 d-flex align-items-center gap-2">
                        <i class="bi bi-bar-chart-fill text-info"></i>
                        <h6 class="mb-0 fw-semibold">Monthly Breakdown</h6>
                        <span class="ms-auto badge bg-secondary bg-opacity-10 text-secondary">Last 6 months</span>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light text-uppercase text-secondary" style="font-size:.7rem;letter-spacing:.04em;">
                                    <tr>
                                        <th class="ps-4">Month</th>
                                        <th class="text-success">Present</th>
                                        <th class="text-danger">Absent</th>
                                        <th class="text-warning">Late</th>
                                        <th>Half Day</th>
                                        <th class="pe-4">% Rate</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($monthlySummary as $m)
                                        @php
                                            $mPct = $m['total'] > 0 ? round(($m['present'] / $m['total']) * 100) : 0;
                                            $mBar = $mPct >= 75 ? 'success' : ($mPct >= 50 ? 'warning' : 'danger');
                                        @endphp
                                        <tr>
                                            <td class="ps-4 fw-semibold small text-dark">{{ $m['label'] }}</td>
                                            <td><span class="badge bg-success bg-opacity-10 text-success px-2">{{ $m['present'] }}</span></td>
                                            <td><span class="badge bg-danger bg-opacity-10 text-danger px-2">{{ $m['absent'] }}</span></td>
                                            <td><span class="badge bg-warning bg-opacity-15 text-warning px-2">{{ $m['late'] }}</span></td>
                                            <td><span class="badge bg-info bg-opacity-10 text-info px-2">{{ $m['half_day'] }}</span></td>
                                            <td class="pe-4">
                                                <div class="d-flex align-items-center gap-2">
                                                    <div class="progress flex-fill" style="height:6px;width:70px;min-width:70px;">
                                                        <div class="progress-bar bg-{{ $mBar }}" style="width:{{ $mPct }}%"></div>
                                                    </div>
                                                    <span class="small fw-semibold text-{{ $mBar }}">{{ $mPct }}%</span>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                @endif
                @endif

                {{-- Filter --}}
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header border-bottom d-flex align-items-center gap-2 py-3">
                        <i class="bi bi-funnel-fill text-info"></i>
                        <h6 class="mb-0 fw-semibold">Filter Attendance</h6>
                    </div>
                    <div class="card-body bg-light bg-opacity-50">
                        <form method="GET" action="">
                            <div class="row g-3 align-items-end">

                                <div class="col-md-3">
                                    <label class="form-label fw-semibold small text-secondary">
                                        <i class="bi bi-building me-1"></i>Class
                                    </label>
                                    <select name="class_id" class="form-select">
                                        <option value="">— All Classes —</option>
                                        @foreach ($getClass as $value)
                                            <option value="{{ $value->class_id }}"
                                                {{ Request::get('class_id') == $value->class_id ? 'selected' : '' }}>
                                                {{ $value->class_name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="col-md-3">
                                    <label class="form-label fw-semibold small text-secondary">
                                        <i class="bi bi-calendar3 me-1"></i>Attendance Date
                                    </label>
                                    <input type="date" name="attendance_date" class="form-control"
                                        value="{{ Request::get('attendance_date') }}">
                                </div>

                                <div class="col-md-3">
                                    <label class="form-label fw-semibold small text-secondary">
                                        <i class="bi bi-filter me-1"></i>Attendance Type
                                    </label>
                                    <select name="attendance_type" class="form-select">
                                        <option value="">— All Types —</option>
                                        <option value="1" {{ Request::get('attendance_type') == 1 ? 'selected' : '' }}>
                                            Present</option>
                                        <option value="2" {{ Request::get('attendance_type') == 2 ? 'selected' : '' }}>
                                            Absent</option>
                                        <option value="3" {{ Request::get('attendance_type') == 3 ? 'selected' : '' }}>
                                            Late</option>
                                        <option value="4" {{ Request::get('attendance_type') == 4 ? 'selected' : '' }}>
                                            Half Day</option>
                                    </select>
                                </div>

                                <div class="col-md-3 d-flex gap-2">
                                    <button type="submit" class="btn btn-info text-white flex-fill fw-semibold">
                                        <i class="bi bi-search me-1"></i>Search
                                    </button>
                                    <a href="{{ route('sms.student.attendance') }}"
                                        class="btn btn-outline-secondary flex-fill">
                                        <i class="bi bi-arrow-counterclockwise"></i>
                                    </a>
                                </div>

                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <div class="app-content">
            <div class="container-fluid">
                <x-alert />

                <div class="card border-0 shadow-sm">
                    <div class="card-header border-bottom d-flex align-items-center justify-content-between py-3">
                        <h6 class="mb-0 fw-semibold">
                            <i class="bi bi-table me-2 text-info"></i>Attendance Records
                        </h6>
                        <span class="badge bg-info bg-opacity-10 text-info">
                            {{ $getRecord->total() }} {{ Str::plural('entry', $getRecord->total()) }}
                        </span>
                    </div>

                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead>
                                    <tr class="table-light text-uppercase text-secondary"
                                        style="font-size:.72rem;letter-spacing:.05em;">
                                        <th class="ps-4" width="60">#</th>
                                        <th>Class</th>
                                        <th>Status</th>
                                        <th>Attendance Date</th>
                                        <th class="pe-4">Recorded On</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($getRecord as $value)
                                        @php
                                            $attMap = [
                                                1 => [
                                                    'label' => 'Present',
                                                    'color' => 'success',
                                                    'icon' => 'bi-check-circle-fill',
                                                ],
                                                2 => [
                                                    'label' => 'Absent',
                                                    'color' => 'danger',
                                                    'icon' => 'bi-x-circle-fill',
                                                ],
                                                3 => [
                                                    'label' => 'Late',
                                                    'color' => 'warning',
                                                    'icon' => 'bi-clock-fill',
                                                ],
                                                4 => [
                                                    'label' => 'Half Day',
                                                    'color' => 'info',
                                                    'icon' => 'bi-circle-half',
                                                ],
                                            ];
                                            $att = $attMap[$value->attendance_type] ?? [
                                                'label' => 'Unknown',
                                                'color' => 'secondary',
                                                'icon' => 'bi-question-circle',
                                            ];
                                        @endphp
                                        <tr>
                                            <td class="ps-4 text-muted small">{{ $loop->iteration }}</td>
                                            <td>
                                                <span class="badge bg-primary bg-opacity-10 text-primary px-2">
                                                    {{ $value->class_name }}
                                                </span>
                                            </td>
                                            <td>
                                                <span
                                                    class="badge rounded-pill bg-{{ $att['color'] }} bg-opacity-10 text-{{ $att['color'] }} px-3 py-1">
                                                    <i class="bi {{ $att['icon'] }} me-1"
                                                        style="font-size:.65rem;"></i>{{ $att['label'] }}
                                                </span>
                                            </td>
                                            <td>
                                                <div class="small fw-semibold text-dark">
                                                    {{ date('d M Y', strtotime($value->attendance_date)) }}
                                                </div>
                                                <div class="text-muted" style="font-size:.72rem;">
                                                    {{ date('l', strtotime($value->attendance_date)) }}
                                                </div>
                                            </td>
                                            <td class="pe-4 small text-muted">
                                                {{ date('d M Y, h:i A', strtotime($value->created_at)) }}
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="text-center py-5">
                                                <i class="bi bi-person-check d-block mb-2 text-muted"
                                                    style="font-size:2.5rem;opacity:.3;"></i>
                                                <div class="fw-semibold small text-muted">No attendance records found</div>
                                                <div class="text-muted" style="font-size:.78rem;">Try adjusting your
                                                    filters.</div>
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="card-footer d-flex align-items-center justify-content-between py-3">
                        <span class="text-muted small">
                            Showing {{ $getRecord->firstItem() }}–{{ $getRecord->lastItem() }} of
                            {{ $getRecord->total() }}
                        </span>
                        {{ $getRecord->appends(request()->query())->links() }}
                    </div>
                </div>

            </div>
        </div>
    </main>
@endsection
