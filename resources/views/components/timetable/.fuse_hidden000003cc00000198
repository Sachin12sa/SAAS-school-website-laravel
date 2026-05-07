@props(['sections'])

<x-timetable.card title="Add Schedule" icon="bi-clock" class="mb-3">
    <x-timetable.rule-box title="Set Parameters To Quickly Create Schedule">
        <div class="row g-2 align-items-end">
            <x-timetable.field label="Starting Time" required class="col-md-3">
                <input type="time" id="rule_start" class="form-control" value="10:00">
            </x-timetable.field>

            <x-timetable.field label="Duration (Minutes)" required class="col-md-3">
                <input type="number" id="rule_duration" class="form-control" min="1" value="30">
            </x-timetable.field>

            <x-timetable.field label="Interval (Minutes)" required class="col-md-3">
                <input type="number" id="rule_interval" class="form-control" min="0" value="0">
            </x-timetable.field>

            <x-timetable.field label="Class Room" class="col-md-3">
                <input type="text" id="rule_room" class="form-control" placeholder="Room 101">
            </x-timetable.field>

            <div class="col-md-12 text-end">
                <button type="button" id="apply-rule" class="btn btn-outline-dark btn-tt-outline px-5">
                    <i class="bi bi-plus-circle-fill me-1"></i>Apply
                </button>
            </div>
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
        </div>
        <button type="submit" class="btn btn-tt-dark px-5">
            <i class="bi bi-plus-circle-fill me-1"></i>Save
        </button>
    </div>
</x-timetable.card>
