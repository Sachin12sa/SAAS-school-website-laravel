@extends('tenant.website.templates.website.layouts.app')

@section('title', $hero?->meta_title ?? 'Testimonials')
@section('meta_description', $hero?->meta_description ?? 'Read what families and students say about our school.')

@section('content')
    @include('tenant.website.templates.website.partials.page-hero', [
        'hero' => $hero,
        'fallback' => [
            'badge' => 'Community Voices',
            'heading' => 'Testimonials',
            'subheading' => 'Stories from parents, students, alumni, and the school community.',
        ],
    ])

    <section class="py-24 px-6" style="background:var(--c-surface)">
        <div class="max-w-7xl mx-auto">
            <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-6">
                @forelse ($testimonials as $t)
                    <article class="bg-white rounded-2xl p-7 shadow-sm border border-black/[0.04]" data-animate>
                        <div class="flex gap-0.5 mb-5">
                            @for ($s = 1; $s <= 5; $s++)
                                <svg width="15" height="15" viewBox="0 0 24 24"
                                     fill="{{ $s <= (int) $t->rating ? 'var(--c-gold)' : 'none' }}"
                                     stroke="var(--c-gold)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>
                                </svg>
                            @endfor
                        </div>
                        <p class="text-[15px] leading-relaxed mb-7 italic" style="color:var(--c-muted)">
                            "{{ $t->content }}"
                        </p>
                        <div class="flex items-center gap-3 pt-5 border-t border-black/[0.06]">
                            <div class="w-11 h-11 rounded-full bg-gold/15 flex items-center justify-center font-display font-bold text-gold">
                                {{ strtoupper(substr($t->author_name ?? 'G', 0, 1)) }}
                            </div>
                            <div>
                                <p class="text-sm font-semibold text-navy">{{ $t->author_name }}</p>
                                @if ($t->author_title)
                                    <p class="text-xs" style="color:var(--c-muted)">{{ $t->author_title }}</p>
                                @endif
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="md:col-span-2 lg:col-span-3 text-center py-16">
                        <p class="font-display text-2xl text-navy">No testimonials published yet.</p>
                    </div>
                @endforelse
            </div>

            <div class="mt-10">
                {{ $testimonials->links() }}
            </div>
        </div>
    </section>
@endsection
