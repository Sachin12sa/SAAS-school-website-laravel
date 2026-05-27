@extends('tenant.sms.layouts.app')

@section('content')
<main class="app-main">
    <div class="app-content-header">
        <div class="container-fluid">
            <div class="row align-items-center py-2">
                <div class="col">
                    <h4 class="vs-page-title mb-0"><i class="bi bi-house-fill me-2 text-success"></i>Hostel — {{ $getStudent->name }}</h4>
                </div>
                <div class="col-auto">
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb mb-0">
                            <li class="breadcrumb-item"><a href="{{ url('sms/parent/dashboard') }}">Dashboard</a></li>
                            <li class="breadcrumb-item"><a href="{{ url('sms/parent/my_student') }}">My Children</a></li>
                            <li class="breadcrumb-item active">Hostel</li>
                        </ol>
                    </nav>
                </div>
            </div>
        </div>
    </div>

    <div class="app-content">
        <div class="container-fluid">

            {{-- Student chip --}}
            <div class="d-flex align-items-center gap-2 mb-3">
                <div class="rounded-circle bg-success bg-opacity-10 text-success d-flex align-items-center justify-content-center flex-shrink-0" style="width:38px;height:38px;font-size:.9rem;">
                    {{ strtoupper(substr($getStudent->name, 0, 1)) }}
                </div>
                <div>
                    <div class="fw-bold text-dark">{{ $getStudent->name }} {{ $getStudent->last_name }}</div>
                    <div class="text-muted" style="font-size:.76rem;">{{ $getStudent->class_name ?? '—' }} &middot; #{{ $getStudent->admission_number ?? '—' }}</div>
                </div>
            </div>

            @if($allotment && $allotment->hostel)
                <div class="row g-4">
                    <div class="col-lg-6">
                        <div class="card h-100">
                            <div class="card-header d-flex align-items-center gap-2">
                                <div class="rounded-circle bg-success bg-opacity-10 text-success d-flex align-items-center justify-content-center" style="width:36px;height:36px;font-size:1rem;flex-shrink:0;">
                                    <i class="bi bi-house-fill"></i>
                                </div>
                                <span class="fw-bold">Hostel Details</span>
                                <span class="badge bg-success ms-auto">Active</span>
                            </div>
                            <div class="card-body">
                                @php $hostel = $allotment->hostel; @endphp
                                <table class="table table-sm mb-0">
                                    <tbody>
                                        <tr>
                                            <td class="text-muted fw-semibold" style="width:42%"><i class="bi bi-building me-1"></i>Hostel Name</td>
                                            <td class="fw-bold">{{ $hostel->name }}</td>
                                        </tr>
                                        <tr>
                                            <td class="text-muted fw-semibold"><i class="bi bi-gender-ambiguous me-1"></i>Type</td>
                                            <td><span class="badge bg-primary">{{ ucfirst($hostel->type ?? '—') }}</span></td>
                                        </tr>
                                        @if($hostel->address)
                                        <tr>
                                            <td class="text-muted fw-semibold"><i class="bi bi-geo-alt me-1"></i>Address</td>
                                            <td>{{ $hostel->address }}</td>
                                        </tr>
                                        @endif
                                        @if($hostel->warden_name)
                                        <tr>
                                            <td class="text-muted fw-semibold"><i class="bi bi-person-badge-fill me-1"></i>Warden</td>
                                            <td>{{ $hostel->warden_name }}</td>
                                        </tr>
                                        @endif
                                        @if($hostel->warden_phone)
                                        <tr>
                                            <td class="text-muted fw-semibold"><i class="bi bi-telephone-fill me-1"></i>Warden Phone</td>
                                            <td><a href="tel:{{ $hostel->warden_phone }}" class="fw-semibold">{{ $hostel->warden_phone }}</a></td>
                                        </tr>
                                        @endif
                                        <tr>
                                            <td class="text-muted fw-semibold"><i class="bi bi-calendar3 me-1"></i>Allotted On</td>
                                            <td>{{ $allotment->allotted_at ? $allotment->allotted_at->format('d M Y') : '—' }}</td>
                                        </tr>
                                        @if($allotment->remarks)
                                        <tr>
                                            <td class="text-muted fw-semibold"><i class="bi bi-chat-left-text me-1"></i>Remarks</td>
                                            <td class="small">{{ $allotment->remarks }}</td>
                                        </tr>
                                        @endif
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    @if($allotment->room)
                    @php $room = $allotment->room; @endphp
                    <div class="col-lg-6">
                        <div class="card h-100">
                            <div class="card-header d-flex align-items-center gap-2">
                                <div class="rounded-circle bg-info bg-opacity-10 text-info d-flex align-items-center justify-content-center" style="width:36px;height:36px;font-size:1rem;flex-shrink:0;">
                                    <i class="bi bi-door-closed-fill"></i>
                                </div>
                                <span class="fw-bold">Room Details</span>
                            </div>
                            <div class="card-body">
                                <div class="text-center mb-4">
                                    <div class="rounded-3 d-inline-flex align-items-center justify-content-center mb-2" style="width:80px;height:80px;font-size:2rem;background:rgba(6,182,212,.10);color:#0d9488;">
                                        <i class="bi bi-door-closed-fill"></i>
                                    </div>
                                    <div class="fw-bold fs-3 text-dark">Room {{ $room->room_no }}</div>
                                </div>
                                <div class="row g-3 text-center mb-3">
                                    <div class="col-4">
                                        <div class="p-2 rounded-3" style="background:rgba(34,197,94,.08);">
                                            <i class="bi bi-people-fill text-success d-block mb-1" style="font-size:1.2rem;"></i>
                                            <div class="fw-bold text-dark">{{ $room->capacity }}</div>
                                            <div class="text-muted" style="font-size:.72rem;">Capacity</div>
                                        </div>
                                    </div>
                                    <div class="col-4">
                                        <div class="p-2 rounded-3" style="background:rgba(245,158,11,.08);">
                                            <i class="bi bi-cash-coin text-warning d-block mb-1" style="font-size:1.2rem;"></i>
                                            <div class="fw-bold text-dark">{{ number_format($room->monthly_fee, 0) }}</div>
                                            <div class="text-muted" style="font-size:.72rem;">NPR/mo</div>
                                        </div>
                                    </div>
                                    <div class="col-4">
                                        <div class="p-2 rounded-3" style="background:rgba(6,182,212,.08);">
                                            <i class="bi bi-thermometer-snow text-info d-block mb-1" style="font-size:1.2rem;"></i>
                                            <div class="fw-bold text-dark">{{ $room->has_ac ? 'Yes' : 'No' }}</div>
                                            <div class="text-muted" style="font-size:.72rem;">AC</div>
                                        </div>
                                    </div>
                                </div>
                                <div class="p-3 rounded-3" style="background:rgba(13,148,136,.08);border:1px solid rgba(13,148,136,.15);">
                                    <div class="d-flex align-items-center gap-2">
                                        <i class="bi bi-check-circle-fill text-success"></i>
                                        <span class="fw-semibold small text-dark">Currently Residing</span>
                                    </div>
                                    <div class="text-muted small mt-1">Since {{ $allotment->allotted_at ? $allotment->allotted_at->format('d M Y') : '—' }}</div>
                                </div>
                            </div>
                        </div>
                    </div>
                    @endif
                </div>

                @if($allotment->hostel->warden_phone)
                <div class="card mt-4">
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-sm-6 mx-auto">
                                <a href="tel:{{ $allotment->hostel->warden_phone }}" class="d-flex align-items-center gap-3 text-decoration-none p-3 rounded-3" style="background:rgba(13,148,136,.08);border:1px solid rgba(13,148,136,.15);">
                                    <div class="rounded-circle bg-success bg-opacity-15 text-success d-flex align-items-center justify-content-center flex-shrink-0" style="width:48px;height:48px;font-size:1.3rem;"><i class="bi bi-telephone-fill"></i></div>
                                    <div>
                                        <div class="fw-bold small text-dark">Call Warden</div>
                                        <div class="text-muted" style="font-size:.76rem;">{{ $allotment->hostel->warden_name }}</div>
                                        <div class="fw-semibold text-success small">{{ $allotment->hostel->warden_phone }}</div>
                                    </div>
                                    <i class="bi bi-chevron-right text-muted ms-auto"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                @endif

            @else
                <div class="card">
                    <div class="card-body text-center py-5">
                        <div class="rounded-circle bg-secondary bg-opacity-10 d-inline-flex align-items-center justify-content-center mb-3" style="width:80px;height:80px;font-size:2rem;">
                            <i class="bi bi-house text-muted"></i>
                        </div>
                        <h5 class="fw-bold text-dark">No Hostel Assigned</h5>
                        <p class="text-muted mb-0">{{ $getStudent->name }} has not been assigned to any hostel yet.</p>
                    </div>
                </div>
            @endif
        </div>
    </div>
</main>
@endsection
