{{-- ════════════════════════════════════════
     PARENT CREATE
     resources/views/tenant/sms/admin/parents/create.blade.php
     ════════════════════════════════════════ --}}
@extends('tenant.sms.layouts.app')
@section('content')
    <x-form-page title="Add New Parent" subtitle="Back to Parent List" :back-url="route('sms.admin.parents.index')" :action="route('sms.admin.parents.store')" method="POST"
        :enctype="true" icon="bi-people-fill" icon-color="danger" submit-text="Create Parent" submit-icon="bi-people-fill"
        submit-color="btn-danger">
        @include('tenant.sms.admin.parents._form', ['record' => null])
    </x-form-page>
@endsection
@push('scripts')
    @include('tenant.sms.admin.parents._scripts')
@endpush
