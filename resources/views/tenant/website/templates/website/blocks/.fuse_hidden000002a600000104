@php
    $extra = $block->extra ?? [];
    $items = $extra['items'] ?? $extra['timeline'] ?? $extra['routes'] ?? [];
    $settingsData = $block->settings ?? [];
    $accent = $settingsData['accent'] ?? ($settings['secondary_color'] ?? '#C9A227');
    $background = $settingsData['background'] ?? 'white';
    $limit = (int) ($extra['limit'] ?? 8);
    $sectionClass = match ($background) {
        'navy', 'dark' => 'bg-navy text-white',
        'cream' => 'bg-cream text-navy',
        default => 'bg-white text-navy',
    };
@endphp

<section id="section-{{ $block->id }}" class="py-20 px-6 {{ $sectionClass }}">
    <div class="max-w-7xl mx-auto">
        @if($block->subtitle)
            <p class="section-tag text-xs font-semibold uppercase tracking-widest mb-3" style="color:{{ $accent }}">{{ $block->subtitle }}</p>
        @endif

        @switch($block->type)
            @case('stats')
                @if($block->title)<h2 class="font-display text-4xl font-bold mb-10">{{ $block->title }}</h2>@endif
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                    @foreach($items as $item)
                        <div class="rounded-2xl p-6 text-center {{ $background === 'dark' || $background === 'navy' ? 'bg-white/10 border border-white/10' : 'bg-white border border-gray-100 shadow-lg' }}">
                            <div class="font-display text-4xl font-bold" style="color:{{ $accent }}">{{ $item['value'] ?? '' }}</div>
                            <div class="mt-2 text-xs uppercase tracking-widest opacity-60">{{ $item['label'] ?? '' }}</div>
                        </div>
                    @endforeach
                </div>
                @break

            @case('faq_feed')
                @if(($faqs ?? collect())->count())
                    @include('tenant.website.templates.website.blocks.faq', ['faqs' => ($faqs ?? collect())->take($limit)])
                @endif
                @break

            @case('testimonial_feed')
                @if(($testimonials ?? collect())->count())
                    @include('tenant.website.templates.website.blocks.testimonials', ['items' => ($testimonials ?? collect())->take($limit)])
                @endif
                @break

            @case('gallery_feed')
            @case('gallery')
                @if(($galleries ?? collect())->count())
                    @include('tenant.website.templates.website.blocks.gallery', ['galleries' => ($galleries ?? collect())->take($limit)])
                @endif
                @break

            @case('news_feed')
                @if(($news ?? collect())->count())
                    @include('tenant.website.templates.website.partials.home-news', ['news' => ($news ?? collect())->take($limit)])
                @endif
                @break

            @case('events_feed')
                @if(($events ?? collect())->count())
                    @include('tenant.website.templates.website.partials.home-events', ['events' => ($events ?? collect())->take($limit)])
                @endif
                @break

            @case('faculty_feed')
                @if(($teachers ?? collect())->count())
                    <div class="text-center max-w-3xl mx-auto mb-12">
                        <h2 class="font-display text-4xl lg:text-5xl font-bold">{{ $block->title ?: 'Faculty Members' }}</h2>
                        @if($block->content)<div class="mt-4 opacity-70">{!! $block->content !!}</div>@endif
                    </div>
                    <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-6">
                        @foreach(($teachers ?? collect())->take($limit) as $teacher)
                            <div class="rounded-2xl overflow-hidden bg-white border border-gray-100 shadow-lg">
                                <div class="aspect-[4/3] bg-gray-100">
                                    @if(!empty($teacher->photo))
                                        <img src="{{ url('storage/'.$teacher->photo) }}" alt="{{ $teacher->name }}" class="w-full h-full object-cover">
                                    @endif
                                </div>
                                <div class="p-5">
                                    <h3 class="font-display text-xl font-bold text-navy">{{ $teacher->name }}</h3>
                                    <p class="text-sm text-gray-500">{{ $teacher->designation ?? $teacher->subject ?? '' }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
                @break

            @case('cards')
            @case('steps')
            @case('routes')
            @case('tabs')
            @case('gallery_mosaic')
                <div class="text-center max-w-3xl mx-auto mb-12">
                    @if($block->title)<h2 class="font-display text-4xl lg:text-5xl font-bold">{{ $block->title }}</h2>@endif
                    @if($block->content)<div class="mt-4 opacity-70">{!! $block->content !!}</div>@endif
                </div>
                <div class="grid md:grid-cols-{{ $block->type === 'steps' ? '4' : '3' }} gap-6">
                    @foreach($items as $item)
                        <div class="rounded-2xl p-7 {{ $background === 'dark' || $background === 'navy' ? 'bg-white/10 border border-white/10' : 'bg-white border border-gray-100 shadow-lg' }}">
                            @if($block->type === 'gallery_mosaic' && !empty($item['image']))
                                <img src="{{ $item['image'] }}" alt="{{ $item['title'] ?? '' }}" class="w-full aspect-[4/3] object-cover rounded-xl mb-5">
                            @endif
                            @if($block->type === 'steps')<div class="w-10 h-10 rounded-full flex items-center justify-center font-bold mb-4" style="background:{{ $accent }};color:#0D1B2E">{{ $loop->iteration }}</div>@endif
                            @if(!empty($item['badge']))<span class="inline-flex text-xs font-bold uppercase tracking-widest mb-3" style="color:{{ $accent }}">{{ $item['badge'] }}</span>@endif
                            <h3 class="font-display text-2xl font-bold mb-3">{{ $item['title'] ?? $item['label'] ?? '' }}</h3>
                            @if(!empty($item['area']) || !empty($item['time']))
                                <p class="text-sm font-semibold mb-2" style="color:{{ $accent }}">{{ trim(($item['area'] ?? '').' '.($item['time'] ?? '')) }}</p>
                            @endif
                            <p class="opacity-70">{{ $item['description'] ?? $item['text'] ?? '' }}</p>
                        </div>
                    @endforeach
                </div>
                @break

            @case('comparison')
                @php $columns = $settingsData['columns'] ?? ['Feature', 'Option A', 'Option B']; @endphp
                <div class="max-w-5xl mx-auto">
                    @if($block->title)<h2 class="font-display text-4xl font-bold mb-5 text-center">{{ $block->title }}</h2>@endif
                    @if($block->content)<div class="mb-8 opacity-70 text-center">{!! $block->content !!}</div>@endif
                    <div class="overflow-hidden rounded-2xl border {{ $background === 'dark' || $background === 'navy' ? 'border-white/10' : 'border-gray-100 shadow-lg' }}">
                        <div class="grid grid-cols-3 text-sm font-bold" style="background:{{ $accent }};color:#0D1B2E">
                            @foreach($columns as $column)<div class="p-4">{{ $column }}</div>@endforeach
                        </div>
                        @foreach($items as $item)
                            <div class="grid grid-cols-3 border-t {{ $background === 'dark' || $background === 'navy' ? 'border-white/10 bg-white/5' : 'border-gray-100 bg-white' }}">
                                <div class="p-4 font-semibold">{{ $item['title'] ?? $item['feature'] ?? '' }}</div>
                                <div class="p-4 opacity-75">{{ $item['basic'] ?? $item['option_a'] ?? '' }}</div>
                                <div class="p-4 opacity-75">{{ $item['premium'] ?? $item['option_b'] ?? '' }}</div>
                            </div>
                        @endforeach
                    </div>
                </div>
                @break

            @case('download_list')
                <div class="max-w-4xl mx-auto">
                    @if($block->title)<h2 class="font-display text-4xl font-bold mb-5">{{ $block->title }}</h2>@endif
                    @if($block->content)<div class="mb-8 opacity-70">{!! $block->content !!}</div>@endif
                    <div class="space-y-4">
                        @foreach($items as $item)
                            <a href="{{ $item['url'] ?? '#' }}" class="flex items-center justify-between gap-4 rounded-2xl p-5 {{ $background === 'dark' || $background === 'navy' ? 'bg-white/10 border border-white/10 text-white' : 'bg-white border border-gray-100 shadow-sm text-navy' }}">
                                <span>
                                    <strong class="block">{{ $item['title'] ?? 'Download' }}</strong>
                                    <span class="text-sm opacity-60">{{ $item['description'] ?? '' }}</span>
                                </span>
                                <span class="px-4 py-2 rounded-xl text-sm font-bold" style="background:{{ $accent }};color:#0D1B2E">Open</span>
                            </a>
                        @endforeach
                    </div>
                </div>
                @break

            @case('fee_table')
                <div class="max-w-5xl mx-auto">
                    @if($block->title)<h2 class="font-display text-4xl font-bold mb-8 text-center">{{ $block->title }}</h2>@endif
                    <div class="grid md:grid-cols-3 gap-5">
                        @foreach($items as $item)
                            <div class="rounded-2xl p-7 {{ $background === 'dark' || $background === 'navy' ? 'bg-white/10 border border-white/10' : 'bg-white border border-gray-100 shadow-lg' }}">
                                <h3 class="font-display text-2xl font-bold">{{ $item['title'] ?? '' }}</h3>
                                <p class="font-display text-3xl font-bold my-4" style="color:{{ $accent }}">{{ $item['amount'] ?? '' }}</p>
                                <p class="opacity-65">{{ $item['note'] ?? $item['description'] ?? '' }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>
                @break

            @case('quote')
                <div class="max-w-4xl mx-auto text-center">
                    <div class="font-display text-7xl leading-none" style="color:{{ $accent }}">“</div>
                    @if($block->title)<h2 class="font-display text-4xl lg:text-5xl font-bold">{{ $block->title }}</h2>@endif
                    @if($block->content)<div class="mt-6 text-xl opacity-75">{!! $block->content !!}</div>@endif
                    <p class="mt-8 font-semibold">{{ $extra['author'] ?? '' }} <span class="opacity-50">{{ $extra['role'] ?? '' }}</span></p>
                </div>
                @break

            @case('map_embed')
                @php $mapEmbed = !empty($settingsData['map_embed']) ? $settingsData['map_embed'] : ($settings['map_embed'] ?? ''); @endphp
                <div class="grid lg:grid-cols-2 gap-10 items-center">
                    <div>
                        @if($block->title)<h2 class="font-display text-4xl lg:text-5xl font-bold mb-5">{{ $block->title }}</h2>@endif
                        @if($block->content)<div class="prose max-w-none opacity-75">{!! $block->content !!}</div>@endif
                        <p class="mt-5 opacity-65">{{ $settings['map_address'] ?? $settings['address'] ?? '' }}</p>
                    </div>
                    <div class="rounded-3xl overflow-hidden min-h-[360px] bg-gray-100">
                        @if($mapEmbed)
                            {!! $mapEmbed !!}
                        @else
                            <div class="min-h-[360px] flex items-center justify-center text-center p-8 text-gray-500">Add Google Maps embed in Site Settings.</div>
                        @endif
                    </div>
                </div>
                @break

            @case('admission_form')
            @case('contact_form')
            @case('admit_card_lookup')
            @case('exam_result_lookup')
            @case('certificate_lookup')
                @php
                    $lookupUrl = match ($block->type) {
                        'admission_form' => route('admissions'),
                        'contact_form' => route('contact'),
                        'admit_card_lookup' => route('admit-card'),
                        'exam_result_lookup' => route('exam-results'),
                        'certificate_lookup' => route('certificates'),
                        default => '#',
                    };
                    $defaultTitle = match ($block->type) {
                        'admission_form' => 'Online Admission Form',
                        'contact_form' => 'Contact the School',
                        'admit_card_lookup' => 'Admit Card',
                        'exam_result_lookup' => 'Exam Results',
                        'certificate_lookup' => 'Certificates',
                        default => 'Open',
                    };
                @endphp
                <div class="max-w-4xl mx-auto rounded-3xl p-8 lg:p-10 {{ $background === 'dark' || $background === 'navy' ? 'bg-white/10 border border-white/10' : 'bg-white border border-gray-100 shadow-xl' }}">
                    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-6">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-widest mb-2" style="color:{{ $accent }}">Built-in SMS Tool</p>
                            <h2 class="font-display text-4xl font-bold">{{ $block->title ?: $defaultTitle }}</h2>
                            @if($block->content)<div class="mt-4 opacity-70">{!! $block->content !!}</div>@endif
                        </div>
                        <a href="{{ $lookupUrl }}" class="inline-flex justify-center px-7 py-3 rounded-xl font-semibold whitespace-nowrap" style="background:{{ $accent }};color:#0D1B2E">
                            {{ $block->button_text ?: 'Open Page' }}
                        </a>
                    </div>
                </div>
                @break

            @case('bullet_list')
                <div class="max-w-4xl mx-auto">
                    @if($block->title)<h2 class="font-display text-4xl font-bold mb-5">{{ $block->title }}</h2>@endif
                    @if($block->content)<div class="mb-8 opacity-70">{!! $block->content !!}</div>@endif
                    <div class="grid sm:grid-cols-2 gap-4">
                        @foreach($items as $item)
                            <div class="flex gap-3 rounded-xl p-4 {{ $background === 'dark' || $background === 'navy' ? 'bg-white/10' : 'bg-white border border-gray-100 shadow-sm' }}">
                                <span class="mt-1 w-2.5 h-2.5 rounded-full flex-shrink-0" style="background:{{ $accent }}"></span>
                                <p class="opacity-80">{{ $item['text'] ?? $item['title'] ?? '' }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>
                @break

            @case('timeline')
                <div class="max-w-4xl mx-auto">
                    @if($block->title)<h2 class="font-display text-4xl font-bold mb-8 text-center">{{ $block->title }}</h2>@endif
                    <div class="space-y-4">
                        @foreach($items as $item)
                            <div class="rounded-2xl p-6 flex gap-5 {{ $background === 'dark' || $background === 'navy' ? 'bg-white/10 border border-white/10' : 'bg-white border border-gray-100 shadow-lg' }}">
                                <strong class="font-display text-3xl min-w-[88px]" style="color:{{ $accent }}">{{ $item['year'] ?? $item['value'] ?? '' }}</strong>
                                <div><h3 class="font-bold">{{ $item['title'] ?? '' }}</h3><p class="opacity-70">{{ $item['text'] ?? $item['description'] ?? '' }}</p></div>
                            </div>
                        @endforeach
                    </div>
                </div>
                @break

            @case('cta')
            @case('notice_strip')
                <div class="max-w-4xl mx-auto text-center">
                    @if($block->title)<h2 class="font-display text-4xl lg:text-5xl font-bold">{{ $block->title }}</h2>@endif
                    @if($block->content)<div class="mt-5 opacity-70">{!! $block->content !!}</div>@endif
                    @if($block->button_text)<a href="{{ $block->button_url ?: '#' }}" class="inline-flex mt-8 px-7 py-3 rounded-xl font-semibold" style="background:{{ $accent }};color:#0D1B2E">{{ $block->button_text }}</a>@endif
                </div>
                @break

            @case('media')
                <div class="grid lg:grid-cols-2 gap-12 items-center">
                    <div>
                        @if($block->title)<h2 class="font-display text-4xl lg:text-5xl font-bold mb-5">{{ $block->title }}</h2>@endif
                        @if($block->content)<div class="prose max-w-none opacity-75">{!! $block->content !!}</div>@endif
                    </div>
                    <div class="rounded-2xl overflow-hidden bg-black aspect-video">
                        @if(!empty($extra['video_url']))
                            <iframe src="{{ $extra['video_url'] }}" class="w-full h-full" allowfullscreen loading="lazy"></iframe>
                        @elseif($block->image_url)
                            <img src="{{ $block->image_url }}" alt="{{ $block->title }}" class="w-full h-full object-cover">
                        @endif
                    </div>
                </div>
                @break

            @case('image_overlay')
                <div class="relative rounded-3xl overflow-hidden min-h-[420px] flex items-center justify-center text-center bg-navy">
                    @if($block->image_url)<img src="{{ $block->image_url }}" alt="{{ $block->title }}" class="absolute inset-0 w-full h-full object-cover opacity-35">@endif
                    <div class="absolute inset-0 bg-navy/70"></div>
                    <div class="relative max-w-3xl mx-auto p-10 text-white">
                        @if($block->title)<h2 class="font-display text-4xl lg:text-5xl font-bold">{{ $block->title }}</h2>@endif
                        @if($block->content)<div class="mt-5 text-white/75">{!! $block->content !!}</div>@endif
                    </div>
                </div>
                @break

            @case('text')
                <div class="max-w-4xl mx-auto">
                    @if($block->title)<h2 class="font-display text-4xl lg:text-5xl font-bold mb-5">{{ $block->title }}</h2>@endif
                    @if($block->content)<div class="prose prose-lg max-w-none opacity-75">{!! $block->content !!}</div>@endif
                    @if($block->button_text)<a href="{{ $block->button_url ?: '#' }}" class="inline-flex mt-8 px-6 py-3 rounded-xl font-semibold" style="background:{{ $accent }};color:#0D1B2E">{{ $block->button_text }}</a>@endif
                </div>
                @break

            @case('image_left')
            @case('image_right')
            @case('image_text')
            @default
                <div class="grid lg:grid-cols-2 gap-12 items-center">
                    <div class="{{ $block->type === 'image_right' ? 'lg:order-2' : '' }}">
                        @if($block->title)<h2 class="font-display text-4xl lg:text-5xl font-bold mb-5">{{ $block->title }}</h2>@endif
                        @if($block->content)<div class="prose max-w-none opacity-75">{!! $block->content !!}</div>@endif
                        @if($block->button_text)<a href="{{ $block->button_url ?: '#' }}" class="inline-flex mt-8 px-6 py-3 rounded-xl font-semibold" style="background:{{ $accent }};color:#0D1B2E">{{ $block->button_text }}</a>@endif
                    </div>
                    <div class="rounded-2xl overflow-hidden bg-gray-100 min-h-[320px] {{ $block->type === 'image_right' ? 'lg:order-1' : '' }}">
                        @if($block->image_url)
                            <img src="{{ $block->image_url }}" alt="{{ $settingsData['image_alt'] ?? $block->title }}" class="w-full h-full object-cover">
                        @else
                            <div class="min-h-[320px] flex items-center justify-center opacity-30 font-display text-6xl">{{ strtoupper(substr($block->title ?: 'S', 0, 1)) }}</div>
                        @endif
                    </div>
                </div>
        @endswitch
    </div>
</section>
