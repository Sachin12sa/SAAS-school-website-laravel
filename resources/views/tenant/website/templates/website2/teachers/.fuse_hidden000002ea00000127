@extends('tenant.website.templates.website2.layout')
@section('title', 'Faculty — ' . ($settings['school_name'] ?? tenant('name')))

@section('content')
    @include('tenant.website.templates.website2.partials.page-hero', ['hero' => $hero ?? null, 'title' => 'Faculty', 'subtitle' => 'Mentors who carry wisdom with warmth.', 'badge' => 'Teachers'])
    <section class="plus-section">
        <div class="plus-container">
            @forelse($teachers as $department => $group)
                <div class="reveal" style="margin-bottom:70px">
                    <p class="plus-kicker">{{ $department ?: 'Faculty' }}</p>
                    <div class="plus-card-grid">
                        @foreach($group as $teacher)
                            <article class="plus-card" data-tilt>
                                @if($teacher->photo)<div class="plus-frame" style="margin:-18px -18px 24px"><img src="{{ url('storage/'.$teacher->photo) }}" alt="{{ $teacher->name }}" style="height:260px"></div>@endif
                                <h3>{{ $teacher->name }}</h3>
                                <p class="plus-kicker">{{ $teacher->designation }}</p>
                                <p>{{ $teacher->bio }}</p>
                            </article>
                        @endforeach
                    </div>
                </div>
            @empty
                <div class="plus-panel reveal"><h2 class="plus-heading">Faculty profiles are coming soon.</h2></div>
            @endforelse
        </div>
    </section>
@endsection
