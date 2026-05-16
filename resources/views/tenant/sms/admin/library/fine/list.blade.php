@extends('tenant.sms.layouts.app')
@section('content')

<div class="app-content-header">
    <div class="container-fluid">
        {{-- Summary cards --}}
        <div class="row g-3 mb-2">
            <div class="col-6 col-md-3">
                <div class="card border-0 shadow-sm rounded-3 text-center p-3">
                    <div class="fw-bold fs-4 text-danger">{{ $fineSummary['unpaid_count'] }}</div>
                    <div class="text-muted small">Unpaid Fines</div>
                    <div class="small text-danger fw-semibold">Rs.{{ number_format($fineSummary['unpaid_total'],2) }}</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card border-0 shadow-sm rounded-3 text-center p-3">
                    <div class="fw-bold fs-4 text-warning">{{ $fineSummary['accruing_count'] }}</div>
                    <div class="text-muted small">Accruing (Overdue)</div>
                    <div class="small text-warning fw-semibold">Rs.{{ number_format($fineSummary['accruing_total'],2) }}</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card border-0 shadow-sm rounded-3 text-center p-3">
                    <div class="fw-bold fs-4 text-success">—</div>
                    <div class="text-muted small">Total Collected</div>
                    <div class="small text-success fw-semibold">Rs.{{ number_format($fineSummary['paid_total'],2) }}</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card border-0 shadow-sm rounded-3 text-center p-3">
                    <div class="fw-bold fs-4 text-secondary">—</div>
                    <div class="text-muted small">Total Waived</div>
                    <div class="small text-secondary fw-semibold">Rs.{{ number_format($fineSummary['waived_total'],2) }}</div>
                </div>
            </div>
        </div>

        {{-- Tabs --}}
        <div class="d-flex gap-2 mb-3 flex-wrap">
            @foreach(['unpaid'=>['Unpaid','danger'],'overdue'=>['Accruing','warning'],'paid'=>['Paid','success'],'waived'=>['Waived','secondary']] as $t=>[$label,$color])
            <a href="{{ url('admin/library/fine/list?tab='.$t) }}"
               class="btn btn-sm {{ $tab==$t ? 'btn-'.$color : 'btn-outline-'.$color }}">
                {{ $label }}
            </a>
            @endforeach
            <a href="{{ url('admin/library/fine/report') }}" class="btn btn-sm btn-outline-primary ms-auto">
                <i class="bi bi-bar-chart me-1"></i>Fine Report
            </a>
        </div>
    </div>
</div>

<div class="app-content">
    <div class="container-fluid">
        <x-alert />

        <div class="card border-0 shadow-sm">
            <div class="card-header border-bottom py-3 d-flex align-items-center justify-content-between">
                <h6 class="mb-0 fw-semibold">
                    <i class="bi bi-cash-stack me-2 text-danger"></i>
                    @if($tab=='unpaid') Unpaid Fines — Returned Books
                    @elseif($tab=='overdue') Accruing Fines — Books Still Out
                    @elseif($tab=='paid') Paid Fines
                    @else Waived Fines @endif
                </h6>
                <form method="GET" class="d-flex gap-2">
                    <input type="hidden" name="tab" value="{{ $tab }}">
                    <input type="text" name="member_name" class="form-control form-control-sm" placeholder="Member name…" value="{{ request('member_name') }}" style="width:160px">
                    <select name="member_type" class="form-select form-select-sm" style="width:130px">
                        <option value="">All Types</option>
                        <option value="2" {{ request('member_type')==2?'selected':'' }}>Teachers</option>
                        <option value="3" {{ request('member_type')==3?'selected':'' }}>Students</option>
                    </select>
                    <button type="submit" class="btn btn-sm btn-danger"><i class="bi bi-search"></i></button>
                    <a href="{{ url('admin/library/fine/list?tab='.$tab) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-x"></i></a>
                </form>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr class="table-light text-uppercase text-secondary" style="font-size:.72rem;letter-spacing:.05em">
                                <th class="ps-4">#</th>
                                <th>Member</th>
                                <th>Book</th>
                                <th>Due Date</th>
                                <th>Days Late</th>
                                <th>Fine</th>
                                <th>Condition</th>
                                <th class="text-center pe-4">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($getRecord as $i => $row)
                            <tr>
                                <td class="ps-4 text-muted small">{{ $getRecord->firstItem() + $i }}</td>
                                <td>
                                    <div class="fw-semibold small">{{ $row->member_name }} {{ $row->member_last_name }}</div>
                                    <span class="badge {{ $row->member_type==2?'bg-info bg-opacity-10 text-info':'bg-success bg-opacity-10 text-success' }}" style="font-size:.65rem">
                                        {{ $row->member_type==2?'Teacher':'Student' }}
                                    </span>
                                </td>
                                <td class="small fw-semibold">{{ $row->book_title }}</td>
                                <td class="small">{{ \Carbon\Carbon::parse($row->due_date)->format('Y-m-d') }}</td>
                                <td class="text-center">
                                    @if($row->days_late > 0)
                                        <span class="badge bg-danger bg-opacity-10 text-danger">{{ $row->days_late }}d</span>
                                    @else <span class="text-muted">—</span> @endif
                                </td>
                                <td>
                                    @if($row->fine_amount > 0)
                                        <div class="fw-semibold text-danger">Rs.{{ number_format($row->fine_amount,2) }}</div>
                                        @if(!empty($row->damage_charge) && $row->damage_charge > 0)
                                            <div style="font-size:.7rem" class="text-muted">incl. Rs.{{ number_format($row->damage_charge,2) }} damage</div>
                                        @endif
                                    @elseif($tab=='overdue')
                                        <span class="text-warning fw-semibold small">Rs.{{ number_format($row->days_late * $row->fine_per_day,2) }} accruing</span>
                                    @else <span class="text-muted">—</span> @endif
                                </td>
                                <td>
                                    @if(!empty($row->book_condition))
                                        @php $cmap=['good'=>'success','damaged'=>'warning','torn'=>'danger','lost'=>'danger']; @endphp
                                        <span class="badge bg-{{ $cmap[$row->book_condition]??'secondary' }} bg-opacity-10 text-{{ $cmap[$row->book_condition]??'secondary' }}" style="font-size:.7rem">
                                            {{ ucfirst($row->book_condition) }}
                                        </span>
                                    @else <span class="text-muted">—</span> @endif
                                </td>
                                <td class="text-center pe-4">
                                    <div class="d-flex gap-1 justify-content-center">
                                        @if(in_array($tab,['unpaid','overdue']))
                                            <a href="{{ url('admin/library/fine/collect/'.$row->id) }}"
                                               class="btn btn-sm btn-success rounded-2" title="Collect Fine">
                                                <i class="bi bi-cash-coin"></i>
                                            </a>
                                            <form method="POST" action="{{ url('admin/library/fine/waive/'.$row->id) }}" class="d-inline waive-fine-form">
                                                @csrf
                                                <input type="hidden" name="reason">
                                                <button type="submit" class="btn btn-sm btn-outline-secondary rounded-2" title="Waive">
                                                    <i class="bi bi-x-circle"></i>
                                                </button>
                                            </form>
                                        @elseif($tab=='paid')
                                            <span class="small text-muted">{{ $row->collector_name ?: '—' }}</span>
                                        @else
                                            <span class="badge bg-secondary bg-opacity-10 text-secondary">Waived</span>
                                            @if(!empty($row->fine_note))
                                                <div class="small text-muted mt-1" style="max-width:180px;">
                                                    {{ $row->fine_note }}
                                                </div>
                                            @endif
                                        @endif
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="8" class="text-center py-5">
                                    <i class="bi bi-check-circle d-block mb-2 text-success" style="font-size:2.5rem;opacity:.5"></i>
                                    <div class="fw-semibold small text-muted">
                                        @if($tab=='unpaid') No unpaid fines.
                                        @elseif($tab=='overdue') No accruing fines.
                                        @elseif($tab=='paid') No paid fines yet.
                                        @else No waived fines. @endif
                                    </div>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @if($getRecord->hasPages())
            <div class="card-footer d-flex align-items-center justify-content-between py-3">
                <span class="text-muted small">Showing {{ $getRecord->firstItem() }}–{{ $getRecord->lastItem() }} of {{ $getRecord->total() }}</span>
                {{ $getRecord->appends(request()->query())->links() }}
            </div>
            @endif
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.querySelectorAll('.waive-fine-form').forEach((form) => {
    form.addEventListener('submit', (event) => {
        const reason = window.prompt('Reason for waiving this fine:');
        if (!reason || !reason.trim()) {
            event.preventDefault();
            return;
        }

        form.querySelector('input[name="reason"]').value = reason.trim();
    });
});
</script>
@endpush
