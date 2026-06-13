@extends('tenant.sms.layouts.app')

@section('content')
<div class="container-fluid px-4">
    {{-- Header --}}
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h4 class="fw-bold mb-0">{{ $enrollment->student?->name }}</h4>
            <span class="text-muted small">{{ $enrollment->program?->name }} · {{ $enrollment->batch?->name }}</span>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('admin.higher-ed.reports.transcript', $enrollment->id) }}"
                class="btn btn-outline-success btn-sm">
                <i class="bi bi-file-earmark-text me-1"></i>Transcript
            </a>
            <a href="{{ route('admin.higher-ed.enrollments.edit', $enrollment->id) }}"
                class="btn btn-outline-primary btn-sm">
                <i class="bi bi-pencil-fill me-1"></i>Edit
            </a>
            <a href="{{ route('admin.higher-ed.enrollments.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i>Back
            </a>
        </div>
    </div>

    <div class="row g-4">
        {{-- Student Info --}}
        <div class="col-md-4">
            <div class="card border-0 shadow-sm">
                <div class="card-header border-bottom py-3">
                    <h6 class="mb-0 fw-semibold"><i class="bi bi-person me-2 text-primary"></i>Student Details</h6>
                </div>
                <div class="card-body">
                    <table class="table table-sm table-borderless">
                        <tr><td class="text-muted small">Name</td><td class="fw-medium small">{{ $enrollment->student?->name }}</td></tr>
                        <tr><td class="text-muted small">Enrollment No.</td><td class="fw-medium small">{{ $enrollment->enrollment_number ?? '—' }}</td></tr>
                        <tr><td class="text-muted small">Enrolled On</td><td class="fw-medium small">{{ bs_date($enrollment->enrollment_date, 'd M Y') ?? '—' }}</td></tr>
                        <tr><td class="text-muted small">Program</td><td class="fw-medium small">{{ $enrollment->program?->name }}</td></tr>
                        <tr><td class="text-muted small">Affiliation</td><td class="fw-medium small">{{ $enrollment->program?->affiliation }}</td></tr>
                        <tr><td class="text-muted small">Batch</td><td class="fw-medium small">{{ $enrollment->batch?->name }}</td></tr>
                        <tr><td class="text-muted small">Section</td><td class="fw-medium small">{{ $enrollment->heSection?->name ?? '—' }}</td></tr>
                        <tr><td class="text-muted small">Status</td><td>
                            @php $sc = ['active'=>['#E1F5EE','#085041'],'completed'=>['#EEF0F2','#495057'],'dropped'=>['#FCEBEB','#A32D2D'],'transferred'=>['#FFF8E1','#7B6100']]; @endphp
                            <span class="badge fw-normal px-2 py-1"
                                style="background:{{ $sc[$enrollment->status][0] }};color:{{ $sc[$enrollment->status][1] }}">
                                {{ ucfirst($enrollment->status) }}
                            </span>
                        </td></tr>
                    </table>
                </div>
            </div>
        </div>

        {{-- Level Progress --}}
        <div class="col-md-8">
            <div class="card border-0 shadow-sm">
                <div class="card-header border-bottom py-3 d-flex justify-content-between align-items-center">
                    <h6 class="mb-0 fw-semibold"><i class="bi bi-layers me-2 text-info"></i>Level Progress</h6>
                    <a href="{{ route('admin.higher-ed.enrollments.levels.index', $enrollment->id) }}"
                        class="btn btn-sm btn-outline-info">
                        <i class="bi bi-arrow-right-circle me-1"></i>Manage Levels
                    </a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-sm mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-3">Level</th>
                                    <th>Symbol No.</th>
                                    <th>Status</th>
                                    <th>GPA</th>
                                    <th>CGPA</th>
                                    <th>%</th>
                                    <th>Subjects</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($enrollment->levelEnrollments as $le)
                                    <tr class="align-middle">
                                        <td class="ps-3 fw-medium small">{{ $le->level?->label }}</td>
                                        <td class="small">
                                            @if($le->symbol_number)
                                                <span class="badge bg-primary bg-opacity-10 text-primary fw-semibold font-monospace">
                                                    {{ $le->symbol_number }}
                                                </span>
                                            @else
                                                <span class="text-muted">—</span>
                                            @endif
                                        </td>
                                        <td>
                                            @php $ls = ['enrolled'=>'bg-info','passed'=>'bg-success','back'=>'bg-warning','failed'=>'bg-danger']; @endphp
                                            <span class="badge {{ $ls[$le->status] ?? 'bg-secondary' }} bg-opacity-10
                                                {{ str_replace('bg-','text-',$ls[$le->status] ?? 'bg-secondary') }}">
                                                {{ ucfirst($le->status) }}
                                            </span>
                                        </td>
                                        <td class="small">{{ $le->gpa ? number_format($le->gpa,2) : '—' }}</td>
                                        <td class="small">{{ $le->cgpa ? number_format($le->cgpa,2) : '—' }}</td>
                                        <td class="small">{{ $le->percentage ? number_format($le->percentage,1).'%' : '—' }}</td>
                                        <td class="small">{{ $le->subjectEnrollments->count() }} subjects</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="7" class="text-center py-4 text-muted small">No levels enrolled yet.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
