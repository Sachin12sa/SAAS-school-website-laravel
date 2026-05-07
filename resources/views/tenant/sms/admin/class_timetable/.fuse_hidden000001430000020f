@extends('tenant.sms.layouts.app')

@section('content')
    <main class="app-main">
        <div class="app-content-header">
            <div class="container-fluid">
                <div class="row align-items-center mb-4">
                    <div class="col-sm-7">
                        <div class="d-flex align-items-center gap-3">
                            <div class="rounded-3 bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center flex-shrink-0"
                                style="width:46px;height:46px;font-size:1.4rem;">
                                <i class="bi bi-person-video3"></i>
                            </div>
                            <div>
                                <h4 class="mb-0 fw-semibold text-dark">Teacher Timetable</h4>
                                <span class="text-muted small">Weekly teacher schedule generated from class timetable.</span>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-5 text-sm-end mt-3 mt-sm-0">
                        <a href="{{ route('admin.class-timetables.index') }}" class="btn btn-outline-secondary">
                            <i class="bi bi-calendar3-week me-1"></i>Class Timetable
                        </a>
                    </div>
                </div>

                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-body">
                        <form method="GET" action="{{ route('admin.class-timetables.teacher') }}" class="row g-3 align-items-end">
                            <div class="col-md-8">
                                <x-form-select
                                    name="teacher_id"
                                    label="Teacher"
                                    :options="$getTeacher"
                                    :selected="request('teacher_id')"
                                    placeholder="Select teacher"
                                    required
                                />
                            </div>
                            <div class="col-md-4">
                                <button type="submit" class="btn btn-primary w-100">
                                    <i class="bi bi-funnel-fill me-1"></i>Filter
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <div class="app-content">
            <div class="container-fluid">
                <x-alert />

                <div class="card border-0 shadow-sm">
                    <div class="card-header border-bottom py-3 d-flex align-items-center justify-content-between">
                        <h6 class="mb-0 fw-semibold">
                            <i class="bi bi-table me-2 text-primary"></i>
                            {{ $selectedTeacher ? $selectedTeacher->name . ' ' . $selectedTeacher->last_name : 'Schedule List' }}
                        </h6>
                        <button onclick="window.print()" class="btn btn-sm btn-outline-secondary">
                            <i class="bi bi-printer me-1"></i>Print
                        </button>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th class="ps-4" style="width:150px;">Day</th>
                                        <th>Periods</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($getWeeks as $week)
                                        @php $slots = $getRecord->get($week->name, collect()); @endphp
                                        <tr>
                                            <td class="ps-4 fw-semibold text-dark">{{ $week->name }}</td>
                                            <td>
                                                @forelse($slots as $slot)
                                                    <div class="border rounded-3 p-2 mb-2">
                                                        <div class="fw-semibold text-dark">{{ $slot->subject_name }}</div>
                                                        <div class="text-muted small">
                                                            {{ $slot->class_name }}{{ $slot->section_name ? ' - Section ' . $slot->section_name : '' }}
                                                            · {{ \Carbon\Carbon::parse($slot->start_time)->format('h:i A') }} - {{ \Carbon\Carbon::parse($slot->end_time)->format('h:i A') }}
                                                            {{ $slot->room_number ? ' · ' . $slot->room_number : '' }}
                                                        </div>
                                                    </div>
                                                @empty
                                                    <span class="text-muted small">No class</span>
                                                @endforelse
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
@endsection
