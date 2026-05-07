@extends('tenant.website.templates.website2.layout')
@section('title', 'Exam Results — ' . ($settings['school_name'] ?? tenant('name')))

@section('content')
    @include('tenant.website.templates.website2.partials.page-hero', ['hero' => $hero ?? null, 'title' => 'Exam Results', 'subtitle' => 'Check published results securely by class and roll number.', 'badge' => 'Student Portal'])
    <section class="plus-section">
        <div class="plus-container plus-panel reveal" style="max-width:980px">
            <form class="plus-form" method="GET" action="{{ route('exam-results') }}">
                <div style="display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:18px">
                    <div><label class="plus-label">Class</label><select class="plus-field" name="class_id" required><option value="">Select...</option>@foreach($classes as $class)<option value="{{ $class->id }}" @selected(request('class_id') == $class->id)>{{ $class->name }}</option>@endforeach</select></div>
                    <div><label class="plus-label">Roll Number</label><input class="plus-field" name="roll_number" value="{{ request('roll_number') }}" required></div>
                    <div><label class="plus-label">Exam ID</label><input class="plus-field" name="exam_id" value="{{ request('exam_id') }}" placeholder="Optional"></div>
                </div>
                <button class="plus-btn" type="submit">View Result →</button>
            </form>
            @if($student)
                <div class="plus-panel" style="margin-top:30px">
                    <p class="plus-kicker">Student Found</p>
                    <h2 class="plus-heading" style="font-size:48px">{{ $student->name }} {{ $student->last_name }}</h2>
                    @if($subjects->count())
                        <div class="plus-card-grid" style="margin-top:26px">
                            @foreach($subjects as $subject)<div class="plus-card" style="min-height:160px"><h3>{{ $subject->subject_name ?? $subject->name ?? 'Subject' }}</h3><p>Marks: {{ $subject->class_work ?? $subject->exam ?? $subject->total_score ?? '-' }}</p></div>@endforeach
                        </div>
                    @else
                        <p class="plus-copy">Select an exam to view subject marks.</p>
                    @endif
                </div>
            @endif
        </div>
    </section>
@endsection
