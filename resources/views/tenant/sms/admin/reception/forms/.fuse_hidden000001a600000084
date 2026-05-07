@php
    $value = fn (string $field, $default = '') => old($field, $record?->{$field} ?? $default);
@endphp

<div class="row g-3">
    <div class="col-md-6">
        <label>Name <span class="text-danger">*</span></label>
        <input class="form-control" name="name" value="{{ $value('name') }}" required>
    </div>
    <div class="col-md-3">
        <label>Gender</label>
        <select class="form-select" name="gender">
            <option value="">Select</option>
            @foreach (['male' => 'Male', 'female' => 'Female', 'other' => 'Other'] as $key => $label)
                <option value="{{ $key }}" @selected($value('gender') === $key)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-3">
        <label>Date of Birth</label>
        <input type="date" class="form-control" name="date_of_birth" value="{{ optional($record?->date_of_birth)->format('Y-m-d') ?? old('date_of_birth') }}">
    </div>
    <div class="col-md-6">
        <label>Father Name</label>
        <input class="form-control" name="father_name" value="{{ $value('father_name') }}">
    </div>
    <div class="col-md-6">
        <label>Mother Name</label>
        <input class="form-control" name="mother_name" value="{{ $value('mother_name') }}">
    </div>
    <div class="col-md-4">
        <label>Mobile No <span class="text-danger">*</span></label>
        <input class="form-control" name="mobile_no" value="{{ $value('mobile_no') }}" required>
    </div>
    <div class="col-md-4">
        <label>Email</label>
        <input type="email" class="form-control" name="email" value="{{ $value('email') }}">
    </div>
    <div class="col-md-4">
        <label>No. of Child</label>
        <input type="number" min="0" class="form-control" name="no_of_child" value="{{ $value('no_of_child') }}">
    </div>
    <div class="col-md-6">
        <label>Assigned</label>
        <select class="form-select" name="assigned_to">
            <option value="">Unassigned</option>
            @foreach ($staff as $person)
                <option value="{{ $person->id }}" @selected((string) $value('assigned_to') === (string) $person->id)>{{ $person->name }} {{ $person->last_name }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-6">
        <label>Class Applying For</label>
        <select class="form-select" name="class_id">
            <option value="">Any class</option>
            @foreach ($classes as $class)
                <option value="{{ $class->id }}" @selected((string) $value('class_id') === (string) $class->id)>{{ $class->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-6">
        <label>Reference</label>
        <select class="form-select" name="reference_id">
            <option value="">Select</option>
            @foreach (($references['reference'] ?? collect()) as $item)
                <option value="{{ $item->id }}" @selected((string) $value('reference_id') === (string) $item->id)>{{ $item->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-6">
        <label>Response</label>
        <select class="form-select" name="response_id">
            <option value="">Select</option>
            @foreach (($references['response'] ?? collect()) as $item)
                <option value="{{ $item->id }}" @selected((string) $value('response_id') === (string) $item->id)>{{ $item->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-6">
        <label>Date <span class="text-danger">*</span></label>
        <input type="date" class="form-control" name="enquiry_date" value="{{ optional($record?->enquiry_date)->format('Y-m-d') ?? old('enquiry_date', today()->format('Y-m-d')) }}" required>
    </div>
    <div class="col-md-6">
        <label>Status</label>
        <select class="form-select" name="status">
            @foreach (['open' => 'Open', 'follow_up' => 'Follow Up', 'converted' => 'Converted', 'closed' => 'Closed'] as $key => $label)
                <option value="{{ $key }}" @selected($value('status', 'open') === $key)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-12">
        <label>Previous School</label>
        <textarea class="form-control" name="previous_school">{{ $value('previous_school') }}</textarea>
    </div>
    <div class="col-12">
        <label>Address</label>
        <textarea class="form-control" name="address">{{ $value('address') }}</textarea>
    </div>
    <div class="col-md-6">
        <label>Response Note</label>
        <textarea class="form-control" name="response">{{ $value('response') }}</textarea>
    </div>
    <div class="col-md-6">
        <label>Internal Note</label>
        <textarea class="form-control" name="note">{{ $value('note') }}</textarea>
    </div>
</div>
