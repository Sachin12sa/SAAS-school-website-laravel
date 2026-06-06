@extends('tenant.sms.layouts.app')
@section('page-title', 'Action Center')

@section('content')
<div class="container-fluid py-3">

    {{-- Header --}}
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-3">
        <div>
            <h4 class="mb-1 fw-bold"><i class="bi bi-lightning-charge-fill me-2 text-secondary"></i>Action Center</h4>
            <p class="text-muted small mb-0">Every unresolved approval, request, and exception — in one place.</p>
        </div>
        @if($totalOpen > 0)
        <div class="border rounded-3 px-4 py-2 text-center">
            <div class="fw-bold fs-4">{{ number_format($totalOpen) }}</div>
            <div class="text-muted small">Open actions</div>
        </div>
        @else
        <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2">
            <i class="bi bi-check-circle me-1"></i>All clear — nothing pending
        </span>
        @endif
    </div>

    <x-alert />

    @foreach($groups as $group => $items)
    <div class="mb-4">
        <h6 class="text-muted fw-semibold small text-uppercase letter-spacing mb-2"
            style="letter-spacing:.06em;border-bottom:1px solid var(--vs-border,#e2e8f0);padding-bottom:8px;">
            {{ $group }}
        </h6>
        <div class="row g-3">
            @foreach($items as $item)
            <div class="col-md-4">
                <a href="{{ $item['url'] }}" class="card border-0 shadow-sm text-decoration-none h-100"
                    style="transition:box-shadow .15s;">
                    <div class="card-body d-flex align-items-start gap-3 p-3">
                        <div class="rounded-2 d-flex align-items-center justify-content-center flex-shrink-0"
                            style="width:40px;height:40px;background:#f1f5f9;">
                            <i class="bi {{ $item['icon'] }} text-secondary"></i>
                        </div>
                        <div class="flex-grow-1 min-w-0">
                            <div class="d-flex align-items-center justify-content-between gap-2">
                                <div class="fw-semibold small text-dark">{{ $item['title'] }}</div>
                                @if($item['count'] > 0)
                                <span class="badge rounded-pill"
                                    style="background:#0f172a;color:#fff;font-size:.72rem;min-width:24px;">
                                    {{ $item['count'] }}
                                </span>
                                @else
                                <span class="badge rounded-pill bg-success-subtle text-success border border-success-subtle"
                                    style="font-size:.7rem;">✓</span>
                                @endif
                            </div>
                            <div class="text-muted mt-1" style="font-size:.77rem;line-height:1.4;">
                                {{ $item['description'] }}
                            </div>
                        </div>
                    </div>
                </a>
            </div>
            @endforeach
        </div>
    </div>
    @endforeach

    @if($availableQueues->isEmpty())
    <div class="text-center py-5 text-muted">
        <i class="bi bi-lightning-charge fs-2 d-block mb-2"></i>
        No action queues are available for your current plan or role.
    </div>
    @endif

    {{-- Recent activity panels --}}
    <div class="row g-3 mt-1">
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-transparent border-bottom py-2 d-flex align-items-center gap-2">
                    <i class="bi bi-shield-check text-primary small"></i>
                    <span class="fw-semibold small">Latest Finance Requests</span>
                </div>
                <div class="list-group list-group-flush">
                    @forelse($recentFinance as $row)
                    <div class="list-group-item py-2 px-3">
                        <div class="fw-semibold small">{{ $row->title }}</div>
                        <div class="text-muted" style="font-size:.76rem;">
                            {{ $row->requester?->name ?? 'System' }}
                            · Rs. {{ number_format((float) $row->amount, 2) }}
                        </div>
                    </div>
                    @empty
                    <div class="list-group-item text-muted small text-center py-3">No pending requests</div>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-transparent border-bottom py-2 d-flex align-items-center gap-2">
                    <i class="bi bi-person-plus-fill text-success small"></i>
                    <span class="fw-semibold small">Latest Online Admissions</span>
                </div>
                <div class="list-group list-group-flush">
                    @forelse($recentAdmissions as $row)
                    <div class="list-group-item py-2 px-3">
                        <div class="fw-semibold small">{{ $row->student_name }}</div>
                        <div class="text-muted" style="font-size:.76rem;">
                            {{ $row->parent_name }} · {{ $row->applying_for_class }}
                        </div>
                    </div>
                    @empty
                    <div class="list-group-item text-muted small text-center py-3">No pending admissions</div>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-transparent border-bottom py-2 d-flex align-items-center gap-2">
                    <i class="bi bi-chat-left-text-fill text-warning small"></i>
                    <span class="fw-semibold small">Latest Open Complaints</span>
                </div>
                <div class="list-group list-group-flush">
                    @forelse($recentComplaints as $row)
                    <div class="list-group-item py-2 px-3">
                        <div class="fw-semibold small">{{ $row->complainant_name }}</div>
                        <div class="text-muted" style="font-size:.76rem;">
                            {{ $row->type?->name ?? 'Complaint' }} · {{ ucfirst($row->status) }}
                        </div>
                    </div>
                    @empty
                    <div class="list-group-item text-muted small text-center py-3">No open complaints</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    {{-- Locked queues --}}
    @if($lockedQueues->isNotEmpty())
    <div class="mt-4">
        <h6 class="text-muted fw-semibold small text-uppercase mb-2" style="letter-spacing:.06em;">
            Locked — upgrade to unlock
        </h6>
        <div class="row g-2">
            @foreach($lockedQueues as $item)
            <div class="col-md-4">
                <div class="border rounded-3 p-3 d-flex gap-2 align-items-center" style="opacity:.55;">
                    <i class="bi bi-lock-fill text-muted"></i>
                    <div>
                        <div class="fw-semibold small">{{ $item['title'] }}</div>
                        <div class="text-muted" style="font-size:.75rem;">{{ $item['locked_reason'] }}</div>
                    </div>
                </div>
            </div>
            @endforeach
        </div>
    </div>
    @endif

</div>
@endsection
