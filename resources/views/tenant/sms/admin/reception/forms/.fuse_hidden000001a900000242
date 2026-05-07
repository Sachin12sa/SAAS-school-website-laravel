@php
    $value = fn (string $field, $default = '') => old($field, $record?->{$field} ?? $default);
@endphp

<div class="row g-3">
    <div class="col-md-6">
        <label>Call Type <span class="text-danger">*</span></label>
        <select class="form-select" name="call_type" required>
            <option value="">Select</option>
            <option value="incoming" @selected($value('call_type') === 'incoming')>Incoming</option>
            <option value="outgoing" @selected($value('call_type') === 'outgoing')>Outgoing</option>
        </select>
    </div>
    <div class="col-md-6">
        <label>Calling Purpose</label>
        <select class="form-select" name="calling_purpose_id">
            <option value="">Select</option>
            @foreach (($references['calling_purpose'] ?? collect()) as $item)
                <option value="{{ $item->id }}" @selected((string) $value('calling_purpose_id') === (string) $item->id)>{{ $item->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-6">
        <label>Name <span class="text-danger">*</span></label>
        <input class="form-control" name="name" value="{{ $value('name') }}" required>
    </div>
    <div class="col-md-6">
        <label>Mobile No <span class="text-danger">*</span></label>
        <input class="form-control" name="mobile_no" value="{{ $value('mobile_no') }}" required>
    </div>
    <div class="col-md-4">
        <label>Date <span class="text-danger">*</span></label>
        <input type="date" class="form-control" name="call_date" value="{{ optional($record?->call_date)->format('Y-m-d') ?? old('call_date', today()->format('Y-m-d')) }}" required>
    </div>
    <div class="col-md-4">
        <label>Start Time</label>
        <input type="time" class="form-control" name="start_time" value="{{ $value('start_time') }}">
    </div>
    <div class="col-md-4">
        <label>End Time</label>
        <input type="time" class="form-control" name="end_time" value="{{ $value('end_time') }}">
    </div>
    <div class="col-md-6">
        <label>Follow Up Date</label>
        <input type="date" class="form-control" name="follow_up_date" value="{{ optional($record?->follow_up_date)->format('Y-m-d') ?? old('follow_up_date') }}">
    </div>
    <div class="col-12">
        <label>Note</label>
        <textarea class="form-control" name="note">{{ $value('note') }}</textarea>
    </div>
</div>
