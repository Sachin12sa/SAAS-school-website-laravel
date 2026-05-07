@extends('tenant.website.templates.website2.layout')
@section('title', 'Gallery — ' . ($settings['school_name'] ?? tenant('name')))

@section('content')
    @include('tenant.website.templates.website2.partials.page-hero', ['hero' => $hero ?? null, 'title' => 'Gallery', 'subtitle' => 'A living archive of campus light, learning, and celebration.', 'badge' => 'Moments'])
    <section class="plus-section">
        <div class="plus-container">
            <div class="plus-gallery-grid">
                @forelse($galleries as $gallery)
                    <a class="plus-gallery-item {{ $loop->first ? 'tall' : '' }} reveal" href="{{ route('gallery.show', $gallery->id) }}">
                        @if($gallery->thumb_image)<img src="{{ url('storage/'.$gallery->thumb_image) }}" alt="{{ $gallery->title }}">@endif
                        <div class="plus-gallery-caption">
                            <small>{{ $gallery->images_count }} photos</small>
                            <h3>{{ $gallery->title }}</h3>
                        </div>
                    </a>
                @empty
                    <div class="plus-panel reveal"><h2 class="plus-heading">No gallery albums yet.</h2></div>
                @endforelse
            </div>
        </div>
    </section>
@endsection
