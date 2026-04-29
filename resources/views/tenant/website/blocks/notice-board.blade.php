@php
    $nb    = $nb ?? [];
    $title = $nb['title'] ?? 'Notice Board';
    $bgClr = $nb['bg_color'] ?? '#f9fafb';

    // Pull notices from CmsNotice or NewsPost with 'notice' category/tag — flexible approach
    use App\Models\NewsPost;
    $notices = NewsPost::where('tenant_id', tenant('id'))
        ->where('status', 'published')
        ->whereHas('tags', fn($q) => $q->where('name', 'like', '%notice%'))
        ->orderByDesc('published_at')
        ->take(6)
        ->get();

    // Fallback: just latest posts if no tagged notices
    if ($notices->isEmpty()) {
        $notices = NewsPost::where('tenant_id', tenant('id'))
            ->where('status', 'published')
            ->orderByDesc('published_at')
            ->take(5)
            ->get();
    }
@endphp

@if ($notices->count())
<section class="py-20 px-6" style="background:{{ $bgClr }}">
    <div class="max-w-7xl mx-auto">

        {{-- Header --}}
        <div class="flex items-center justify-between mb-10" data-animate>
            <div>
                <p class="section-tag text-gold text-xs font-semibold uppercase tracking-widest mb-2">Updates</p>
                <h2 class="font-display text-3xl font-bold text-navy">{{ $title }}</h2>
            </div>
            <div class="hidden sm:flex items-center gap-2 px-4 py-2 rounded-full bg-red-50 border border-red-100">
                <span class="relative flex h-2 w-2">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-red-400 opacity-60"></span>
                    <span class="relative inline-flex rounded-full h-2 w-2 bg-red-500"></span>
                </span>
                <span class="text-xs font-semibold text-red-600">Live Updates</span>
            </div>
        </div>

        {{-- Notice list --}}
        <div class="space-y-3">
            @foreach ($notices as $idx => $notice)
                <a href="{{ route('news.show', $notice->slug) }}"
                   data-animate data-animate-delay="{{ $idx * 60 }}"
                   class="group flex items-center gap-5 p-5 bg-white rounded-2xl border border-gray-100
                          hover:border-navy/20 hover:shadow-md hover:translate-x-1
                          transition-all duration-200">

                    {{-- Date block --}}
                    <div class="flex-shrink-0 text-center w-14">
                        <div class="font-display text-2xl font-bold text-navy leading-none">
                            {{ $notice->published_at?->format('d') ?? '--' }}
                        </div>
                        <div class="text-[10px] font-bold uppercase tracking-widest text-gold mt-0.5">
                            {{ $notice->published_at?->format('M Y') ?? '' }}
                        </div>
                    </div>

                    {{-- Divider --}}
                    <div class="w-px h-10 bg-gray-200 flex-shrink-0"></div>

                    {{-- Content --}}
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2 mb-1">
                            @if ($notice->tags->first())
                                <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded bg-gold-pale text-gold">
                                    {{ $notice->tags->first()->name }}
                                </span>
                            @endif
                        </div>
                        <h3 class="font-semibold text-navy text-[15px] truncate group-hover:text-navy-mid transition-colors">
                            {{ $notice->title }}
                        </h3>
                        @if ($notice->excerpt)
                            <p class="text-sm text-gray-400 mt-0.5 truncate">{{ $notice->excerpt }}</p>
                        @endif
                    </div>

                    {{-- Arrow --}}
                    <svg class="w-4 h-4 text-gray-300 group-hover:text-navy flex-shrink-0 transition-colors"
                         fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path d="M9 18l6-6-6-6"/>
                    </svg>
                </a>
            @endforeach
        </div>

        <div class="mt-8 text-center" data-animate>
            <a href="{{ route('news.index') }}"
               class="inline-flex items-center gap-2 px-7 py-3 border-2 border-navy/20 text-navy rounded-xl
                      text-sm font-semibold hover:border-navy hover:bg-navy hover:text-white
                      transition-all duration-150 active:scale-[0.97]">
                View all notices
                <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                    <path d="M5 12h14M12 5l7 7-7 7"/>
                </svg>
            </a>
        </div>
    </div>
</section>
@endif
