@extends('tenant.sms.layouts.app')

@section('content')
<div class="container-fluid py-3">
    <div class="d-flex align-items-center justify-content-between mb-2">
        <h4 class="mb-0 fw-semibold"><i class="bi bi-robot me-2"></i>AI Action Approvals</h4>
    </div>
    <p class="text-muted small mb-3">Actions the AI has proposed. Nothing is applied to your school until you approve it.</p>

    @if (session('success'))
        <div class="alert alert-success py-2">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger py-2">{{ session('error') }}</div>
    @endif

    @forelse ($drafts as $draft)
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap">
                    <div>
                        <span class="badge bg-primary bg-opacity-10 text-primary mb-1">{{ $draft->tool }}</span>
                        <div class="fw-semibold">{{ $draft->summary }}</div>
                        <div class="small text-muted mt-1">
                            Proposed {{ $draft->created_at?->diffForHumans() }}
                            @if ($draft->requester) · for {{ $draft->requester->name }} @endif
                        </div>
                        @if (!empty($draft->arguments))
                            <ul class="small text-muted mt-2 mb-0 ps-3">
                                @foreach ($draft->arguments as $key => $value)
                                    <li><strong>{{ $key }}:</strong> {{ is_scalar($value) ? $value : json_encode($value) }}</li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                    <div class="d-flex gap-2 flex-shrink-0">
                        <form method="POST" action="{{ route('admin.ai.action-drafts.approve', $draft->id) }}">
                            @csrf
                            <button class="btn btn-sm btn-success"><i class="bi bi-check-lg me-1"></i>Approve</button>
                        </form>
                        <form method="POST" action="{{ route('admin.ai.action-drafts.reject', $draft->id) }}">
                            @csrf
                            <button class="btn btn-sm btn-outline-danger"><i class="bi bi-x-lg me-1"></i>Reject</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    @empty
        <div class="text-center text-muted py-5">
            <i class="bi bi-inbox fs-1 d-block mb-2"></i>
            No pending AI actions — you're all caught up.
        </div>
    @endforelse

    {{ $drafts->links() }}
</div>
@endsection
