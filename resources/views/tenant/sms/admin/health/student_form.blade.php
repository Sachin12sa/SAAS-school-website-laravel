@extends('tenant.sms.layouts.app')
@section('style') @include('tenant.sms.admin.health._styles') @endsection
@section('content')
<div class="app-content-header"><div class="container-fluid">
    <h4 class="fw-semibold mb-1"><i class="bi bi-person-heart text-info me-2"></i>Health Record — {{ $student->name }}</h4>
    <p class="text-muted small mb-0">Update physical stats, allergies, disability, and emergency contact.</p>
</div></div>
<div class="app-content"><div class="container-fluid"><x-alert />

<div class="row justify-content-center">
    <div class="col-lg-9">
        <div class="health-panel">
            <div class="panel-head">
                <h6 class="panel-title"><i class="bi bi-clipboard2-heart me-1"></i>Student Health Form</h6>
                <a href="{{ route('admin.health.students') }}" class="btn btn-sm btn-outline-secondary">← Back</a>
            </div>
            <div class="panel-body">
                <form method="POST" action="{{ route('admin.health.students.save', $student->id) }}">@csrf

                    <h6 class="text-muted mb-3 small text-uppercase fw-semibold">Physical Measurements</h6>
                    <div class="row g-3 mb-4">
                        <div class="col-md-3">
                            <label class="form-label small">Blood Group</label>
                            <select name="blood_group" class="form-select">
                                <option value="">— Unknown —</option>
                                @foreach(['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'] as $bg)
                                    <option value="{{ $bg }}" {{ $record->blood_group == $bg ? 'selected' : '' }}>{{ $bg }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small">Height (cm)</label>
                            <input type="number" name="height" class="form-control" value="{{ $record->height }}" step="0.1" min="0" max="300" placeholder="e.g. 155">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small">Weight (kg)</label>
                            <input type="number" name="weight" class="form-control" value="{{ $record->weight }}" step="0.1" min="0" max="500" placeholder="e.g. 50">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small">BMI (auto-calculated)</label>
                            <input type="text" class="form-control" value="{{ $record->bmi ? number_format($record->bmi, 1) . ' (' . $record->bmi_status . ')' : '—' }}" readonly>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small">Vision — Left Eye</label>
                            <input type="text" name="vision_left" class="form-control" value="{{ $record->vision_left }}" placeholder="e.g. 6/6">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small">Vision — Right Eye</label>
                            <input type="text" name="vision_right" class="form-control" value="{{ $record->vision_right }}" placeholder="e.g. 6/9">
                        </div>
                    </div>

                    <h6 class="text-muted mb-3 small text-uppercase fw-semibold">Medical History</h6>
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label small">Allergies</label>
                            <textarea name="allergies" class="form-control" rows="2" placeholder="e.g. Peanuts, Dust, Penicillin">{{ $record->allergies }}</textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small">Chronic Conditions</label>
                            <textarea name="chronic_conditions" class="form-control" rows="2" placeholder="e.g. Asthma, Diabetes">{{ $record->chronic_conditions }}</textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small">Physical Disability</label>
                            <textarea name="physical_disability" class="form-control" rows="2" placeholder="Describe any disability (if applicable)">{{ $record->physical_disability }}</textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small">Notes</label>
                            <textarea name="notes" class="form-control" rows="2" placeholder="Additional notes for nurse/doctor">{{ $record->notes }}</textarea>
                        </div>
                    </div>

                    <h6 class="text-muted mb-3 small text-uppercase fw-semibold">Emergency Contact</h6>
                    <div class="row g-3 mb-4">
                        <div class="col-md-4">
                            <label class="form-label small">Contact Name</label>
                            <input type="text" name="emergency_contact_name" class="form-control" value="{{ $record->emergency_contact_name }}" placeholder="Parent/Guardian name">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small">Contact Phone</label>
                            <input type="text" name="emergency_contact_phone" class="form-control" value="{{ $record->emergency_contact_phone }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small">Relation</label>
                            <input type="text" name="emergency_contact_relation" class="form-control" value="{{ $record->emergency_contact_relation }}" placeholder="e.g. Mother, Father">
                        </div>
                    </div>

                    <h6 class="text-muted mb-3 small text-uppercase fw-semibold">Examination Info</h6>
                    <div class="row g-3 mb-4">
                        <div class="col-md-4">
                            <label class="form-label small">Examined By</label>
                            <input type="text" name="examined_by" class="form-control" value="{{ $record->examined_by }}" placeholder="Doctor/Nurse name or ID">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small">Examined Date</label>
                            <input type="date" name="examined_date" class="form-control" value="{{ $record->examined_date?->format('Y-m-d') ?? now()->format('Y-m-d') }}">
                        </div>
                    </div>

                    <button class="btn btn-info text-dark fw-semibold"><i class="bi bi-check-circle me-1"></i>Save Health Record</button>
                </form>
            </div>
        </div>
    </div>
</div>

</div></div>
@endsection
