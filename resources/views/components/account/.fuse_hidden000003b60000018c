@props([
    'title' => null,
    'icon' => null,
    'accent' => '#0d9488',
    'class' => '',
    'bodyClass' => '',
    'as' => 'div',
])

<{{ $as }} {{ $attributes->merge(['class' => trim('account-panel ' . $class)]) }}>
    @if ($title || $icon)
        <div class="account-panel-head">
            @if ($icon)
                <i class="bi {{ $icon }}" style="color: {{ $accent }};"></i>
            @endif
            {{ $title }}
        </div>
    @endif

    <div class="{{ trim('account-panel-body ' . $bodyClass) }}">
        {{ $slot }}
    </div>
</{{ $as }}>
