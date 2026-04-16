@extends('tenant.sms.layouts.app')
@section('content')
    <x-form-page title="Edit Librarian" subtitle="Back to Librarian List" :back-url="route('sms.admin.librarians.index')" :action="route('sms.admin.librarians.update', $getRecord->id)" method="PUT"
        :enctype="true" icon="bi-book-fill" icon-color="warning" submit-text="Update Librarian" submit-icon="bi-floppy-fill"
        submit-color="btn-warning text-dark" :record="$getRecord">
        @include('tenant.sms.admin.staff._form', ['record' => $getRecord, 'color' => 'warning'])
    </x-form-page>
@endsection
@push('scripts')
    @include('tenant.sms.admin.staff._scripts')
@endpush
