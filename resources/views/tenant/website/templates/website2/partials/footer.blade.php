@php
    $footerDefaults = config('website_footer');
    $parseGroups = function (?string $raw): array {
        return collect(preg_split('/\r\n|\r|\n/', trim((string) $raw)))->filter()->map(function ($line) {
            $parts = collect(explode('|', $line))->map(fn ($part) => trim($part))->filter()->values();
            $title = $parts->shift();
            $links = $parts->map(function ($item) { [$label, $url] = array_pad(explode('=', $item, 2), 2, '#'); return ['label' => trim($label), 'url' => trim($url) ?: '#']; })->filter(fn ($item) => $item['label'] !== '')->values()->all();
            return ['title' => $title, 'links' => $links];
        })->filter(fn ($group) => $group['title'] && count($group['links']))->values()->all();
    };
    $parseLines = fn (?string $raw) => collect(preg_split('/\r\n|\r|\n/', trim((string) $raw)))->map(fn ($line) => trim($line))->filter()->values()->all();
    $parseLinks = function (?string $raw) use ($parseLines): array { return collect($parseLines($raw))->map(function ($line) { [$label, $url] = array_pad(explode('=', $line, 2), 2, '#'); return ['label' => trim($label), 'url' => trim($url) ?: '#']; })->filter(fn ($item) => $item['label'] !== '')->values()->all(); };
    $linkGroups = $parseGroups($settings['footer_link_groups'] ?? $footerDefaults['link_groups']) ?: [['title' => 'Explore', 'links' => [['label' => 'About', 'url' => '/about'], ['label' => 'Admissions', 'url' => '/admissions'], ['label' => 'Gallery', 'url' => '/gallery'], ['label' => 'Contact', 'url' => '/contact']]]];
    $highlights = $parseLines($settings['footer_highlights'] ?? $footerDefaults['highlights']);
    $legalLinks = $parseLinks($settings['footer_legal_links'] ?? $footerDefaults['legal_links']);
@endphp
<footer class="plus-footer-rich"><div class="plus-container">
@if(!empty($settings['footer_cta_title'] ?? $footerDefaults['cta_title']) || !empty($settings['footer_cta_text'] ?? $footerDefaults['cta_text']))<div class="plus-footer-cta"><div>@if(!empty($settings['footer_badge_text'] ?? $footerDefaults['badge_text']))<span>{{ $settings['footer_badge_text'] ?? $footerDefaults['badge_text'] }}</span>@endif @if(!empty($settings['footer_cta_title'] ?? $footerDefaults['cta_title']))<h3>{{ $settings['footer_cta_title'] ?? $footerDefaults['cta_title'] }}</h3>@endif @if(!empty($settings['footer_cta_text'] ?? $footerDefaults['cta_text']))<p>{{ $settings['footer_cta_text'] ?? $footerDefaults['cta_text'] }}</p>@endif</div>@if(!empty($settings['footer_cta_label'] ?? $footerDefaults['cta_label']))<a href="{{ $settings['footer_cta_url'] ?? $footerDefaults['cta_url'] }}" class="plus-btn">{{ $settings['footer_cta_label'] ?? $footerDefaults['cta_label'] }}</a>@endif</div>@endif
<div class="plus-footer-grid"><div><h2>{{ $schoolName }}</h2>@if(!empty($settings['footer_about_text'] ?? $footerDefaults['about_text']))<p>{{ $settings['footer_about_text'] ?? $footerDefaults['about_text'] }}</p>@endif<div class="plus-footer-contact">@if(!empty($settings['address']))<span>{{ $settings['address'] }}</span>@endif @if(!empty($settings['mobile_no']))<a href="tel:{{ $settings['mobile_no'] }}">{{ $settings['mobile_no'] }}</a>@endif @if(!empty($settings['email']))<a href="mailto:{{ $settings['email'] }}">{{ $settings['email'] }}</a>@endif @if(!empty($settings['working_hours']))<span>{{ $settings['working_hours'] }}</span>@endif</div></div>@foreach($linkGroups as $group)<div><h4>{{ $group['title'] }}</h4>@foreach($group['links'] as $link)<a href="{{ $link['url'] }}">{{ $link['label'] }}</a>@endforeach</div>@endforeach @if(count($highlights))<div><h4>Highlights</h4>@foreach($highlights as $highlight)<span>{{ $highlight }}</span>@endforeach</div>@endif</div>
<div class="plus-footer-bottom"><span>{{ $settings['copyright_text'] ?? '© ' . date('Y') . ' ' . $schoolName . '. All rights reserved.' }}</span>@if(count($legalLinks))<div>@foreach($legalLinks as $link)<a href="{{ $link['url'] }}">{{ $link['label'] }}</a>@endforeach</div>@endif</div>
</div></footer>
