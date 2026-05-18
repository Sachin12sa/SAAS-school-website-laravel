@php
    $schoolName = $settings['cms_title'] ?? $settings['school_name'] ?? tenant('name');
    $footerDefaults = config('website_footer');
    $parseGroups = function (?string $raw): array {
        return collect(preg_split('/\r\n|\r|\n/', trim((string) $raw)))
            ->filter()
            ->map(function ($line) {
                $parts = collect(explode('|', $line))->map(fn ($part) => trim($part))->filter()->values();
                $title = $parts->shift();
                $links = $parts->map(function ($item) {
                    [$label, $url] = array_pad(explode('=', $item, 2), 2, '#');
                    return ['label' => trim($label), 'url' => trim($url) ?: '#'];
                })->filter(fn ($item) => $item['label'] !== '')->values()->all();
                return ['title' => $title, 'links' => $links];
            })
            ->filter(fn ($group) => $group['title'] && count($group['links']))
            ->values()
            ->all();
    };
    $parseLines = fn (?string $raw) => collect(preg_split('/\r\n|\r|\n/', trim((string) $raw)))->map(fn ($line) => trim($line))->filter()->values()->all();
    $parseLinks = function (?string $raw) use ($parseLines): array {
        return collect($parseLines($raw))->map(function ($line) {
            [$label, $url] = array_pad(explode('=', $line, 2), 2, '#');
            return ['label' => trim($label), 'url' => trim($url) ?: '#'];
        })->filter(fn ($item) => $item['label'] !== '')->values()->all();
    };
    $linkGroups = $parseGroups($settings['footer_link_groups'] ?? $footerDefaults['link_groups']) ?: [
        ['title' => 'Explore', 'links' => [['label' => 'About', 'url' => '/about'], ['label' => 'Admissions', 'url' => '/admissions'], ['label' => 'Gallery', 'url' => '/gallery'], ['label' => 'Contact', 'url' => '/contact']]],
    ];
    $highlights = $parseLines($settings['footer_highlights'] ?? $footerDefaults['highlights']);
    $legalLinks = $parseLinks($settings['footer_legal_links'] ?? $footerDefaults['legal_links']);
    $socialLinks = ['facebook_url' => 'Facebook', 'twitter_url' => 'X', 'instagram_url' => 'Instagram', 'youtube_url' => 'YouTube', 'linkedin_url' => 'LinkedIn'];
@endphp
<footer style="background:var(--c-footer-bg);color:var(--c-footer-text)">
    <div class="max-w-7xl mx-auto px-6 pt-16 pb-8">
        @if(!empty($settings['footer_cta_title'] ?? $footerDefaults['cta_title']) || !empty($settings['footer_cta_text'] ?? $footerDefaults['cta_text']))
            <div class="mb-12 rounded-3xl border border-white/10 bg-white/[0.04] p-6 md:p-8 flex flex-col md:flex-row md:items-center md:justify-between gap-5">
                <div>
                    @if(!empty($settings['footer_badge_text'] ?? $footerDefaults['badge_text']))<p class="text-[11px] uppercase tracking-[0.28em] text-gold mb-3">{{ $settings['footer_badge_text'] ?? $footerDefaults['badge_text'] }}</p>@endif
                    @if(!empty($settings['footer_cta_title'] ?? $footerDefaults['cta_title']))<h3 class="font-display text-2xl md:text-3xl text-white">{{ $settings['footer_cta_title'] ?? $footerDefaults['cta_title'] }}</h3>@endif
                    @if(!empty($settings['footer_cta_text'] ?? $footerDefaults['cta_text']))<p class="mt-2 max-w-2xl text-sm leading-relaxed text-white/50">{{ $settings['footer_cta_text'] ?? $footerDefaults['cta_text'] }}</p>@endif
                </div>
                @if(!empty($settings['footer_cta_label'] ?? $footerDefaults['cta_label']))<a href="{{ $settings['footer_cta_url'] ?? $footerDefaults['cta_url'] }}" class="inline-flex justify-center rounded-full bg-gold px-6 py-3 font-semibold text-navy hover:opacity-90 transition">{{ $settings['footer_cta_label'] ?? $footerDefaults['cta_label'] }}</a>@endif
            </div>
        @endif
        <div class="grid grid-cols-1 lg:grid-cols-[1.15fr_1.35fr_.9fr] gap-10 mb-12">
            <div>
                <div class="flex items-center gap-3 mb-4">
                    @if (!empty($settings['logo']))
                        <img src="{{ url('storage/' . $settings['logo']) }}" class="h-10 w-auto brightness-0 invert" alt="{{ $schoolName }}">
                    @else
                        <div class="w-10 h-10 rounded-lg bg-gold flex items-center justify-center font-display font-bold text-navy">{{ strtoupper(substr($schoolName, 0, 1)) }}</div>
                    @endif
                    <div><p class="text-white font-display font-semibold">{{ $schoolName }}</p><p class="text-white/30 text-xs">Est. {{ tenant()?->created_at?->format('Y') }}</p></div>
                </div>
                @if (!empty($settings['footer_about_text'] ?? $footerDefaults['about_text']))<p class="text-sm leading-relaxed mb-5" style="color:color-mix(in srgb,var(--c-footer-text),transparent 25%)">{{ $settings['footer_about_text'] ?? $footerDefaults['about_text'] }}</p>@endif
                <div class="flex flex-wrap gap-2">@foreach ($socialLinks as $key => $label)@if (!empty($settings[$key]))<a href="{{ $settings[$key] }}" target="_blank" rel="noopener noreferrer" class="rounded-full border border-white/10 bg-white/[0.05] px-3 py-1.5 text-xs text-white/60 hover:text-white hover:border-gold/60 transition">{{ $label }}</a>@endif @endforeach</div>
            </div>
            <div class="grid grid-cols-2 md:grid-cols-3 gap-7">@foreach($linkGroups as $group)<div><h4 class="text-[12px] font-semibold uppercase tracking-widest text-gold mb-4">{{ $group['title'] }}</h4><div class="space-y-2.5">@foreach($group['links'] as $link)<a href="{{ $link['url'] }}" class="block text-sm text-white/45 hover:text-white transition">{{ $link['label'] }}</a>@endforeach</div></div>@endforeach</div>
            <div class="space-y-5">
                @if(count($highlights))<div><h4 class="text-[12px] font-semibold uppercase tracking-widest text-gold mb-4">Highlights</h4><div class="space-y-2.5">@foreach($highlights as $highlight)<p class="text-sm text-white/45">• {{ $highlight }}</p>@endforeach</div></div>@endif
                <div class="space-y-2 text-sm text-white/45">@if(!empty($settings['address']))<p>{{ $settings['address'] }}</p>@endif @if(!empty($settings['mobile_no']))<p><a href="tel:{{ $settings['mobile_no'] }}" class="hover:text-white transition">{{ $settings['mobile_no'] }}</a></p>@endif @if(!empty($settings['email']))<p><a href="mailto:{{ $settings['email'] }}" class="hover:text-white transition">{{ $settings['email'] }}</a></p>@endif @if(!empty($settings['working_hours']))<p>{{ $settings['working_hours'] }}</p>@endif</div>
            </div>
        </div>
        <div class="border-t border-white/[0.07] pt-6 flex flex-col md:flex-row items-center justify-between gap-3 text-xs text-white/30"><p>{{ $settings['copyright_text'] ?? '© ' . date('Y') . ' ' . $schoolName . '. All rights reserved.' }}</p>@if(count($legalLinks))<div class="flex flex-wrap items-center gap-4">@foreach($legalLinks as $link)<a href="{{ $link['url'] }}" class="hover:text-white transition">{{ $link['label'] }}</a>@endforeach</div>@endif</div>
    </div>
</footer>
