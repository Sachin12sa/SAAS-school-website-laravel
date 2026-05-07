@php
    $value = fn (string $field, $default = '') => old($field, $record?->{$field} ?? $default);
@endphp

<div class="row g-3">
    <div class="col-md-6">
        <label>Visiting Purpose</label>
        <select class="form-select" name="visiting_purpose_id">
            <option value="">Select</option>
            @foreach (($references['visiting_purpose'] ?? collect()) as $item)
                <option value="{{ $item->id }}" @selected((string) $value('visiting_purpose_id') === (string) $item->id)>{{ $item->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-6">
        <label>Name <span class="text-danger">*</span></label>
        <input class="form-control" name="name" value="{{ $value('name') }}" required>
    </div>
    <div class="col-md-6">
        <label>Mobile No</label>
        <input class="form-control" name="mobile_no" value="{{ $value('mobile_no') }}">
    </div>
    <div class="col-md-6">
        <label>Date <span class="text-danger">*</span></label>
        <input type="date" class="form-control" name="visit_date" value="{{ optional($record?->visit_date)->format('Y-m-d') ?? old('visit_date', today()->format('Y-m-d')) }}" required>
    </div>
    <div class="col-md-4">
        <label>Entry Time</label>
        <input type="time" class="form-control" name="entry_time" value="{{ $value('entry_time') }}">
    </div>
    <div class="col-md-4">
        <label>Exit Time</label>
        <input type="time" class="form-control" name="exit_time" value="{{ $value('exit_time') }}">
    </div>
    <div class="col-md-4">
        <label>Number of Visitors <span class="text-danger">*</span></label>
        <input type="number" min="1" class="form-control" name="number_of_visitors" value="{{ $value('number_of_visitors', 1) }}" required>
    </div>
    <div class="col-md-6">
        <label>ID Number</label>
        <input class="form-control" name="id_number" value="{{ $value('id_number') }}">
    </div>
    <div class="col-md-6">
        <label>Token / Pass</label>
        <input class="form-control" name="token_pass" value="{{ $value('token_pass') }}">
    </div>
    <div class="col-12">
        <label>Note</label>
        <textarea class="form-control" name="note">{{ $value('note') }}</textarea>
    </div>
</div>
