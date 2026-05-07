@props([
    'title',
    'subtitle' => null,
    'icon' => 'bi-patch-check',
])

<main class="app-main ops-page">
    <x-operations.styles />

    <div class="ops-hero">
        <div class="container-fluid">
            <div class="d-flex align-items-center justify-content-between gap-3 flex-wrap">
                <div class="d-flex align-items-center gap-3">
                    <div class="ops-icon">
                        <i class="bi {{ $icon }}"></i>
                    </div>
                    <div>
                        <h3 class="ops-title mb-1">{{ $title }}</h3>
                        @if ($subtitle)
                            <div class="ops-subtitle">{{ $subtitle }}</div>
                        @endif
                    </div>
                </div>

                @if (isset($actions))
                    <div class="d-flex gap-2 flex-wrap">
                        {{ $actions }}
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div class="app-content">
        <div class="container-fluid">
            <x-alert />
            {{ $slot ?? '' }}
        </div>
    </div>
</main>
