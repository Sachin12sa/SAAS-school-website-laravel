@extends('tenant.layouts.app')
@section('title', 'Contact Us — ' . ($settings['school_name'] ?? ''))

@section('content')
    <div class="bg-navy py-16 px-6">
        <div class="max-w-7xl mx-auto">
            <p class="section-tag text-gold text-xs font-semibold uppercase tracking-widest mb-2">Get in touch</p>
            <h1 class="font-display text-5xl font-bold text-white">Contact <em class="italic text-gold-light">us</em></h1>
        </div>
    </div>

    <div class="max-w-7xl mx-auto px-6 py-16 grid grid-cols-1 lg:grid-cols-3 gap-12">

        {{-- Info --}}
        <div class="space-y-8">
            @foreach ([['📍', 'Address', $settings['school_address'] ?? 'Not set'], ['📞', 'Phone', $settings['school_phone'] ?? 'Not set'], ['✉', 'Email', $settings['school_email'] ?? 'Not set']] as [$icon, $label, $value])
                <div class="flex gap-4">
                    <div class="w-12 h-12 rounded-xl bg-navy/5 flex items-center justify-center text-xl flex-shrink-0">
                        {{ $icon }}</div>
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-gray-400 mb-0.5">{{ $label }}
                        </p>
                        <p class="text-navy font-medium">{{ $value }}</p>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Form --}}
        <div class="lg:col-span-2">
            <form method="POST" action="{{ route('contact.store') }}"
                class="bg-white border border-gray-100 rounded-2xl p-8 shadow-sm space-y-5">
                @csrf
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1.5">Full name *</label>
                        <input name="name" type="text" required value="{{ old('name') }}"
                            class="w-full px-4 py-3 rounded-lg border border-gray-200 text-sm focus:outline-none focus:border-navy focus:ring-2 focus:ring-navy/10 transition-all"
                            placeholder="Your full name">
                        @error('name')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1.5">Email address *</label>
                        <input name="email" type="email" required value="{{ old('email') }}"
                            class="w-full px-4 py-3 rounded-lg border border-gray-200 text-sm focus:outline-none focus:border-navy focus:ring-2 focus:ring-navy/10 transition-all"
                            placeholder="your@email.com">
                        @error('email')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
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
                    @error('message')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>
                <button type="submit"
                    class="w-full py-4 bg-navy hover:bg-navy-mid text-white font-semibold rounded-lg transition-all hover:-translate-y-0.5 hover:shadow-lg">
                    Send message →
                </button>
            </form>
        </div>
    </div>
@endsection
