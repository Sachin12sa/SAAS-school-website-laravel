@extends('tenant.website.templates.website2.layout')
@section('title', 'Admit Card — ' . ($settings['school_name'] ?? tenant('name')))

@section('content')
    @include('tenant.website.templates.website2.partials.page-hero', ['hero' => $hero ?? null, 'title' => 'Admit Card', 'subtitle' => 'Find student exam admit card details from the school system.', 'badge' => 'Student Portal'])
    <section class="plus-section">
        <div class="plus-container plus-panel reveal" style="max-width:980px">
            <form class="plus-form" method="GET" action="{{ route('admit-card') }}">
                <div style="display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:18px">
                    <div><label class="plus-label">Class</label><select class="plus-field" name="class_id" required><option value="">Select...</option>@foreach($classes as $class)<option value="{{ $class->id }}" @selected(request('class_id') == $class->id)>{{ $class->name }}</option>@endforeach</select></div>
                    <div><label class="plus-label">Roll / Admission Number</label><input class="plus-field" name="roll_number" value="{{ request('roll_number') }}" required></div>
                    <div><label class="plus-label">Exam</label><select class="plus-field" name="exam_id"><option value="">Select after search...</option>@foreach($exams as $examItem)<option value="{{ $examItem->id }}" @selected(request('exam_id') == $examItem->id)>{{ $examItem->name }}</option>@endforeach</select></div>
                </div>
                <button class="plus-btn" type="submit">Search Admit Card →</button>
            </form>
            @if($student)
                <div class="plus-panel" style="margin-top:30px">
                    <p class="plus-kicker">Student Found</p>
                    <h2 class="plus-heading" style="font-size:48px">{{ $student->name }} {{ $student->last_name }}</h2>
                    <p class="plus-copy">{{ $student->myClass->name ?? '' }} {{ $student->mySection->name ?? '' }}</p>
                    @if($schedule->count())
                        <div class="plus-card-grid" style="margin-top:26px">
                            @foreach($schedule as $row)<div class="plus-card" style="min-height:160px"><h3>{{ $row->subject_name }}</h3><p>{{ optional($row->exam_date)->format('M d, Y') }} · {{ $row->start_time }} - {{ $row->end_time }}</p></div>@endforeach
                        </div>
                    @endif
                </div>
            @endif
        </div>
    </section>
@endsection
