@extends('tenant.sms.layouts.app')
@section('content')
<main class="app-main">
    <div class="app-content-header">
        <div class="container-fluid">
            <div class="row align-items-center py-1">
                <div class="col-sm-6">
                    <h4 class="mb-0 fw-semibold"><i class="bi bi-percent me-2 text-success"></i>Scholarship, Waiver & Discount Registry</h4>
                </div>
                <div class="col-sm-6 text-sm-end">
                    <a href="{{ route('admin.finance.discounts.create') }}" class="btn btn-primary btn-sm">
                        <i class="bi bi-plus-circle me-1"></i> Add Discount
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="app-content">
        <div class="container-fluid">
            @include('tenant.sms.admin.finance._alerts')

            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body p-0">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Name</th>
                                <th>Category</th>
                                <th>Discount</th>
                                <th>Scope</th>
                                <th>Combination</th>
                                <th>Validity</th>
                                <th>Students</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($discounts as $d)
                            <tr>
                                <td class="fw-semibold">{{ $d->name }}</td>
                                <td><span class="badge bg-secondary">{{ $d->category_label }}</span></td>
                                <td>
                                    @if($d->value_type === 'percent')
                                        <span class="text-success fw-semibold">{{ $d->value }}%</span>
                                        @if($d->max_cap_amount)
                                            <small class="text-muted">(max Rs. {{ number_format($d->max_cap_amount) }})</small>
                                        @endif
                                    @else
                                        Rs. {{ number_format($d->value, 2) }}
                                    @endif
                                </td>
                                <td>
                                    @if($d->scope === 'global')
                                        <span class="badge bg-primary">Global</span>
                                    @else
                                        <span class="badge bg-warning text-dark">Specific Fees</span>
                                    @endif
                                </td>
                                <td>
                                    @php
                                        $ruleBadge = match($d->combination_rule) {
                                            'stackable' => 'bg-info',
                                            'highest_only' => 'bg-warning text-dark',
                                            'exclusive' => 'bg-danger',
                                        };
                                    @endphp
                                    <span class="badge {{ $ruleBadge }}">{{ ucfirst(str_replace('_', ' ', $d->combination_rule)) }}</span>
                                </td>
                                <td class="small text-muted">
                                    @if($d->valid_from || $d->valid_until)
                                        {{ $d->valid_from?->format('Y-m-d') ?? '∞' }} — {{ $d->valid_until?->format('Y-m-d') ?? '∞' }}
                                    @else
                                        Permanent
                                    @endif
                                </td>
                                <td>
                                    <a href="{{ route('admin.finance.discounts.assign', $d) }}" class="badge bg-light text-dark border text-decoration-none">
                                        {{ $d->student_discounts_count }} <i class="bi bi-people-fill ms-1"></i>
                                    </a>
                                </td>
                                <td>
                                    @if($d->is_active)
                                        <span class="badge bg-success">Active</span>
                                    @else
                                        <span class="badge bg-secondary">Inactive</span>
                                    @endif
                                </td>
                                <td>
                                    <a href="{{ route('admin.finance.discounts.edit', $d) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                                    <a href="{{ route('admin.finance.discounts.assign', $d) }}" class="btn btn-sm btn-outline-success" title="Assign Students"><i class="bi bi-person-plus"></i></a>
                                    <form action="{{ route('admin.finance.discounts.destroy', $d) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this discount?')">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                            @empty
                            <tr><td colspan="9" class="text-center text-muted py-4">No discounts configured. Create scholarships, waivers, or sibling discounts.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</main>
@endsection
