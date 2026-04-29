@php
    $faq   = $faq ?? [];
    $title = $faq['title']       ?? (isset($block) ? $block->title   ?? 'Frequently Asked Questions' : 'Frequently Asked Questions');
    $desc  = $faq['description'] ?? (isset($block) ? $block->content ?? '' : '');
    $bgClr = $faq['bg_color']    ?? '#ffffff';

    use App\Models\CmsFaq;
    $faqItems = class_exists(CmsFaq::class)
        ? CmsFaq::where('tenant_id', tenant('id'))->where('status', 1)->orderBy('sort_order')->get()
        : collect([]);

    // Fallback static items if no DB records
    if ($faqItems->isEmpty()) {
        $faqItems = collect([
            (object)['question' => 'What is the admission process?',     'answer' => 'Visit our admissions page and fill out the online application form. Our team will review your application and contact you within 3-5 working days.'],
            (object)['question' => 'What grades / classes do you offer?','answer' => 'We offer classes from Nursery through Grade 12 (SEE & +2 levels).'],
            (object)['question' => 'What is the medium of instruction?', 'answer' => 'The primary medium of instruction is English. Nepali language and culture are also integral parts of our curriculum.'],
            (object)['question' => 'Are there scholarship opportunities?','answer' => 'Yes, we offer merit-based and need-based scholarships. Contact our admission office for eligibility criteria and application details.'],
            (object)['question' => 'What extracurricular activities are available?', 'answer' => 'We offer sports, music, arts, debate, coding club, science competitions, community service, and many more activities.'],
        ]);
    }
@endphp

<section class="py-24 px-6" style="background:{{ $bgClr }}">
    <div class="max-w-4xl mx-auto">

        {{-- Header --}}
        <div class="text-center mb-14" data-animate>
            <p class="section-tag text-gold text-xs font-semibold uppercase tracking-widest mb-3">FAQ</p>
            <h2 class="font-display text-4xl font-bold text-navy">{{ $title }}</h2>
            @if ($desc)
                <p class="mt-4 text-gray-500 text-lg leading-relaxed max-w-2xl mx-auto">{{ $desc }}</p>
            @endif
        </div>

        {{-- Accordion --}}
        <div class="space-y-3" id="faq-accordion">
            @foreach ($faqItems as $idx => $item)
                <div data-animate data-animate-delay="{{ min($idx * 60, 400) }}"
                     class="faq-item border border-gray-200 rounded-2xl overflow-hidden bg-white
                            hover:border-navy/20 transition-colors duration-150">
                    <button class="faq-trigger w-full flex items-center justify-between gap-4 p-6 text-left
                                   focus:outline-none focus-visible:ring-2 focus-visible:ring-navy/30 focus-visible:ring-inset"
                            aria-expanded="false">
                        <span class="font-semibold text-navy text-[15px] leading-snug pr-2">{{ $item->question }}</span>
                        <span class="faq-icon flex-shrink-0 w-8 h-8 rounded-xl bg-navy/[0.06] flex items-center justify-center
                                     text-navy transition-all duration-200">
                            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.5"
                                 stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"
                                 class="faq-chevron transition-transform duration-200">
                                <polyline points="6 9 12 15 18 9"/>
                            </svg>
                        </span>
                    </button>
                    <div class="faq-body overflow-hidden max-h-0 transition-all duration-300"
                         style="transition-timing-function: cubic-bezier(0.23,1,0.32,1)">
                        <div class="px-6 pb-6">
                            <div class="h-px w-full bg-gray-100 mb-4"></div>
                            <p class="text-gray-600 text-[15px] leading-relaxed">{{ $item->answer }}</p>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Still have questions --}}
        <div class="mt-12 text-center p-8 rounded-2xl bg-navy/[0.04] border border-navy/[0.08]" data-animate>
            <p class="text-navy font-semibold text-[17px] mb-2">Still have questions?</p>
            <p class="text-gray-500 text-sm mb-5">We're happy to help. Reach out to us anytime.</p>
            <a href="{{ route('contact') }}"
               class="inline-flex items-center gap-2 px-7 py-3.5 bg-navy text-white rounded-xl text-sm font-semibold
                      hover:bg-navy-mid hover:-translate-y-0.5 hover:shadow-lg transition-all duration-150 active:scale-[0.97]">
                Contact us
                <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                    <path d="M5 12h14M12 5l7 7-7 7"/>
                </svg>
            </a>
        </div>
    </div>
</section>

@push('scripts')
<script>
(function () {
    var triggers = document.querySelectorAll('.faq-trigger');
    triggers.forEach(function (btn) {
        btn.addEventListener('click', function () {
            var item    = btn.closest('.faq-item');
            var body    = item.querySelector('.faq-body');
            var chevron = item.querySelector('.faq-chevron');
            var icon    = item.querySelector('.faq-icon');
            var isOpen  = btn.getAttribute('aria-expanded') === 'true';

            // Close all others
            triggers.forEach(function (other) {
                if (other === btn) return;
                var oItem    = other.closest('.faq-item');
                var oBody    = oItem.querySelector('.faq-body');
                var oChevron = oItem.querySelector('.faq-chevron');
                var oIcon    = oItem.querySelector('.faq-icon');
                other.setAttribute('aria-expanded', 'false');
                oBody.style.maxHeight = '0';
                oChevron.style.transform = 'rotate(0deg)';
                oIcon.classList.remove('bg-navy', 'text-white');
                oIcon.classList.add('bg-navy/[0.06]', 'text-navy');
            });

            if (isOpen) {
                btn.setAttribute('aria-expanded', 'false');
                body.style.maxHeight = '0';
                chevron.style.transform = 'rotate(0deg)';
                icon.classList.remove('bg-navy', 'text-white');
                icon.classList.add('bg-navy/[0.06]', 'text-navy');
            } else {
                btn.setAttribute('aria-expanded', 'true');
                body.style.maxHeight = body.scrollHeight + 'px';
                chevron.style.transform = 'rotate(180deg)';
                icon.classList.add('bg-navy', 'text-white');
                icon.classList.remove('bg-navy/[0.06]', 'text-navy');
            }
        });
    });
})();
</script>
@endpush
