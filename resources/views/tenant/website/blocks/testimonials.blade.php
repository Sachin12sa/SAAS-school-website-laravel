<section class="py-20 px-6 bg-navy relative overflow-hidden">
    <div
        class="absolute top-0 right-0 -translate-y-1/2 translate-x-1/2 w-96 h-96 rounded-full border-[60px] border-gold/[0.05]">
    </div>
    <div class="max-w-7xl mx-auto relative">
        <div class="mb-12">
            <p class="section-tag text-gold-light text-xs font-semibold uppercase tracking-widest mb-2">Testimonials</p>
            <h2 class="font-display text-4xl font-bold text-white">What our community <em
                    class="italic text-gold-light">says</em></h2>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            @foreach ($items as $t)
                <div
                    class="bg-white/[0.05] border border-white/10 rounded-xl p-7 hover:bg-white/[0.08] transition-colors">
                    <div class="text-gold text-sm tracking-widest mb-4">{{ str_repeat('★', $t->rating) }}</div>
                    <p class="text-white/70 text-[15px] leading-relaxed mb-6 italic">"{{ $t->content }}"</p>
                    <div class="flex items-center gap-3">
                        <div
                            class="w-11 h-11 rounded-full bg-gold/20 border-2 border-gold/30 flex items-center justify-center font-display text-base font-bold text-gold-light">
                            {{ strtoupper(substr($t->author_name, 0, 1)) }}
                        </div>
                        <div>
                            <p class="text-sm font-semibold text-white">{{ $t->author_name }}</p>
                            @if ($t->author_title)
                                <p class="text-xs text-white/35">{{ $t->author_title }}</p>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
