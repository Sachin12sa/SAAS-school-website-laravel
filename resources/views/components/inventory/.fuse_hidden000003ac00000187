@props(['title', 'subtitle' => null, 'icon' => 'bi-box-seam', 'active' => null])

<x-inventory.styles />
<div class="inventory-shell">
    <div class="inventory-hero">
        <div class="inventory-title">
            <div class="inventory-icon"><i class="bi {{ $icon }}"></i></div>
            <div>
                <h3>{{ $title }}</h3>
                @if ($subtitle)
                    <p>{{ $subtitle }}</p>
                @endif
            </div>
        </div>
        @isset($actions)
            <div class="d-flex gap-2 flex-wrap">{{ $actions }}</div>
        @endisset
    </div>

    <x-alert />
    <x-inventory.tabs :active="$active" />

    {{ $slot ?? '' }}
</div>
