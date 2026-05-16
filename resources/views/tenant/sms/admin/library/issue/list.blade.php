@extends('tenant.sms.layouts.app')
@section('content')

<div class="app-content-header">
    <div class="container-fluid">
        <div class="row g-3 mb-2">
            <div class="col-6 col-md-3">
                <div class="card border-0 shadow-sm rounded-3 text-center p-3">
                    <div class="fw-bold fs-3 text-primary">{{ $summary['total_books'] }}</div>
                    <div class="text-muted small">Total Titles</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card border-0 shadow-sm rounded-3 text-center p-3">
                    <div class="fw-bold fs-3 text-success">{{ $summary['available_copies'] }}</div>
                    <div class="text-muted small">Available Copies</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card border-0 shadow-sm rounded-3 text-center p-3">
                    <div class="fw-bold fs-3 text-warning">{{ $summary['total_out'] }}</div>
                    <div class="text-muted small">Books Out</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card border-0 shadow-sm rounded-3 text-center p-3">
                    <div class="fw-bold fs-3 text-danger">{{ $summary['overdue'] }}</div>
                    <div class="text-muted small">Overdue</div>
                </div>
            </div>
        </div>
    </div>
</div>

<x-data-table
    title="Issue Records"
    :rows="$getRecord"
    createUrl="{{ url('admin/library/issue/add') }}"
    createText="Issue Book"
    createIcon="bi-book-half"
    createColor="success"
    searchUrl="{{ url('admin/library/issue/list') }}"
    emptyMsg="No issue records found."
    :columns="['#','Member','Book','Issue Date','Due Date','Status','Fine','Actions']"
    :searchFields="[
        ['name'=>'member_name','label'=>'Member Name','icon'=>'bi-person','placeholder'=>'Search member…'],
        ['name'=>'status','label'=>'Status','icon'=>'bi-toggles','type'=>'select',
            'options'=>['issued'=>'Issued','overdue'=>'Overdue','returned'=>'Returned'],'placeholder'=>'All Status'],
    ]"
>
    @forelse ($getRecord as $i => $row)
    <tr>
        <td class="ps-4 text-muted small">{{ $getRecord->firstItem() + $i }}</td>
        <td>
            <div class="fw-semibold small">{{ $row->member_name }} {{ $row->member_last_name }}</div>
            <span class="badge {{ $row->member_type==2 ? 'bg-info bg-opacity-10 text-info' : 'bg-success bg-opacity-10 text-success' }}" style="font-size:.65rem">
                {{ $row->member_type==2 ? 'Teacher' : 'Student' }}
            </span>
        </td>
        <td>
            <div class="fw-semibold small">{{ $row->book_title }}</div>
            <div class="text-muted" style="font-size:.72rem">{{ $row->book_author }}</div>
        </td>
        <td class="small">{{ \Carbon\Carbon::parse($row->issue_date)->format('Y-m-d') }}</td>
        <td class="small">
            <span class="{{ $row->status=='overdue' ? 'text-danger fw-semibold' : '' }}">
                {{ \Carbon\Carbon::parse($row->due_date)->format('Y-m-d') }}
            </span>
        </td>
        <td>
            @if($row->status=='issued')
                <span class="badge bg-success bg-opacity-10 text-success"><i class="bi bi-circle-fill me-1" style="font-size:.45rem;vertical-align:middle"></i>Issued</span>
            @elseif($row->status=='overdue')
                <span class="badge bg-danger bg-opacity-10 text-danger"><i class="bi bi-circle-fill me-1" style="font-size:.45rem;vertical-align:middle"></i>Overdue</span>
            @else
                <span class="badge bg-secondary bg-opacity-10 text-secondary"><i class="bi bi-check-circle-fill me-1" style="font-size:.75rem"></i>Returned</span>
            @endif
        </td>
        <td class="small">
            @if($row->fine_status=='unpaid')
                <span class="badge bg-danger bg-opacity-10 text-danger">Rs.{{ number_format($row->fine_amount,2) }} Unpaid</span>
            @elseif($row->fine_status=='paid')
                <span class="badge bg-success bg-opacity-10 text-success">Rs.{{ number_format($row->fine_amount,2) }} Paid</span>
            @elseif($row->fine_status=='waived')
                <span class="badge bg-secondary bg-opacity-10 text-secondary">Waived</span>
            @else
                <span class="text-muted">—</span>
            @endif
        </td>
        <td class="text-center pe-4">
            <div class="d-flex gap-1 justify-content-center flex-wrap">
                @if($row->status !== 'returned')
                    <a href="{{ url('admin/library/issue/return/'.$row->id) }}"
                       class="btn btn-sm btn-outline-success rounded-2" title="Return Book">
                        <i class="bi bi-box-arrow-in-left"></i>
                    </a>
                    <a href="{{ url('admin/library/issue/renew/'.$row->id) }}"
                       class="btn btn-sm btn-outline-primary rounded-2" title="Renew / Extend Due Date">
                        <i class="bi bi-arrow-clockwise"></i>
                    </a>
                @endif
                <a href="{{ url('admin/library/issue/edit/'.$row->id) }}"
                   class="btn btn-sm btn-outline-secondary rounded-2" title="Edit">
                    <i class="bi bi-pencil-fill"></i>
                </a>
                @if($row->status=='returned')
                    <a href="{{ url('admin/library/issue/delete/'.$row->id) }}"
                       class="btn btn-sm btn-outline-danger rounded-2" title="Delete"
                       onclick="return confirm('Delete this record?')">
                        <i class="bi bi-trash3-fill"></i>
                    </a>
                @endif
            </div>
        </td>
    </tr>
    @empty
    <tr>
        <td colspan="8" class="text-center py-5">
            <i class="bi bi-book-half d-block mb-2" style="font-size:2.5rem;opacity:.3"></i>
            <div class="fw-semibold small text-muted">No issue records.</div>
            <a href="{{ url('admin/library/issue/add') }}" class="btn btn-sm btn-success mt-3"><i class="bi bi-plus-circle me-1"></i>Issue First Book</a>
        </td>
    </tr>
    @endforelse
</x-data-table>
@endsection
