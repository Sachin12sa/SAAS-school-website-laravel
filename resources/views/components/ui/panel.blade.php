@props([
    'title' => null,
    'icon' => null,
    'iconClass' => 'text-primary',
    'padding' => 'p-0',
])

<div {{ $attributes->merge(['class' => 'ui-panel']) }}>
    @if ($title || isset($headerActions))
        <div class="ui-panel__header">
            <div class="ui-panel__title">
                @if ($icon)
                    <i class="bi {{ $icon }} {{ $iconClass }}"></i>
                @endif
                <span>{{ $title }}</span>
            </div>

            @isset($headerActions)
                <div class="ui-panel__actions">
                    {{ $headerActions }}
                </div>
            @endisset
        </div>
    @endif

    <div class="ui-panel__body {{ $padding }}">
        {{ $slot }}
    </div>
</div>
