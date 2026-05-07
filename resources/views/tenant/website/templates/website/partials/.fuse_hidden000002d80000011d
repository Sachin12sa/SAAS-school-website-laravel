<footer style="background:var(--c-footer-bg);color:var(--c-footer-text)">
    <div class="max-w-7xl mx-auto px-6 pt-16 pb-8">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-12 mb-12">

            {{-- Brand column --}}
            <div class="md:col-span-1">
                <div class="flex items-center gap-3 mb-4">
                    @if (!empty($settings['logo']))
                        <img src="{{ url('storage/' . $settings['logo']) }}" class="h-10 w-auto brightness-0 invert" alt="{{ $settings['school_name'] ?? '' }}">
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

                @if (!empty($settings['footer_about_text'] ?? $settings['footer_about'] ?? null))
                    <p class="text-sm leading-relaxed mb-5" style="color:color-mix(in srgb,var(--c-footer-text),transparent 25%)">
                        {{ $settings['footer_about_text'] ?? $settings['footer_about'] }}
                    </p>
                @endif

                {{-- Social links with proper SVG icons --}}
                @php
                    $socialLinks = [
                        'facebook_url'  => [
                            'label' => 'Facebook',
                            'svg'   => '<path d="M18 2h-3a5 5 0 00-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 011-1h3z"/>',
                        ],
                        'twitter_url'   => [
                            'label' => 'X (Twitter)',
                            'svg'   => '<path d="M4 4l16 16M4 20L20 4"/>',
                        ],
                        'instagram_url' => [
                            'label' => 'Instagram',
                            'svg'   => '<rect x="2" y="2" width="20" height="20" rx="5" ry="5"/><path d="M16 11.37A4 4 0 1112.63 8 4 4 0 0116 11.37z"/><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"/>',
                        ],
                        'youtube_url'   => [
                            'label' => 'YouTube',
                            'svg'   => '<path d="M22.54 6.42a2.78 2.78 0 00-1.95-1.96C18.88 4 12 4 12 4s-6.88 0-8.59.46a2.78 2.78 0 00-1.95 1.96A29 29 0 001 12a29 29 0 00.46 5.58A2.78 2.78 0 003.41 19.6C5.12 20 12 20 12 20s6.88 0 8.59-.4a2.78 2.78 0 001.95-1.95A29 29 0 0023 12a29 29 0 00-.46-5.58z"/><polygon points="9.75 15.02 15.5 12 9.75 8.98 9.75 15.02"/>',
                        ],
                        'linkedin_url'  => [
                            'label' => 'LinkedIn',
                            'svg'   => '<path d="M16 8a6 6 0 016 6v7h-4v-7a2 2 0 00-2-2 2 2 0 00-2 2v7h-4v-7a6 6 0 016-6z"/><rect x="2" y="9" width="4" height="12"/><circle cx="4" cy="4" r="2"/>',
                        ],
                    ];
                @endphp
                <div class="flex gap-2.5">
                    @foreach ($socialLinks as $key => $social)
                        @if (!empty($settings[$key]))
                            <a href="{{ $settings[$key] }}" target="_blank" rel="noopener noreferrer"
                               aria-label="{{ $social['label'] }}"
                               class="w-9 h-9 rounded-lg bg-white/[0.06] border border-white/10 flex items-center justify-center
                                      hover:bg-gold hover:border-gold hover:text-navy text-white/50
                                      transition-all duration-150 active:scale-95">
                                <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2"
                                     stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                                    {!! $social['svg'] !!}
                                </svg>
                            </a>
                        @endif
                    @endforeach
                </div>
            </div>

            {{-- Quick links --}}
            <div>
                <h4 class="text-[12px] font-semibold uppercase tracking-widest text-gold mb-5">Quick Links</h4>
                <div class="space-y-2.5">
                    @foreach ([
                        ['About',      'about'],
                        ['Admissions', 'admissions'],
                        ['News',       'news.index'],
                        ['Events',     'events.index'],
                        ['Gallery',    'gallery.index'],
                        ['Contact',    'contact'],
                    ] as [$label, $routeName])
                        <a href="{{ route($routeName) }}"
                           class="flex items-center gap-2 text-sm text-white/40 hover:text-white transition-colors group">
                            <span class="w-1 h-1 rounded-full bg-gold/40 group-hover:bg-gold transition-colors flex-shrink-0"></span>
                            {{ $label }}
                        </a>
                    @endforeach
                </div>
            </div>

            {{-- Student portal --}}
            <div>
                <h4 class="text-[12px] font-semibold uppercase tracking-widest text-gold mb-5">Student Portal</h4>
                <div class="space-y-2.5">
                    @foreach ([
                        ['Admit Card',   '#'],
                        ['Exam Results', '#'],
                        ['Certificates', '#'],
                        ['Fee Portal',   '#'],
                        ['Teachers',     route('teachers.index')],
                    ] as [$label, $url])
                        <a href="{{ $url }}"
                           class="flex items-center gap-2 text-sm text-white/40 hover:text-white transition-colors group">
                            <span class="w-1 h-1 rounded-full bg-gold/40 group-hover:bg-gold transition-colors flex-shrink-0"></span>
                            {{ $label }}
                        </a>
                    @endforeach
                </div>
            </div>

            {{-- Contact info with SVG icons --}}
            <div>
                <h4 class="text-[12px] font-semibold uppercase tracking-widest text-gold mb-5">Contact Us</h4>
                <div class="space-y-4">
                    @if (!empty($settings['address']))
                        <div class="flex items-start gap-3 text-sm text-white/40">
                            <span class="flex-shrink-0 mt-0.5">
                                <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2"
                                     stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                                    <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/>
                                    <circle cx="12" cy="10" r="3"/>
                                </svg>
                            </span>
                            <span>{{ $settings['address'] }}</span>
                        </div>
                    @endif
                    @if (!empty($settings['mobile_no']))
                        <a href="tel:{{ $settings['mobile_no'] }}"
                           class="flex items-center gap-3 text-sm text-white/40 hover:text-white transition-colors">
                            <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2"
                                 stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                                <path d="M22 16.92v3a2 2 0 01-2.18 2 19.79 19.79 0 01-8.63-3.07A19.5 19.5 0 013.07 8.63 19.79 19.79 0 01.06 3a2 2 0 012-2.18h3a2 2 0 012 1.72c.127.96.361 1.903.7 2.81a2 2 0 01-.45 2.11L6.91 8.91a16 16 0 006.18 6.18l1.27-1.27a2 2 0 012.11-.45 12.84 12.84 0 002.81.7A2 2 0 0122 16.92z"/>
                            </svg>
                            {{ $settings['mobile_no'] }}
                        </a>
                    @endif
                    @if (!empty($settings['email']))
                        <a href="mailto:{{ $settings['email'] }}"
                           class="flex items-center gap-3 text-sm text-white/40 hover:text-white transition-colors">
                            <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2"
                                 stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                                <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/>
                                <polyline points="22,6 12,13 2,6"/>
                            </svg>
                            {{ $settings['email'] }}
                        </a>
                    @endif
                    @if (!empty($settings['working_hours']))
                        <div class="flex items-center gap-3 text-sm text-white/40">
                            <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2"
                                 stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                                <circle cx="12" cy="12" r="10"/>
                                <polyline points="12 6 12 12 16 14"/>
                            </svg>
                            {{ $settings['working_hours'] }}
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Bottom bar --}}
        <div class="border-t border-white/[0.07] pt-6 flex flex-col md:flex-row items-center justify-between gap-3 text-xs text-white/25">
            <p>
                {{ $settings['copyright_text'] ?? '© ' . date('Y') . ' ' . ($settings['cms_title'] ?? tenant('name')) . '. All rights reserved.' }}
            </p>
            <p>Powered by <a href="#" class="text-gold/50 hover:text-gold transition-colors">VidyaSetu</a></p>
        </div>
    </div>
</footer>
