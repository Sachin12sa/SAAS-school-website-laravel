@php
    $ctaTitle = isset($block) ? $block->title ?? 'Ready to join our family?' : 'Ready to join our family?';
    $ctaContent = isset($block)
        ? $block->content ?? 'Admissions are now open. Apply in minutes.'
        : 'Admissions are now open. Apply in minutes.';
@endphp

<div class="bg-gold py-20 px-6 text-center">
    <div class="max-w-2xl mx-auto">
        <h2 class="font-display text-4xl font-bold text-navy mb-4">{{ $ctaTitle }}</h2>
        <p class="text-navy/65 text-lg mb-8">{{ $ctaContent }}</p>
        <a href="{{ route('admissions') }}"
            class="inline-flex items-center gap-2 px-9 py-4 bg-navy text-white rounded-lg text-base
              font-semibold hover:bg-navy-mid hover:-translate-y-0.5 hover:shadow-xl transition-all">
            Start your application →
        </a>
    </div>
</div>
