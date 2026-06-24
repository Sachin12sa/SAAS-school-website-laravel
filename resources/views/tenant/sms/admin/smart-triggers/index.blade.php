@php
    $pageTitle    = 'Smart Triggers';
    $header_title = 'Smart Triggers';
    $active_menu  = 'smart_triggers';
@endphp

@extends('tenant.sms.layouts.app')

@section('content')
<div class="container-fluid py-4">

    {{-- Page header --}}
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h4 class="mb-0 fw-bold">
                <i class="bi bi-lightning-charge-fill text-warning me-2"></i>Smart Triggers
            </h4>
            <p class="text-muted small mb-0 mt-1">
                Set rules that auto-draft personalised messages when attendance, absence or fee thresholds are breached.
                Drafts land in your <strong>AI Inbox</strong> for review before sending.
            </p>
        </div>
        <div class="d-flex gap-2">
            @if($totalPending > 0)
            <a href="{{ route('admin.smart-triggers.inbox.index') }}" class="btn btn-warning">
                <i class="bi bi-inbox-fill me-1"></i>AI Inbox
                <span class="badge bg-danger ms-1">{{ $totalPending }}</span>
            </a>
            @else
            <a href="{{ route('admin.smart-triggers.inbox.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-inbox-fill me-1"></i>AI Inbox
            </a>
            @endif
            <form method="POST" action="{{ route('admin.smart-triggers.load-defaults') }}" class="m-0">
                @csrf
                <button type="submit" class="btn btn-outline-primary" title="Add the recommended starter triggers (editable)">
                    <i class="bi bi-stars me-1"></i>Load Recommended
                </button>
            </form>
            <a href="{{ route('admin.smart-triggers.create') }}" class="btn btn-primary">
                <i class="bi bi-plus-lg me-1"></i>New Trigger
            </a>
        </div>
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

    @if($triggers->isEmpty())
    {{-- Empty state --}}
    <div class="card border-0 shadow-sm">
        <div class="card-body text-center py-5">
            <div class="mb-3" style="font-size:3rem;">⚡</div>
            <h5 class="fw-bold mb-1">No Smart Triggers yet</h5>
            <p class="text-muted mb-4">
                Load a set of <strong>recommended triggers</strong> to start instantly — absence,
                fees, low attendance, exam results, birthdays and library.<br>
                Everything is fully editable: change thresholds, tone, channel, or turn any off.
            </p>
            <div class="d-flex gap-2 justify-content-center">
                <form method="POST" action="{{ route('admin.smart-triggers.load-defaults') }}" class="m-0">
                    @csrf
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-stars me-1"></i>Load Recommended Triggers
                    </button>
                </form>
                <a href="{{ route('admin.smart-triggers.create') }}" class="btn btn-outline-secondary">
                    <i class="bi bi-plus-lg me-1"></i>Create Your Own
                </a>
            </div>
        </div>
    </div>
    @else
    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">Trigger</th>
                            <th>Type</th>
                            <th>Condition</th>
                            <th>Channel</th>
                            <th>Tone</th>
                            <th>Status</th>
                            <th>Drafts</th>
                            <th class="pe-3 text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($triggers as $trigger)
                        @php
                            $typeInfo = \App\Models\SmartTrigger::TYPES[$trigger->trigger_type] ?? [];
                            $unit     = $typeInfo['condition_unit'] ?? '';
                        @endphp
                        <tr>
                            <td class="ps-3">
                                <div class="fw-semibold">{{ $trigger->name }}</div>
                                <div class="text-muted small">{{ $typeInfo['description'] ?? '' }}</div>
                            </td>
                            <td>
                                <span class="badge bg-{{ $trigger->typeColor() }}-subtle text-{{ $trigger->typeColor() }} border border-{{ $trigger->typeColor() }}-subtle">
                                    <i class="bi {{ $trigger->typeIcon() }} me-1"></i>{{ $trigger->typeLabel() }}
                                </span>
                            </td>
                            <td>
                                <span class="fw-semibold">{{ $trigger->conditionValue() }}{{ $unit }}</span>
                            </td>
                            <td>
                                @php $ch = \App\Models\SmartTrigger::CHANNELS[$trigger->message_channel] ?? $trigger->message_channel; @endphp
                                <span class="text-muted small">{{ $ch }}</span>
                            </td>
                            <td>
                                <span class="text-capitalize text-muted small">{{ $trigger->message_tone }}</span>
                            </td>
                            <td>
                                <form method="POST" action="{{ route('admin.smart-triggers.toggle', $trigger) }}" class="d-inline">
                                    @csrf @method('PATCH')
                                    <button type="submit"
                                        class="btn btn-sm {{ $trigger->is_active ? 'btn-success' : 'btn-outline-secondary' }}"
                                        title="{{ $trigger->is_active ? 'Active — click to deactivate' : 'Inactive — click to activate' }}">
                                        <i class="bi {{ $trigger->is_active ? 'bi-toggle-on' : 'bi-toggle-off' }}"></i>
                                        {{ $trigger->is_active ? 'Active' : 'Inactive' }}
                                    </button>
                                </form>
                            </td>
                            <td>
                                @if($trigger->pending_count > 0)
                                    <a href="{{ route('admin.smart-triggers.inbox.index') }}" class="badge bg-warning text-dark text-decoration-none">
                                        {{ $trigger->pending_count }} pending
                                    </a>
                                @else
                                    <span class="text-muted small">—</span>
                                @endif
                            </td>
                            <td class="pe-3 text-end">
                                <a href="{{ route('admin.smart-triggers.edit', $trigger) }}" class="btn btn-sm btn-outline-primary me-1">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <form method="POST" action="{{ route('admin.smart-triggers.destroy', $trigger) }}" class="d-inline"
                                      onsubmit="return confirm('Delete this trigger? All pending drafts will also be deleted.')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Info cards --}}
    <div class="row mt-4 g-3">
        @foreach(\App\Models\SmartTrigger::TYPES as $type => $info)
        <div class="col-md-4">
            <div class="card border-0 bg-light h-100">
                <div class="card-body">
                    <h6 class="fw-bold mb-1">
                        <i class="bi {{ $info['icon'] }} text-{{ $info['color'] }} me-1"></i>{{ $info['label'] }}
                    </h6>
                    <p class="text-muted small mb-0">{{ $info['description'] }}</p>
                </div>
            </div>
        </div>
        @endforeach
    </div>
    @endif

</div>
@endsection
