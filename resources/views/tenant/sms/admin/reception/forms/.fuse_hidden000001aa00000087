@php
    $value = fn (string $field, $default = '') => old($field, $record?->{$field} ?? $default);
@endphp

<div class="row g-3">
    <div class="col-md-4">
        <label>Type <span class="text-danger">*</span></label>
        <select class="form-select" name="type" required>
            <option value="">Select</option>
            <option value="incoming" @selected($value('type') === 'incoming')>Incoming</option>
            <option value="outgoing" @selected($value('type') === 'outgoing')>Outgoing</option>
        </select>
    </div>
    <div class="col-md-8">
        <label>Reference No <span class="text-danger">*</span></label>
        <input class="form-control" name="reference_no" value="{{ $value('reference_no') }}" required>
    </div>
    <div class="col-md-6">
        <label>Sender Title <span class="text-danger">*</span></label>
        <input class="form-control" name="sender_title" value="{{ $value('sender_title') }}" required>
    </div>
    <div class="col-md-6">
        <label>Receiver Title</label>
        <input class="form-control" name="receiver_title" value="{{ $value('receiver_title') }}">
    </div>
    <div class="col-12">
        <label>Address</label>
        <textarea class="form-control" name="address">{{ $value('address') }}</textarea>
    </div>
    <div class="col-12">
        <label>Note</label>
        <textarea class="form-control" name="note">{{ $value('note') }}</textarea>
    </div>
    <div class="col-md-6">
        <label>Date <span class="text-danger">*</span></label>
        <input type="date" class="form-control" name="record_date" value="{{ optional($record?->record_date)->format('Y-m-d') ?? old('record_date', today()->format('Y-m-d')) }}" required>
    </div>
    <div class="col-md-6">
        <label>Document File</label>
        <input type="file" class="form-control" name="document_file">
    </div>
    <div class="col-12">
        <label class="d-flex align-items-center gap-2">
            <input type="checkbox" name="is_confidential" value="1" @checked(old('is_confidential', $record?->is_confidential ?? false))>
            Confidential
        </label>
    </div>
</div>
