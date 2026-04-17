@php
    $cta        = $cta        ?? [];
    $ctaTitle   = $cta['cta_title']   ?? (isset($block) ? ($block->title   ?? 'Ready to join our family?') : 'Ready to join our family?');
    $ctaBtnText = $cta['button_text'] ?? 'Start your application';
    $ctaBtnUrl  = !empty($cta['button_url']) ? url($cta['button_url']) : route('admissions');
@endphp

<div class="bg-gold py-20 px-6 text-center">
    <div class="max-w-2xl mx-auto">
        <h2 class="font-display text-4xl font-bold text-navy mb-4">{{ $ctaTitle }}</h2>
        <a href="{{ $ctaBtnUrl }}"
            class="inline-flex items-center gap-2 px-9 py-4 bg-navy text-white rounded-lg text-base
              font-semibold hover:bg-navy-mid hover:-translate-y-0.5 hover:shadow-xl transition-all">
            {{ $ctaBtnText }} →
        </a>
    </div>
</div>
