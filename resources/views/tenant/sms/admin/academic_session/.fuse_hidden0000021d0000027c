@extends('tenant.sms.layouts.app')

@section('content')
<x-page-header title="Edit Academic Session" subtitle="{{ $session->name }}">
    <a href="{{ route('admin.sms.academic-sessions.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i> Back
    </a>
</x-page-header>

<div class="row justify-content-center">
    <div class="col-lg-7">
        <div class="card shadow-sm border-0 rounded-3">
            <div class="card-body p-4">

                @if($session->is_current)
                    <div class="alert alert-success border-0 d-flex align-items-center gap-2 mb-4">
                        <i class="bi bi-check-circle-fill fs-5"></i>
                        <span>This is the <strong>currently active</strong> academic session.</span>
                    </div>
                @endif

                <form method="POST" action="{{ route('admin.sms.academic-sessions.update', $session->id) }}">
                    @csrf
                    @method('PUT')

                    <x-form-input
                        name="name"
                        label="Session Name"
                        :value="old('name', $session->name)"
                        required
                        help="A short identifier for the academic year (max 50 chars)."
                    />

                    <x-form-input
                        name="label"
                        label="Label (Optional)"
                        :value="old('label', $session->label)"
                        help="A longer human-readable description."
                    />

                    <div class="row">
                        <div class="col-md-6">
                            <x-form-input
                                name="start_date"
                                label="Start Date"
                                type="date"
                                :value="old('start_date', $session->start_date?->format('Y-m-d'))"
                            />
                        </div>
                        <div class="col-md-6">
                            <x-form-input
                                name="end_date"
                                label="End Date"
                                type="date"
                                :value="old('end_date', $session->end_date?->format('Y-m-d'))"
                            />
                        </div>
                    </div>

                    <div class="d-flex gap-2 mt-3">
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="bi bi-save me-1"></i> Save Changes
                        </button>
                        <a href="{{ route('admin.sms.academic-sessions.index') }}" class="btn btn-outline-secondary px-4">
                            Cancel
                        </a>
                    </div>
                </form>

            </div>
        </div>
    </div>
</div>
@endsection
