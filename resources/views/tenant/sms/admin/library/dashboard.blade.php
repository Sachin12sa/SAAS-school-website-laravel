@extends('tenant.sms.layouts.app')
@php $header_title = 'Library Dashboard'; @endphp

@section('content')
<div class="container-fluid py-3">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-0"><i class="bi bi-book-fill me-2 text-primary"></i>Library Dashboard</h4>
            <p class="text-muted small mb-0">Books, issues, fines and member activity at a glance</p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="{{ url('admin/library/book/list') }}" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-book me-1"></i>Books
            </a>
            <a href="{{ url('admin/library/issue/list') }}" class="btn btn-outline-success btn-sm">
                <i class="bi bi-book-half me-1"></i>Issues
            </a>
            <a href="{{ url('admin/library/member/history') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-clock-history me-1"></i>Member History
            </a>
            <a href="{{ url('admin/library/issue/add') }}" class="btn btn-success btn-sm">
                <i class="bi bi-plus-lg me-1"></i>Issue Book
            </a>
        </div>
    </div>

    {{-- Stats Row --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm rounded-3 text-center p-3 h-100">
                <div class="fw-bold fs-2 text-primary">{{ $bookSummary['total_books'] }}</div>
                <div class="text-muted small">Total Titles</div>
                <div class="text-muted" style="font-size:.7rem;">{{ $bookSummary['total_copies'] ?? '—' }} copies total</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm rounded-3 text-center p-3 h-100">
                <div class="fw-bold fs-2 text-success">{{ $bookSummary['available_copies'] ?? 0 }}</div>
                <div class="text-muted small">Available Copies</div>
                <div class="text-muted" style="font-size:.7rem;">Ready to issue</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm rounded-3 text-center p-3 h-100">
                <div class="fw-bold fs-2 text-warning">{{ $issueSummary['total_issued'] ?? 0 }}</div>
                <div class="text-muted small">Currently Issued</div>
                <div class="text-muted" style="font-size:.7rem;">Books out</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm rounded-3 text-center p-3 h-100">
                <div class="fw-bold fs-2 text-danger">{{ $issueSummary['overdue'] ?? 0 }}</div>
                <div class="text-muted small">Overdue</div>
                <div class="text-muted" style="font-size:.7rem;">
                    <a href="{{ url('admin/library/fine/list') }}" class="text-danger text-decoration-none">View fines →</a>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">

        {{-- Recent Issues --}}
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header py-2 d-flex justify-content-between align-items-center">
                    <h6 class="mb-0 fw-semibold"><i class="bi bi-clock-history me-2 text-primary"></i>Recent Issues</h6>
                    <a href="{{ url('admin/library/issue/list') }}" class="btn btn-sm btn-outline-primary">View All</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3">Member</th>
                                <th>Book</th>
                                <th>Due Date</th>
                                <th>Status</th>
                                <th>Fine</th>
                                <th class="text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                        @forelse($recentIssues as $r)
                        <tr>
                            <td class="ps-3">
                                <div class="fw-semibold">{{ $r->member_name }} {{ $r->member_last_name }}</div>
                                <span class="badge {{ $r->user_type == 2 ? 'bg-info' : 'bg-success' }} bg-opacity-10 {{ $r->user_type == 2 ? 'text-info' : 'text-success' }}" style="font-size:.65rem">
                                    {{ $r->user_type == 2 ? 'Teacher' : 'Student' }}
                                </span>
                            </td>
                            <td class="text-truncate" style="max-width:130px">{{ $r->book_title }}</td>
                            <td class="{{ $r->status == 'overdue' ? 'text-danger fw-semibold' : 'text-muted' }}">
                                {{ \Carbon\Carbon::parse($r->due_date)->format('d M') }}
                            </td>
                            <td>
                                @if($r->status == 'issued')
                                    <span class="badge bg-success bg-opacity-10 text-success">Issued</span>
                                @elseif($r->status == 'overdue')
                                    <span class="badge bg-danger bg-opacity-10 text-danger">Overdue</span>
                                @else
                                    <span class="badge bg-secondary bg-opacity-10 text-secondary">Returned</span>
                                @endif
                            </td>
                            <td>
                                @if($r->fine_status == 'unpaid' && $r->fine_amount > 0)
                                    <span class="text-danger fw-semibold">Rs.{{ number_format($r->fine_amount) }}</span>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td class="text-center">
                                @if(in_array($r->status, ['issued','overdue']))
                                <div class="d-flex gap-1 justify-content-center">
                                    <a href="{{ url('admin/library/issue/return/'.$r->id) }}"
                                       class="btn btn-sm btn-outline-success rounded-2 py-0 px-2" title="Return">
                                        <i class="bi bi-box-arrow-in-left" style="font-size:.75rem"></i>
                                    </a>
                                    <a href="{{ url('admin/library/issue/renew/'.$r->id) }}"
                                       class="btn btn-sm btn-outline-primary rounded-2 py-0 px-2" title="Renew">
                                        <i class="bi bi-arrow-clockwise" style="font-size:.75rem"></i>
                                    </a>
                                </div>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="6" class="text-center py-4 text-muted">No issues yet.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Right column --}}
        <div class="col-lg-5">

            {{-- Top Borrowers --}}
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header py-2 d-flex justify-content-between align-items-center">
                    <h6 class="mb-0 fw-semibold"><i class="bi bi-people-fill me-2 text-success"></i>Top Borrowers</h6>
                    <a href="{{ url('admin/library/member/history') }}" class="btn btn-sm btn-outline-success">Member History</a>
                </div>
                <ul class="list-group list-group-flush">
                    @forelse($topBorrowers as $tb)
                    <li class="list-group-item d-flex justify-content-between align-items-center py-2 px-3">
                        <div>
                            <div class="fw-semibold small">{{ $tb->name }} {{ $tb->last_name }}</div>
                            <span class="text-muted" style="font-size:.7rem;">
                                {{ $tb->admission_number ?? ($tb->user_type == 2 ? 'Teacher' : 'Student') }}
                            </span>
                        </div>
                        <span class="badge bg-primary rounded-pill">{{ $tb->borrow_count }} books</span>
                    </li>
                    @empty
                    <li class="list-group-item text-center text-muted small py-3">No data yet.</li>
                    @endforelse
                </ul>
            </div>

            {{-- Popular Books --}}
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header py-2">
                    <h6 class="mb-0 fw-semibold"><i class="bi bi-star-fill me-2 text-warning"></i>Most Issued Books</h6>
                </div>
                <ul class="list-group list-group-flush">
                    @forelse($popularBooks as $pb)
                    <li class="list-group-item d-flex justify-content-between align-items-center py-2 px-3">
                        <div>
                            <div class="fw-semibold small text-truncate" style="max-width:170px">{{ $pb->title }}</div>
                            <div class="text-muted" style="font-size:.72rem;">{{ $pb->author }} · {{ $pb->available }}/{{ $pb->quantity }} avail.</div>
                        </div>
                        <span class="badge bg-warning text-dark rounded-pill">{{ $pb->issue_count }}×</span>
                    </li>
                    @empty
                    <li class="list-group-item text-center text-muted small py-3">No data yet.</li>
                    @endforelse
                </ul>
            </div>

            {{-- Low Stock Alert --}}
            @if($lowStock->isNotEmpty())
            <div class="card border-0 shadow-sm border-danger border-opacity-25">
                <div class="card-header py-2 bg-danger bg-opacity-10">
                    <h6 class="mb-0 fw-semibold text-danger"><i class="bi bi-exclamation-triangle-fill me-2"></i>Low Stock (≤2 copies)</h6>
                </div>
                <ul class="list-group list-group-flush">
                    @foreach($lowStock as $ls)
                    <li class="list-group-item d-flex justify-content-between align-items-center py-2 px-3">
                        <div class="small text-truncate" style="max-width:180px">{{ $ls->title }}</div>
                        <span class="badge bg-danger">{{ $ls->available }} left</span>
                    </li>
                    @endforeach
                </ul>
            </div>
            @endif

        </div>
    </div>
</div>
@endsection
