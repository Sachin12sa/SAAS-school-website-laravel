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
                        <div class="table-responsive mb-3">
                            <table class="table table-sm align-middle mb-0">
                                <thead><tr><th>#</th><th>Stop</th><th>Pickup</th><th>Drop</th><th></th></tr></thead>
                                <tbody>
                                @forelse($route->stops as $stop)
                                    <tr>
                                        <td>{{ $stop->stop_order }}</td>
                                        <td>{{ $stop->stop_name }}</td>
                                        <td>{{ $stop->pickup_time ?: '-' }}</td>
                                        <td>{{ $stop->drop_time ?: '-' }}</td>
                                        <td class="text-end">
                                            <form method="POST" action="{{ route('admin.transport.stops.destroy', $stop) }}">
                                                @csrf @method('DELETE')
                                                <button class="btn btn-sm btn-outline-danger py-0" onclick="return confirm('Remove this stop?')">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="text-muted small">No stops added yet.</td></tr>
                                @endforelse
                                </tbody>
                            </table>
                        </div>

                        <form method="POST" action="{{ route('admin.transport.stops.store', $route) }}" class="row g-2">
                            @csrf
                            <div class="col-md-4"><input name="stop_name" class="form-control form-control-sm" placeholder="Stop name" required></div>
                            <div class="col-md-2"><input name="stop_order" type="number" class="form-control form-control-sm" placeholder="#" min="0"></div>
                            <div class="col-md-2"><input name="pickup_time" type="time" class="form-control form-control-sm"></div>
                            <div class="col-md-2"><input name="drop_time" type="time" class="form-control form-control-sm"></div>
                            <div class="col-md-2"><button class="btn btn-sm btn-outline-success w-100">Add Stop</button></div>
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
