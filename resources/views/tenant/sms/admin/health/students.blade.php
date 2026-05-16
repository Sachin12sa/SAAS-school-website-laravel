@extends('tenant.sms.layouts.app')
@section('style') @include('tenant.sms.admin.health._styles') @endsection
@section('content')
<div class="app-content-header"><div class="container-fluid">
    <h4 class="fw-semibold mb-1"><i class="bi bi-person-lines-fill text-info me-2"></i>Student Health Records</h4>
    <p class="text-muted small mb-0">BMI, blood group, allergies, emergency contacts.</p>
</div></div>
<div class="app-content"><div class="container-fluid"><x-alert />

{{-- Filters --}}
<form method="GET" class="mb-4">
    <div class="row g-2 align-items-end">
        <div class="col-md-5">
            @include('tenant.sms.admin._partials.he_filter', [
                'heClasses'  => $getClass ?? collect(),
                'hePrograms' => $programs ?? collect(),
                'heBatches'  => $heBatches ?? collect(),
            ])
        </div>
        <div class="col-md-3">
            <input type="text" name="search" class="form-control" placeholder="Search by name..." value="{{ request('search') }}">
        </div>
        <div class="col-auto">
            <button class="btn btn-outline-info"><i class="bi bi-search me-1"></i>Search</button>
            <a href="{{ route('admin.health.students') }}" class="btn btn-outline-secondary ms-1">Clear</a>
        </div>
    </div>
</form>

<div class="health-panel">
    <div class="panel-head">
        <h6 class="panel-title"><i class="bi bi-list-ul me-1"></i>Students</h6>
    </div>
    <div class="panel-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mini-table mb-0">
                <thead><tr>
                    <th class="ps-3">Student</th><th>Blood Group</th><th>Height</th><th>Weight</th>
                    <th>BMI</th><th>Allergies</th><th>Emergency Contact</th><th class="text-center">Action</th>
                </tr></thead>
                <tbody>
                @forelse($students as $student)
                @php $hr = $student->studentHealthRecord; @endphp
                <tr>
                    <td class="ps-3 fw-semibold">{{ $student->name }}</td>
                    <td>{{ $hr?->blood_group ?? '—' }}</td>
                    <td>{{ $hr?->height ? $hr->height . ' cm' : '—' }}</td>
                    <td>{{ $hr?->weight ? $hr->weight . ' kg' : '—' }}</td>
                    <td>
                        @if($hr?->bmi)
                            @php $bmiClass = match($hr->bmi_status) { 'Normal' => 'bmi-normal', 'Underweight' => 'bmi-underweight', 'Overweight' => 'bmi-overweight', 'Obese' => 'bmi-obese', default => '' }; @endphp
                            <span class="{{ $bmiClass }}">{{ number_format($hr->bmi, 1) }}</span>
                            <div class="small {{ $bmiClass }}">{{ $hr->bmi_status }}</div>
                        @else
                            —
                        @endif
                    </td>
                    <td class="small text-muted">{{ $hr?->allergies ? \Str::limit($hr->allergies, 30) : '—' }}</td>
                    <td class="small">
                        {{ $hr?->emergency_contact_name ?? '—' }}
                        @if($hr?->emergency_contact_phone)
                            <div class="text-muted">{{ $hr->emergency_contact_phone }}</div>
                        @endif
                    </td>
                    <td class="text-center">
                        <a href="{{ route('admin.health.students.edit', $student->id) }}" class="btn btn-sm btn-outline-info">
                            <i class="bi bi-pencil"></i>
                        </a>
                    </td>
                </tr>
                @empty
                <tr><td colspan="8" class="text-center text-muted py-4">No students found.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{ $students->links() }}

</div></div>
@endsection
