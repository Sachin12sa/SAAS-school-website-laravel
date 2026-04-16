{{-- accountants/edit.blade.php --}}
@extends('tenant.sms.layouts.app')
@section('content')
    <x-form-page title="Edit Accountant" subtitle="Back to Accountant List" :back-url="route('sms.admin.accountants.index')" :action="route('sms.admin.accountants.update', $getRecord->id)" method="PUT"
        :enctype="true" icon="bi-calculator-fill" icon-color="warning" submit-text="Update Accountant"
        submit-icon="bi-floppy-fill" submit-color="btn-warning text-dark" :record="$getRecord">
        @include('tenant.sms.admin.staff._form', ['record' => $getRecord, 'color' => 'warning'])
    </x-form-page>
@endsection
@push('scripts')
    @include('tenant.sms.admin.staff._scripts')
@endpush
