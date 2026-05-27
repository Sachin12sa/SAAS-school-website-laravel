@extends('tenant.sms.layouts.app')

@section('content')
<main class="app-main">
    <div class="app-content-header">
        <div class="container-fluid">
            <div class="row align-items-center py-2">
                <div class="col">
                    <h4 class="vs-page-title mb-0"><i class="bi bi-bus-front-fill me-2 text-primary"></i>Transport — {{ $getStudent->name }}</h4>
                </div>
                <div class="col-auto">
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb mb-0">
                            <li class="breadcrumb-item"><a href="{{ url('sms/parent/dashboard') }}">Dashboard</a></li>
                            <li class="breadcrumb-item"><a href="{{ url('sms/parent/my_student') }}">My Children</a></li>
                            <li class="breadcrumb-item active">Transport</li>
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
                <div class="rounded-circle bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center flex-shrink-0" style="width:38px;height:38px;font-size:.9rem;">
                    {{ strtoupper(substr($getStudent->name, 0, 1)) }}
                </div>
                <div>
                    <div class="fw-bold text-dark">{{ $getStudent->name }} {{ $getStudent->last_name }}</div>
                    <div class="text-muted" style="font-size:.76rem;">{{ $getStudent->class_name ?? '—' }} &middot; #{{ $getStudent->admission_number ?? '—' }}</div>
                </div>
            </div>

            @if($allotment && $allotment->bus)
                <div class="row g-4">
                    <div class="col-lg-6">
                        <div class="card h-100">
                            <div class="card-header d-flex align-items-center gap-2">
                                <div class="rounded-circle bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center" style="width:36px;height:36px;font-size:1rem;flex-shrink:0;">
                                    <i class="bi bi-bus-front-fill"></i>
                                </div>
                                <span class="fw-bold">Bus Details</span>
                                <span class="badge bg-success ms-auto">Active</span>
                            </div>
                            <div class="card-body">
                                @php $bus = $allotment->bus; @endphp
                                <table class="table table-sm mb-0">
                                    <tbody>
                                        <tr>
                                            <td class="text-muted fw-semibold" style="width:45%"><i class="bi bi-hash me-1"></i>Bus Number</td>
                                            <td class="fw-bold font-monospace">{{ $bus->bus_number }}</td>
                                        </tr>
                                        @if($bus->model)
                                        <tr>
                                            <td class="text-muted fw-semibold"><i class="bi bi-gear me-1"></i>Model</td>
                                            <td>{{ $bus->model }}</td>
                                        </tr>
                                        @endif
                                        <tr>
                                            <td class="text-muted fw-semibold"><i class="bi bi-people-fill me-1"></i>Capacity</td>
                                            <td>{{ $bus->capacity }} seats</td>
                                        </tr>
                                        <tr>
                                            <td class="text-muted fw-semibold"><i class="bi bi-person-fill me-1"></i>Driver</td>
                                            <td>{{ $bus->driver_name ?? '—' }}</td>
                                        </tr>
                                        @if($bus->driver_phone)
                                        <tr>
                                            <td class="text-muted fw-semibold"><i class="bi bi-telephone-fill me-1"></i>Driver Phone</td>
                                            <td><a href="tel:{{ $bus->driver_phone }}" class="fw-semibold">{{ $bus->driver_phone }}</a></td>
                                        </tr>
                                        @endif
                                        @if($bus->conductor_name)
                                        <tr>
                                            <td class="text-muted fw-semibold"><i class="bi bi-person-badge-fill me-1"></i>Conductor</td>
                                            <td>{{ $bus->conductor_name }}</td>
                                        </tr>
                                        @endif
                                        @if($bus->conductor_phone)
                                        <tr>
                                            <td class="text-muted fw-semibold"><i class="bi bi-telephone me-1"></i>Conductor Phone</td>
                                            <td><a href="tel:{{ $bus->conductor_phone }}" class="fw-semibold">{{ $bus->conductor_phone }}</a></td>
                                        </tr>
                                        @endif
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-6">
                        <div class="card h-100">
                            <div class="card-header d-flex align-items-center gap-2">
                                <div class="rounded-circle bg-info bg-opacity-10 text-info d-flex align-items-center justify-content-center" style="width:36px;height:36px;font-size:1rem;flex-shrink:0;">
                                    <i class="bi bi-signpost-2-fill"></i>
                                </div>
                                <span class="fw-bold">Route & Stop</span>
                            </div>
                            <div class="card-body">
                                @php $route = $allotment->route; $stop = $allotment->stop; @endphp
                                @if($route)
                                <div class="mb-3 p-3 rounded-3" style="background:rgba(6,182,212,.08);border:1px solid rgba(6,182,212,.18);">
                                    <div class="fw-bold mb-1">{{ $route->route_name }}</div>
                                    <div class="d-flex align-items-center gap-2 text-muted small">
                                        <i class="bi bi-geo-alt-fill text-success"></i>
                                        <span>{{ $route->start_point }}</span>
                                        <i class="bi bi-arrow-right"></i>
                                        <i class="bi bi-geo-alt-fill text-danger"></i>
                                        <span>{{ $route->end_point }}</span>
                                    </div>
                                    @if($route->monthly_fee)
                                    <div class="mt-2 small text-muted">
                                        <i class="bi bi-cash-coin me-1"></i>Monthly Fee:
                                        <span class="fw-semibold text-dark">NPR {{ number_format($route->monthly_fee, 2) }}</span>
                                    </div>
                                    @endif
                                </div>
                                @endif
                                @if($stop)
                                <div class="d-flex align-items-start gap-3 p-3 rounded-3" style="background:rgba(245,158,11,.08);border:1px solid rgba(245,158,11,.18);">
                                    <div class="rounded-circle bg-warning bg-opacity-20 text-warning d-flex align-items-center justify-content-center flex-shrink-0" style="width:38px;height:38px;">
                                        <i class="bi bi-pin-map-fill"></i>
                                    </div>
                                    <div>
                                        <div class="fw-semibold small text-muted mb-1">Boarding Stop</div>
                                        <div class="fw-bold">{{ $stop->stop_name }}</div>
                                        @if(isset($stop->address) && $stop->address)
                                            <div class="text-muted small mt-1"><i class="bi bi-geo-alt me-1"></i>{{ $stop->address }}</div>
                                        @endif
                                        @if(isset($stop->stop_time) && $stop->stop_time)
                                            <div class="mt-1"><span class="badge bg-primary"><i class="bi bi-clock me-1"></i>{{ date('h:i A', strtotime($stop->stop_time)) }}</span></div>
                                        @endif
                                    </div>
                                </div>
                                @endif
                                <div class="mt-3">
                                    <div class="text-muted small fw-semibold mb-1">Allotment Type</div>
                                    <span class="badge bg-primary px-3 py-2">
                                        <i class="bi bi-arrow-left-right me-1"></i>{{ ucfirst($allotment->allotment_type ?? 'Both') }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Quick Contact --}}
                <div class="card mt-4">
                    <div class="card-body">
                        <div class="row g-3">
                            @if($allotment->bus->driver_phone)
                            <div class="col-sm-6">
                                <a href="tel:{{ $allotment->bus->driver_phone }}" class="d-flex align-items-center gap-3 p-3 rounded-3 text-decoration-none" style="background:rgba(13,148,136,.08);border:1px solid rgba(13,148,136,.15);">
                                    <div class="rounded-circle bg-success bg-opacity-15 text-success d-flex align-items-center justify-content-center flex-shrink-0" style="width:44px;height:44px;font-size:1.2rem;"><i class="bi bi-telephone-fill"></i></div>
                                    <div>
                                        <div class="fw-bold small text-dark">Call Driver</div>
                                        <div class="text-muted" style="font-size:.74rem;">{{ $allotment->bus->driver_name }}</div>
                                        <div class="fw-semibold text-success small">{{ $allotment->bus->driver_phone }}</div>
                                    </div>
                                </a>
                            </div>
                            @endif
                            @if($allotment->bus->conductor_phone)
                            <div class="col-sm-6">
                                <a href="tel:{{ $allotment->bus->conductor_phone }}" class="d-flex align-items-center gap-3 p-3 rounded-3 text-decoration-none" style="background:rgba(6,182,212,.08);border:1px solid rgba(6,182,212,.15);">
                                    <div class="rounded-circle bg-info bg-opacity-15 text-info d-flex align-items-center justify-content-center flex-shrink-0" style="width:44px;height:44px;font-size:1.2rem;"><i class="bi bi-telephone"></i></div>
                                    <div>
                                        <div class="fw-bold small text-dark">Call Conductor</div>
                                        <div class="text-muted" style="font-size:.74rem;">{{ $allotment->bus->conductor_name }}</div>
                                        <div class="fw-semibold text-info small">{{ $allotment->bus->conductor_phone }}</div>
                                    </div>
                                </a>
                            </div>
                            @endif
                        </div>
                    </div>
                </div>

            @else
                <div class="card">
                    <div class="card-body text-center py-5">
                        <div class="rounded-circle bg-secondary bg-opacity-10 d-inline-flex align-items-center justify-content-center mb-3" style="width:80px;height:80px;font-size:2rem;">
                            <i class="bi bi-bus-front text-muted"></i>
                        </div>
                        <h5 class="fw-bold text-dark">No Transport Assigned</h5>
                        <p class="text-muted mb-0">{{ $getStudent->name }} has not been assigned to any bus route yet.</p>
                    </div>
                </div>
            @endif
        </div>
    </div>
</main>
@endsection
