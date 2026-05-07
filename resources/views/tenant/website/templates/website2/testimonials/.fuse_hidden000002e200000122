@extends('tenant.website.templates.website2.layout')
@section('title', 'Testimonials — ' . ($settings['school_name'] ?? tenant('name')))

@section('content')
    @include('tenant.website.templates.website2.partials.page-hero', ['hero' => $hero ?? null, 'title' => 'Testimonials', 'subtitle' => 'Voices from parents, students, and alumni.', 'badge' => 'Trust'])
    <section class="plus-section">
        <div class="plus-container">
            <div class="plus-card-grid">
                @forelse($testimonials as $testimonial)
                    <article class="plus-card reveal" data-tilt>
                        <p class="plus-kicker">{{ str_repeat('★', (int) $testimonial->rating) }}</p>
                        <p style="font-size:20px">“{{ $testimonial->content }}”</p>
                        <h3>{{ trim($testimonial->author_name.' '.$testimonial->surname) }}</h3>
                        <p>{{ $testimonial->author_title }}</p>
                    </article>
                @empty
                    <div class="plus-panel reveal"><h2 class="plus-heading">Testimonials are coming soon.</h2></div>
                @endforelse
            </div>
            <div style="margin-top:42px">{{ $testimonials->links() }}</div>
        </div>
    </section>
@endsection
