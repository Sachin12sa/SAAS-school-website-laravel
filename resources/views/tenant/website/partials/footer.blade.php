<footer class="bg-[#07172e] text-white/60">
    <div class="max-w-7xl mx-auto px-6 pt-16 pb-8">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-12 mb-12">

            {{-- Brand column --}}
            <div class="md:col-span-1">
                <div class="flex items-center gap-3 mb-4">
                    @if (!empty($settings['logo']))
                        <img src="{{ asset('storage/'.$settings['logo']) }}" class="h-10 w-auto brightness-0 invert" alt="">
                    @else
                        <div class="w-10 h-10 rounded-lg bg-gold flex items-center justify-center font-display font-bold text-navy">
                            {{ strtoupper(substr($settings['cms_title'] ?? $settings['school_name'] ?? 'S', 0, 1)) }}
                        </div>
                    @endif
                    <div>
                        <p class="text-white font-display font-semibold">
                            {{ $settings['cms_title'] ?? $settings['school_name'] ?? tenant('name') }}
                        </p>
                        <p class="text-white/30 text-xs">Est. {{ tenant()?->created_at?->format('Y') }}</p>
                    </div>
                </div>

                @if(!empty($settings['footer_about']))
                    <p class="text-sm leading-relaxed text-white/40">{{ $settings['footer_about'] }}</p>
                @endif

                {{-- Social links (keys from SiteSetting admin panel) --}}
                @php
                    $socials = [
                        'facebook_url'  => ['label'=>'FB', 'icon'=>'f'],
                        'twitter_url'   => ['label'=>'TW', 'icon'=>'t'],
                        'instagram_url' => ['label'=>'IG', 'icon'=>'in'],
                        'youtube_url'   => ['label'=>'YT', 'icon'=>'yt'],
                        'linkedin_url'  => ['label'=>'LI', 'icon'=>'li'],
                    ];
                @endphp
                <div class="flex gap-3 mt-5">
                    @foreach ($socials as $key => $social)
                        @if (!empty($settings[$key]))
                            <a href="{{ $settings[$key] }}" target="_blank"
                               class="w-8 h-8 rounded-lg bg-white/5 border border-white/10 flex items-center justify-center text-xs font-bold hover:bg-gold hover:text-navy hover:border-gold transition-all">
                                {{ $social['icon'] }}
                            </a>
                        @endif
                    @endforeach
                </div>
            </div>

            {{-- Quick links --}}
            <div>
                <h4 class="text-[13px] font-semibold uppercase tracking-widest text-gold mb-5">Quick links</h4>
                <div class="space-y-3">
                    @foreach ([
                        ['About',      'about'],
                        ['Admissions', 'admissions'],
                        ['News',       'news.index'],
                        ['Events',     'events.index'],
                        ['Gallery',    'gallery.index'],
                        ['Contact',    'contact'],
                    ] as [$label, $routeName])
                        <a href="{{ route($routeName) }}"
                           class="block text-sm text-white/45 hover:text-white transition-colors">{{ $label }}</a>
                    @endforeach
                </div>
            </div>

            {{-- Student portal --}}
            <div>
                <h4 class="text-[13px] font-semibold uppercase tracking-widest text-gold mb-5">Student portal</h4>
                <div class="space-y-3">
                    @foreach (['Admit Card', 'Exam Results', 'Certificates', 'Fee Portal', 'Teachers'] as $link)
                        <a href="#" class="block text-sm text-white/45 hover:text-white transition-colors">{{ $link }}</a>
                    @endforeach
                </div>
            </div>

            {{-- Contact info (using correct SiteSetting keys) --}}
            <div>
                <h4 class="text-[13px] font-semibold uppercase tracking-widest text-gold mb-5">Contact us</h4>
                <div class="space-y-3 text-sm text-white/45">
                    @if (!empty($settings['address']))
                        <p class="flex items-start gap-2"><span>📍</span>{{ $settings['address'] }}</p>
                    @endif
                    @if (!empty($settings['mobile_no']))
                        <a href="tel:{{ $settings['mobile_no'] }}" class="flex items-center gap-2 hover:text-white transition-colors">
                            <span>📞</span>{{ $settings['mobile_no'] }}
                        </a>
                    @endif
                    @if (!empty($settings['email']))
                        <a href="mailto:{{ $settings['email'] }}" class="flex items-center gap-2 hover:text-white transition-colors">
                            <span>✉</span>{{ $settings['email'] }}
                        </a>
                    @endif
                    @if (!empty($settings['working_hours']))
                        <p class="flex items-center gap-2"><span>🕐</span>{{ $settings['working_hours'] }}</p>
                    @endif
                </div>
            </div>
        </div>

        {{-- Bottom bar --}}
        <div class="border-t border-white/[0.07] pt-6 flex flex-col md:flex-row items-center justify-between gap-3 text-xs text-white/30">
            <p>
                {{ $settings['copyright_text'] ?? '© '.date('Y').' '.($settings['cms_title'] ?? tenant('name')).'. All rights reserved.' }}
            </p>
            <p>Powered by <span class="text-gold/60">VidyaSetu</span></p>
        </div>
    </div>
</footer>
