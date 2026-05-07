<section class="py-24 px-6 bg-white">
    <div class="max-w-7xl mx-auto">

        {{-- Header --}}
        <div class="flex items-end justify-between mb-14" data-animate>
            <div>
                <p class="section-tag text-gold text-xs font-semibold uppercase tracking-widest mb-3">Latest News</p>
                <h2 class="font-display text-4xl lg:text-5xl font-bold text-navy">
                    Stay <em class="italic text-gold">informed</em>
                </h2>
            </div>
            <a href="{{ route('news.index') }}"
               class="hidden sm:flex items-center gap-1.5 text-sm font-semibold text-gold
                      hover:gap-3 transition-all duration-200 group">
                View all news
                <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"
                     class="transition-transform group-hover:translate-x-1">
                    <path d="M5 12h14M12 5l7 7-7 7"/>
                </svg>
            </a>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-7">
            @foreach ($news as $idx => $post)
                @php $delays = [0, 150, 300]; @endphp
                <article data-animate data-animate-delay="{{ $delays[$idx % 3] }}"
                         class="group bg-white border border-gray-100 rounded-2xl overflow-hidden
                                hover:-translate-y-1.5 hover:shadow-2xl hover:border-navy/10
                                transition-all duration-300">

                    {{-- Thumbnail --}}
                    <div class="aspect-video bg-gradient-to-br from-navy to-navy-mid flex items-center justify-center overflow-hidden">
                        @if ($post->featured_image)
                            <img src="{{ url($post->featured_image) }}" class="w-full h-full object-cover
                                 group-hover:scale-105 transition-transform duration-500"
                                 alt="{{ $post->title }}" loading="lazy" width="560" height="315">
                        @else
                            <span class="font-display text-5xl font-bold text-white/10 italic select-none">
                                {{ strtoupper(substr($settings['school_name'] ?? 'VS', 0, 2)) }}
                            </span>
                        @endif
                    </div>

                    <div class="p-6">
                        {{-- Meta --}}
                        <div class="flex items-center gap-3 mb-3.5">
                            <span class="text-[11px] font-bold uppercase tracking-wider px-2.5 py-1.5 rounded-lg bg-gold-pale text-gold">
                                {{ $post->tags->first()?->name ?? 'News' }}
                            </span>
                            <time class="text-xs text-gray-400" datetime="{{ $post->published_at?->toDateString() }}">
                                {{ $post->published_at?->format('M d, Y') }}
                            </time>
                        </div>

                        <h3 class="font-display text-[17px] font-semibold text-navy leading-snug mb-2.5 line-clamp-2
                                   group-hover:text-navy-mid transition-colors">
                            {{ $post->title }}
                        </h3>
                        <p class="text-sm text-gray-500 leading-relaxed mb-5 line-clamp-2">{{ $post->excerpt }}</p>

                        {{-- Footer --}}
                        <div class="flex items-center justify-between pt-4 border-t border-gray-100">
                            <div class="flex items-center gap-2">
                                <div class="w-7 h-7 rounded-full bg-navy text-white text-[11px] font-bold
                                            flex items-center justify-center flex-shrink-0">
                                    {{ strtoupper(substr($post->author?->name ?? 'A', 0, 2)) }}
                                </div>
                                <span class="text-xs font-medium text-gray-500">
                                    {{ $post->author?->name ?? 'Admin' }}
                                </span>
                            </div>
                            <a href="{{ route('news.show', $post->slug) }}"
                               class="text-xs font-bold text-gold hover:text-gold-light flex items-center gap-1 transition-colors">
                                Read more
                                <svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                    <path d="M5 12h14M12 5l7 7-7 7"/>
                                </svg>
                            </a>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        {{-- Mobile view all --}}
        <div class="mt-8 text-center sm:hidden">
            <a href="{{ route('news.index') }}"
               class="inline-flex items-center gap-2 text-sm font-semibold text-gold">
                View all news →
            </a>
        </div>
    </div>
</section>
