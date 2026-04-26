@extends('tenant.sms.layouts.app')

@section('content')
    <x-form-page title="Edit Subject" subtitle="Back to Subject List" :back-url="route('admin.sms.subjects.index')"
        :action="route('admin.sms.subjects.update', $getRecord->id)" method="PUT" icon="bi-journal-text"
        icon-color="warning" submit-text="Update Subject" submit-color="btn-warning" :record="$getRecord">

        @include('tenant.sms.admin.subject._form', ['record' => $getRecord])

    </x-form-page>
@endsection
