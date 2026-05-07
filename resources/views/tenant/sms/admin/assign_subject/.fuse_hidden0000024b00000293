@extends('tenant.sms.layouts.app')

@section('content')
    <x-form-page
        title="Edit Subject Assignment"
        subtitle="Back to subject assignments"
        :back-url="route('admin.assign-subjects.index')"
        :action="route('admin.assign-subjects.update', $assignment->id)"
        method="PUT"
        icon="bi-journal-check"
        icon-color="info"
        submit-text="Update Assignment"
        submit-icon="bi-floppy-fill"
        submit-color="btn-info text-white"
    >
        @include('tenant.sms.admin.assign_subject._form')
    </x-form-page>
@endsection
