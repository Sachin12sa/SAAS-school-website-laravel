<section class="py-20 px-6">
    <div class="max-w-7xl mx-auto">
        <div class="flex items-end justify-between mb-12">
            <div>
                <p class="section-tag text-gold text-xs font-semibold uppercase tracking-widest mb-2">Latest news</p>
                <h2 class="font-display text-4xl font-bold text-navy">Stay <em class="italic text-gold">informed</em></h2>
            </div>
            <a href="{{ route('news.index') }}"
                class="text-sm font-semibold text-gold flex items-center gap-1.5 hover:gap-3 transition-all">View all
                news →</a>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-7">
            @foreach ($news as $post)
                <article
                    class="bg-white border border-gray-100 rounded-xl overflow-hidden hover:-translate-y-1 hover:shadow-xl transition-all duration-300">
                    <div class="aspect-video bg-gradient-to-br from-navy to-navy-mid flex items-center justify-center">
                        @if ($post->featured_image)
                            <img src="{{ asset($post->featured_image) }}" class="w-full h-full object-cover"
                                alt="{{ $post->title }}">
                        @else
                            <span
                                class="font-display text-5xl font-bold text-white/10 italic">{{ strtoupper(substr($settings['school_name'] ?? 'S', 0, 2)) }}</span>
                        @endif
                    </div>
                    <div class="p-6">
                        <div class="flex items-center gap-3 mb-3">
                            <span
                                class="text-[11px] font-bold uppercase tracking-wider px-2.5 py-1 rounded bg-gold-pale text-gold">
                                @if ($post->tags->first())
                                    {{ $post->tags->first()->name }}
                                @else
                                    News
                                @endif
                            </span>
                            <span class="text-xs text-gray-400">{{ $post->published_at?->format('M d, Y') }}</span>
                        </div>
                        <h3 class="font-display text-[17px] font-semibold text-navy leading-snug mb-2 line-clamp-2">
                            {{ $post->title }}</h3>
                        <p class="text-sm text-gray-500 leading-relaxed mb-4 line-clamp-2">{{ $post->excerpt }}</p>
                        <div class="flex items-center justify-between pt-4 border-t border-gray-100">
                            <div class="flex items-center gap-2">
                                <div
                                    class="w-7 h-7 rounded-full bg-navy text-white text-[11px] font-bold flex items-center justify-center">
                                    {{ strtoupper(substr($post->author?->name ?? 'A', 0, 2)) }}
                                </div>
                                <span
                                    class="text-xs font-medium text-gray-500">{{ $post->author?->name ?? 'Admin' }}</span>
                            </div>
                            <a href="{{ route('news.show', $post->slug) }}"
                                class="text-xs font-bold text-gold hover:text-gold-light">Read more →</a>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</section>
