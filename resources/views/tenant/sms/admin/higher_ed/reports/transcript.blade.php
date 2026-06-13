@extends('tenant.sms.layouts.app')

@push('styles')
<style>
    @media print {
        .no-print { display: none !important; }
        .card { border: 1px solid #dee2e6 !important; box-shadow: none !important; }
        body { font-size: 13px; }
    }
</style>
@endpush

@section('content')
<div class="container-fluid px-4">
    {{-- Toolbar --}}
    <div class="d-flex align-items-center justify-content-between mb-4 no-print">
        <h4 class="fw-bold mb-0">Academic Transcript</h4>
        <div class="d-flex gap-2">
            <button onclick="window.print()" class="btn btn-outline-success btn-sm">
                <i class="bi bi-printer me-1"></i>Print
            </button>
            <a href="{{ route('admin.higher-ed.reports.gpa') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i>Back
            </a>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        {{-- Transcript Header --}}
        <div class="card-body border-bottom py-4 text-center">
            <h5 class="fw-bold mb-1">OFFICIAL ACADEMIC TRANSCRIPT</h5>
            <p class="text-muted small mb-0">{{ $enrollment->program?->faculty?->name ?? '' }}</p>
            <p class="text-muted small mb-0">Affiliation: {{ $enrollment->program?->affiliation }}</p>
        </div>

        {{-- Student Info --}}
        <div class="card-body border-bottom">
            <div class="row">
                <div class="col-md-6">
                    <table class="table table-sm table-borderless mb-0">
                        <tr><td class="text-muted small" width="140">Student Name</td><td class="fw-bold">{{ $enrollment->student?->name }}</td></tr>
                        <tr><td class="text-muted small">Enrollment No.</td><td class="fw-medium">{{ $enrollment->enrollment_number ?? '—' }}</td></tr>
                        <tr><td class="text-muted small">Email</td><td class="small">{{ $enrollment->student?->email }}</td></tr>
                    </table>
                </div>
                <div class="col-md-6">
                    <table class="table table-sm table-borderless mb-0">
                        <tr><td class="text-muted small" width="140">Program</td><td class="fw-medium">{{ $enrollment->program?->name }}</td></tr>
                        <tr><td class="text-muted small">Batch</td><td class="fw-medium">{{ $enrollment->batch?->name }}</td></tr>
                        <tr><td class="text-muted small">Grading System</td><td><span class="badge bg-secondary bg-opacity-10 text-secondary">{{ strtoupper($enrollment->program?->grading_system) }}</span></td></tr>
                    </table>
                </div>
            </div>
        </div>

        {{-- Level-wise Results --}}
        @foreach($levelResults as $lr)
        <div class="card-body border-bottom">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="fw-semibold mb-0">{{ $lr['level']?->label }}</h6>
                <div class="d-flex gap-2 align-items-center">
                    @php $lc = ['enrolled'=>['bg-info','text-info'],'passed'=>['bg-success','text-success'],'back'=>['bg-warning','text-warning'],'failed'=>['bg-danger','text-danger']]; @endphp
                    <span class="badge {{ $lc[$lr['status']][0] ?? 'bg-secondary' }} bg-opacity-10 {{ $lc[$lr['status']][1] ?? '' }}">
                        {{ ucfirst($lr['status']) }}
                    </span>
                    @if($lr['gpa'])
                        <span class="badge bg-primary bg-opacity-10 text-primary">GPA: {{ number_format($lr['gpa'], 2) }}</span>
                    @endif
                    @if($lr['cgpa'])
                        <span class="badge bg-success bg-opacity-10 text-success">CGPA: {{ number_format($lr['cgpa'], 2) }}</span>
                    @endif
                    @if($lr['percentage'])
                        <span class="badge bg-info bg-opacity-10 text-info">{{ number_format($lr['percentage'], 1) }}%</span>
                    @endif
                </div>
            </div>

            <table class="table table-sm mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Subject</th>
                        <th>Code</th>
                        <th>Type</th>
                        <th>Credits</th>
                        <th>Marks</th>
                        <th>Grade</th>
                        <th>Grade Points</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($lr['subjects'] as $se)
                        <tr>
                            <td class="small fw-medium">{{ $se->subject?->name }}</td>
                            <td class="small text-muted">{{ $se->subject?->code ?? '—' }}</td>
                            <td class="small text-muted">{{ $se->enrollment_type === 'back' ? 'Back' : 'Regular' }}</td>
                            <td class="small">{{ ($se->subject?->theory_credit_hour + $se->subject?->practical_credit_hour) ?: '—' }}</td>
                            <td class="small">{{ $se->obtained_marks ? number_format($se->obtained_marks, 1) : '—' }}</td>
                            <td class="small fw-medium">{{ $se->grade ?? '—' }}</td>
                            <td class="small">{{ $se->grade_point ? number_format($se->grade_point, 2) : '—' }}</td>
                            <td>
                                @php $sc = ['enrolled'=>'secondary','passed'=>'success','failed'=>'danger','absent'=>'warning']; @endphp
                                <span class="badge bg-{{ $sc[$se->status] ?? 'secondary' }} bg-opacity-10 text-{{ $sc[$se->status] ?? 'secondary' }}" style="font-size:.7rem">
                                    {{ ucfirst($se->status) }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted small py-3">No subjects recorded.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @endforeach

        {{-- Final Summary --}}
        <div class="card-body">
            <div class="d-flex justify-content-end">
                <div class="text-end">
                    @if($finalCgpa)
                        <div class="fw-bold fs-5">Final CGPA: {{ number_format($finalCgpa, 2) }}</div>
                        <div class="text-muted small">{{ \App\Services\HigherEd\GpaCalculationService::gradeFromGpa($finalCgpa) }} Grade</div>
                    @endif
                    <div class="text-muted small mt-2">Generated on {{ bs_date(now(), 'd M Y') }}</div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
