{{-- Template 1 navbar — MODERN pill. Thin gold accent, logo left, links in a soft pill, rounded CTA. Vars from nav.blade.php. --}}
<div class="h-[3px] bg-gold"></div>
<div style="background:var(--c-nav-bg);color:var(--c-nav-text)">
    <div class="w-full px-5 lg:px-10 xl:px-14 flex items-center justify-between gap-4 h-[78px]">

        <a href="{{ route('tenant.home') }}" class="flex items-center gap-3 flex-shrink-0">
            @if (!empty($settings['logo']))
                <img src="{{ url('storage/' . $settings['logo']) }}" alt="{{ $settings['school_name'] ?? '' }}" class="h-10 w-auto">
            @else
                <div class="w-11 h-11 rounded-xl bg-navy flex items-center justify-center font-display font-bold text-xl text-gold">{{ strtoupper(substr($settings['school_name'] ?? 'S', 0, 1)) }}</div>
            @endif
            <div class="hidden sm:block">
                <p class="font-display font-semibold text-[17px] leading-tight" style="color:var(--c-nav-text)">{{ $settings['school_name'] ?? tenant('name') }}</p>
                @if (!empty($settings['school_tagline']))<p class="text-[11px] uppercase tracking-wider" style="color:color-mix(in srgb,var(--c-nav-text),transparent 42%)">{{ $settings['school_tagline'] }}</p>@endif
            </div>
        </a>

        <div class="hidden lg:flex items-center gap-0.5 rounded-full p-1.5" style="background:color-mix(in srgb,var(--c-nav-text),transparent 92%)">
            @foreach($primaryNav as $item)
                @php $active = $item->url === route('tenant.home') ? request()->routeIs('tenant.home') : $curPath === $pathOf($item->url); @endphp
                @if($item->children->isEmpty())
                    <a href="{{ $item->url }}" target="{{ $item->target }}" class="px-4 py-2 rounded-full text-sm font-medium transition-colors {{ $active ? 'bg-navy text-white' : 'hover:bg-black/5' }}" @style(['color:var(--c-nav-text)' => !$active])>{{ $item->title }}</a>
                @else
                    <div class="relative nav-dropdown">
                        <button class="px-4 py-2 rounded-full text-sm font-medium flex items-center gap-1 transition-colors {{ $active ? 'bg-navy text-white' : 'hover:bg-black/5' }}" @style(['color:var(--c-nav-text)' => !$active]) aria-haspopup="true">{{ $item->title }}<svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><polyline points="6 9 12 15 18 9"/></svg></button>
                        <div class="nav-dropdown-panel absolute top-full left-0 mt-3 w-52 bg-white rounded-xl shadow-2xl border border-gray-100/80 py-1.5 z-50">
                            @foreach($item->children as $child)<a href="{{ $child->url }}" target="{{ $child->target }}" class="block px-4 py-2.5 text-sm text-gray-700 hover:text-navy hover:bg-gold-pale transition-colors">{{ $child->title }}</a>@endforeach
                        </div>
                    </div>
                @endif
            @endforeach
            @if($utilityNav->isNotEmpty())
                <div class="relative nav-dropdown">
                    <button class="px-4 py-2 rounded-full text-sm font-medium flex items-center gap-1 hover:bg-black/5 transition-colors" style="color:var(--c-nav-text)" aria-haspopup="true">More<svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><polyline points="6 9 12 15 18 9"/></svg></button>
                    <div class="nav-dropdown-panel absolute top-full right-0 mt-3 w-56 bg-white rounded-xl shadow-2xl border border-gray-100/80 py-1.5 z-50">
                        @foreach($utilityNav as $item)
                            <a href="{{ $item->url }}" target="{{ $item->target }}" class="block px-4 py-2.5 text-sm text-gray-700 hover:text-navy hover:bg-gold-pale transition-colors">{{ $item->title }}</a>
                            @foreach($item->children as $child)<a href="{{ $child->url }}" target="{{ $child->target }}" class="block px-7 py-2 text-xs text-gray-500 hover:text-navy hover:bg-gold-pale transition-colors">{{ $child->title }}</a>@endforeach
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        <div class="flex items-center gap-2">
            @include('tenant.website.templates.website.partials.nav-actions')
            <button id="mobile-menu-btn" class="lg:hidden p-2 rounded-lg hover:bg-gold-pale transition-colors" style="color:var(--c-nav-text)" aria-label="Toggle menu" aria-expanded="false" aria-controls="mobile-menu">
                <svg id="mobile-menu-icon" class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>
        </div>
    </div>
</div>
