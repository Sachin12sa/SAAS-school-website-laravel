@extends('tenant.sms.layouts.app')
@php $header_title = 'Maintenance Log'; @endphp

@section('content')
<div class="container-fluid py-3">

    {{-- Page Header --}}
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-0"><i class="bi bi-tools me-2 text-primary"></i>Vehicle Maintenance Log</h4>
            <p class="text-muted small mb-0">Track servicing, repairs, fuel, and inspection history for all buses</p>
        </div>
        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addMaintenanceModal">
            <i class="bi bi-plus-lg me-1"></i>Add Record
        </button>
    </div>

    {{-- Flash Messages --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ session('error') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- Stats Row --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="rounded-3 bg-primary bg-opacity-10 p-3 flex-shrink-0">
                        <i class="bi bi-clipboard-data text-primary fs-4"></i>
                    </div>
                    <div>
                        <div class="fs-3 fw-bold text-primary">{{ $records->total() }}</div>
                        <div class="text-muted small">Total Records</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="rounded-3 bg-success bg-opacity-10 p-3 flex-shrink-0">
                        <i class="bi bi-cash-coin text-success fs-4"></i>
                    </div>
                    <div>
                        <div class="fs-3 fw-bold text-success">Rs. {{ number_format($totalCost, 0) }}</div>
                        <div class="text-muted small">Total Cost</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="rounded-3 bg-warning bg-opacity-10 p-3 flex-shrink-0">
                        <i class="bi bi-calendar-event text-warning fs-4"></i>
                    </div>
                    <div>
                        <div class="fs-3 fw-bold text-warning">{{ $upcoming->count() }}</div>
                        <div class="text-muted small">Upcoming (30 days)</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="rounded-3 bg-danger bg-opacity-10 p-3 flex-shrink-0">
                        <i class="bi bi-exclamation-triangle text-danger fs-4"></i>
                    </div>
                    @php
                        $overdueCount = \App\Models\BusMaintenance::where('next_due_date', '<', now()->toDateString())
                            ->where('status', '!=', 'cancelled')->count();
                    @endphp
                    <div>
                        <div class="fs-3 fw-bold text-danger">{{ $overdueCount }}</div>
                        <div class="text-muted small">Overdue</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Upcoming Alert --}}
    @if($upcoming->isNotEmpty())
    <div class="alert alert-warning border-0 shadow-sm mb-4">
        <h6 class="fw-bold mb-2"><i class="bi bi-calendar-check me-2"></i>Upcoming Maintenance (next 30 days)</h6>
        <div class="row g-2">
            @foreach($upcoming as $item)
            <div class="col-md-4">
                <div class="d-flex justify-content-between align-items-center bg-white rounded-2 px-3 py-2 shadow-sm">
                    <div>
                        <span class="fw-semibold">{{ $item->bus->bus_number ?? '—' }}</span>
                        <span class="badge bg-secondary ms-1 text-capitalize">{{ $item->type }}</span>
                    </div>
                    <span class="text-muted small">{{ $item->next_due_date->format('d M Y') }}</span>
                </div>
            </div>
            @endforeach
        </div>
    </div>
    @endif

    {{-- Filter Bar --}}
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body py-2">
            <form method="GET" action="{{ route('admin.transport.maintenance') }}" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold mb-1">Bus</label>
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
                    <label class="form-label small fw-semibold mb-1">Type</label>
                    <select name="type" class="form-select form-select-sm">
                        <option value="">All Types</option>
                        @foreach(['service','repair','fuel','inspection','tyre','other'] as $t)
                            <option value="{{ $t }}" {{ request('type') == $t ? 'selected' : '' }}>{{ ucfirst($t) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4 d-flex gap-2">
                    <button type="submit" class="btn btn-sm btn-primary">
                        <i class="bi bi-search me-1"></i>Filter
                    </button>
                    <a href="{{ route('admin.transport.maintenance') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                </div>
            </form>
        </div>
    </div>

    {{-- Main Table --}}
    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Date</th>
                            <th>Bus</th>
                            <th>Type</th>
                            <th>Description</th>
                            <th>Mileage</th>
                            <th>Cost</th>
                            <th>Done By</th>
                            <th>Next Due</th>
                            <th>Status</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($records as $record)
                        @php
                            $typeColors = [
                                'service'    => 'primary',
                                'repair'     => 'danger',
                                'fuel'       => 'success',
                                'inspection' => 'purple',
                                'tyre'       => 'orange',
                                'other'      => 'secondary',
                            ];
                            $typeColor = $typeColors[$record->type] ?? 'secondary';
                            $isOverdue = $record->next_due_date && $record->next_due_date->isPast() && $record->status !== 'cancelled';
                        @endphp
                        <tr>
                            <td class="text-nowrap">{{ $record->date->format('d M Y') }}</td>
                            <td>
                                <span class="badge bg-primary">{{ $record->bus->bus_number ?? '—' }}</span>
                            </td>
                            <td>
                                @if(in_array($record->type, ['inspection','tyre']))
                                    <span class="badge" style="background-color:{{ $record->type === 'inspection' ? '#7c3aed' : '#ea580c' }}">
                                        {{ ucfirst($record->type) }}
                                    </span>
                                @else
                                    <span class="badge bg-{{ $typeColor }}">{{ ucfirst($record->type) }}</span>
                                @endif
                            </td>
                            <td>{{ $record->description ?: '—' }}</td>
                            <td>{{ $record->mileage ? number_format($record->mileage) . ' km' : '—' }}</td>
                            <td class="fw-semibold">Rs. {{ number_format($record->cost, 0) }}</td>
                            <td>{{ $record->done_by ?: '—' }}</td>
                            <td class="{{ $isOverdue ? 'text-danger fw-semibold' : '' }}">
                                @if($record->next_due_date)
                                    {{ $record->next_due_date->format('d M Y') }}
                                    @if($isOverdue)<i class="bi bi-exclamation-circle-fill ms-1"></i>@endif
                                @else
                                    —
                                @endif
                            </td>
                            <td>
                                @php
                                    $statusColors = ['scheduled' => 'info', 'completed' => 'success', 'cancelled' => 'secondary'];
                                @endphp
                                <span class="badge bg-{{ $statusColors[$record->status] ?? 'secondary' }}">
                                    {{ ucfirst($record->status) }}
                                </span>
                            </td>
                            <td>
                                <form method="POST" action="{{ route('admin.transport.maintenance.destroy', $record) }}"
                                      onsubmit="return confirm('Delete this record?')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="10" class="text-center text-muted py-5">
                                <i class="bi bi-tools fs-2 d-block mb-2 opacity-25"></i>
                                No maintenance records found. Add one to get started.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if($records->hasPages())
        <div class="card-footer bg-white border-0">
            {{ $records->withQueryString()->links() }}
        </div>
        @endif
    </div>

</div>

{{-- Add Maintenance Modal --}}
<div class="modal fade" id="addMaintenanceModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form method="POST" action="{{ route('admin.transport.maintenance.store') }}">
            @csrf
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold"><i class="bi bi-plus-circle me-2 text-primary"></i>Add Maintenance Record</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Bus <span class="text-danger">*</span></label>
                            <select name="bus_id" class="form-select" required>
                                <option value="">Select Bus</option>
                                @foreach($buses as $bus)
                                    <option value="{{ $bus->id }}">{{ $bus->bus_number }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Type <span class="text-danger">*</span></label>
                            <select name="type" class="form-select" required>
                                @foreach(['service' => 'Service', 'repair' => 'Repair', 'fuel' => 'Fuel', 'inspection' => 'Inspection', 'tyre' => 'Tyre', 'other' => 'Other'] as $val => $label)
                                    <option value="{{ $val }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Date <span class="text-danger">*</span></label>
                            <input type="date" name="date" class="form-control" value="{{ date('Y-m-d') }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Cost (Rs.)</label>
                            <input type="number" name="cost" class="form-control" min="0" step="0.01" placeholder="0.00">
                        </div>
                        <div class="col-md-12">
                            <label class="form-label fw-semibold">Description</label>
                            <textarea name="description" class="form-control" rows="2" maxlength="500" placeholder="Brief description of work done..."></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Next Due Date</label>
                            <input type="date" name="next_due_date" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Mileage (km)</label>
                            <input type="number" name="mileage" class="form-control" min="0" placeholder="Current odometer reading">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Done By</label>
                            <input type="text" name="done_by" class="form-control" maxlength="100" placeholder="Mechanic / garage name">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Status <span class="text-danger">*</span></label>
                            <select name="status" class="form-select" required>
                                <option value="completed" selected>Completed</option>
                                <option value="scheduled">Scheduled</option>
                                <option value="cancelled">Cancelled</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Save Record</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection
