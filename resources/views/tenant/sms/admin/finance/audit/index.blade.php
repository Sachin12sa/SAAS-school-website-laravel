@extends('tenant.sms.layouts.app')
@section('content')
<main class="app-main">
    <div class="app-content-header">
        <div class="container-fluid">
            <div class="row align-items-center py-1">
                <div class="col-sm-6">
                    <h4 class="mb-0 fw-semibold"><i class="bi bi-shield-lock-fill me-2 text-dark"></i>Finance Audit Trail</h4>
                    <small class="text-muted">Immutable log — every financial action, who did it, when</small>
                </div>
                <div class="col-sm-6 text-sm-end">
                    <span class="badge bg-dark"><i class="bi bi-lock-fill me-1"></i>Read-Only — Cannot be modified or deleted</span>
                </div>
            </div>
        </div>
    </div>

    <div class="app-content">
        <div class="container-fluid">
            @include('tenant.sms.admin.finance._alerts')

            {{-- Filters --}}
            <div class="card border-0 shadow-sm rounded-3 mb-3">
                <div class="card-body py-2">
                    <form class="row g-2 align-items-end">
                        <div class="col-md-2">
                            <input type="text" name="search" class="form-control form-control-sm" placeholder="Search ref, name, desc..." value="{{ request('search') }}">
                        </div>
                        <div class="col-md-2">
                            <select name="action" class="form-select form-select-sm">
                                <option value="">All Actions</option>
                                @foreach($actionTypes as $key => $label)
                                    <option value="{{ $key }}" @selected(request('action') === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <select name="entity_type" class="form-select form-select-sm">
                                <option value="">All Entities</option>
                                @foreach($entityTypes as $et)
                                    <option value="{{ $et }}" @selected(request('entity_type') === $et)>{{ ucfirst(str_replace('_',' ',$et)) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <select name="actor_id" class="form-select form-select-sm">
                                <option value="">All Staff</option>
                                @foreach($staffUsers as $u)
                                    <option value="{{ $u->id }}" @selected(request('actor_id') == $u->id)>{{ $u->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-1">
                            <input type="date" name="date_from" class="form-control form-control-sm" value="{{ request('date_from') }}">
                        </div>
                        <div class="col-md-1">
                            <input type="date" name="date_to" class="form-control form-control-sm" value="{{ request('date_to') }}">
                        </div>
                        <div class="col-auto">
                            <button class="btn btn-sm btn-dark"><i class="bi bi-funnel me-1"></i>Filter</button>
                            <a href="{{ route('admin.finance.audit.index') }}" class="btn btn-sm btn-outline-secondary ms-1">Clear</a>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Log Table --}}
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-header bg-dark bg-opacity-10 border-0 d-flex justify-content-between align-items-center">
                    <h6 class="mb-0 fw-semibold">{{ number_format($logs->total()) }} entries</h6>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover table-sm mb-0">
                            <thead class="table-dark">
                                <tr>
                                    <th>When (A.D.)</th>
                                    <th>B.S. Date</th>
                                    <th>Action</th>
                                    <th>Reference</th>
                                    <th>Student</th>
                                    <th>Amount</th>
                                    <th>Description</th>
                                    <th>By</th>
                                    <th>IP</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($logs as $entry)
                                <tr>
                                    <td class="text-muted small text-nowrap">{{ $entry->ad_timestamp->format('Y-m-d H:i') }}</td>
                                    <td class="text-muted small text-nowrap">{{ $entry->bs_display ?? '—' }}</td>
                                    <td>
                                        @php
                                            $actionColor = match(true) {
                                                str_contains($entry->action, 'published') => 'primary',
                                                str_contains($entry->action, 'collected') => 'success',
                                                str_contains($entry->action, 'cancelled') => 'danger',
                                                str_contains($entry->action, 'credit')    => 'warning',
                                                str_contains($entry->action, 'debit')     => 'warning',
                                                str_contains($entry->action, 'writeoff')  => 'dark',
                                                str_contains($entry->action, 'recovery')  => 'info',
                                                default                                    => 'secondary',
                                            };
                                        @endphp
                                        <span class="badge bg-{{ $actionColor }} small">{{ str_replace('_', ' ', $entry->action) }}</span>
                                    </td>
                                    <td><code class="small">{{ $entry->entity_ref_no ?? ($entry->entity_type . '#' . $entry->entity_id) }}</code></td>
                                    <td>
                                        @if($entry->student_name)
                                            <span class="fw-semibold small">{{ $entry->student_name }}</span>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                    <td class="{{ $entry->amount ? 'fw-semibold text-primary' : 'text-muted' }} small">
                                        {{ $entry->amount ? 'Rs. ' . number_format($entry->amount, 2) : '—' }}
                                    </td>
                                    <td class="small" style="max-width:280px">{{ Str::limit($entry->description, 80) }}</td>
                                    <td class="small text-muted">
                                        {{ $entry->actor_name ?? 'system' }}
                                        @if($entry->actor_role)
                                            <span class="badge bg-light text-dark border small">{{ $entry->actor_role }}</span>
                                        @endif
                                    </td>
                                    <td class="small text-muted">{{ $entry->ip_address }}</td>
                                </tr>
                                @empty
                                <tr><td colspan="9" class="text-center text-muted py-4">No audit entries found for the selected filters.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                @if($logs->hasPages())
                <div class="card-footer">{{ $logs->links() }}</div>
                @endif
            </div>
        </div>
    </div>
</main>
@endsection
