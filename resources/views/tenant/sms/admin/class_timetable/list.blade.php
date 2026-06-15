@extends('tenant.sms.layouts.app')

@section('style')
    <x-timetable.styles />
@endsection

@section('content')
    <main class="app-main" id="class-timetable-page">
        <x-timetable.page-header
            title="Class Timetable"
            subtitle="Create only the periods taught on the selected day."
            icon="bi-calendar3-week-fill"
            :action-url="route('admin.class-timetables.teacher')"
            action-text="Teacher Timetable"
            action-icon="bi-person-video3"
        />

        <div class="app-content">
            <div class="container-fluid">
                <x-alert />

                <x-timetable.filter-card
                    :classes="$getClass"
                    :sections="$getSection"
                    :weeks="$getWeeks"
                />

                @if(request('class_id') && request('week_id'))
                    @if($subjectOptions->isEmpty())
                        <div class="alert alert-warning d-flex align-items-center gap-2">
                            <i class="bi bi-exclamation-triangle-fill"></i>
                            <div>No subjects are assigned to this class/section yet. Assign subjects first, then come back here to place them into periods.</div>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('admin.class-timetables.store') }}" id="schedule-form">
                        @csrf
                        <input type="hidden" name="class_id" value="{{ request('class_id') }}">
                        <input type="hidden" name="section_id" value="{{ request('section_id') ?: 0 }}">
                        <input type="hidden" name="week_id" value="{{ request('week_id') }}">

                        <x-timetable.schedule-card :sections="$getSection" :weeks="$getWeeks" :classrooms="$classrooms" :time-slots="$timeSlots" />
                    </form>
                @else
                    <x-timetable.empty-state />
                @endif
            </div>
        </div>
    </main>
@endsection

@section('script')
    <x-timetable.scripts
        :subject-options="$subjectOptions"
        :teachers="$getTeacher"
        :slot-data="$slotData"
        :classrooms="$classrooms"
        :time-slots="$timeSlots"
    />
@endsection
