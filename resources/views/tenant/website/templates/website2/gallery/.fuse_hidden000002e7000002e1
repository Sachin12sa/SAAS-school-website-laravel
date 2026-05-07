@extends('tenant.website.templates.website2.layout')
@section('title', $gallery->title . ' — ' . ($settings['school_name'] ?? tenant('name')))

@section('content')
    @include('tenant.website.templates.website2.partials.page-hero', ['hero' => null, 'title' => $gallery->title, 'subtitle' => $gallery->description, 'badge' => 'Gallery'])
    <section class="plus-section">
        <div class="plus-container">
            <div class="plus-gallery-grid">
                @foreach($gallery->images as $image)
                    <div class="plus-gallery-item {{ $loop->first ? 'tall' : '' }} reveal">
                        <img src="{{ url('storage/'.$image->image_path) }}" alt="{{ $image->caption ?: $gallery->title }}">
                        <div class="plus-gallery-caption">
                            <small>{{ $gallery->title }}</small>
                            <h3>{{ $image->caption ?: 'Campus Moment' }}</h3>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
@endsection
