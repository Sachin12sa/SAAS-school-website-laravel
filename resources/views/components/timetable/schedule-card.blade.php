@props(['sections', 'classrooms' => collect(), 'timeSlots' => collect()])

<x-timetable.card title="Add Schedule" icon="bi-clock" class="mb-3">
    <div id="schedule-alert" class="tt-inline-alert d-none" role="alert"></div>

    <x-timetable.rule-box title="Set Parameters To Quickly Create Schedule">
        <div class="row g-2 align-items-end">
            <x-timetable.field label="Period Template" class="col-md-3">
                <select id="template_day_type" class="form-select">
                    <option value="normal">Normal Day</option>
                    <option value="friday">Friday</option>
                    <option value="exam">Exam</option>
                </select>
            </x-timetable.field>

            <x-timetable.field label="Starting Time" required class="col-md-3">
                <input type="time" id="rule_start" class="form-control" value="10:00">
            </x-timetable.field>

            <x-timetable.field label="Duration (Minutes)" required class="col-md-2">
                <input type="number" id="rule_duration" class="form-control" min="1" value="30">
            </x-timetable.field>

            <x-timetable.field label="Interval (Minutes)" required class="col-md-2">
                <input type="number" id="rule_interval" class="form-control" min="0" value="0">
            </x-timetable.field>

            <x-timetable.field label="Class Room" class="col-md-2">
                <select id="rule_room" class="form-select">
                    <option value="">No default room</option>
                    @foreach($classrooms as $room)
                        <option value="{{ $room->id }}" data-name="{{ $room->name }}">{{ $room->name }}</option>
                    @endforeach
                </select>
            </x-timetable.field>

            <div class="col-md-12 text-end">
                <button type="button" id="load-template" class="btn btn-outline-primary btn-tt-outline px-4 me-2" @disabled($timeSlots->isEmpty())>
                    <i class="bi bi-calendar2-plus-fill me-1"></i>Load Period Template
                </button>
                <button type="button" id="apply-rule" class="btn btn-outline-dark btn-tt-outline px-5">
                    <i class="bi bi-plus-circle-fill me-1"></i>Apply
                </button>
            </div>
        </div>
        <div class="text-muted small mt-2">
            Load Period Template creates rows from Smart Timetable Setup. Then assign Subject and Teacher in each row below.
        </div>
    </x-timetable.rule-box>

    @if($sections->count() > 0)
        <div class="form-check form-switch apply-box mb-3">
            <input class="form-check-input" type="checkbox" name="apply_all_sections" value="1" id="apply_all_sections" checked>
            <label class="form-check-label fw-semibold" for="apply_all_sections">
                Apply this same day schedule to all sections of this class
            </label>
        </div>
    @endif

    <div class="table-responsive">
        <table class="table table-bordered align-middle mb-0 schedule-table">
            <thead>
                <tr>
                    <th style="width:80px;">Break</th>
                    <th>Subject / Break Title <span class="text-danger">*</span></th>
                    <th>Teacher <span class="text-danger">*</span></th>
                    <th style="width:180px;">Starting Time <span class="text-danger">*</span></th>
                    <th style="width:180px;">Ending Time <span class="text-danger">*</span></th>
                    <th>Class Room</th>
                    <th style="width:55px;"></th>
                </tr>
            </thead>
            <tbody id="schedule-rows"></tbody>
        </table>
    </div>

    <div class="row-tools d-flex justify-content-between align-items-center mt-3">
        <div class="d-flex gap-2">
            <button type="button" id="add-row" class="btn btn-outline-secondary btn-tt-outline">
                <i class="bi bi-plus-circle-fill me-1"></i>Add More
            </button>
            <button type="button" id="add-break" class="btn btn-outline-warning btn-tt-outline">
                <i class="bi bi-cup-hot-fill me-1"></i>Add Break
            </button>
            <button type="button" id="clear-rows" class="btn btn-outline-danger btn-tt-outline">
                <i class="bi bi-trash3-fill me-1"></i>Clear Rows
            </button>
        </div>
        <button type="submit" id="save-schedule" class="btn btn-tt-dark px-5">
            <i class="bi bi-plus-circle-fill me-1"></i>Save
        </button>
    </div>
</x-timetable.card>
