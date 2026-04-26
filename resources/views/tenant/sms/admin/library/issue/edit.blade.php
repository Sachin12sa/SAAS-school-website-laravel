@extends('tenant.sms.layouts.app')
@section('content')

<div class="app-content-header">
    <div class="container-fluid">
        <x-page-header title="Edit Issue Record"
            :breadcrumbs="[['label'=>'Issues','url'=>url('admin/library/issue/list')],['label'=>'Edit #'.$getRecord->id,'url'=>'#']]"/>
    </div>
</div>

<div class="app-content">
    <div class="container-fluid">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <x-alert />

                {{-- Info card --}}
                <div class="card border-0 shadow-sm rounded-3 mb-3">
                    <div class="card-header py-3 border-bottom">
                        <h6 class="mb-0 fw-semibold"><i class="bi bi-info-circle me-2 text-primary"></i>Issue Summary</h6>
                    </div>
                    <div class="card-body">
                        <table class="table table-sm table-borderless mb-0">
                            <tr>
                                <td class="text-muted small fw-semibold" style="width:120px">Book</td>
                                <td class="fw-semibold">{{ $getRecord->book->title ?? '—' }}</td>
                            </tr>
                            <tr>
                                <td class="text-muted small fw-semibold">Member</td>
                                <td>{{ $getRecord->member->name ?? '—' }} {{ $getRecord->member->last_name ?? '' }}</td>
                            </tr>
                            <tr>
                                <td class="text-muted small fw-semibold">Status</td>
                                <td>
                                    @if($getRecord->status=='issued')
                                        <span class="badge bg-success bg-opacity-10 text-success">Issued</span>
                                    @elseif($getRecord->status=='overdue')
                                        <span class="badge bg-danger bg-opacity-10 text-danger">Overdue</span>
                                    @else
                                        <span class="badge bg-secondary bg-opacity-10 text-secondary">Returned</span>
                                    @endif
                                </td>
                            </tr>
                        </table>
                    </div>
                </div>

                <x-form-card title="Update Issue Details"
                    action="{{ url('admin/library/issue/edit/'.$getRecord->id) }}"
                    cancelUrl="{{ url('admin/library/issue/list') }}"
                    color="primary">

                    <div class="col-md-6">
                        <label class="form-label fw-semibold small text-secondary">Issue Date</label>
                        <input type="date" name="issue_date" class="form-control" value="{{ old('issue_date', \Carbon\Carbon::parse($getRecord->issue_date)->format('Y-m-d')) }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small text-secondary">Due Date</label>
                        <input type="date" name="due_date" class="form-control" value="{{ old('due_date', \Carbon\Carbon::parse($getRecord->due_date)->format('Y-m-d')) }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small text-secondary">Fine Per Day (Rs.)</label>
                        <input type="number" name="fine_per_day" class="form-control" value="{{ old('fine_per_day', $getRecord->fine_per_day) }}" min="0">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small text-secondary">Note</label>
                        <input type="text" name="note" class="form-control" value="{{ old('note', $getRecord->note) }}">
                    </div>

                    @if($getRecord->status === 'returned')
                    <div class="col-12"><hr class="my-1"><small class="text-muted fw-semibold">Return Details (editable since book is returned)</small></div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold small text-secondary">Return Date</label>
                        <input type="date" name="return_date" class="form-control" value="{{ old('return_date', $getRecord->return_date ? \Carbon\Carbon::parse($getRecord->return_date)->format('Y-m-d') : '') }}">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold small text-secondary">Fine Amount (Rs.)</label>
                        <input type="number" step="0.01" name="fine_amount" class="form-control" value="{{ old('fine_amount', $getRecord->fine_amount) }}">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold small text-secondary">Fine Status</label>
                        <select name="fine_status" class="form-select">
                            @foreach(['none'=>'None','unpaid'=>'Unpaid','paid'=>'Paid','waived'=>'Waived'] as $v=>$l)
                            <option value="{{ $v }}" {{ old('fine_status',$getRecord->fine_status)==$v?'selected':'' }}>{{ $l }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold small text-secondary">Book Condition</label>
                        <select name="book_condition" class="form-select">
                            @foreach(['good'=>'Good','damaged'=>'Damaged','torn'=>'Torn','lost'=>'Lost'] as $v=>$l)
                            <option value="{{ $v }}" {{ old('book_condition',$getRecord->book_condition)==$v?'selected':'' }}>{{ $l }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold small text-secondary">Damage Charge (Rs.)</label>
                        <input type="number" step="0.01" name="damage_charge" class="form-control" value="{{ old('damage_charge', $getRecord->damage_charge) }}">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold small text-secondary">Damage Note</label>
                        <input type="text" name="damage_note" class="form-control" value="{{ old('damage_note', $getRecord->damage_note) }}">
                    </div>
                    @endif

                </x-form-card>
            </div>
        </div>
    </div>
</div>
@endsection
