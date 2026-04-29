@props(['title', 'icon' => null, 'padding' => 'p-0'])

<div {{ $attributes->merge(['class' => 'inventory-panel mb-4']) }}>
    <div class="inventory-panel__header">
        <div class="d-flex align-items-center gap-2">
            @if ($icon)
                <i class="bi {{ $icon }}" style="color:var(--inv-accent)"></i>
            @endif
            <span>{{ $title }}</span>
        </div>
        @isset($headerActions)
            <div>{{ $headerActions }}</div>
        @endisset
    </div>
    <div class="inventory-panel__body {{ $padding }}">
        {{ $slot }}
    </div>
</div>
