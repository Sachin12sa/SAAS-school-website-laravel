@php
    $pageTitle    = 'AI Inbox — Smart Triggers';
    $header_title = 'AI Inbox';
    $active_menu  = 'smart_triggers_inbox';
@endphp

@extends('tenant.sms.layouts.app')

@section('content')
<div class="container-fluid py-4">

    {{-- Page header --}}
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h4 class="mb-0 fw-bold">
                <i class="bi bi-inbox-fill text-primary me-2"></i>AI Inbox
                @if($pendingCount > 0)
                    <span class="badge bg-warning text-dark fs-6 ms-2">{{ $pendingCount }} pending</span>
                @endif
            </h4>
            <p class="text-muted small mb-0 mt-1">
                Review AI-drafted messages before sending. Edit freely — the AI is just your first draft.
            </p>
        </div>
        <a href="{{ route('admin.smart-triggers.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-lightning-charge-fill me-1"></i>Manage Triggers
        </a>
    </div>

    {{-- Flash messages --}}
    @foreach(['success', 'error', 'info'] as $type)
    @if(session($type))
    <div class="alert alert-{{ $type === 'error' ? 'danger' : $type }} alert-dismissible fade show py-2 mb-3" role="alert">
        {{ session($type) }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    @endif
    @endforeach

    {{-- Filters --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body py-2">
            <form method="GET" class="d-flex flex-wrap gap-2 align-items-center">
                <div class="d-flex align-items-center gap-1">
                    <label class="text-muted small mb-0 me-1">Status:</label>
                    @foreach(['pending' => 'Pending', 'sent' => 'Sent', 'dismissed' => 'Dismissed', '' => 'All'] as $val => $label)
                    <a href="{{ request()->fullUrlWithQuery(['status' => $val]) }}"
                       class="btn btn-sm {{ $filterStatus === $val ? 'btn-primary' : 'btn-outline-secondary' }}">
                        {{ $label }}
                    </a>
                    @endforeach
                </div>
                <div class="d-flex align-items-center gap-1">
                    <label class="text-muted small mb-0 me-1">Type:</label>
                    <a href="{{ request()->fullUrlWithQuery(['type' => '']) }}"
                       class="btn btn-sm {{ !$filterType ? 'btn-secondary' : 'btn-outline-secondary' }}">All</a>
                    @foreach(\App\Models\SmartTrigger::TYPES as $typeKey => $typeInfo)
                    <a href="{{ request()->fullUrlWithQuery(['type' => $typeKey]) }}"
                       class="btn btn-sm {{ $filterType === $typeKey ? 'btn-'.$typeInfo['color'] : 'btn-outline-secondary' }}">
                        <i class="bi {{ $typeInfo['icon'] }} me-1"></i>{{ $typeInfo['label'] }}
                    </a>
                    @endforeach
                </div>
            </form>
        </div>
    </div>

    @if($drafts->isEmpty())
    <div class="card border-0 shadow-sm">
        <div class="card-body text-center py-5">
            <div class="mb-3" style="font-size:3rem;">📭</div>
            <h5 class="fw-bold mb-1">Inbox is empty</h5>
            <p class="text-muted mb-0">
                @if($filterStatus === 'pending')
                    No pending drafts. The daily trigger evaluation runs at 07:00 AM.
                @else
                    No drafts match the current filter.
                @endif
            </p>
        </div>
    </div>
    @else

    {{-- Bulk send form --}}
    <form method="POST" action="{{ route('admin.smart-triggers.inbox.bulk-send') }}" id="bulkForm">
        @csrf

        @if($filterStatus === 'pending')
        <div class="d-flex justify-content-between align-items-center mb-2">
            <div>
                <input type="checkbox" id="selectAll" class="form-check-input me-2">
                <label for="selectAll" class="text-muted small">Select all on this page</label>
            </div>
            <button type="submit" class="btn btn-success btn-sm" id="bulkSendBtn" disabled
                    onclick="return confirm('Send all selected messages now?')">
                <i class="bi bi-send-fill me-1"></i>Send Selected
            </button>
        </div>
        @endif

        <div class="row g-3">
            @foreach($drafts as $draft)
            @php
                $trigger  = $draft->trigger;
                $typeInfo = \App\Models\SmartTrigger::TYPES[$trigger?->trigger_type ?? ''] ?? [];
            @endphp
            <div class="col-12">
                <div class="card border-0 shadow-sm {{ $draft->status === 'pending' ? 'border-start border-warning border-3' : '' }}"
                     style="{{ $draft->status === 'pending' ? 'border-left: 4px solid #ffc107 !important;' : '' }}">
                    <div class="card-body">
                        <div class="d-flex gap-3 align-items-start">
                            {{-- Checkbox (pending only) --}}
                            @if($draft->status === 'pending')
                            <div class="pt-1">
                                <input type="checkbox" name="draft_ids[]" value="{{ $draft->id }}"
                                       class="form-check-input draft-check" style="width:1.2em;height:1.2em;">
                            </div>
                            @endif

                            {{-- Content --}}
                            <div class="flex-grow-1">
                                <div class="d-flex flex-wrap gap-2 align-items-center mb-2">
                                    {{-- Type badge --}}
                                    <span class="badge bg-{{ $typeInfo['color'] ?? 'secondary' }}-subtle text-{{ $typeInfo['color'] ?? 'secondary' }} border border-{{ $typeInfo['color'] ?? 'secondary' }}-subtle">
                                        <i class="bi {{ $typeInfo['icon'] ?? 'bi-lightning' }} me-1"></i>{{ $typeInfo['label'] ?? $trigger?->trigger_type }}
                                    </span>
                                    {{-- Status badge --}}
                                    <span class="badge {{ $draft->statusBadgeClass() }}">{{ ucfirst($draft->status) }}</span>
                                    {{-- Trigger name --}}
                                    <span class="text-muted small">{{ $trigger?->name }}</span>
                                    {{-- Time --}}
                                    <span class="text-muted small ms-auto">{{ $draft->created_at->diffForHumans() }}</span>
                                </div>

                                {{-- Recipient --}}
                                <div class="mb-2">
                                    <span class="fw-semibold">{{ $draft->recipient_name }}</span>
                                    @if($draft->recipient_phone)
                                        <span class="text-muted small ms-2">
                                            <i class="bi bi-telephone me-1"></i>{{ $draft->recipient_phone }}
                                        </span>
                                    @else
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle ms-2 small">No phone</span>
                                    @endif
                                    @if($draft->student)
                                        <span class="text-muted small ms-2">
                                            (Student: {{ trim($draft->student->name . ' ' . ($draft->student->last_name ?? '')) }})
                                        </span>
                                    @endif
                                </div>

                                {{-- Message --}}
                                <div class="bg-light rounded p-3 mb-2" style="font-size:.9rem;line-height:1.6;">
                                    {{ $draft->drafted_message }}
                                </div>

                                {{-- Context data --}}
                                @if($draft->trigger_data)
                                <details class="mb-2">
                                    <summary class="text-muted small" style="cursor:pointer;">Why this triggered</summary>
                                    <div class="text-muted small mt-1 ps-2">
                                        @foreach($draft->trigger_data as $key => $val)
                                            <span class="me-3">
                                                <strong>{{ ucwords(str_replace('_', ' ', $key)) }}:</strong>
                                                {{ is_array($val) ? implode(', ', $val) : $val }}
                                            </span>
                                        @endforeach
                                    </div>
                                </details>
                                @endif

                                {{-- Actions --}}
                                @if($draft->status === 'pending')
                                <div class="d-flex gap-2 mt-2">
                                    {{-- Send now --}}
                                    <form method="POST" action="{{ route('admin.smart-triggers.inbox.send', $draft) }}">
                                        @csrf @method('PATCH')
                                        <button type="submit" class="btn btn-success btn-sm"
                                                {{ !$draft->recipient_phone ? 'disabled title=No phone number' : '' }}>
                                            <i class="bi bi-send-fill me-1"></i>Send Now
                                        </button>
                                    </form>
                                    {{-- Edit --}}
                                    <a href="{{ route('admin.smart-triggers.inbox.edit', $draft) }}" class="btn btn-outline-primary btn-sm">
                                        <i class="bi bi-pencil me-1"></i>Edit
                                    </a>
                                    {{-- Dismiss --}}
                                    <form method="POST" action="{{ route('admin.smart-triggers.inbox.dismiss', $draft) }}">
                                        @csrf @method('PATCH')
                                        <button type="submit" class="btn btn-outline-secondary btn-sm">
                                            <i class="bi bi-x-lg me-1"></i>Dismiss
                                        </button>
                                    </form>
                                </div>
                                @elseif($draft->status === 'sent')
                                <div class="text-success small">
                                    <i class="bi bi-check-circle-fill me-1"></i>
                                    Sent {{ $draft->sent_at?->format('d M Y H:i') }}
                                </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            @endforeach
        </div>

    </form>

    {{-- Pagination --}}
    <div class="mt-4">
        {{ $drafts->links() }}
    </div>
    @endif

</div>
@endsection

@push('scripts')
<script>
(function () {
    const selectAll  = document.getElementById('selectAll');
    const bulkBtn    = document.getElementById('bulkSendBtn');
    const checks     = () => document.querySelectorAll('.draft-check');

    if (!selectAll) return;

    selectAll.addEventListener('change', () => {
        checks().forEach(c => { c.checked = selectAll.checked; });
        updateBulkBtn();
    });

    document.addEventListener('change', e => {
        if (e.target.classList.contains('draft-check')) updateBulkBtn();
    });

    function updateBulkBtn() {
        const anyChecked = [...checks()].some(c => c.checked);
        if (bulkBtn) bulkBtn.disabled = !anyChecked;
        if (selectAll) selectAll.indeterminate = !!(
            [...checks()].some(c => c.checked) && [...checks()].some(c => !c.checked)
        );
    }
})();
</script>
@endpush
