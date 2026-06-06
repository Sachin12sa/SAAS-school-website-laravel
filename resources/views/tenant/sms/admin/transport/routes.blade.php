@extends('tenant.sms.layouts.app')
@php $header_title = 'Transport Routes'; @endphp

@section('content')
<div class="container-fluid py-3">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-0"><i class="bi bi-signpost-split me-2 text-primary"></i>Routes & Stops</h4>
            <p class="text-muted small mb-0">Manage bus routes, stops, times, and monthly route fees.</p>
        </div>
        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#routeModal">
            <i class="bi bi-plus-lg me-1"></i>Add Route
        </button>
    </div>

    <x-alert />

    <div class="row g-3">
        @forelse($routes as $route)
            <div class="col-xl-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <div>
                            <div class="fw-bold">{{ $route->route_name }}</div>
                            <div class="small text-muted">
                                {{ $route->start_point ?: 'Start' }} -> {{ $route->end_point ?: 'End' }}
                                | Rs.{{ number_format($route->monthly_fee, 2) }}
                            </div>
                        </div>
                        <div class="d-flex gap-1">
                            <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editRoute{{ $route->id }}">
                                <i class="bi bi-pencil"></i>
                            </button>
                            <form method="POST" action="{{ route('admin.transport.routes.destroy', $route) }}">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger" onclick="return confirm('Deactivate this route?')">
                                    <i class="bi bi-slash-circle"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                    <div class="card-body">
                        {{-- Route default fee info --}}
                        @if($route->monthly_fee > 0)
                        <div class="alert alert-light border small py-2 mb-2">
                            <i class="bi bi-info-circle me-1 text-primary"></i>
                            Route default: <strong>Rs. {{ number_format($route->monthly_fee, 0) }}/mo</strong>
                            — used as fallback for stops with no individual price.
                        </div>
                        @endif

                        <div class="table-responsive mb-3">
                            <table class="table table-sm align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Stop Name</th>
                                        <th>Pickup</th>
                                        <th>Drop</th>
                                        <th>Km</th>
                                        <th class="text-end">Fee/Month</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody>
                                @forelse($route->stops as $stop)
                                    <tr>
                                        <td class="text-muted small">{{ $stop->stop_order }}</td>
                                        <td class="fw-semibold small">{{ $stop->stop_name }}</td>
                                        <td class="small">{{ $stop->pickup_time ?: '—' }}</td>
                                        <td class="small">{{ $stop->drop_time ?: '—' }}</td>
                                        <td class="small text-muted">{{ $stop->distance_km ? $stop->distance_km.' km' : '—' }}</td>
                                        <td class="text-end fw-bold">
                                            @if($stop->monthly_fee !== null && $stop->monthly_fee > 0)
                                                <span class="text-success">Rs. {{ number_format($stop->monthly_fee, 0) }}</span>
                                            @elseif($route->monthly_fee > 0)
                                                <span class="text-muted small">Rs. {{ number_format($route->monthly_fee, 0) }} <em>(default)</em></span>
                                            @else
                                                <span class="text-danger small">⚠ No price</span>
                                            @endif
                                        </td>
                                        <td class="text-end">
                                            <button class="btn btn-xs btn-outline-primary me-1"
                                                data-bs-toggle="modal"
                                                data-bs-target="#editStop{{ $stop->id }}"
                                                title="Edit stop">
                                                <i class="bi bi-pencil-fill"></i>
                                            </button>
                                            <form method="POST" action="{{ route('admin.transport.stops.destroy', $stop) }}" class="d-inline">
                                                @csrf @method('DELETE')
                                                <button class="btn btn-xs btn-outline-danger" onclick="return confirm('Remove this stop?')" title="Delete">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>

                                    {{-- Edit Stop Modal --}}
                                    <div class="modal fade" id="editStop{{ $stop->id }}" tabindex="-1">
                                        <div class="modal-dialog modal-sm">
                                            <div class="modal-content">
                                                <form method="POST" action="{{ route('admin.transport.stops.update', $stop) }}">
                                                    @csrf @method('PUT')
                                                    <div class="modal-header py-2">
                                                        <h6 class="modal-title">Edit Stop</h6>
                                                        <button class="btn-close btn-sm" data-bs-dismiss="modal"></button>
                                                    </div>
                                                    <div class="modal-body row g-2">
                                                        <div class="col-12">
                                                            <label class="form-label small fw-semibold">Stop Name</label>
                                                            <input name="stop_name" class="form-control form-control-sm" value="{{ $stop->stop_name }}" required>
                                                        </div>
                                                        <div class="col-6">
                                                            <label class="form-label small fw-semibold">Order #</label>
                                                            <input name="stop_order" type="number" class="form-control form-control-sm" value="{{ $stop->stop_order }}" min="0">
                                                        </div>
                                                        <div class="col-6">
                                                            <label class="form-label small fw-semibold">Distance (km)</label>
                                                            <input name="distance_km" type="number" step="0.1" class="form-control form-control-sm" value="{{ $stop->distance_km }}" min="0">
                                                        </div>
                                                        <div class="col-6">
                                                            <label class="form-label small fw-semibold">Pickup Time</label>
                                                            <input name="pickup_time" type="time" class="form-control form-control-sm" value="{{ $stop->pickup_time }}">
                                                        </div>
                                                        <div class="col-6">
                                                            <label class="form-label small fw-semibold">Drop Time</label>
                                                            <input name="drop_time" type="time" class="form-control form-control-sm" value="{{ $stop->drop_time }}">
                                                        </div>
                                                        <div class="col-12">
                                                            <label class="form-label small fw-semibold">Monthly Fee (Rs.) <span class="text-danger">*</span></label>
                                                            <input name="monthly_fee" type="number" step="0.01" min="0"
                                                                class="form-control form-control-sm"
                                                                value="{{ $stop->monthly_fee }}"
                                                                placeholder="{{ $route->monthly_fee > 0 ? 'Default: Rs.'.$route->monthly_fee : 'Enter fee' }}">
                                                            <div class="form-text">Blank = use route default (Rs. {{ number_format($route->monthly_fee, 0) }})</div>
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer py-2">
                                                        <button type="submit" class="btn btn-sm btn-primary">Save Stop</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                @empty
                                    <tr><td colspan="7" class="text-muted small text-center py-3">No stops added yet.</td></tr>
                                @endforelse
                                </tbody>
                            </table>
                        </div>

                        {{-- Add Stop Form --}}
                        <form method="POST" action="{{ route('admin.transport.stops.store', $route) }}">
                            @csrf
                            <div class="row g-2 align-items-end">
                                <div class="col-md-3">
                                    <label class="form-label small fw-semibold mb-1">Stop Name <span class="text-danger">*</span></label>
                                    <input name="stop_name" class="form-control form-control-sm" placeholder="e.g. Koteshwor" required>
                                </div>
                                <div class="col-md-1">
                                    <label class="form-label small fw-semibold mb-1">#</label>
                                    <input name="stop_order" type="number" class="form-control form-control-sm" placeholder="0" min="0">
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label small fw-semibold mb-1">Fee/Month (Rs.) <span class="text-danger">*</span></label>
                                    <input name="monthly_fee" type="number" step="0.01" min="0"
                                        class="form-control form-control-sm"
                                        placeholder="{{ $route->monthly_fee ?: 'e.g. 500' }}">
                                </div>
                                <div class="col-md-1">
                                    <label class="form-label small fw-semibold mb-1">Km</label>
                                    <input name="distance_km" type="number" step="0.1" class="form-control form-control-sm" placeholder="0">
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label small fw-semibold mb-1">Pickup</label>
                                    <input name="pickup_time" type="time" class="form-control form-control-sm">
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label small fw-semibold mb-1">Drop</label>
                                    <input name="drop_time" type="time" class="form-control form-control-sm">
                                </div>
                                <div class="col-md-1">
                                    <button class="btn btn-sm btn-success w-100">
                                        <i class="bi bi-plus-lg"></i> Add
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <div class="modal fade" id="editRoute{{ $route->id }}" tabindex="-1">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <form method="POST" action="{{ route('admin.transport.routes.update', $route) }}">
                            @csrf @method('PUT')
                            <div class="modal-header"><h5 class="modal-title">Edit Route</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
                            <div class="modal-body row g-3">
                                <div class="col-12"><label class="form-label">Route Name</label><input name="route_name" class="form-control" value="{{ $route->route_name }}" required></div>
                                <div class="col-6"><label class="form-label">Start Point</label><input name="start_point" class="form-control" value="{{ $route->start_point }}"></div>
                                <div class="col-6"><label class="form-label">End Point</label><input name="end_point" class="form-control" value="{{ $route->end_point }}"></div>
                                <div class="col-6"><label class="form-label">Monthly Fee</label><input name="monthly_fee" type="number" step="0.01" class="form-control" value="{{ $route->monthly_fee }}"></div>
                                <div class="col-6"><label class="form-label">Status</label><select name="status" class="form-select"><option value="1" @selected($route->status)>Active</option><option value="0" @selected(!$route->status)>Inactive</option></select></div>
                            </div>
                            <div class="modal-footer"><button class="btn btn-primary">Save</button></div>
                        </form>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12"><div class="card border-0 shadow-sm"><div class="card-body text-muted">No routes added yet.</div></div></div>
        @endforelse
    </div>
</div>

<div class="modal fade" id="routeModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="{{ route('admin.transport.routes.store') }}">
                @csrf
                <div class="modal-header"><h5 class="modal-title">Add Route</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body row g-3">
                    <div class="col-12"><label class="form-label">Route Name</label><input name="route_name" class="form-control" required></div>
                    <div class="col-6"><label class="form-label">Start Point</label><input name="start_point" class="form-control"></div>
                    <div class="col-6"><label class="form-label">End Point</label><input name="end_point" class="form-control"></div>
                    <div class="col-6"><label class="form-label">Monthly Fee</label><input name="monthly_fee" type="number" step="0.01" min="0" class="form-control"></div>
                    <div class="col-6"><label class="form-label">Status</label><select name="status" class="form-select"><option value="1">Active</option><option value="0">Inactive</option></select></div>
                </div>
                <div class="modal-footer"><button class="btn btn-primary">Save Route</button></div>
            </form>
        </div>
    </div>
</div>
@endsection
