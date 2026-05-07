@php
    $svc   = $svc ?? [];
    $title = $svc['title']            ?? (isset($block) ? $block->title   ?? 'Why Choose Us' : 'Why Choose Us');
    $desc  = $svc['description']      ?? (isset($block) ? $block->content ?? '' : '');
    $bgClr = $svc['bg_color']         ?? '#f9fafb';
    $ttClr = $svc['title_text_color'] ?? '#0d2545';

    use App\Models\CmsService;
    $serviceItems = CmsService::where('tenant_id', tenant('id'))->orderBy('sort_order')->take(6)->get();

    $delays = [0, 100, 200, 300, 400, 500];
@endphp

<section class="py-24 px-6" style="background:{{ $bgClr }}">
    <div class="max-w-7xl mx-auto">

        {{-- Section header --}}
        <div class="text-center mb-16" data-animate>
            <p class="section-tag text-gold text-xs font-semibold uppercase tracking-widest mb-3 inline-flex">
                Our Advantages
            </p>
            <h2 class="font-display text-4xl lg:text-5xl font-bold mt-1" style="color:{{ $ttClr }}">
                {{ $title }}
            </h2>
            @if ($desc)
                <p class="mt-4 max-w-2xl mx-auto text-gray-500 text-lg leading-relaxed">{{ $desc }}</p>
            @endif
        </div>

        @if ($serviceItems->count())
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach ($serviceItems as $idx => $service)
                    <div data-animate data-animate-delay="{{ $delays[$idx % 6] ?? 0 }}"
                         class="bg-white border border-gray-100 rounded-2xl p-7 group
                                hover:-translate-y-1.5 hover:shadow-2xl hover:border-navy/10
                                transition-all duration-300">

                        {{-- Icon --}}
                        <div class="w-14 h-14 rounded-xl bg-navy/[0.06] flex items-center justify-center mb-5
                                    group-hover:bg-navy transition-colors duration-250">
                            @if (!empty($service->icon))
                                <i class="{{ $service->icon }} text-2xl text-navy group-hover:text-white transition-colors"></i>
                            @else
                                <svg class="w-7 h-7 text-navy group-hover:text-white transition-colors"
                                     fill="none" stroke="currentColor" stroke-width="1.75"
                                     stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                                    <path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                            @endif
                        </div>

                        <h3 class="font-display text-lg font-semibold text-navy mb-2 group-hover:text-navy">
                            {{ $service->title }}
                        </h3>
                        @if (!empty($service->description))
                            <p class="text-gray-500 text-sm leading-relaxed">{{ $service->description }}</p>
                        @endif

                        {{-- Subtle bottom accent on hover --}}
                        <div class="mt-5 h-0.5 w-0 group-hover:w-full bg-gold rounded-full transition-all duration-500"></div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</section>
