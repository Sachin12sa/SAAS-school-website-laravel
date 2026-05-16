@extends('tenant.sms.layouts.app')

@section('content')
<div class="container-fluid px-4">
    <div class="d-flex align-items-center justify-content-between mb-4">
        <h4 class="fw-bold mb-0">GPA Report</h4>
    </div>

    {{-- Filters --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label fw-semibold small text-secondary mb-1">Program</label>
                    <select name="program_id" class="form-select shadow-sm" onchange="this.form.submit()">
                        <option value="">— All Programs —</option>
                        @foreach($programs as $p)
                            <option value="{{ $p->id }}" {{ request('program_id') == $p->id ? 'selected' : '' }}>{{ $p->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold small text-secondary mb-1">Batch</label>
                    <select name="batch_id" class="form-select shadow-sm">
                        <option value="">— Select Batch —</option>
                        @foreach($batches as $b)
                            <option value="{{ $b->id }}" {{ request('batch_id') == $b->id ? 'selected' : '' }}>{{ $b->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold small text-secondary mb-1">Status</label>
                    <select name="status" class="form-select shadow-sm">
                        <option value="">All</option>
                        <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                        <option value="completed" {{ request('status') === 'completed' ? 'selected' : '' }}>Completed</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-search me-1"></i>Generate
                    </button>
                </div>
            </form>
        </div>
    </div>

    @if($enrollments->count())
    <div class="card border-0 shadow-sm">
        <div class="card-header border-bottom py-3 d-flex justify-content-between align-items-center">
            <h6 class="mb-0 fw-semibold">Results — {{ $enrollments->count() }} students</h6>
        </div>
        <div class="table-responsive">
            <table class="table mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">#</th>
                        <th>Student</th>
                        <th>Enroll No.</th>
                        <th>Completed Levels</th>
                        <th>Latest GPA</th>
                        <th>CGPA</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($enrollments as $i => $e)
                        @php
                            $latestPassed = $e->levelEnrollments->where('status','passed')->last();
                            $passedCount  = $e->levelEnrollments->where('status','passed')->count();
                        @endphp
                        <tr class="align-middle">
                            <td class="ps-3 text-muted small">{{ $i + 1 }}</td>
                            <td class="fw-medium small">{{ $e->student?->name }}</td>
                            <td class="small text-muted">{{ $e->enrollment_number ?? '—' }}</td>
                            <td class="small">{{ $passedCount }} / {{ $e->program?->total_levels }}</td>
                            <td class="small fw-medium">
                                {{ $latestPassed?->gpa ? number_format($latestPassed->gpa, 2) : '—' }}
                            </td>
                            <td class="small fw-bold {{ ($latestPassed?->cgpa ?? 0) >= 3.5 ? 'text-success' : (($latestPassed?->cgpa ?? 0) >= 2.5 ? 'text-primary' : 'text-warning') }}">
                                {{ $latestPassed?->cgpa ? number_format($latestPassed->cgpa, 2) : '—' }}
                            </td>
                            <td>
                                @php $sc = ['active'=>['#E1F5EE','#085041'],'completed'=>['#EEF0F2','#495057'],'dropped'=>['#FCEBEB','#A32D2D'],'transferred'=>['#FFF8E1','#7B6100']]; @endphp
                                <span class="badge fw-normal px-2"
                                    style="background:{{ $sc[$e->status][0] }};color:{{ $sc[$e->status][1] }}">
                                    {{ ucfirst($e->status) }}
                                </span>
                            </td>
                            <td>
                                <a href="{{ route('admin.higher-ed.reports.transcript', $e->id) }}"
                                    class="btn btn-xs btn-outline-success" title="View Transcript">
                                    <i class="bi bi-file-earmark-text"></i>
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @elseif(request('batch_id'))
        <div class="alert alert-info">No students found for the selected filters.</div>
    @else
        <div class="text-center py-5 text-muted">
            <i class="bi bi-bar-chart-fill" style="font-size:3rem;opacity:.2"></i>
            <p class="mt-2">Select a program and batch to generate the GPA report.</p>
        </div>
    @endif
</div>
@endsection
