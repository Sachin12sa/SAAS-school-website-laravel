@php
    $value = fn (string $field, $default = '') => old($field, $record?->{$field} ?? $default);
@endphp

<div class="row g-3">
    <div class="col-md-6">
        <label>Complaint Type</label>
        <select class="form-select" name="complaint_type_id">
            <option value="">Select</option>
            @foreach (($references['complaint_type'] ?? collect()) as $item)
                <option value="{{ $item->id }}" @selected((string) $value('complaint_type_id') === (string) $item->id)>{{ $item->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-6">
        <label>Complainant Name <span class="text-danger">*</span></label>
        <input class="form-control" name="complainant_name" value="{{ $value('complainant_name') }}" required>
    </div>
    <div class="col-md-6">
        <label>Mobile No</label>
        <input class="form-control" name="mobile_no" value="{{ $value('mobile_no') }}">
    </div>
    <div class="col-md-6">
        <label>Assign To</label>
        <select class="form-select" name="assigned_to">
            <option value="">Unassigned</option>
            @foreach ($staff as $person)
                <option value="{{ $person->id }}" @selected((string) $value('assigned_to') === (string) $person->id)>{{ $person->name }} {{ $person->last_name }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-4">
        <label>Date <span class="text-danger">*</span></label>
        <input type="date" class="form-control" name="complaint_date" value="{{ optional($record?->complaint_date)->format('Y-m-d') ?? old('complaint_date', today()->format('Y-m-d')) }}" required>
    </div>
    <div class="col-md-4">
        <label>Solution Date</label>
        <input type="date" class="form-control" name="solution_date" value="{{ optional($record?->solution_date)->format('Y-m-d') ?? old('solution_date') }}">
    </div>
    <div class="col-md-4">
        <label>Status</label>
        <select class="form-select" name="status">
            @foreach (['pending' => 'Pending', 'in_progress' => 'In Progress', 'resolved' => 'Resolved'] as $key => $label)
                <option value="{{ $key }}" @selected($value('status', 'pending') === $key)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-6">
        <label>Description</label>
        <textarea class="form-control" name="description">{{ $value('description') }}</textarea>
    </div>
    <div class="col-md-6">
        <label>Solution</label>
        <textarea class="form-control" name="solution">{{ $value('solution') }}</textarea>
    </div>
</div>
