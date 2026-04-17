@php
    // Works both as a CMS section block (from home page $svc) and as a page block ($block)
    $svc   = $svc   ?? [];
    $title = $svc['title']       ?? (isset($block) ? $block->title   ?? 'Why Choose Us' : 'Why Choose Us');
    $desc  = $svc['description'] ?? (isset($block) ? $block->content ?? '' : '');
    $bgClr = $svc['bg_color']    ?? '#f9fafb';
    $ttClr = $svc['title_text_color'] ?? '#0d2545';
@endphp

{{-- Also pull actual CmsService records for the icon cards --}}
@php
    use App\Models\CmsService;
    $serviceItems = CmsService::where('tenant_id', tenant('id'))->orderBy('sort_order')->take(6)->get();
@endphp

<section class="py-20 px-6" style="background:{{ $bgClr }}">
    <div class="max-w-7xl mx-auto">
        <div class="text-center mb-14">
            <p class="section-tag text-gold text-xs font-semibold uppercase tracking-widest mb-2 inline-flex">Our advantages</p>
            <h2 class="font-display text-4xl font-bold mt-1" style="color:{{ $ttClr }}">{{ $title }}</h2>
            @if($desc)
                <p class="mt-4 max-w-2xl mx-auto text-gray-500 text-lg leading-relaxed">{{ $desc }}</p>
            @endif
        </div>

        @if($serviceItems->count())
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach($serviceItems as $service)
            <div class="bg-white border border-gray-100 rounded-xl p-7 hover:-translate-y-1 hover:shadow-xl transition-all duration-300 group">
                <div class="w-14 h-14 rounded-xl bg-navy/5 flex items-center justify-center mb-5 group-hover:bg-navy transition-colors">
                    @if(!empty($service->icon))
                        <i class="{{ $service->icon }} text-2xl text-navy group-hover:text-white transition-colors"></i>
                    @else
                        <svg class="w-7 h-7 text-navy group-hover:text-white transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    @endif
                </div>
                <h3 class="font-display text-lg font-semibold text-navy mb-2">{{ $service->title }}</h3>
                @if(!empty($service->description))
                    <p class="text-gray-500 text-sm leading-relaxed">{{ $service->description }}</p>
                @endif
            </div>
            @endforeach
        </div>
        @endif
    </div>
</section>
