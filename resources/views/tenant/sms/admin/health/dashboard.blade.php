@extends('tenant.sms.layouts.app')
@section('style') @include('tenant.sms.admin.health._styles') @endsection
@section('content')
<div class="app-content-header"><div class="container-fluid">
    <h4 class="fw-semibold mb-1"><i class="bi bi-heart-pulse-fill text-danger me-2"></i>Health Management</h4>
    <p class="text-muted small mb-0">Clinic records, health profiles, and vaccination tracking.</p>
</div></div>
<div class="app-content"><div class="container-fluid"><x-alert />

{{-- Quick Nav --}}
<div class="d-flex gap-2 flex-wrap mb-4">
    <a href="{{ route('admin.health.clinic') }}" class="btn btn-outline-danger btn-sm"><i class="bi bi-clipboard2-pulse me-1"></i>Clinic / Sick Bay</a>
    <a href="{{ route('admin.health.students') }}" class="btn btn-outline-info btn-sm"><i class="bi bi-person-lines-fill me-1"></i>Student Health Records</a>
    <a href="{{ route('admin.health.staff') }}" class="btn btn-outline-warning btn-sm"><i class="bi bi-person-badge me-1"></i>Staff Health Records</a>
    <a href="{{ route('admin.health.vaccinations') }}" class="btn btn-outline-success btn-sm"><i class="bi bi-shield-plus me-1"></i>Vaccinations</a>
</div>

{{-- Stats --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="health-stat">
            <i class="bi bi-hospital text-danger"></i>
            <div><span>Today's Visits</span><strong>{{ $stats['today_visits'] }}</strong></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="health-stat">
            <i class="bi bi-activity text-warning"></i>
            <div><span>Under Observation</span><strong>{{ $stats['active_clinic'] }}</strong></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="health-stat">
            <i class="bi bi-exclamation-triangle text-danger"></i>
            <div><span>Overdue Vaccines</span><strong>{{ $stats['overdue_vaccinations'] }}</strong></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="health-stat">
            <i class="bi bi-clock-history text-info"></i>
            <div><span>Due Soon (30d)</span><strong>{{ $stats['due_soon_vaccinations'] }}</strong></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="health-stat">
            <i class="bi bi-person-heart text-primary"></i>
            <div><span>Students w/ Record</span><strong>{{ $stats['students_with_record'] }}</strong></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="health-stat">
            <i class="bi bi-person-badge text-success"></i>
            <div><span>Staff w/ Record</span><strong>{{ $stats['staff_with_record'] }}</strong></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="health-stat">
            <i class="bi bi-mortarboard text-info"></i>
            <div><span>Student Visits Today</span><strong>{{ $stats['today_student_visits'] }}</strong></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="health-stat">
            <i class="bi bi-arrow-right-circle text-warning"></i>
            <div><span>Referred This Month</span><strong>{{ $stats['referred_this_month'] }}</strong></div>
        </div>
    </div>
</div>

<div class="row g-4">
    {{-- Recent Visits --}}
    <div class="col-lg-7">
        <div class="health-panel">
            <div class="panel-head">
                <h6 class="panel-title"><i class="bi bi-clipboard2-pulse me-1"></i>Today's Clinic Visits</h6>
                <a href="{{ route('admin.health.clinic') }}" class="btn btn-sm btn-outline-danger">View All</a>
            </div>
            <div class="panel-body p-0">
                <div class="table-responsive">
                    <table class="table mini-table mb-0">
                        <thead><tr>
                            <th class="ps-3">Person</th><th>Type</th><th>Complaint</th><th>Status</th><th>Time</th>
                        </tr></thead>
                        <tbody>
                        @forelse($recentVisits as $visit)
                        <tr>
                            <td class="ps-3 fw-semibold">{{ $visit->person?->name ?? '—' }}</td>
                            <td><span class="badge bg-{{ $visit->person_type === 'student' ? 'info' : 'warning' }} text-dark">{{ ucfirst($visit->person_type) }}</span></td>
                            <td class="small text-muted">{{ \Str::limit($visit->complaint, 40) ?? '—' }}</td>
                            <td>
                                @php $statusColors = ['treated' => 'success', 'under_observation' => 'warning', 'discharged' => 'secondary', 'referred' => 'danger']; @endphp
                                <span class="badge bg-{{ $statusColors[$visit->status] ?? 'secondary' }}">{{ ucwords(str_replace('_', ' ', $visit->status)) }}</span>
                            </td>
                            <td class="small text-muted">{{ $visit->visit_time ?? '' }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="5" class="text-center text-muted py-3">No visits today.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    {{-- Overdue Vaccines --}}
    <div class="col-lg-5">
        <div class="health-panel">
            <div class="panel-head">
                <h6 class="panel-title"><i class="bi bi-exclamation-triangle text-danger me-1"></i>Overdue Vaccinations</h6>
                <a href="{{ route('admin.health.vaccinations') }}?status=overdue" class="btn btn-sm btn-outline-danger">View All</a>
            </div>
            <div class="panel-body p-0">
                <div class="table-responsive">
                    <table class="table mini-table mb-0">
                        <thead><tr><th class="ps-3">Person</th><th>Vaccine</th><th>Due Date</th></tr></thead>
                        <tbody>
                        @forelse($overdueVaccines as $vac)
                        <tr>
                            <td class="ps-3 fw-semibold">{{ $vac->person?->name ?? '—' }}</td>
                            <td class="small">{{ $vac->vaccine_name }}</td>
                            <td class="small text-danger">{{ $vac->next_due_date?->format('d M Y') }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="3" class="text-center text-success py-3"><i class="bi bi-check-circle me-1"></i>All vaccines up to date.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

</div></div>
@endsection
