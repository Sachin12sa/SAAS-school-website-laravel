@extends('tenant.sms.layouts.app')
@section('content')

<div class="app-content-header">
    <div class="container-fluid">
        <x-page-header title="Fine & Damage Report"
            :breadcrumbs="[['label'=>'Fines','url'=>url('admin/library/fine/list')],['label'=>'Report','url'=>'#']]"/>

        {{-- Date filter --}}
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body py-3">
                <form method="GET" class="row g-2 align-items-end">
                    <div class="col-md-3">
                        <label class="form-label fw-semibold small text-secondary">From Date</label>
                        <input type="date" name="date_from" class="form-control" value="{{ $dateFrom }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold small text-secondary">To Date</label>
                        <input type="date" name="date_to" class="form-control" value="{{ $dateTo }}">
                    </div>
                    <div class="col-auto">
                        <button type="submit" class="btn btn-primary"><i class="bi bi-search me-1"></i>Generate</button>
                        <a href="{{ url('admin/library/fine/report') }}" class="btn btn-outline-secondary ms-1">Reset</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="app-content">
    <div class="container-fluid">
        <x-alert />

        {{-- KPI cards --}}
        <div class="row g-3 mb-4">
            <div class="col-6 col-md-3">
                <div class="card border-0 shadow-sm rounded-3 text-center p-3">
                    <div class="fw-bold fs-3 text-success">Rs.{{ number_format($report['collected'],2) }}</div>
                    <div class="text-muted small">Collected</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card border-0 shadow-sm rounded-3 text-center p-3">
                    <div class="fw-bold fs-3 text-danger">Rs.{{ number_format($report['unpaid'],2) }}</div>
                    <div class="text-muted small">Unpaid</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card border-0 shadow-sm rounded-3 text-center p-3">
                    <div class="fw-bold fs-3 text-secondary">Rs.{{ number_format($report['waived'],2) }}</div>
                    <div class="text-muted small">Waived</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card border-0 shadow-sm rounded-3 text-center p-3">
                    <div class="fw-bold fs-3 text-warning">Rs.{{ number_format($report['damageTotal'],2) }}</div>
                    <div class="text-muted small">Damage Charges</div>
                </div>
            </div>
        </div>

        <div class="row g-3 mb-4">
            {{-- By method --}}
            <div class="col-md-6">
                <div class="card border-0 shadow-sm rounded-3">
                    <div class="card-header py-3 border-bottom">
                        <h6 class="mb-0 fw-semibold"><i class="bi bi-pie-chart me-2 text-primary"></i>By Payment Method</h6>
                    </div>
                    <div class="card-body">
                        @forelse($report['byMethod'] as $m)
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="small fw-semibold text-capitalize">{{ $m->fine_payment_method ?? 'Unknown' }}</span>
                            <span>
                                <span class="badge bg-primary bg-opacity-10 text-primary me-2">{{ $m->cnt }} txn</span>
                                <span class="fw-bold text-success">Rs.{{ number_format($m->total,2) }}</span>
                            </span>
                        </div>
                        @empty
                        <div class="text-muted text-center small py-3">No paid fines in this period.</div>
                        @endforelse
                    </div>
                </div>
            </div>

            {{-- Top members --}}
            <div class="col-md-6">
                <div class="card border-0 shadow-sm rounded-3">
                    <div class="card-header py-3 border-bottom">
                        <h6 class="mb-0 fw-semibold"><i class="bi bi-trophy me-2 text-warning"></i>Top Members by Fine</h6>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-sm table-hover mb-0">
                                <thead><tr class="table-light text-secondary" style="font-size:.72rem">
                                    <th class="ps-3">Member</th><th class="text-end">Total</th><th class="text-end pe-3">Unpaid</th>
                                </tr></thead>
                                <tbody>
                                @forelse($report['topMembers'] as $m)
                                <tr>
                                    <td class="ps-3 small">
                                        <div class="fw-semibold">{{ $m->member_name }} {{ $m->member_last_name }}</div>
                                        <span class="badge {{ $m->member_type==2?'bg-info bg-opacity-10 text-info':'bg-success bg-opacity-10 text-success' }}" style="font-size:.65rem">
                                            {{ $m->member_type==2?'Teacher':'Student' }}
                                        </span>
                                    </td>
                                    <td class="text-end small fw-bold text-danger">Rs.{{ number_format($m->total_fine,2) }}</td>
                                    <td class="text-end pe-3 small text-muted">Rs.{{ number_format($m->unpaid_fine,2) }}</td>
                                </tr>
                                @empty
                                <tr><td colspan="3" class="text-center small text-muted py-3">No data.</td></tr>
                                @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Transactions --}}
        <div class="card border-0 shadow-sm rounded-3">
            <div class="card-header py-3 border-bottom">
                <h6 class="mb-0 fw-semibold"><i class="bi bi-list-ul me-2 text-primary"></i>All Transactions ({{ $dateFrom }} to {{ $dateTo }})</h6>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead><tr class="table-light text-secondary text-uppercase" style="font-size:.72rem">
                            <th class="ps-3">Member</th><th>Book</th><th>Return Date</th>
                            <th>Fine</th><th>Condition</th><th>Status</th>
                        </tr></thead>
                        <tbody>
                        @forelse($transactions as $tx)
                        <tr>
                            <td class="ps-3 small fw-semibold">{{ $tx->member_name }} {{ $tx->member_last_name }}</td>
                            <td class="small">{{ $tx->book_title }}</td>
                            <td class="small">{{ $tx->return_date ? \Carbon\Carbon::parse($tx->return_date)->format('Y-m-d') : '—' }}</td>
                            <td class="small fw-bold {{ $tx->fine_amount>0?'text-danger':'' }}">Rs.{{ number_format($tx->fine_amount,2) }}</td>
                            <td class="small">
                                @if(!empty($tx->book_condition))
                                    @php $cmap=['good'=>'success','damaged'=>'warning','torn'=>'danger','lost'=>'danger']; @endphp
                                    <span class="badge bg-{{ $cmap[$tx->book_condition]??'secondary' }} bg-opacity-10 text-{{ $cmap[$tx->book_condition]??'secondary' }}" style="font-size:.65rem">{{ ucfirst($tx->book_condition) }}</span>
                                @else —@endif
                            </td>
                            <td>
                                @php $smap=['paid'=>['success','Paid'],'unpaid'=>['danger','Unpaid'],'waived'=>['secondary','Waived'],'none'=>['secondary','None']]; $s=$smap[$tx->fine_status??'none']??['secondary','?']; @endphp
                                <span class="badge bg-{{ $s[0] }} bg-opacity-10 text-{{ $s[0] }}" style="font-size:.65rem">{{ $s[1] }}</span>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="6" class="text-center py-4 text-muted small">No returns in this period.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @if($transactions->hasPages())
            <div class="card-footer py-3">{{ $transactions->appends(request()->query())->links() }}</div>
            @endif
        </div>
    </div>
</div>
@endsection
