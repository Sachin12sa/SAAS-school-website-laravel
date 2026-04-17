@extends('tenant.sms.layouts.app')
@section('content')
    <x-form-page title="Edit Librarian" subtitle="Back to Librarian List" :back-url="route('admin.librarians.index')" :action="route('admin.librarians.update', $getRecord->id)" method="PUT"
        :enctype="true" icon="bi-book-fill" icon-color="info" submit-text="Update Librarian" submit-icon="bi-floppy-fill"
        submit-color="btn-info text-dark" :record="$getRecord">
        @include('tenant.sms.admin.staff._form', ['record' => $getRecord, 'color' => 'info'])
    </x-form-page>
@endsection
@push('scripts')
    @include('tenant.sms.admin.staff._scripts')
@endpush
