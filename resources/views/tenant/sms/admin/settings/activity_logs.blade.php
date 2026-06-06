@extends('tenant.sms.layouts.app')
@php $header_title = 'Activity & Download Audit Log'; @endphp

@section('content')
<div class="container-fluid py-3">

    {{-- Header --}}
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-3">
        <div>
            <h4 class="mb-1 fw-bold"><i class="bi bi-shield-check-fill text-primary me-2"></i>Activity Audit Log</h4>
            <p class="text-muted small mb-0">Track who exported, downloaded, or printed sensitive school data.</p>
        </div>
        <form method="POST" action="{{ route('admin.activity-logs.clear') }}"
            onsubmit="return confirm('Clear all logs before the selected date?')">
            @csrf @method('DELETE')
            <div class="input-group input-group-sm">
                <input type="date" name="before_date" class="form-control" value="{{ now()->subMonths(3)->toDateString() }}">
                <button class="btn btn-outline-danger">Clear Old Logs</button>
            </div>
        </form>
    </div>

    <x-alert />

    {{-- Summary cards --}}
    <div class="row g-3 mb-4">
        @foreach(\App\Models\ActivityLog::ACTION_LABELS as $key => $meta)
        <div class="col-md-2">
            <div class="card border-0 shadow-sm text-center p-3">
                <div class="fw-bold fs-4 text-{{ $meta['color'] }}">{{ $summary[$key] ?? 0 }}</div>
                <div class="small text-muted">{{ $meta['label'] }}</div>
            </div>
        </div>
        @endforeach
    </div>

    <div class="row g-4">

        {{-- Filters + Logs --}}
        <div class="col-lg-9">

            {{-- Filter bar --}}
            <form method="GET" class="card border-0 shadow-sm mb-3">
                <div class="card-body py-2">
                    <div class="row g-2 align-items-end">
                        <div class="col-md-2">
                            <label class="form-label small fw-semibold mb-1">Action</label>
                            <select name="action" class="form-select form-select-sm">
                                <option value="">All Actions</option>
                                @foreach($actionLabels as $key => $meta)
                                    <option value="{{ $key }}" {{ $action === $key ? 'selected' : '' }}>{{ $meta['label'] }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small fw-semibold mb-1">Subject</label>
                            <select name="subject_type" class="form-select form-select-sm">
                                <option value="">All Types</option>
                                @foreach(['students','employees','parents','attendance','fees','reports','id_card','report_card'] as $s)
                                    <option value="{{ $s }}" {{ $subjectType === $s ? 'selected' : '' }}>{{ ucfirst($s) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small fw-semibold mb-1">From</label>
                            <input type="date" name="date_from" value="{{ $dateFrom }}" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small fw-semibold mb-1">To</label>
                            <input type="date" name="date_to" value="{{ $dateTo }}" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold mb-1">Search</label>
                            <input type="text" name="search" value="{{ $search }}" class="form-control form-control-sm" placeholder="User name or description…">
                        </div>
                        <div class="col-md-1">
                            <button class="btn btn-primary btn-sm w-100">Filter</button>
                        </div>
                    </div>
                </div>
            </form>

            {{-- Log table --}}
            <div class="card border-0 shadow-sm">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0 align-middle" style="font-size:.83rem;">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4">Time</th>
                                    <th>User</th>
                                    <th>Action</th>
                                    <th>Subject</th>
                                    <th>Description</th>
                                    <th>IP</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($logs as $log)
                                @php $meta = $actionLabels[$log->action] ?? ['label'=>$log->action,'color'=>'secondary']; @endphp
                                <tr>
                                    <td class="ps-4 text-muted small text-nowrap">
                                        {{ \Carbon\Carbon::parse($log->created_at)->format('d M Y H:i') }}
                                    </td>
                                    <td>
                                        <div class="fw-semibold">{{ $log->user_name ?? '—' }}</div>
                                        <span class="badge bg-light text-dark border" style="font-size:.65rem;">{{ $log->role_label ?? 'Unknown' }}</span>
                                    </td>
                                    <td>
                                        <span class="badge bg-{{ $meta['color'] }}-subtle text-{{ $meta['color'] }} border border-{{ $meta['color'] }}">
                                            {{ $meta['label'] }}
                                        </span>
                                    </td>
                                    <td class="text-muted small">{{ ucfirst($log->subject_type ?? '—') }}</td>
                                    <td style="max-width:300px;">
                                        <div style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis;" title="{{ $log->description }}">
                                            {{ $log->description ?? '—' }}
                                        </div>
                                        @if($log->extra && count($log->extra))
                                            <div class="text-muted" style="font-size:.71rem;">
                                                @foreach($log->extra['filters'] ?? [] as $k => $v)
                                                    @if($v)<span class="me-1">{{ $k }}:{{ is_array($v) ? implode(',',$v) : $v }}</span>@endif
                                                @endforeach
                                                @if($log->extra['format'] ?? null)
                                                    Format: {{ strtoupper($log->extra['format']) }}
                                                @endif
                                            </div>
                                        @endif
                                    </td>
                                    <td class="text-muted small font-monospace">{{ $log->ip_address ?? '—' }}</td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="6" class="text-center py-5 text-muted">
                                        <i class="bi bi-shield-check fs-3 d-block mb-2 text-success"></i>
                                        No activity recorded for the selected filters.
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                @if($logs->hasPages())
                <div class="card-footer border-top py-2">
                    {{ $logs->links() }}
                </div>
                @endif
            </div>
        </div>

        {{-- Top users sidebar --}}
        <div class="col-lg-3">
            <div class="card border-0 shadow-sm">
                <div class="card-header border-bottom py-3 fw-semibold small">
                    <i class="bi bi-person-lines-fill me-2 text-warning"></i>Most Active Users
                </div>
                <div class="list-group list-group-flush">
                    @forelse($topUsers as $u)
                    <div class="list-group-item py-2 d-flex justify-content-between align-items-center">
                        <div>
                            <div class="fw-semibold small">{{ $u->user_name ?? 'Unknown' }}</div>
                            <div class="text-muted" style="font-size:.72rem;">{{ $u->role_label ?? '' }}</div>
                        </div>
                        <span class="badge bg-primary-subtle text-primary rounded-pill">{{ $u->total }}</span>
                    </div>
                    @empty
                    <div class="list-group-item text-muted small text-center py-3">No data</div>
                    @endforelse
                </div>
            </div>

            <div class="card border-0 shadow-sm mt-3">
                <div class="card-body">
                    <div class="small fw-semibold mb-2"><i class="bi bi-info-circle me-1 text-primary"></i>What is tracked?</div>
                    <ul class="small text-muted ps-3 mb-0">
                        <li>Student / Employee exports (CSV, Excel, PDF)</li>
                        <li>Attendance report exports</li>
                        <li>Finance & fee report exports</li>
                        <li>ID card & report card prints</li>
                        <li>Bulk data imports</li>
                        <li>Sensitive data views (credentials)</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
