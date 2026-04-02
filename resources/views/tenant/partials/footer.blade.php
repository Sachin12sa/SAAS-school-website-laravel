<footer class="bg-[#07172e] text-white/60">
    <div class="max-w-7xl mx-auto px-6 pt-16 pb-8">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-12 mb-12">

            {{-- Brand column --}}
            <div class="md:col-span-1">
                <div class="flex items-center gap-3 mb-4">
                    @if (!empty($settings['logo']))
                        <img src="{{ asset($settings['logo']) }}" class="h-10 w-auto brightness-0 invert" alt="">
                    @else
                        <div
                            class="w-10 h-10 rounded-lg bg-gold flex items-center justify-center font-display font-bold text-navy">
                            {{ strtoupper(substr($settings['school_name'] ?? 'S', 0, 1)) }}
                        </div>
                    @endif
                    <div>
                        <p class="text-white font-display font-semibold">{{ $settings['school_name'] ?? tenant('name') }}
                        </p>
                        <p class="text-white/30 text-xs">
                            Est. {{ tenant()?->created_at?->format('Y') }}
                        </p>
                    </div>
                </div>
                <p class="text-sm leading-relaxed text-white/40">{{ $settings['school_tagline'] ?? '' }}</p>

                {{-- Social links --}}
                <div class="flex gap-3 mt-5">
                    @foreach (['facebook' => 'f', 'twitter' => 't', 'instagram' => 'in', 'youtube' => 'yt'] as $key => $label)
                        @if (!empty($settings[$key]))
                            <a href="{{ $settings[$key] }}" target="_blank"
                                class="w-8 h-8 rounded-lg bg-white/5 border border-white/10 flex items-center justify-center text-xs hover:bg-gold hover:text-navy hover:border-gold transition-all">
                                {{ strtoupper($label) }}
                            </a>
                        @endif
                    @endforeach
                </div>
            </div>

            {{-- Footer menu columns --}}
            <div>
                <h4 class="text-[13px] font-semibold uppercase tracking-widest text-gold mb-5">Quick links</h4>
                <div class="space-y-3">
                    @foreach ([['About', 'about'], ['Academics', '#'], ['Admissions', 'admissions'], ['Gallery', 'gallery.index'], ['Contact', 'contact']] as [$label, $route])
                        <a href="{{ Str::startsWith($route, '#') ? $route : route($route) }}"
                            class="block text-sm text-white/45 hover:text-white transition-colors">{{ $label }}</a>
                    @endforeach
                </div>
            </div>

            <div>
                <h4 class="text-[13px] font-semibold uppercase tracking-widest text-gold mb-5">Student portal</h4>
                <div class="space-y-3">
                    @foreach (['Admit Card', 'Exam Results', 'Certificates', 'Fee Portal', 'E-Library'] as $link)
                        <a href="#"
                            class="block text-sm text-white/45 hover:text-white transition-colors">{{ $link }}</a>
                    @endforeach
                </div>
            </div>

            <div>
                <h4 class="text-[13px] font-semibold uppercase tracking-widest text-gold mb-5">Contact us</h4>
                <div class="space-y-3 text-sm text-white/45">
                    @if (!empty($settings['school_address']))
                        <p>📍 {{ $settings['school_address'] }}</p>
                    @endif
                    @if (!empty($settings['school_phone']))
                        <a href="tel:{{ $settings['school_phone'] }}"
                            class="block hover:text-white transition-colors">📞 {{ $settings['school_phone'] }}</a>
                    @endif
                    @if (!empty($settings['school_email']))
                        <a href="mailto:{{ $settings['school_email'] }}"
                            class="block hover:text-white transition-colors">✉ {{ $settings['school_email'] }}</a>
                    @endif
                </div>
            </div>
        </div>

        {{-- Bottom bar --}}
        <div
            class="border-t border-white/[0.07] pt-6 flex flex-col md:flex-row items-center justify-between gap-3 text-xs text-white/30">
            <p>© {{ date('Y') }} {{ $settings['school_name'] ?? tenant('name') }}. All rights reserved.</p>
            <p>Powered by <span class="text-gold/60">SchoolSaaS</span></p>
        </div>
    </div>
</footer>
