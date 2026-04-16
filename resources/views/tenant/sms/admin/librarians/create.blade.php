{{-- librarians/create.blade.php --}}
@extends('tenant.sms.layouts.app')
@section('content')
    <x-form-page title="Add New Librarian" subtitle="Back to Librarian List" :back-url="route('sms.admin.librarians.index')" :action="route('sms.admin.librarians.store')" method="POST"
        :enctype="true" icon="bi-book-fill" icon-color="info" submit-text="Create Librarian" submit-icon="bi-book-fill"
        submit-color="btn-info text-white">
        @include('tenant.sms.admin.staff._form', ['record' => null, 'color' => 'info'])
    </x-form-page>
@endsection
@push('scripts')
    @include('tenant.sms.admin.staff._scripts')
@endpush
