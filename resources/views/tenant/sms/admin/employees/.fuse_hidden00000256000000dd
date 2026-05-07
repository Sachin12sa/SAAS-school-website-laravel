@extends('tenant.sms.layouts.app')

@section('content')
    <x-form-page title="Edit Employee" subtitle="Back to Employee List" :back-url="route('admin.employees.index')"
        :action="route('admin.employees.update', $employee->id)" method="POST" :enctype="true"
        icon="bi-person-badge-fill" icon-color="primary" submit-text="Update Employee" submit-color="btn-primary">

        @method('PUT')
        @include('tenant.sms.admin.employees._form', ['record' => $employee])

    </x-form-page>
@endsection

@push('scripts')
    @include('tenant.sms.admin.employees._scripts')
@endpush
