@extends('tenant.sms.layouts.app')
@php $header_title = 'Member Borrow History'; @endphp

@section('content')
<div class="container-fluid py-3">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-0"><i class="bi bi-clock-history me-2 text-primary"></i>Member Borrow History</h4>
            <p class="text-muted small mb-0">View all books borrowed by a student or teacher</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ url('admin/library') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-speedometer2 me-1"></i>Dashboard
            </a>
            <a href="{{ url('admin/library/issue/list') }}" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-book-half me-1"></i>All Issues
            </a>
        </div>
    </div>

    {{-- Member selector form --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <form method="GET" action="{{ url('admin/library/member/history') }}" class="row g-3 align-items-end">
                <div class="col-md-5">
                    <label class="form-label fw-semibold small text-secondary mb-1">Select Member</label>
                    <select name="member_id" class="form-select" onchange="this.form.submit()">
                        <option value="">— Choose a student or teacher —</option>
                        @php
                            $students = $members->where('user_type', 3)->values();
                            $teachers = $members->where('user_type', 2)->values();
                        @endphp
                        @if($students->isNotEmpty())
                            <optgroup label="Students">
                                @foreach($students as $m)
                                    <option value="{{ $m->id }}" {{ $memberId == $m->id ? 'selected' : '' }}>
                                        {{ $m->name }} {{ $m->last_name }}
                                        @if($m->admission_number) ({{ $m->admission_number }}) @endif
                                    </option>
                                @endforeach
                            </optgroup>
                        @endif
                        @if($teachers->isNotEmpty())
                            <optgroup label="Teachers">
                                @foreach($teachers as $m)
                                    <option value="{{ $m->id }}" {{ $memberId == $m->id ? 'selected' : '' }}>
                                        {{ $m->name }} {{ $m->last_name }}
                                    </option>
                                @endforeach
                            </optgroup>
                        @endif
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold small text-secondary mb-1">Filter by Status</label>
                    <select name="status" class="form-select" onchange="this.form.submit()">
                        <option value="">All Status</option>
                        <option value="issued"   {{ $status=='issued'   ? 'selected' : '' }}>Issued</option>
                        <option value="overdue"  {{ $status=='overdue'  ? 'selected' : '' }}>Overdue</option>
                        <option value="returned" {{ $status=='returned' ? 'selected' : '' }}>Returned</option>
                    </select>
                </div>
                <div class="col-md-2">
                    @if($memberId)
                        <a href="{{ url('admin/library/member/history') }}" class="btn btn-outline-secondary w-100">
                            <i class="bi bi-x-circle me-1"></i>Clear
                        </a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    @if($member)
        {{-- Member info + stats --}}
        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <div class="d-flex align-items-center gap-3">
                            <div class="rounded-circle d-flex align-items-center justify-content-center bg-primary bg-opacity-10"
                                 style="width:54px;height:54px;font-size:1.4rem">
                                <i class="bi {{ $member->user_type == 2 ? 'bi-person-workspace' : 'bi-mortarboard-fill' }} text-primary"></i>
                            </div>
                            <div>
                                <h6 class="fw-bold mb-0">{{ $member->name }} {{ $member->last_name }}</h6>
                                <span class="badge {{ $member->user_type == 2 ? 'bg-info' : 'bg-success' }} bg-opacity-10 {{ $member->user_type == 2 ? 'text-info' : 'text-success' }}" style="font-size:.7rem">
                                    {{ $member->user_type == 2 ? 'Teacher' : 'Student' }}
                                </span>
                                @if($member->admission_number)
                                    <div class="text-muted" style="font-size:.75rem">Adm: {{ $member->admission_number }}</div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-2">
                <div class="card border-0 shadow-sm text-center p-3 h-100">
                    <div class="fw-bold fs-4 text-primary">{{ $stats->total ?? 0 }}</div>
                    <div class="text-muted small">Total Borrowed</div>
                </div>
            </div>
            <div class="col-6 col-md-2">
                <div class="card border-0 shadow-sm text-center p-3 h-100">
                    <div class="fw-bold fs-4 text-warning">{{ $stats->active ?? 0 }}</div>
                    <div class="text-muted small">Currently Out</div>
                </div>
            </div>
            <div class="col-6 col-md-2">
                <div class="card border-0 shadow-sm text-center p-3 h-100">
                    <div class="fw-bold fs-4 text-danger">{{ $stats->overdue ?? 0 }}</div>
                    <div class="text-muted small">Overdue</div>
                </div>
            </div>
            <div class="col-6 col-md-2">
                <div class="card border-0 shadow-sm text-center p-3 h-100">
                    <div class="fw-bold fs-4 text-danger" style="font-size:1rem!important">
                        Rs.{{ number_format($stats->unpaid_fine ?? 0) }}
                    </div>
                    <div class="text-muted small">Unpaid Fine</div>
                </div>
            </div>
        </div>

        {{-- History table --}}
        <div class="card border-0 shadow-sm">
            <div class="card-header py-2 d-flex justify-content-between align-items-center">
                <h6 class="mb-0 fw-semibold"><i class="bi bi-list-ul me-2 text-primary"></i>Borrow History</h6>
                <span class="badge bg-secondary">{{ $history->total() }} records</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">#</th>
                            <th>Book</th>
                            <th>Issue Date</th>
                            <th>Due Date</th>
                            <th>Return Date</th>
                            <th>Status</th>
                            <th>Fine</th>
                            <th class="text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse($history as $i => $row)
                    <tr>
                        <td class="ps-3 text-muted">{{ $history->firstItem() + $i }}</td>
                        <td>
                            <div class="fw-semibold">{{ $row->book_title }}</div>
                            <div class="text-muted" style="font-size:.72rem">{{ $row->book_author }}</div>
                        </td>
                        <td>{{ \Carbon\Carbon::parse($row->issue_date)->format('d M Y') }}</td>
                        <td class="{{ $row->status=='overdue' ? 'text-danger fw-semibold' : '' }}">
                            {{ \Carbon\Carbon::parse($row->due_date)->format('d M Y') }}
                        </td>
                        <td>
                            @if($row->return_date)
                                {{ \Carbon\Carbon::parse($row->return_date)->format('d M Y') }}
                                @if($row->return_type === 'late')
                                    <span class="badge bg-danger bg-opacity-10 text-danger ms-1" style="font-size:.65rem">Late</span>
                                @elseif($row->return_type === 'on_time')
                                    <span class="badge bg-success bg-opacity-10 text-success ms-1" style="font-size:.65rem">On time</span>
                                @endif
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                        <td>
                            @if($row->status=='issued')
                                <span class="badge bg-success bg-opacity-10 text-success">Issued</span>
                            @elseif($row->status=='overdue')
                                <span class="badge bg-danger bg-opacity-10 text-danger">Overdue</span>
                            @else
                                <span class="badge bg-secondary bg-opacity-10 text-secondary">Returned</span>
                            @endif
                        </td>
                        <td>
                            @if($row->fine_status=='unpaid' && $row->fine_amount > 0)
                                <span class="text-danger fw-semibold">Rs.{{ number_format($row->fine_amount) }} Unpaid</span>
                            @elseif($row->fine_status=='paid')
                                <span class="text-success">Rs.{{ number_format($row->fine_amount) }} Paid</span>
                            @elseif($row->fine_status=='waived')
                                <span class="text-muted">Waived</span>
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                        <td class="text-center">
                            <div class="d-flex gap-1 justify-content-center">
                                @if(in_array($row->status, ['issued','overdue']))
                                    <a href="{{ url('admin/library/issue/return/'.$row->id) }}"
                                       class="btn btn-sm btn-outline-success rounded-2" title="Return">
                                        <i class="bi bi-box-arrow-in-left"></i>
                                    </a>
                                    <a href="{{ url('admin/library/issue/renew/'.$row->id) }}"
                                       class="btn btn-sm btn-outline-primary rounded-2" title="Renew">
                                        <i class="bi bi-arrow-clockwise"></i>
                                    </a>
                                @endif
                                @if($row->fine_status=='unpaid' && $row->fine_amount > 0)
                                    <a href="{{ url('admin/library/fine/collect/'.$row->id) }}"
                                       class="btn btn-sm btn-outline-danger rounded-2" title="Collect Fine">
                                        <i class="bi bi-cash-coin"></i>
                                    </a>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="text-center py-5 text-muted">
                            <i class="bi bi-book d-block mb-2" style="font-size:2rem;opacity:.3"></i>
                            No borrow history found.
                        </td>
                    </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            @if($history->hasPages())
            <div class="card-footer bg-white border-0 py-3">
                {{ $history->links() }}
            </div>
            @endif
        </div>

    @else
        <div class="text-center py-5 text-muted">
            <i class="bi bi-person-lines-fill d-block mb-3" style="font-size:3rem;opacity:.25"></i>
            <h6 class="fw-semibold">Select a member above to view their borrow history</h6>
            <p class="small">Students, teachers, and staff who have borrowed books will appear here.</p>
        </div>
    @endif

</div>
@endsection
