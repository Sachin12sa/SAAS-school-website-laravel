@extends('tenant.website.layouts.app')
@php
    $ct  = $sections['contact'] ?? [];
    $opt = $sections['options'] ?? [];
@endphp
@section('title', ($opt['page_title'] ?? 'Contact Us') . ' — ' . ($settings['school_name'] ?? ''))
@section('meta_description', $opt['meta_description'] ?? '')

@section('content')

    {{-- Banner --}}
    <div class="bg-navy py-16 px-6 relative overflow-hidden">
        @if(!empty($opt['banner_photo']))
            <img src="{{ asset('storage/'.$opt['banner_photo']) }}" alt=""
                 class="absolute inset-0 w-full h-full object-cover opacity-20">
        @endif
        <div class="max-w-7xl mx-auto relative">
            <p class="section-tag text-gold text-xs font-semibold uppercase tracking-widest mb-2">Get in touch</p>
            <h1 class="font-display text-5xl font-bold text-white">
                {{ !empty($ct['box_title']) ? $ct['box_title'] : 'Contact Us' }}
            </h1>
            @if(!empty($ct['box_description']))
                <p class="text-white/70 mt-3 max-w-2xl text-lg">{{ $ct['box_description'] }}</p>
            @endif
        </div>
    </div>

    <div class="max-w-7xl mx-auto px-6 py-16 grid grid-cols-1 lg:grid-cols-3 gap-12">

        {{-- Info sidebar --}}
        <div class="space-y-7">
            @if(!empty($ct['box_photo']))
                <img src="{{ asset('storage/'.$ct['box_photo']) }}" alt="Contact"
                     class="w-full rounded-xl object-cover max-h-48">
            @endif

            @php
                $addr  = $ct['address']  ?? $settings['address']   ?? '';
                $phone = $ct['phone']    ?? $settings['mobile_no']  ?? '';
                $email = $ct['email']    ?? $settings['email']      ?? '';
            @endphp

            @if($addr)
            <div class="flex gap-4">
                <div class="w-12 h-12 rounded-xl bg-navy/5 flex items-center justify-center text-xl flex-shrink-0">📍</div>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-400 mb-1">Address</p>
                    <p class="text-navy font-medium whitespace-pre-line">{{ $addr }}</p>
                </div>
            </div>
            @endif

            @if($phone)
            <div class="flex gap-4">
                <div class="w-12 h-12 rounded-xl bg-navy/5 flex items-center justify-center text-xl flex-shrink-0">📞</div>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-400 mb-1">Phone</p>
                    <p class="text-navy font-medium whitespace-pre-line">{{ $phone }}</p>
                </div>
            </div>
            @endif

            @if($email)
            <div class="flex gap-4">
                <div class="w-12 h-12 rounded-xl bg-navy/5 flex items-center justify-center text-xl flex-shrink-0">✉️</div>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-400 mb-1">Email</p>
                    <p class="text-navy font-medium whitespace-pre-line">{{ $email }}</p>
                </div>
            </div>
            @endif

            @if(!empty($settings['working_hours']))
            <div class="flex gap-4">
                <div class="w-12 h-12 rounded-xl bg-navy/5 flex items-center justify-center text-xl flex-shrink-0">🕐</div>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-400 mb-1">Working Hours</p>
                    <p class="text-navy font-medium">{{ $settings['working_hours'] }}</p>
                </div>
            </div>
            @endif

            {{-- Map embed --}}
            @if(!empty($ct['map_iframe']))
                <div class="rounded-xl overflow-hidden h-52 border border-gray-100 shadow-sm">
                    {!! $ct['map_iframe'] !!}
                </div>
            @endif
        </div>

        {{-- Contact Form --}}
        <div class="lg:col-span-2">
            @if(!empty($ct['form_title']))
                <h2 class="font-display text-2xl font-semibold text-navy mb-6">{{ $ct['form_title'] }}</h2>
            @endif

            <form method="POST" action="{{ route('contact.store') }}"
                  class="bg-white border border-gray-100 rounded-2xl p-8 shadow-sm space-y-5">
                @csrf

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1.5">Full name *</label>
                        <input name="name" type="text" required value="{{ old('name') }}"
                               class="w-full px-4 py-3 rounded-lg border border-gray-200 text-sm focus:outline-none focus:border-navy focus:ring-2 focus:ring-navy/10 transition-all"
                               placeholder="Your full name">
                        @error('name')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1.5">Email address *</label>
                        <input name="email" type="email" required value="{{ old('email') }}"
                               class="w-full px-4 py-3 rounded-lg border border-gray-200 text-sm focus:outline-none focus:border-navy focus:ring-2 focus:ring-navy/10 transition-all"
                               placeholder="your@email.com">
                        @error('email')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1.5">Phone number</label>
                        <input name="phone" type="tel" value="{{ old('phone') }}"
                               class="w-full px-4 py-3 rounded-lg border border-gray-200 text-sm focus:outline-none focus:border-navy focus:ring-2 focus:ring-navy/10 transition-all"
                               placeholder="+977-98XXXXXXXX">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1.5">Subject</label>
                        <input name="subject" type="text" value="{{ old('subject') }}"
                               class="w-full px-4 py-3 rounded-lg border border-gray-200 text-sm focus:outline-none focus:border-navy focus:ring-2 focus:ring-navy/10 transition-all"
                               placeholder="How can we help?">
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1.5">Message *</label>
                    <textarea name="message" rows="5" required
                              class="w-full px-4 py-3 rounded-lg border border-gray-200 text-sm focus:outline-none focus:border-navy focus:ring-2 focus:ring-navy/10 transition-all resize-none"
                              placeholder="Your message...">{{ old('message') }}</textarea>
                    @error('message')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>

                <button type="submit"
                        class="w-full py-4 bg-navy hover:bg-navy-mid text-white font-semibold rounded-lg transition-all hover:-translate-y-0.5 hover:shadow-lg">
                    {{ $ct['submit_button_text'] ?? 'Send message' }} →
                </button>
            </form>
        </div>
    </div>

@endsection
