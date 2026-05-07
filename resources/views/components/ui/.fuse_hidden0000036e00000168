{{--
    <x-ui.button>
        Usage:
            <x-ui.button>Save</x-ui.button>
            <x-ui.button variant="outline" href="/admin/students">View All</x-ui.button>
            <x-ui.button variant="danger" type="submit">Delete</x-ui.button>
            <x-ui.button :loading="true">Saving…</x-ui.button>

        Props:
            variant  – 'primary' (default) | 'secondary' | 'outline' | 'ghost' | 'danger'
            size     – 'sm' | 'md' (default) | 'lg'
            href     – if set, renders as <a> tag
            type     – button type attribute (default: 'button')
            disabled – boolean
            loading  – boolean, shows a spinner
            icon     – Bootstrap icon class e.g. 'bi-plus-circle'  (prepended)
--}}
@props([
    'variant'  => 'primary',
    'size'     => 'md',
    'href'     => null,
    'type'     => 'button',
    'disabled' => false,
    'loading'  => false,
    'icon'     => null,
])

@php
    // ── Size tokens ───────────────────────────────────────────────────────
    $sizeClasses = match($size) {
        'sm'  => 'px-3 py-1.5 text-xs gap-1.5',
        'lg'  => 'px-6 py-3   text-base gap-2.5',
        default => 'px-4 py-2 text-sm gap-2',
    };

    // ── Variant tokens ────────────────────────────────────────────────────
    $variantClasses = match($variant) {
        'secondary' => 'bg-brand-indigo-800/70 hover:bg-brand-indigo-800 text-white border border-brand-indigo-600/50 shadow-glow-indigo/30',
        'outline'   => 'bg-transparent border border-white/30 text-white/90 hover:bg-white/10 hover:border-white/50',
        'ghost'     => 'bg-transparent text-white/80 hover:bg-white/10',
        'danger'    => 'bg-red-600/80 hover:bg-red-600 text-white border border-red-500/40',
        default     => 'text-white border border-transparent shadow-glow-teal/40', // primary — gradient applied via style
    };

    $base = implode(' ', [
        'inline-flex items-center justify-center font-semibold rounded-xl',
        'transition-all duration-200 ease-out',
        'focus:outline-none focus:ring-2 focus:ring-brand-cyan-400/60 focus:ring-offset-1 focus:ring-offset-transparent',
        'active:scale-[0.97]',
        $sizeClasses,
        $variantClasses,
        ($disabled || $loading) ? 'opacity-60 cursor-not-allowed pointer-events-none' : 'cursor-pointer hover:-translate-y-px hover:shadow-lg',
    ]);

    // Primary gets the teal→cyan gradient as inline style so it works without Tailwind JIT
    $inlineStyle = $variant === 'primary'
        ? 'background: linear-gradient(135deg, #0D9488 0%, #06B6D4 100%);'
        : '';

    $tag = $href ? 'a' : 'button';
@endphp

<{{ $tag }}
    @if($href) href="{{ $href }}" @endif
    @if(!$href) type="{{ $type }}" @endif
    @if($disabled || $loading) disabled @endif
    style="{{ $inlineStyle }}"
    {{ $attributes->class([$base]) }}
>
    {{-- Spinner --}}
    @if($loading)
        <svg class="animate-spin shrink-0 {{ $size === 'sm' ? 'w-3 h-3' : 'w-4 h-4' }}"
             fill="none" viewBox="0 0 24 24">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
            <path class="opacity-75" fill="currentColor"
                  d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
        </svg>
    @elseif($icon)
        <i class="bi {{ $icon }} shrink-0 {{ $size === 'sm' ? 'text-xs' : 'text-sm' }}"></i>
    @endif

    <span>{{ $slot }}</span>
</{{ $tag }}>
