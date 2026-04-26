@extends('tenant.sms.layouts.app')

@section('content')
    <x-form-page title="Add Subject" subtitle="Back to Subject List" :back-url="route('admin.sms.subjects.index')"
        :action="route('admin.sms.subjects.store')" method="POST" icon="bi-journal-plus" icon-color="primary"
        submit-text="Create Subject" submit-icon="bi-plus-circle-fill" submit-color="btn-primary">

        @include('tenant.sms.admin.subject._form', ['record' => null])

    </x-form-page>
@endsection
