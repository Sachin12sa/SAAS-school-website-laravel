@extends('tenant.sms.layouts.app')
@section('content')
    <x-form-page title="Edit Teacher" subtitle="Back to Teacher List" :back-url="route('admin.teachers.index')" :action="route('admin.teachers.update', $getRecord->id)" method="PUT"
        :enctype="true" icon="bi-person-workspace" icon-color="success" submit-text="Update Teacher"
        submit-icon="bi-floppy-fill" submit-color="btn-success text-white" :record="$getRecord">
        @include('tenant.sms.admin.staff._form', ['record' => $getRecord, 'color' => 'success'])
    </x-form-page>
@endsection
@push('scripts')
    @include('tenant.sms.admin.staff._scripts')
@endpush
