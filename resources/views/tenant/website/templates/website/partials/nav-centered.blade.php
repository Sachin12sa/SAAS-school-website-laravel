{{-- Template 1 navbar — CENTERED with sub-labels. Logo left, captioned links centered, utilities in the top strip. Vars from nav.blade.php. --}}
<div class="hidden md:block bg-navy text-white/60">
    <div class="w-full px-5 lg:px-10 xl:px-14 min-h-[38px] flex items-center justify-between gap-4 text-xs">
        <div class="flex items-center gap-5 flex-shrink-0">
            @if(!empty($settings['phone']) || !empty($settings['mobile_no']))<span class="inline-flex items-center gap-2"><i class="bi bi-telephone-fill"></i>{{ $settings['phone'] ?? $settings['mobile_no'] }}</span>@endif
            @if(!empty($settings['email']) || !empty($settings['school_email']))<span class="inline-flex items-center gap-2"><i class="bi bi-envelope-fill"></i>{{ $settings['email'] ?? $settings['school_email'] }}</span>@endif
        </div>
        <div class="flex items-center gap-4 flex-wrap justify-end">
            @foreach($utilityNav as $item)
                @if($item->children->isEmpty())
                    <a href="{{ $item->url }}" target="{{ $item->target }}" class="hover:text-gold transition-colors whitespace-nowrap">{{ $item->title }}</a>
                @else
                    <div class="relative nav-dropdown">
                        <button class="inline-flex items-center gap-1 hover:text-gold transition-colors whitespace-nowrap">{{ $item->title }}<svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><polyline points="6 9 12 15 18 9"/></svg></button>
                        <div class="nav-dropdown-panel absolute top-full right-0 mt-2 w-52 bg-white rounded-xl shadow-2xl border border-gray-100/80 py-1.5 z-50 text-left">
                            @foreach($item->children as $child)<a href="{{ $child->url }}" target="{{ $child->target }}" class="block px-4 py-2.5 text-sm text-gray-700 hover:text-navy hover:bg-gold-pale transition-colors">{{ $child->title }}</a>@endforeach
                        </div>
                    </div>
                @endif
            @endforeach

            {{-- Calendar (links to the full calendar page) --}}
            <a href="{{ route('calendar.index') }}" class="inline-flex items-center gap-1.5 hover:text-gold transition-colors whitespace-nowrap"><i class="bi bi-calendar3"></i>Calendar</a>

            {{-- Student portal — only the sections kept enabled in Settings --}}
            @if($portalLinks->isNotEmpty())
                <div class="relative nav-dropdown">
                    <button class="inline-flex items-center gap-1.5 hover:text-gold transition-colors whitespace-nowrap"><i class="bi bi-person-circle"></i>Portal<svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><polyline points="6 9 12 15 18 9"/></svg></button>
                    <div class="nav-dropdown-panel absolute top-full right-0 mt-2 w-52 bg-white rounded-xl shadow-2xl border border-gray-100/80 py-1.5 z-50">
                        @foreach($portalLinks as [$label, $href, $key, $icon])<a href="{{ $href }}" class="flex items-center gap-2.5 px-4 py-2.5 text-sm text-gray-700 hover:text-navy hover:bg-gold-pale transition-colors"><i class="bi {{ $icon }} text-gold"></i>{{ $label }}</a>@endforeach
                    </div>
                </div>
            @endif

            <a href="{{ route('tenant.login') }}" class="inline-flex items-center gap-1.5 hover:text-gold transition-colors whitespace-nowrap"><i class="bi bi-box-arrow-in-right"></i>Login</a>

            @foreach(['facebook' => 'bi-facebook', 'instagram' => 'bi-instagram', 'youtube' => 'bi-youtube'] as $key => $icon)
                @if(!empty($settings[$key . '_url']))<a href="{{ $settings[$key . '_url'] }}" target="_blank" class="hover:text-gold transition-colors"><i class="bi {{ $icon }}"></i></a>@endif
            @endforeach
        </div>
    </div>
</div>

<div style="background:var(--c-nav-bg);color:var(--c-nav-text)">
    <div class="w-full px-5 lg:px-10 xl:px-14 grid grid-cols-[1fr_auto] lg:grid-cols-[auto_1fr_auto] items-center gap-4 h-[84px]">

        <a href="{{ route('tenant.home') }}" class="flex items-center gap-3 flex-shrink-0">
            @if (!empty($settings['logo']))
                <img src="{{ url('storage/' . $settings['logo']) }}" alt="{{ $settings['school_name'] ?? '' }}" class="h-11 w-auto">
            @else
                <div class="w-11 h-11 rounded-full bg-gold flex items-center justify-center font-display font-bold text-xl text-navy">{{ strtoupper(substr($settings['school_name'] ?? 'S', 0, 1)) }}</div>
            @endif
            <div class="hidden sm:block">
                <p class="font-display font-semibold text-[18px] leading-tight" style="color:var(--c-nav-text)">{{ $settings['school_name'] ?? tenant('name') }}</p>
                @if (!empty($settings['school_tagline']))<p class="text-[11px] uppercase tracking-[0.15em]" style="color:var(--c-gold)">{{ $settings['school_tagline'] }}</p>@endif
            </div>
        </a>

        <div class="hidden lg:flex items-center justify-center gap-7">
            @foreach($primaryNav as $item)
                @php
                    $cap = $navCaptions[strtolower(trim($item->title))] ?? null;
                    $active = $item->url === route('tenant.home') ? request()->routeIs('tenant.home') : $curPath === $pathOf($item->url);
                @endphp
                @if($item->children->isEmpty())
                    <a href="{{ $item->url }}" target="{{ $item->target }}" class="group text-center leading-tight">
                        <span class="block text-[15px] font-semibold transition-colors group-hover:text-gold" style="color:{{ $active ? 'var(--c-gold)' : 'var(--c-nav-text)' }}">{{ $item->title }}</span>
                        @if($cap)<span class="block text-[11px] mt-0.5" style="color:color-mix(in srgb,var(--c-nav-text),transparent 52%)">{{ $cap }}</span>@endif
                    </a>
                @else
                    <div class="relative nav-dropdown text-center leading-tight">
                        <button class="group" aria-haspopup="true">
                            <span class="flex items-center justify-center gap-1 text-[15px] font-semibold transition-colors group-hover:text-gold" style="color:{{ $active ? 'var(--c-gold)' : 'var(--c-nav-text)' }}">{{ $item->title }}<svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><polyline points="6 9 12 15 18 9"/></svg></span>
                            @if($cap)<span class="block text-[11px] mt-0.5" style="color:color-mix(in srgb,var(--c-nav-text),transparent 52%)">{{ $cap }}</span>@endif
                        </button>
                        <div class="nav-dropdown-panel absolute top-full left-1/2 -translate-x-1/2 mt-3 w-52 bg-white rounded-xl shadow-2xl border border-gray-100/80 py-1.5 text-left z-50">
                            @foreach($item->children as $child)<a href="{{ $child->url }}" target="{{ $child->target }}" class="block px-4 py-2.5 text-sm text-gray-700 hover:text-navy hover:bg-gold-pale transition-colors">{{ $child->title }}</a>@endforeach
                        </div>
                    </div>
                @endif
            @endforeach
        </div>

        <div class="flex items-center justify-end gap-2">
            @if($admissionsOpen)<a href="{{ route('admissions') }}" class="hidden lg:inline-block px-5 py-2.5 rounded-full bg-gold hover:bg-gold-light text-navy text-sm font-semibold transition-all hover:-translate-y-0.5 hover:shadow-[0_6px_20px_rgba(200,146,42,.4)] active:scale-[0.97]">Apply Now</a>@endif
            <button id="mobile-menu-btn" class="lg:hidden p-2 rounded-lg hover:bg-gold-pale transition-colors" style="color:var(--c-nav-text)" aria-label="Toggle menu" aria-expanded="false" aria-controls="mobile-menu">
                <svg id="mobile-menu-icon" class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>
        </div>
    </div>
</div>
