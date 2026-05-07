@php
    $notice = $settings['announcement_text'] ?? null;
    $noticeLink = $settings['announcement_url'] ?? $settings['announcement_link'] ?? null;
    $showBar = (($settings['show_announcement_bar'] ?? 'disabled') === 'enabled') && !empty($notice);
@endphp

@if ($showBar)
<div id="announcement-bar"
     class="bg-gold text-navy text-center text-[13px] font-semibold px-6 py-2.5 relative flex items-center justify-center gap-3">
    {{-- Pulse dot --}}
    <span class="flex items-center gap-1.5">
        <span class="relative flex h-2 w-2">
            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-navy opacity-50"></span>
            <span class="relative inline-flex rounded-full h-2 w-2 bg-navy"></span>
        </span>
        @if ($noticeLink)
            <a href="{{ $noticeLink }}" class="hover:underline underline-offset-2">{{ $notice }}</a>
        @else
            {{ $notice }}
        @endif
    </span>

    {{-- Dismiss --}}
    <button onclick="document.getElementById('announcement-bar').style.display='none'"
            class="absolute right-4 top-1/2 -translate-y-1/2 p-1 rounded hover:bg-navy/10 transition-colors"
            aria-label="Dismiss announcement">
        <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5"
             stroke-linecap="round" viewBox="0 0 24 24">
            <path d="M18 6L6 18M6 6l12 12"/>
        </svg>
    </button>
</div>
@endif
