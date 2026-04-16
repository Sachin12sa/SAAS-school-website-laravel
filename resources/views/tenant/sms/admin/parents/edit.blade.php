{{-- resources/views/tenant/sms/admin/parents/edit.blade.php --}}
@extends('tenant.sms.layouts.app')
@section('content')
    <x-form-page title="Edit Parent" subtitle="Back to Parent List" :back-url="route('sms.admin.parents.index')" :action="route('sms.admin.parents.update', $getRecord->id)" method="PUT"
        :enctype="true" icon="bi-people-fill" icon-color="warning" submit-text="Update Parent" submit-icon="bi-floppy-fill"
        submit-color="btn-warning text-dark" :record="$getRecord">
        @include('tenant.sms.admin.parents._form', ['record' => $getRecord])
    </x-form-page>
@endsection
@push('scripts')
    @include('tenant.sms.admin.parents._scripts')
@endpush
