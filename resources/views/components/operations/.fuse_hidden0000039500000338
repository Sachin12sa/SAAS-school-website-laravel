@props([
    'title' => null,
    'icon' => null,
    'padding' => 'p-0',
])

<div {{ $attributes->merge(['class' => 'ops-panel mb-4']) }}>
    @if ($title || isset($headerActions))
        <div class="ops-panel__header px-4 py-3 d-flex align-items-center justify-content-between gap-3 flex-wrap">
            <div class="d-flex align-items-center gap-2">
                @if ($icon)
                    <i class="bi {{ $icon }} text-success"></i>
                @endif
                <span>{{ $title }}</span>
            </div>
            @if (isset($headerActions))
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    {{ $headerActions }}
                </div>
            @endif
        </div>
    @endif

    <div class="ops-panel__body {{ $padding }}">
        {{ $slot ?? '' }}
    </div>
</div>
