{{--
    <x-ui.glass-card>
        Usage:
            <x-ui.glass-card>…content…</x-ui.glass-card>
            <x-ui.glass-card :title="'Students'" :padding="'p-6'" :dark="true">…</x-ui.glass-card>

        Props:
            title        – optional heading text above content
            padding      – Tailwind padding class (default: 'p-5')
            class        – extra classes forwarded to the card wrapper
            dark         – force dark glass regardless of dark-mode class
            noBorder     – remove the glass border
            noBlur       – remove backdrop-filter (performance tweak)
--}}
@props([
    'title' => null,
    'padding' => 'p-5',
    'dark' => false,
    'noBorder' => false,
    'noBlur' => false,
])

@php
    $base = 'relative rounded-2xl overflow-hidden transition-all duration-300';

    // Glass surface
    $surface = $dark ? 'bg-black/40 dark:bg-black/40' : 'bg-white/20 dark:bg-black/40';

    // Backdrop blur
    $blur = $noBlur ? '' : 'backdrop-blur-md';

    // Border
    $border = $noBorder ? '' : 'border border-white/20 dark:border-white/10';

    // Shadow
    $shadow = 'shadow-glass';

    $classes = implode(' ', array_filter([$base, $surface, $blur, $border, $shadow]));
@endphp

<div {{ $attributes->class([$classes]) }}>
    {{-- Subtle inner glow top-left --}}
    <div class="pointer-events-none absolute -top-12 -left-12 w-36 h-36 rounded-full bg-[#7DD3FC]/30 blur-2xl"></div>
    @if ($title)
        <div class="flex items-center gap-2 px-5 pt-5 pb-3 border-b border-white/10 dark:border-white/5">
            <span class="text-sm font-semibold text-white/90 tracking-wide uppercase">{{ $title }}</span>
        </div>
    @endif

    <div class="{{ $padding }}">
        {{ $slot }}
    </div>
</div>
