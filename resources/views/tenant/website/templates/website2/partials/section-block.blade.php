@php
    $extra = $block->merged_extra ?? [];
    $items = $extra['items'] ?? $extra['timeline'] ?? $extra['routes'] ?? [];
    $image = $block->image_url;
    $title = $block->title;
    $subtitle = $block->subtitle;
    $content = $block->content;
    $buttonText = $block->button_text;
    $buttonUrl = $block->button_url;
@endphp

<section id="section-{{ $block->id }}" class="plus-section">
    <div class="plus-container reveal">
        @switch($block->type)
            @case('image_left')
            @case('image_right')
            @case('image_overlay')
                <div class="plus-about-grid" @if($block->type === 'image_right') style="direction:rtl" @endif>
                    <div style="direction:ltr">
                        @if($subtitle)<p class="plus-kicker">{{ $subtitle }}</p>@endif
                        @if($title)<h2 class="plus-heading">{!! $title !!}</h2>@endif
                        @if($content)<div class="plus-copy" style="margin-top:28px">{!! $content !!}</div>@endif
                        @if($buttonText && $buttonUrl)<div class="plus-actions" style="justify-content:flex-start"><a class="plus-btn" href="{{ $buttonUrl }}">{{ $buttonText }} →</a></div>@endif
                    </div>
                    <div class="plus-frame" style="direction:ltr">
                        @if($image)
                            <img src="{{ $image }}" alt="{{ $title ?: 'Section image' }}">
                        @else
                            <div style="height:460px;background:radial-gradient(circle,hsl(var(--plus-cyan)/.22),hsl(var(--plus-indigo)/.65));"></div>
                        @endif
                    </div>
                </div>
                @break

            @case('stats')
                <div style="text-align:center">
                    @if($subtitle)<p class="plus-kicker">{{ $subtitle }}</p>@endif
                    @if($title)<h2 class="plus-heading">{{ $title }}</h2>@endif
                </div>
                <div class="plus-card-grid">
                    @foreach($items as $item)
                        <article class="plus-card" data-tilt style="min-height:180px;text-align:center">
                            <div class="plus-year">{{ $item['value'] ?? '' }}</div>
                            <p style="letter-spacing:.22em;text-transform:uppercase">{{ $item['label'] ?? '' }}</p>
                        </article>
                    @endforeach
                </div>
                @break

            @case('timeline')
            @case('steps')
                <div style="text-align:center">
                    @if($subtitle)<p class="plus-kicker">{{ $subtitle }}</p>@endif
                    @if($title)<h2 class="plus-heading">{{ $title }}</h2>@endif
                </div>
                <div class="plus-timeline">
                    @foreach($items as $item)
                        <div class="plus-milestone">
                            <div class="plus-milestone-spacer"></div>
                            <div class="plus-node">{{ $loop->iteration }}</div>
                            <div class="plus-milestone-body">
                                <div class="plus-year">{{ $item['year'] ?? $item['value'] ?? str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</div>
                                <h3>{{ $item['title'] ?? $item['label'] ?? '' }}</h3>
                                <p>{{ $item['description'] ?? $item['text'] ?? '' }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
                @break

            @case('cards')
            @case('routes')
            @case('tabs')
            @case('program_tabs')
            @case('card_grid')
                <div style="text-align:center">
                    @if($subtitle)<p class="plus-kicker">{{ $subtitle }}</p>@endif
                    @if($title)<h2 class="plus-heading">{!! $title !!}</h2>@endif
                    @if($content)<div class="plus-copy" style="max-width:760px;margin:26px auto 0">{!! $content !!}</div>@endif
                </div>
                <div class="plus-card-grid">
                    @foreach($items as $item)
                        <article class="plus-card" data-tilt>
                            <div class="plus-icon">@include('tenant.website.templates.website2.partials.icon', ['name' => $item['icon_name'] ?? $item['icon'] ?? 'sparkles'])</div>
                            @if(!empty($item['badge']))<p class="plus-kicker">{{ $item['badge'] }}</p>@endif
                            <h3>{{ $item['title'] ?? $item['label'] ?? '' }}</h3>
                            <p>{{ $item['description'] ?? $item['text'] ?? '' }}</p>
                        </article>
                    @endforeach
                </div>
                @break

            @case('gallery_mosaic')
                <div style="text-align:center">
                    @if($subtitle)<p class="plus-kicker">{{ $subtitle }}</p>@endif
                    @if($title)<h2 class="plus-heading">{{ $title }}</h2>@endif
                </div>
                <div class="plus-gallery-grid">
                    @foreach($items as $item)
                        <a class="plus-gallery-item {{ $loop->first ? 'tall' : '' }}" href="{{ $item['url'] ?? '#' }}">
                            @if(!empty($item['image']))<img src="{{ $item['image'] }}" alt="{{ $item['title'] ?? 'Gallery' }}">@endif
                            <div class="plus-gallery-caption">
                                <small>{{ $item['badge'] ?? 'Gallery' }}</small>
                                <h3>{{ $item['title'] ?? '' }}</h3>
                            </div>
                        </a>
                    @endforeach
                </div>
                @break

            @case('social_embed')
                @php
                    $links = collect($extra['links'] ?? [])->filter(fn ($link) => !empty($link['url']));
                    $cards = collect($extra['cards'] ?? []);
                    $embed = $extra['embed'] ?? [];
                @endphp
                <div style="text-align:center">
                    @if($subtitle)<p class="plus-kicker">{{ $subtitle }}</p>@endif
                    @if($title)<h2 class="plus-heading">{{ $title }}</h2>@endif
                    @if($content)<div class="plus-copy" style="max-width:780px;margin:26px auto 0">{!! $content !!}</div>@endif
                    @if($links->isNotEmpty())
                        <div class="plus-actions">
                            @foreach($links as $link)
                                <a class="plus-btn-secondary" href="{{ $link['url'] }}" target="_blank" rel="noopener">{{ $link['label'] ?? $link['name'] ?? 'Social' }}</a>
                            @endforeach
                        </div>
                    @endif
                </div>
                <div class="plus-card-grid">
                    @foreach($cards as $card)
                        <a class="plus-card" data-tilt href="{{ $card['url'] ?? ($embed['url'] ?? '#') }}" target="_blank" rel="noopener">
                            <div class="plus-icon">{{ !empty($card['featured']) ? 'ig' : $loop->iteration }}</div>
                            <p class="plus-kicker">{{ !empty($card['featured']) ? ($embed['handle'] ?? 'shiksha__sadan') : 'Social Update' }}</p>
                            <h3>{{ $card['title'] ?? 'Social Media' }}</h3>
                            <p>{{ !empty($card['featured']) ? ($embed['followers'] ?? 'View profile') : 'Open the social media link.' }}</p>
                        </a>
                    @endforeach
                </div>
                @break

            @case('cta')
            @case('cta_banner')
                <div class="plus-cta" style="margin:0 auto">
                    @if($subtitle)<p class="plus-kicker" style="display:inline-block">{{ $subtitle }}</p>@endif
                    <h2>{{ $title ?: 'Begin your child’s journey' }}</h2>
                    @if($content)<div class="plus-copy">{!! $content !!}</div>@endif
                    @if($buttonText && $buttonUrl)<div class="plus-actions"><a class="plus-btn" href="{{ $buttonUrl }}">{{ $buttonText }} →</a></div>@endif
                </div>
                @break

            @case('bullet_list')
            @case('download_list')
            @case('fee_table')
            @case('comparison')
            @case('quote')
            @case('media')
            @case('video')
            @case('notice_strip')
            @case('custom')
            @default
                <div class="plus-panel">
                    @if($subtitle)<p class="plus-kicker">{{ $subtitle }}</p>@endif
                    @if($title)<h2 class="plus-heading">{{ $title }}</h2>@endif
                    @if($content)<div class="plus-copy" style="margin-top:24px">{!! $content !!}</div>@endif
                    @if($items)
                        <div class="plus-card-grid" style="margin-top:38px">
                            @foreach($items as $item)
                                <article class="plus-card" data-tilt>
                                    <h3>{{ $item['title'] ?? $item['label'] ?? $item['value'] ?? '' }}</h3>
                                    <p>{{ $item['description'] ?? $item['text'] ?? $item['note'] ?? '' }}</p>
                                </article>
                            @endforeach
                        </div>
                    @endif
                    @if($buttonText && $buttonUrl)<div class="plus-actions" style="justify-content:flex-start"><a class="plus-btn" href="{{ $buttonUrl }}">{{ $buttonText }} →</a></div>@endif
                </div>
        @endswitch
    </div>
</section>
