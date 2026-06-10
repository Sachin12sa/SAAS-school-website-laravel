@extends('tenant.website.templates.website2.layout')
@section('title', $event->title . ' — ' . ($settings['school_name'] ?? tenant('name')))

@section('content')
    @include('tenant.website.templates.website2.partials.page-hero', ['hero' => null, 'title' => $event->title, 'subtitle' => $event->venue, 'badge' => optional($event->start_date)->format('M d, Y') ?: 'Event'])
    <section class="plus-section">
        <article class="plus-container plus-panel reveal" style="max-width:960px">
            @if($event->featured_image)<div class="plus-frame" style="margin-bottom:34px"><img src="{{ url('storage/'.$event->featured_image) }}" alt="{{ $event->title }}"></div>@endif
            <div class="plus-copy">{!! nl2br(e($event->description)) !!}</div>
        </article>
    </section>
    <div class="plus-container" style="max-width:960px">
        @include('tenant.website.partials.event-gallery')
    </div>
@endsection
