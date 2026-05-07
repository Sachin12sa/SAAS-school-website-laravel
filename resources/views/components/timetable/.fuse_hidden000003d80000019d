@props(['title' => null, 'icon' => null])

<div {{ $attributes->merge(['class' => 'tt-card']) }}>
    @if($title)
        <div class="tt-card-header">
            @if($icon)
                <i class="bi {{ $icon }} me-1"></i>
            @endif
            {{ $title }}
        </div>
    @endif
    <div class="card-body">
        {{ $slot }}
    </div>
</div>
