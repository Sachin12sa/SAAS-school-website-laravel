@extends('tenant.website.layouts.app')
@php
    $ct  = $sections['contact'] ?? [];
    $opt = $sections['options'] ?? [];
@endphp
@section('title', ($opt['page_title'] ?? 'Contact Us') . ' — ' . ($settings['school_name'] ?? ''))
@section('meta_description', $opt['meta_description'] ?? '')

@section('content')

    {{-- Page banner --}}
    <div class="bg-navy py-20 px-6 relative overflow-hidden">
        @if (!empty($opt['banner_photo']))
            <img src="{{ url('storage/' . $opt['banner_photo']) }}" alt=""
                 class="absolute inset-0 w-full h-full object-cover opacity-20" loading="eager">
        @endif
        <div class="absolute inset-0 page-banner-overlay"></div>
        <div class="max-w-7xl mx-auto relative">
            <p class="section-tag text-gold text-xs font-semibold uppercase tracking-widest mb-3">Get in touch</p>
            <h1 class="font-display text-5xl font-bold text-white">
                {{ !empty($ct['box_title']) ? $ct['box_title'] : 'Contact Us' }}
            </h1>
            @if (!empty($ct['box_description']))
                <p class="text-white/65 mt-3 max-w-2xl text-lg leading-relaxed">{{ $ct['box_description'] }}</p>
            @endif
        </div>
    </div>

    <div class="max-w-7xl mx-auto px-6 py-16 grid grid-cols-1 lg:grid-cols-3 gap-12">

        {{-- Info sidebar --}}
        <div class="space-y-6" data-animate>
            @if (!empty($ct['box_photo']))
                <img src="{{ url('storage/' . $ct['box_photo']) }}" alt="Contact"
                     class="w-full rounded-2xl object-cover max-h-52 shadow-sm">
            @endif

            @php
                $addr  = $ct['address']  ?? $settings['address']   ?? '';
                $phone = $ct['phone']    ?? $settings['mobile_no']  ?? '';
                $email = $ct['email']    ?? $settings['email']      ?? '';
            @endphp

            @php
                $contactItems = [];
                if ($addr)  $contactItems[] = ['type'=>'addr',  'label'=>'Address',       'value'=>$addr,  'href'=>null,               'svg'=>'<path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/><circle cx="12" cy="10" r="3"/>'];
                if ($phone) $contactItems[] = ['type'=>'phone', 'label'=>'Phone',          'value'=>$phone, 'href'=>'tel:'.$phone,      'svg'=>'<path d="M22 16.92v3a2 2 0 01-2.18 2 19.79 19.79 0 01-8.63-3.07A19.5 19.5 0 013.07 8.63 19.79 19.79 0 01.06 3a2 2 0 012-2.18h3a2 2 0 012 1.72c.127.96.361 1.903.7 2.81a2 2 0 01-.45 2.11L6.91 8.91a16 16 0 006.18 6.18l1.27-1.27a2 2 0 012.11-.45 12.84 12.84 0 002.81.7A2 2 0 0122 16.92z"/>'];
                if ($email) $contactItems[] = ['type'=>'email', 'label'=>'Email',          'value'=>$email, 'href'=>'mailto:'.$email,   'svg'=>'<path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/>'];
                if (!empty($settings['working_hours'])) $contactItems[] = ['type'=>'hours','label'=>'Working Hours','value'=>$settings['working_hours'],'href'=>null,'svg'=>'<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>'];
            @endphp

            @foreach ($contactItems as $ci)
                @if ($ci['href'])
                    <a href="{{ $ci['href'] }}" class="flex gap-4 group">
                @else
                    <div class="flex gap-4">
                @endif
                    <div class="w-12 h-12 rounded-xl bg-navy/[0.06] flex items-center justify-center flex-shrink-0
                                group-hover:bg-navy group-hover:text-white transition-colors duration-200 text-navy">
                        <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.75"
                             stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                            {!! $ci['svg'] !!}
                        </svg>
                    </div>
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-widest text-gray-400 mb-1">{{ $ci['label'] }}</p>
                        <p class="text-navy font-medium leading-relaxed whitespace-pre-line text-[15px]
                                  {{ $ci['href'] ? 'group-hover:text-gold transition-colors' : '' }}">
                            {{ $ci['value'] }}
                        </p>
                    </div>
                @if ($ci['href'])
                    </a>
                @else
                    </div>
                @endif
            @endforeach

            {{-- Map embed --}}
            @if (!empty($ct['map_iframe']))
                <div class="rounded-2xl overflow-hidden h-52 border border-gray-100 shadow-sm">
                    {!! $ct['map_iframe'] !!}
                </div>
            @endif
        </div>

        {{-- Contact Form --}}
        <div class="lg:col-span-2" data-animate data-animate-delay="150">
            @if (!empty($ct['form_title']))
                <h2 class="font-display text-2xl font-semibold text-navy mb-7">{{ $ct['form_title'] }}</h2>
            @else
                <h2 class="font-display text-2xl font-semibold text-navy mb-7">Send us a message</h2>
            @endif

            <form method="POST" action="{{ route('contact.store') }}"
                  class="bg-white border border-gray-100 rounded-2xl p-8 shadow-sm space-y-5"
                  id="contact-form">
                @csrf

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <label for="contact_name" class="block text-sm font-semibold text-gray-700 mb-1.5">
                            Full name <span class="text-red-500">*</span>
                        </label>
                        <input id="contact_name" name="name" type="text" required
                               value="{{ old('name') }}" autocomplete="name"
                               class="w-full px-4 py-3 rounded-xl border border-gray-200 text-sm text-gray-900
                                      focus:outline-none focus:border-navy focus:ring-2 focus:ring-navy/10
                                      transition-all placeholder:text-gray-400"
                               placeholder="Your full name">
                        @error('name')
                            <p class="text-red-500 text-xs mt-1.5 flex items-center gap-1">
                                <svg width="12" height="12" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                                {{ $message }}
                            </p>
                        @enderror
                    </div>
                    <div>
                        <label for="contact_email" class="block text-sm font-semibold text-gray-700 mb-1.5">
                            Email address <span class="text-red-500">*</span>
                        </label>
                        <input id="contact_email" name="email" type="email" required
                               value="{{ old('email') }}" autocomplete="email"
                               class="w-full px-4 py-3 rounded-xl border border-gray-200 text-sm text-gray-900
                                      focus:outline-none focus:border-navy focus:ring-2 focus:ring-navy/10
                                      transition-all placeholder:text-gray-400"
                               placeholder="your@email.com">
                        @error('email')
                            <p class="text-red-500 text-xs mt-1.5">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <label for="contact_phone" class="block text-sm font-semibold text-gray-700 mb-1.5">Phone number</label>
                        <input id="contact_phone" name="phone" type="tel"
                               value="{{ old('phone') }}" autocomplete="tel"
                               class="w-full px-4 py-3 rounded-xl border border-gray-200 text-sm text-gray-900
                                      focus:outline-none focus:border-navy focus:ring-2 focus:ring-navy/10
                                      transition-all placeholder:text-gray-400"
                               placeholder="+977-98XXXXXXXX">
                    </div>
                    <div>
                        <label for="contact_subject" class="block text-sm font-semibold text-gray-700 mb-1.5">Subject</label>
                        <input id="contact_subject" name="subject" type="text"
                               value="{{ old('subject') }}"
                               class="w-full px-4 py-3 rounded-xl border border-gray-200 text-sm text-gray-900
                                      focus:outline-none focus:border-navy focus:ring-2 focus:ring-navy/10
                                      transition-all placeholder:text-gray-400"
                               placeholder="How can we help?">
                    </div>
                </div>

                <div>
                    <label for="contact_message" class="block text-sm font-semibold text-gray-700 mb-1.5">
                        Message <span class="text-red-500">*</span>
                    </label>
                    <textarea id="contact_message" name="message" rows="5" required
                              class="w-full px-4 py-3 rounded-xl border border-gray-200 text-sm text-gray-900
                                     focus:outline-none focus:border-navy focus:ring-2 focus:ring-navy/10
                                     transition-all resize-none placeholder:text-gray-400"
                              placeholder="Your message...">{{ old('message') }}</textarea>
                    @error('message')
                        <p class="text-red-500 text-xs mt-1.5">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit" id="contact-submit"
                        class="w-full py-4 bg-navy hover:bg-navy-mid text-white font-semibold rounded-xl
                               transition-all duration-150 hover:-translate-y-0.5 hover:shadow-xl
                               active:scale-[0.98] flex items-center justify-center gap-2">
                    <span id="contact-btn-text">{{ $ct['submit_button_text'] ?? 'Send message' }}</span>
                    <svg id="contact-btn-arrow" width="16" height="16" fill="none" stroke="currentColor"
                         stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                        <path d="M5 12h14M12 5l7 7-7 7"/>
                    </svg>
                    <svg id="contact-btn-spin" class="hidden animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
                    </svg>
                </button>
            </form>
        </div>
    </div>

@endsection

@push('scripts')
<script>
document.getElementById('contact-form')?.addEventListener('submit', function () {
    var btn   = document.getElementById('contact-submit');
    var text  = document.getElementById('contact-btn-text');
    var arrow = document.getElementById('contact-btn-arrow');
    var spin  = document.getElementById('contact-btn-spin');
    if (btn) { btn.disabled = true; btn.classList.add('opacity-75'); }
    if (text)  text.textContent = 'Sending…';
    if (arrow) arrow.classList.add('hidden');
    if (spin)  spin.classList.remove('hidden');
});
</script>
@endpush
