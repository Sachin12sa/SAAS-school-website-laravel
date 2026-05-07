@extends('tenant.sms.layouts.app')
@section('content')

<div class="app-content-header">
    <div class="container-fluid">
        <x-page-header title="Collect Fine"
            :breadcrumbs="[['label'=>'Fines','url'=>url('admin/library/fine/list')],['label'=>'Collect #'.$getRecord->id,'url'=>'#']]"/>
    </div>
</div>

<div class="app-content">
    <div class="container-fluid">
        <div class="row justify-content-center">
            <div class="col-lg-6">
                <x-alert />

                {{-- Summary --}}
                <div class="card border-0 shadow-sm rounded-3 mb-3">
                    <div class="card-header py-3 border-bottom">
                        <h6 class="mb-0 fw-semibold"><i class="bi bi-receipt me-2 text-danger"></i>Fine Summary</h6>
                    </div>
                    <div class="card-body">
                        <table class="table table-sm table-borderless mb-0">
                            <tr>
                                <td class="text-muted small fw-semibold" style="width:140px">Member</td>
                                <td class="fw-semibold">{{ $getRecord->member->name ?? '—' }} {{ $getRecord->member->last_name ?? '' }}</td>
                            </tr>
                            <tr>
                                <td class="text-muted small fw-semibold">Book</td>
                                <td>{{ $getRecord->book->title ?? '—' }}</td>
                            </tr>
                            <tr>
                                <td class="text-muted small fw-semibold">Due Date</td>
                                <td>{{ \Carbon\Carbon::parse($getRecord->due_date)->format('Y-m-d') }}</td>
                            </tr>
                            @if($daysLate > 0)
                            <tr>
                                <td class="text-muted small fw-semibold">Days Late</td>
                                <td class="text-danger fw-semibold">{{ $daysLate }} day(s)</td>
                            </tr>
                            @endif
                            @if($getRecord->book_condition && $getRecord->book_condition !== 'good')
                            <tr>
                                <td class="text-muted small fw-semibold">Book Condition</td>
                                <td><span class="badge bg-warning bg-opacity-10 text-warning">{{ ucfirst($getRecord->book_condition) }}</span></td>
                            </tr>
                            @endif
                            @if(!empty($getRecord->damage_charge) && $getRecord->damage_charge > 0)
                            <tr>
                                <td class="text-muted small fw-semibold">Damage Charge</td>
                                <td class="text-warning fw-semibold">Rs.{{ number_format($getRecord->damage_charge,2) }}</td>
                            </tr>
                            @endif
                        </table>

                        <div class="rounded-3 p-3 mt-2 text-center" style="background:rgba(var(--bs-danger-rgb),.07)">
                            <div class="small text-muted fw-semibold mb-1">Total Fine Amount</div>
                            <div class="fw-bold text-danger" style="font-size:2rem">Rs.{{ number_format($liveFine,2) }}</div>
                        </div>
                    </div>
                </div>

                <x-form-card title="Record Payment"
                    action="{{ url('admin/library/fine/collect/'.$getRecord->id) }}"
                    cancelUrl="{{ url('admin/library/fine/list') }}"
                    color="success">

                    <div class="col-md-6">
                        <label class="form-label fw-semibold small text-secondary">
                            <i class="bi bi-credit-card me-1 text-success"></i>Payment Method <span class="text-danger">*</span>
                        </label>
                        <select name="fine_payment_method" class="form-select" required>
                            <option value="">— Select Method —</option>
                            <option value="cash">Cash</option>
                            <option value="bank">Bank Transfer</option>
                            <option value="online">Online / QR</option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold small text-secondary">
                            <i class="bi bi-calendar me-1 text-success"></i>Payment Date <span class="text-danger">*</span>
                        </label>
                        <input type="date" name="fine_paid_at" class="form-control" value="{{ date('Y-m-d') }}" required>
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-semibold small text-secondary">Note</label>
                        <input type="text" name="fine_note" class="form-control" placeholder="Optional note">
                    </div>

                </x-form-card>
            </div>
        </div>
    </div>
</div>
@endsection
