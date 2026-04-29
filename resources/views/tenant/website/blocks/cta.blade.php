@php
    $cta        = $cta ?? [];
    $ctaTitle   = $cta['cta_title']   ?? (isset($block) ? ($block->title ?? 'Ready to join our family?') : 'Ready to join our family?');
    $ctaSubtext = $cta['description'] ?? (isset($block) ? ($block->content ?? '') : '');
    $ctaBtnText = $cta['button_text'] ?? 'Start your application';
    $ctaBtnUrl  = !empty($cta['button_url']) ? url($cta['button_url']) : route('admissions');
@endphp

<section class="relative overflow-hidden bg-gold py-24 px-6">
    {{-- Pattern overlay --}}
    <div class="absolute inset-0 opacity-[0.07]"
         style="background-image:repeating-linear-gradient(45deg,rgba(13,37,69,1) 0,rgba(13,37,69,1) 1px,transparent 0,transparent 50%);background-size:16px 16px">
    </div>
    {{-- Decorative circles --}}
    <div class="absolute -left-16 -top-16 w-64 h-64 rounded-full bg-navy/[0.08] pointer-events-none"></div>
    <div class="absolute -right-16 -bottom-16 w-80 h-80 rounded-full bg-navy/[0.06] pointer-events-none"></div>

    <div class="relative max-w-3xl mx-auto text-center" data-animate>
        {{-- Badge --}}
        <div class="inline-flex items-center gap-2 mb-5 px-4 py-2 rounded-full bg-navy/10 border border-navy/15 text-navy/70 text-xs font-semibold uppercase tracking-widest">
            <svg width="12" height="12" fill="currentColor" viewBox="0 0 20 20">
                <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
            </svg>
            Admissions {{ date('Y') }}–{{ date('y', strtotime('+1 year')) }}
        </div>

        <h2 class="font-display text-4xl lg:text-5xl font-bold text-navy mb-4 leading-tight">
            {{ $ctaTitle }}
        </h2>

        @if ($ctaSubtext)
            <p class="text-navy/60 text-lg mb-8 max-w-xl mx-auto">{{ $ctaSubtext }}</p>
        @else
            <p class="text-navy/60 text-lg mb-8 max-w-xl mx-auto">
                Join our growing community of learners. Secure your child's future today.
            </p>
        @endif

        <div class="flex flex-col sm:flex-row gap-4 justify-center">
            <a href="{{ $ctaBtnUrl }}"
               class="inline-flex items-center justify-center gap-2 px-10 py-4 bg-navy text-white rounded-xl text-[15px]
                      font-semibold hover:bg-navy-mid hover:-translate-y-0.5 hover:shadow-2xl
                      transition-all duration-150 active:scale-[0.97]">
                {{ $ctaBtnText }}
                <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.5"
                     stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                    <path d="M5 12h14M12 5l7 7-7 7"/>
                </svg>
            </a>
            <a href="{{ route('contact') }}"
               class="inline-flex items-center justify-center gap-2 px-8 py-4 border-2 border-navy/30 text-navy
                      rounded-xl text-[15px] font-semibold hover:border-navy hover:bg-navy/5
                      transition-all duration-150 active:scale-[0.97]">
                <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"
                     stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                    <path d="M22 16.92v3a2 2 0 01-2.18 2 19.79 19.79 0 01-8.63-3.07A19.5 19.5 0 013.07 8.63 19.79 19.79 0 01.06 3a2 2 0 012-2.18h3a2 2 0 012 1.72 12.84 12.84 0 00.7 2.81 2 2 0 01-.45 2.11L6.91 8.91a16 16 0 006.18 6.18l1.27-1.27a2 2 0 012.11-.45 12.84 12.84 0 002.81.7A2 2 0 0122 16.92z"/>
                </svg>
                Contact us
            </a>
        </div>
    </div>
</section>
