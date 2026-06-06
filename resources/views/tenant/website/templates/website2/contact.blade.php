@extends('tenant.website.templates.website2.layout')
@section('title', 'Contact — ' . ($settings['school_name'] ?? tenant('name')))

@section('content')
    @include('tenant.website.templates.website2.partials.page-hero', ['hero' => $hero ?? null, 'title' => 'Contact', 'subtitle' => 'Send a message or visit our campus.', 'badge' => 'Find Us'])
    <section class="plus-section">
        <div class="plus-container plus-about-grid">
            <form class="plus-panel plus-form reveal" method="POST" action="{{ route('contact.store') }}">
                @csrf
                <div>
                    <label class="plus-label">Name</label>
                    <input class="plus-field" name="name" value="{{ old('name') }}" required>
                </div>
                <div>
                    <label class="plus-label">Email</label>
                    <input class="plus-field" type="email" name="email" value="{{ old('email') }}" required>
                </div>
                <div>
                    <label class="plus-label">Phone</label>
                    <input class="plus-field" name="phone" value="{{ old('phone') }}">
                </div>
                <div>
                    <label class="plus-label">Subject</label>
                    <input class="plus-field" name="subject" value="{{ old('subject') }}">
                </div>
                <div>
                    <label class="plus-label">Message</label>
                    <textarea class="plus-field" name="message" rows="6" required>{{ old('message') }}</textarea>
                </div>
                <button class="plus-btn" type="submit">Send Message →</button>
            </form>
            <div class="plus-panel reveal">
                <p class="plus-kicker">Campus</p>
                <h2 class="plus-heading" style="font-size:54px">{{ $settings['school_name'] ?? tenant('name') }}</h2>
                <div class="plus-copy" style="margin-top:26px">
                    <p>{{ $settings['address'] ?? $settings['map_address'] ?? 'School address' }}</p>
                    <p>{{ $settings['phone'] ?? $settings['mobile_no'] ?? '' }}</p>
                    <p>{{ $settings['email'] ?? $settings['receive_email'] ?? '' }}</p>
                </div>
                <div class="plus-frame" style="margin-top:30px;min-height:280px;display:grid;place-items:center">
                    @if(!empty($settings['map_embed']))
                        {{-- Audit C5: map_embed is admin-set iframe code — kept raw but
                             validated on save to only allow iframe tags (see SchoolSettingController).
                             CSP frame-src restricts to maps.google.com for public pages. --}}
                        @php
                            // Strip everything except iframe tags to prevent JS injection
                            $safeEmbed = preg_replace('/<(?!\/?(iframe)\b)[^>]+>/i', '', $settings['map_embed'] ?? '');
                        @endphp
                        {!! $safeEmbed !!}
                    @else
                        <p class="plus-copy" style="text-align:center;padding:30px">Add Google Maps embed from school settings.</p>
                    @endif
                </div>
            </div>
        </div>
    </section>
@endsection
