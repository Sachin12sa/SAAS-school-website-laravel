@extends('tenant.sms.layouts.app')

@section('content')
<x-page-header title="Add Class" subtitle="Create a new class">
    <a href="{{ route('admin.sms.classes.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i> Back
    </a>
</x-page-header>

<div class="row justify-content-center">
    <div class="col-lg-6">
        <div class="card shadow-sm border-0 rounded-3">
            <div class="card-body p-4">
                <form method="POST" action="{{ route('admin.sms.classes.store') }}">
                    @csrf

                    <x-form-input
                        name="name"
                        label="Class Name"
                        placeholder="e.g. Class 10, Grade 5, Nursery"
                        required
                    />

                    <div class="d-flex gap-2 mt-3">
                        <button type="submit" class="btn btn-success px-4">
                            <i class="bi bi-check-circle me-1"></i> Create Class
                        </button>
                        <a href="{{ route('admin.sms.classes.index') }}" class="btn btn-outline-secondary px-4">
                            Cancel
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
