@extends('tenant.website.templates.website2.layout')
@section('title', 'Certificates — ' . ($settings['school_name'] ?? tenant('name')))

@section('content')
    @include('tenant.website.templates.website2.partials.page-hero', ['hero' => $hero ?? null, 'title' => 'Certificates', 'subtitle' => 'Find student certificates from the school records.', 'badge' => 'Student Portal'])
    <section class="plus-section">
        <div class="plus-container plus-panel reveal" style="max-width:900px">
            <form class="plus-form" method="GET" action="{{ route('certificates') }}">
                <div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:18px">
                    <div><label class="plus-label">Roll Number</label><input class="plus-field" name="roll_number" value="{{ request('roll_number') }}"></div>
                    <div><label class="plus-label">Admission Number</label><input class="plus-field" name="admission_number" value="{{ request('admission_number') }}"></div>
                </div>
                <button class="plus-btn" type="submit">Search Certificate →</button>
            </form>
            @if($student)
                <div class="plus-panel" style="margin-top:30px">
                    <p class="plus-kicker">Student Found</p>
                    <h2 class="plus-heading" style="font-size:48px">{{ $student->name }} {{ $student->last_name }}</h2>
                    <p class="plus-copy">{{ $student->myClass->name ?? '' }} {{ $student->mySection->name ?? '' }}</p>
                </div>
            @endif
        </div>
    </section>
@endsection
