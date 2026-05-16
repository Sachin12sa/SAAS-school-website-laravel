@extends('tenant.sms.layouts.app')
@php $header_title = 'Renew Book Issue'; @endphp

@section('content')
<div class="app-content-header">
    <div class="container-fluid">
        <x-page-header title="Renew Book" :breadcrumbs="[
            ['label' => 'Issues', 'url' => url('admin/library/issue/list')],
            ['label' => 'Renew Book', 'url' => '#'],
        ]" />
    </div>
</div>

<div class="app-content">
    <div class="container-fluid">
        <div class="row justify-content-center">
            <div class="col-lg-6">
                <x-alert />

                {{-- Current issue info --}}
                <div class="card border-0 shadow-sm rounded-4 mb-4">
                    <div class="card-header bg-white border-0 pt-4 pb-2 px-4">
                        <h6 class="fw-bold mb-0 text-dark">
                            <i class="bi bi-book-half text-primary me-2"></i>Current Issue Details
                        </h6>
                    </div>
                    <div class="card-body px-4 pb-4">
                        <div class="row g-3">
                            <div class="col-sm-6">
                                <div class="text-muted small mb-1">Book</div>
                                <div class="fw-semibold">{{ $issue->book->title }}</div>
                                <div class="text-muted small">{{ $issue->book->author }}</div>
                            </div>
                            <div class="col-sm-6">
                                <div class="text-muted small mb-1">Member</div>
                                <div class="fw-semibold">{{ $issue->member->name }} {{ $issue->member->last_name }}</div>
                                <span class="badge {{ $issue->member->user_type == 2 ? 'bg-info bg-opacity-10 text-info' : 'bg-success bg-opacity-10 text-success' }}" style="font-size:.7rem">
                                    {{ $issue->member->user_type == 2 ? 'Teacher' : 'Student' }}
                                </span>
                            </div>
                            <div class="col-sm-4">
                                <div class="text-muted small mb-1">Issue Date</div>
                                <div class="fw-semibold">{{ \Carbon\Carbon::parse($issue->issue_date)->format('d M Y') }}</div>
                            </div>
                            <div class="col-sm-4">
                                <div class="text-muted small mb-1">Current Due</div>
                                <div class="fw-semibold {{ $issue->status=='overdue' ? 'text-danger' : '' }}">
                                    {{ \Carbon\Carbon::parse($issue->due_date)->format('d M Y') }}
                                </div>
                            </div>
                            <div class="col-sm-4">
                                <div class="text-muted small mb-1">Status</div>
                                @if($issue->status=='issued')
                                    <span class="badge bg-success bg-opacity-10 text-success">Issued</span>
                                @else
                                    <span class="badge bg-danger bg-opacity-10 text-danger">Overdue</span>
                                @endif
                            </div>
                        </div>

                        @if($issue->status === 'overdue')
                        <div class="alert alert-warning border-0 mt-3 mb-0 py-2 px-3 d-flex align-items-center gap-2" style="font-size:.85rem">
                            <i class="bi bi-exclamation-triangle-fill"></i>
                            <span>This book is <strong>overdue</strong>. Renewing will reset status to <em>Issued</em> with the new due date.</span>
                        </div>
                        @endif
                    </div>
                </div>

                {{-- Renew form --}}
                <div class="card border-0 shadow-sm rounded-4">
                    <div class="card-header bg-white border-0 pt-4 pb-2 px-4">
                        <h6 class="fw-bold mb-0 text-dark">
                            <i class="bi bi-arrow-clockwise text-primary me-2"></i>Extend Due Date
                        </h6>
                    </div>
                    <div class="card-body px-4 pb-4">
                        <form action="{{ url('admin/library/issue/renew/'.$issue->id) }}" method="POST">
                            @csrf

                            <div class="mb-4">
                                <label class="form-label fw-semibold small">
                                    <i class="bi bi-calendar-check me-1 text-primary"></i>New Due Date <span class="text-danger">*</span>
                                </label>
                                <input type="date" name="new_due_date"
                                       class="form-control @error('new_due_date') is-invalid @enderror"
                                       value="{{ old('new_due_date', \Carbon\Carbon::parse($issue->due_date)->addDays(14)->toDateString()) }}"
                                       min="{{ now()->addDay()->toDateString() }}" required>
                                @error('new_due_date')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <div class="form-text">Default: 14 days from current due date.</div>
                            </div>

                            <div class="mb-4">
                                <label class="form-label fw-semibold small">Note (optional)</label>
                                <input type="text" name="note" class="form-control"
                                       value="{{ old('note', $issue->note) }}"
                                       placeholder="Reason for renewal">
                            </div>

                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-primary px-4">
                                    <i class="bi bi-arrow-clockwise me-2"></i>Renew Book
                                </button>
                                <a href="{{ url('admin/library/issue/list') }}" class="btn btn-outline-secondary px-4">Cancel</a>
                            </div>
                        </form>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>
@endsection
