@props([
    'title',
    'subtitle' => null,
    'icon' => 'bi-calendar3-week-fill',
    'actionUrl' => null,
    'actionText' => null,
    'actionIcon' => 'bi-arrow-right',
])

<div class="app-content-header">
    <div class="container-fluid">
        <div class="tt-page-head d-flex align-items-center justify-content-between mb-3">
            <div class="d-flex align-items-center gap-3">
                <span class="tt-icon"><i class="bi {{ $icon }}"></i></span>
                <div>
                    <h4 class="mb-0 fw-semibold">{{ $title }}</h4>
                    @if($subtitle)
                        <span class="text-muted small">{{ $subtitle }}</span>
                    @endif
                </div>
            </div>
            @if($actionUrl && $actionText)
                <a href="{{ $actionUrl }}" class="btn btn-outline-primary btn-tt-outline">
                    <i class="bi {{ $actionIcon }} me-1"></i>{{ $actionText }}
                </a>
            @endif
        </div>
    </div>
</div>
