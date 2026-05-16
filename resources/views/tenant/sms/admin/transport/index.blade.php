@extends('tenant.sms.layouts.app')
@php $header_title = 'Transport Dashboard'; @endphp

@section('content')
<div class="container-fluid py-3">

    {{-- Page Header --}}
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-0"><i class="bi bi-speedometer2 me-2 text-primary"></i>Transport Dashboard</h4>
            <p class="text-muted small mb-0">Overview of buses, routes, and today's activity</p>
        </div>
        <a href="{{ route('admin.transport.buses') }}" class="btn btn-primary btn-sm">
            <i class="bi bi-bus-front-fill me-1"></i>Manage Buses
        </a>
    </div>

    {{-- Stats Cards --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="rounded-3 bg-primary bg-opacity-10 p-3 flex-shrink-0">
                        <i class="bi bi-bus-front-fill text-primary fs-4"></i>
                    </div>
                    <div>
                        <div class="fs-3 fw-bold text-primary">{{ $stats['buses'] }}</div>
                        <div class="text-muted small">Active Buses</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="rounded-3 bg-success bg-opacity-10 p-3 flex-shrink-0">
                        <i class="bi bi-signpost-2-fill text-success fs-4"></i>
                    </div>
                    <div>
                        <div class="fs-3 fw-bold text-success">{{ $stats['routes'] }}</div>
                        <div class="text-muted small">Routes</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="rounded-3 bg-info bg-opacity-10 p-3 flex-shrink-0">
                        <i class="bi bi-people-fill text-info fs-4"></i>
                    </div>
                    <div>
                        <div class="fs-3 fw-bold text-info">{{ $stats['students'] }}</div>
                        <div class="text-muted small">Students Assigned</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="rounded-3 bg-warning bg-opacity-10 p-3 flex-shrink-0">
                        <i class="bi bi-person-check-fill text-warning fs-4"></i>
                    </div>
                    <div>
                        <div class="fs-3 fw-bold text-warning">{{ $stats['present_today'] }}</div>
                        <div class="text-muted small">Present Today</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Alerts Row --}}
    <div class="row g-3 mb-4">
        {{-- Insurance Expiry Alerts --}}
        @if($expiringInsurance->isNotEmpty())
        <div class="col-md-6">
            <div class="card border-0 border-start border-4 border-warning shadow-sm">
                <div class="card-body">
                    <h6 class="fw-bold text-warning mb-2">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i>Insurance Expiring Soon
                    </h6>
                    <p class="text-muted small mb-2">The following buses have insurance expiring within 30 days:</p>
                    <ul class="list-unstyled mb-0">
                        @foreach($expiringInsurance as $bus)
                        <li class="d-flex justify-content-between align-items-center py-1 border-bottom">
                            <span><i class="bi bi-bus-front me-1 text-muted"></i><strong>{{ $bus->bus_number }}</strong>
                            @if($bus->driver_name) &nbsp;<span class="text-muted small">— {{ $bus->driver_name }}</span>@endif</span>
                            <span class="badge bg-warning text-dark">{{ \Carbon\Carbon::parse($bus->insurance_expiry)->format('d M Y') }}</span>
                        </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
        @endif

        {{-- Overdue Maintenance Alerts --}}
        @if($overdueMaintenances->isNotEmpty())
        <div class="col-md-6">
            <div class="card border-0 border-start border-4 border-danger shadow-sm">
                <div class="card-body">
                    <h6 class="fw-bold text-danger mb-2">
                        <i class="bi bi-tools me-2"></i>Overdue Maintenance
                    </h6>
                    <p class="text-muted small mb-2">These maintenance tasks are past their due date:</p>
                    <ul class="list-unstyled mb-0">
                        @foreach($overdueMaintenances as $m)
                        <li class="d-flex justify-content-between align-items-center py-1 border-bottom">
                            <span><i class="bi bi-wrench me-1 text-muted"></i>
                                <strong>{{ $m->bus->bus_number ?? '—' }}</strong>
                                <span class="text-muted small ms-1">{{ ucfirst($m->type) }}</span>
                            </span>
                            <span class="badge bg-danger">Due: {{ $m->next_due_date->format('d M Y') }}</span>
                        </li>
                        @endforeach
                    </ul>
                    <div class="mt-2">
                        <a href="{{ route('admin.transport.maintenance') }}" class="btn btn-sm btn-outline-danger">View All</a>
                    </div>
                </div>
            </div>
        </div>
        @endif

        {{-- If no alerts --}}
        @if($expiringInsurance->isEmpty() && $overdueMaintenances->isEmpty())
        <div class="col-12">
            <div class="alert alert-success border-0 shadow-sm mb-0">
                <i class="bi bi-check-circle-fill me-2"></i>All buses are up to date. No insurance or maintenance alerts.
            </div>
        </div>
        @endif
    </div>

    {{-- Buses Table with Capacity Utilization --}}
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white border-0 py-3">
            <h6 class="fw-bold mb-0"><i class="bi bi-bus-front-fill me-2 text-primary"></i>Fleet Overview</h6>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Bus Number</th>
                            <th>Driver</th>
                            <th>Capacity</th>
                            <th>Assigned</th>
                            <th>Utilization</th>
                            <th>Insurance Expiry</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($buses as $bus)
                        @php
                            $assigned  = $bus->allotments->count();
                            $capacity  = $bus->capacity ?: 1;
                            $pct       = min(100, round($assigned / $capacity * 100));
                            $barClass  = $pct >= 90 ? 'bg-danger' : ($pct >= 70 ? 'bg-warning' : 'bg-success');
                            $insExpiry = $bus->insurance_expiry ? \Carbon\Carbon::parse($bus->insurance_expiry) : null;
                            $insClass  = $insExpiry && $insExpiry->isPast() ? 'text-danger fw-semibold'
                                       : ($insExpiry && $insExpiry->diffInDays(now()) <= 30 ? 'text-warning fw-semibold' : '');
                        @endphp
                        <tr>
                            <td>
                                <span class="badge bg-primary me-1">{{ $bus->bus_number }}</span>
                                @if($bus->model)<span class="text-muted small">{{ $bus->model }}</span>@endif
                            </td>
                            <td>
                                @if($bus->driver_name)
                                    {{ $bus->driver_name }}
                                    @if($bus->driver_phone)<br><small class="text-muted">{{ $bus->driver_phone }}</small>@endif
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td>{{ $bus->capacity }}</td>
                            <td>{{ $assigned }}</td>
                            <td style="min-width:120px">
                                <div class="d-flex align-items-center gap-2">
                                    <div class="progress flex-grow-1" style="height:6px;">
                                        <div class="progress-bar {{ $barClass }}" style="width:{{ $pct }}%"></div>
                                    </div>
                                    <small class="text-muted">{{ $pct }}%</small>
                                </div>
                            </td>
                            <td class="{{ $insClass }}">
                                {{ $insExpiry ? $insExpiry->format('d M Y') : '—' }}
                                @if($insExpiry && $insExpiry->isPast())
                                    <span class="badge bg-danger ms-1">Expired</span>
                                @elseif($insExpiry && $insExpiry->diffInDays(now()) <= 30)
                                    <span class="badge bg-warning text-dark ms-1">Soon</span>
                                @endif
                            </td>
                            <td>
                                <a href="{{ route('admin.transport.buses') }}" class="btn btn-sm btn-outline-secondary">
                                    <i class="bi bi-pencil"></i>
                                </a>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">No active buses found.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>
@endsection
