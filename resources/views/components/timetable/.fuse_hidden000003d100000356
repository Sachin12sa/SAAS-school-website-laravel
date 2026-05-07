@props(['classes', 'sections', 'weeks'])

<x-timetable.card title="Select Ground" class="mb-3">
    <form method="GET" action="{{ route('admin.class-timetables.index') }}">
        <div class="row g-3">
            <x-timetable.field label="Class" required class="col-md-4">
                <select name="class_id" id="class_id" class="form-select" required>
                    <option value="">Select class</option>
                    @foreach($classes as $class)
                        <option value="{{ $class->id }}" {{ request('class_id') == $class->id ? 'selected' : '' }}>
                            {{ $class->name }}
                        </option>
                    @endforeach
                </select>
            </x-timetable.field>

            <x-timetable.field label="Section" required class="col-md-4">
                <select name="section_id" id="section_id" class="form-select">
                    <option value="">Select section</option>
                    @foreach($sections as $section)
                        <option value="{{ $section->id }}" {{ request('section_id') == $section->id ? 'selected' : '' }}>
                            Section {{ $section->name }}
                        </option>
                    @endforeach
                </select>
            </x-timetable.field>

            <x-timetable.field label="Day" required class="col-md-4">
                <select name="week_id" class="form-select" required>
                    <option value="">Select day</option>
                    @foreach($weeks as $week)
                        <option value="{{ $week->id }}" {{ request('week_id') == $week->id ? 'selected' : '' }}>
                            {{ $week->name }}
                        </option>
                    @endforeach
                </select>
            </x-timetable.field>

            <div class="col-md-12 text-end">
                <button type="submit" class="btn btn-tt-dark px-5">
                    <i class="bi bi-funnel-fill me-1"></i>Filter
                </button>
            </div>
        </div>
    </form>
</x-timetable.card>
