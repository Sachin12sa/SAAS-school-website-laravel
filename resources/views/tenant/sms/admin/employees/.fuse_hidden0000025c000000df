@extends('tenant.sms.layouts.app')

@section('content')
    <x-form-page title="Add Employee" subtitle="Back to Employee List" :back-url="route('admin.employees.index')"
        :action="route('admin.employees.store')" method="POST" :enctype="true"
        icon="bi-person-badge-fill" icon-color="primary" submit-text="Save Employee" submit-color="btn-primary">

        @include('tenant.sms.admin.employees._form', ['record' => null])

    </x-form-page>
@endsection

@push('scripts')
    @include('tenant.sms.admin.employees._scripts')
@endpush
