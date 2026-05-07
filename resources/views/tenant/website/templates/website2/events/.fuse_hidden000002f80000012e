@extends('tenant.website.templates.website2.layout')
@section('title', 'Events — ' . ($settings['school_name'] ?? tenant('name')))

@section('content')
    @include('tenant.website.templates.website2.partials.page-hero', ['hero' => $hero ?? null, 'title' => 'Events', 'subtitle' => 'Upcoming celebrations, academic programs, and campus moments.', 'badge' => 'Calendar'])
    <section class="plus-section">
        <div class="plus-container">
            <p class="plus-kicker">Upcoming</p>
            <div class="plus-card-grid">
                @forelse($upcoming as $event)
                    <a class="plus-card reveal" data-tilt href="{{ route('events.show', $event->slug) }}">
                        @if($event->featured_image)<div class="plus-frame" style="margin:-18px -18px 24px"><img src="{{ url('storage/'.$event->featured_image) }}" alt="{{ $event->title }}" style="height:220px"></div>@endif
                        <div class="plus-year">{{ optional($event->start_date)->format('d') }}</div>
                        <p class="plus-kicker">{{ optional($event->start_date)->format('M Y') }}</p>
                        <h3>{{ $event->title }}</h3>
                        <p>{{ $event->venue }}</p>
                    </a>
                @empty
                    <div class="plus-panel reveal"><h2 class="plus-heading">No upcoming events.</h2></div>
                @endforelse
            </div>
        </div>
    </section>
@endsection
