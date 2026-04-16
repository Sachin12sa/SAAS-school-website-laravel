@extends('tenant.sms.layouts.app')

@section('content')
<x-page-header title="Add Academic Session" subtitle="Create a new academic year">
    <a href="{{ route('admin.sms.academic-sessions.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i> Back
    </a>
</x-page-header>

<div class="row justify-content-center">
    <div class="col-lg-7">
        <div class="card shadow-sm border-0 rounded-3">
            <div class="card-body p-4">

                <form method="POST" action="{{ route('admin.sms.academic-sessions.store') }}">
                    @csrf

                    <x-form-input
                        name="name"
                        label="Session Name"
                        placeholder="e.g. 2081-82"
                        required
                        help="A short identifier for the academic year (max 50 chars)."
                    />

                    <x-form-input
                        name="label"
                        label="Label (Optional)"
                        placeholder="e.g. Academic Year 2081-82"
                        help="A longer human-readable description."
                    />

                    <div class="row">
                        <div class="col-md-6">
                            <x-form-input
                                name="start_date"
                                label="Start Date"
                                type="date"
                            />
                        </div>
                        <div class="col-md-6">
                            <x-form-input
                                name="end_date"
                                label="End Date"
                                type="date"
                            />
                        </div>
                    </div>

                    <div class="d-flex gap-2 mt-3">
                        <button type="submit" class="btn btn-success px-4">
                            <i class="bi bi-check-circle me-1"></i> Create Session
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
