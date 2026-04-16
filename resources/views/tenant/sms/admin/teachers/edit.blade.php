@extends('tenant.sms.layouts.app')
@section('content')
    <x-form-page title="Edit Teacher" subtitle="Back to Teacher List" :back-url="route('sms.admin.teachers.index')" :action="route('sms.admin.teachers.update', $getRecord->id)" method="PUT"
        :enctype="true" icon="bi-person-workspace" icon-color="warning" submit-text="Update Teacher"
        submit-icon="bi-floppy-fill" submit-color="btn-warning text-dark" :record="$getRecord">
        @include('tenant.sms.admin.staff._form', ['record' => $getRecord])
    </x-form-page>
@endsection
@push('scripts')
    @include('tenant.sms.admin.staff._scripts')
@endpush
