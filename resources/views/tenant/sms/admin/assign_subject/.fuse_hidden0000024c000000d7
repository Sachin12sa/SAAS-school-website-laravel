@extends('tenant.sms.layouts.app')

@section('content')
    <x-form-page
        title="Assign Subjects"
        subtitle="Back to subject assignments"
        :back-url="route('admin.assign-subjects.index')"
        :action="route('admin.assign-subjects.store')"
        icon="bi-journal-plus"
        icon-color="info"
        submit-text="Save Assignment"
        submit-icon="bi-check-circle-fill"
        submit-color="btn-info text-white"
    >
        @include('tenant.sms.admin.assign_subject._form')
    </x-form-page>
@endsection
