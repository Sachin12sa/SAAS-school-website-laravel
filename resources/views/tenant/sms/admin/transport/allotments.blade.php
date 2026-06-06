@extends('tenant.sms.layouts.app')
@php $header_title = 'Transport Allotments'; @endphp

@section('content')
<div class="container-fluid py-3">

    {{-- Page Header --}}
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h4 class="fw-bold mb-0"><i class="bi bi-people-fill me-2 text-primary"></i>Transport Allotments</h4>
            <p class="text-muted small mb-0">Assign students to buses and routes</p>
        </div>
        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#allotModal">
            <i class="bi bi-plus-lg me-1"></i>Allot Student
        </button>
    </div>

    {{-- Service Allocation Filter Banner --}}
    @if($showAll)
        <div class="alert alert-warning alert-dismissible d-flex align-items-center gap-2 py-2 mb-3" role="alert">
            <i class="bi bi-funnel-fill fs-5"></i>
            <div class="flex-grow-1 small">
                Showing <strong>all {{ $students->count() }} students</strong> (service filter disabled).
                <a href="{{ request()->fullUrlWithQuery(['show_all' => null]) }}" class="alert-link ms-1">
                    Switch to bus-transport students only ({{ $busStudentCount }})
                </a>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @else
        <div class="alert alert-info d-flex align-items-center gap-2 py-2 mb-3" role="alert">
            <i class="bi bi-funnel fs-5"></i>
            <div class="flex-grow-1 small">
                Showing <strong>{{ $students->count() }} students</strong> allocated to bus transport.
                <a href="{{ request()->fullUrlWithQuery(['show_all' => 1]) }}" class="alert-link ms-1">
                    Show all students instead
                </a>
                — Go to <a href="{{ route('admin.students.services') }}" class="alert-link">Student Service Allocation</a> to update transport/accommodation settings.
            </div>
        </div>
    @endif

    {{-- Flash Messages --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- Filter Bar --}}
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body py-2">
            <form method="GET" action="{{ route('admin.transport.allotments') }}" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold mb-1">Filter by Bus</label>
                    <select name="bus_id" class="form-select form-select-sm">
                        <option value="">All Buses</option>
                        @foreach($buses as $bus)
                            <option value="{{ $bus->id }}" {{ request('bus_id') == $bus->id ? 'selected' : '' }}>
                                {{ $bus->bus_number }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold mb-1">Filter by Route</label>
                    <select name="route_id" class="form-select form-select-sm">
                        <option value="">All Routes</option>
                        @foreach($routes as $route)
                            <option value="{{ $route->id }}" {{ request('route_id') == $route->id ? 'selected' : '' }}>
                                {{ $route->route_name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-outline-primary btn-sm me-2">
                        <i class="bi bi-funnel-fill me-1"></i>Filter
                    </button>
                    <a href="{{ route('admin.transport.allotments') }}" class="btn btn-outline-secondary btn-sm">Clear</a>
                </div>
            </form>
        </div>
    </div>

    {{-- Allotments Table --}}
    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">#</th>
                            <th>Student Name</th>
                            <th>Bus Number</th>
                            <th>Route</th>
                            <th>Stop</th>
                            <th>Type</th>
                            <th class="text-center pe-4">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($allotments as $allotment)
                        <tr>
                            <td class="ps-4 text-muted small">{{ $loop->iteration }}</td>
                            <td>
                                <div class="fw-semibold">{{ trim(($allotment->student->name ?? '') . ' ' . ($allotment->student->last_name ?? '')) }}</div>
                                @if($allotment->student->roll_no)
                                    <div class="text-muted small">Roll: {{ $allotment->student->roll_no }}</div>
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-primary bg-opacity-15 text-primary">
                                    {{ $allotment->bus->bus_number ?? '—' }}
                                </span>
                            </td>
                            <td>{{ $allotment->route->route_name ?? '—' }}</td>
                            <td>{{ $allotment->stop->stop_name ?? '—' }}</td>
                            <td>
                                <span class="badge bg-info bg-opacity-15 text-info text-capitalize">
                                    {{ $allotment->allotment_type ?? 'both' }}
                                </span>
                            </td>
                            <td class="text-center pe-4">
                                <form action="{{ route('admin.transport.allotment.destroy', $allotment->id) }}" method="POST" class="d-inline"
                                    onsubmit="return confirm('Remove this allotment?')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger px-2">
                                        <i class="bi bi-person-dash-fill"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="bi bi-people fs-2 d-block mb-2"></i>No allotments found
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

{{-- Allot Student Modal --}}
<div class="modal fade" id="allotModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header border-0">
                <h5 class="modal-title fw-bold"><i class="bi bi-person-plus-fill me-2 text-primary"></i>Allot Student to Bus</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('admin.transport.allotment.store') }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label fw-semibold">Student <span class="text-danger">*</span></label>
                            <input type="text" list="studentsList" name="student_name_search" class="form-control mb-1"
                                placeholder="Type student name..." autocomplete="off" id="studentSearchInput">
                            <datalist id="studentsList">
                                @foreach($students as $st)
                                    <option value="{{ trim($st->name . ' ' . $st->last_name) }}" data-id="{{ $st->id }}">
                                @endforeach
                            </datalist>
                            <select name="student_ids[]" id="studentIdSelect" class="form-select" required>
                                <option value="">Select student</option>
                                @foreach($students as $st)
                                    <option value="{{ $st->id }}">
                                        {{ trim($st->name . ' ' . $st->last_name) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Bus <span class="text-danger">*</span></label>
                            <select name="bus_id" id="allotBusSelect" class="form-select" required>
                                <option value="">Select bus</option>
                                @foreach($buses as $bus)
                                    <option value="{{ $bus->id }}">{{ $bus->bus_number }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Route <span class="text-danger">*</span></label>
                            <select name="bus_route_id" id="allotRouteSelect" class="form-select" required>
                                <option value="">Select route</option>
                                @foreach($routes as $route)
                                    <option value="{{ $route->id }}">{{ $route->route_name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">
                                Stop <span class="text-danger">*</span>
                                <small class="text-muted fw-normal">(fee is set per stop)</small>
                            </label>
                            <select name="bus_stop_id" id="allotStopSelect" class="form-select" required>
                                <option value="">— Select route first —</option>
                            </select>
                            {{-- Live fee preview --}}
                            <div id="stopFeePreview" class="mt-1 small d-none">
                                <i class="bi bi-tag-fill me-1 text-success"></i>
                                Fee for this stop: <strong id="stopFeeAmt" class="text-success"></strong>/month
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Allotment Type</label>
                            <select name="allotment_type" class="form-select">
                                <option value="both">Both (Pickup + Drop)</option>
                                <option value="pickup">Pickup only</option>
                                <option value="drop">Drop only</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Billing</label>
                            <select name="billing_frequency" class="form-select">
                                <option value="monthly" selected>Monthly</option>
                                <option value="quarterly">Quarterly</option>
                                <option value="yearly">Yearly</option>
                                <option value="one_time">One Time</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Due Day</label>
                            <input type="number" name="billing_due_day" class="form-control" min="1" max="28" value="1">
                        </div>
                        <div class="col-md-6 d-flex align-items-end">
                            <div class="form-check form-switch mb-2">
                                <input type="hidden" name="generate_fee_now" value="0">
                                <input class="form-check-input" type="checkbox" name="generate_fee_now" value="1" id="transportGenerateFeeNow" checked>
                                <label class="form-check-label fw-semibold" for="transportGenerateFeeNow">Generate first fee</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Allot</button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
// Route → stops data (includes monthly_fee and effective_fee per stop)
@php
$routeStopsData = $routes->keyBy('id')->map(function ($r) {
    return [
        'monthly_fee' => $r->monthly_fee,
        'stops' => $r->stops->map(function ($s) use ($r) {
            return [
                'id'           => $s->id,
                'stop_name'    => $s->stop_name,
                'stop_order'   => $s->stop_order,
                'monthly_fee'  => $s->monthly_fee,
                'distance_km'  => $s->distance_km,
                // Effective fee: stop price → route fallback
                'effective_fee'=> $s->monthly_fee > 0 ? $s->monthly_fee : $r->monthly_fee,
            ];
        })->values()->all(),
    ];
})->all();
@endphp
const routeStops = @json($routeStopsData);

document.getElementById('allotRouteSelect').addEventListener('change', function () {
    const routeId  = this.value;
    const stopSel  = document.getElementById('allotStopSelect');
    const feePreview = document.getElementById('stopFeePreview');
    const feeAmt   = document.getElementById('stopFeeAmt');

    stopSel.innerHTML = '<option value="">— Select a stop —</option>';
    feePreview.classList.add('d-none');

    const route = routeStops[routeId];
    if (!route) return;

    (route.stops || []).forEach(s => {
        const opt = document.createElement('option');
        opt.value = s.id;
        opt.dataset.fee = s.effective_fee || 0;
        const feeLabel = s.effective_fee > 0
            ? ' — Rs. ' + Number(s.effective_fee).toLocaleString('en-IN') + '/mo'
            : ' — ⚠ No price';
        const kmLabel = s.distance_km ? ' (' + s.distance_km + ' km)' : '';
        opt.textContent = (s.stop_order ? s.stop_order + '. ' : '') + s.stop_name + kmLabel + feeLabel;
        stopSel.appendChild(opt);
    });
});

// Show fee preview when stop selected
document.getElementById('allotStopSelect').addEventListener('change', function () {
    const feePreview = document.getElementById('stopFeePreview');
    const feeAmt     = document.getElementById('stopFeeAmt');
    const selected   = this.options[this.selectedIndex];
    const fee        = parseFloat(selected?.dataset?.fee || 0);

    if (fee > 0) {
        feeAmt.textContent = 'Rs. ' + fee.toLocaleString('en-IN');
        feePreview.classList.remove('d-none');
    } else {
        feePreview.classList.add('d-none');
    }
});
</script>
@endpush
@endsection
