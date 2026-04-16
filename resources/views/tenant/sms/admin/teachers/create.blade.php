{{-- ══════════════════════════════════════════════════════════════
     TEACHER CREATE  →  resources/views/tenant/sms/admin/teachers/create.blade.php
     ══════════════════════════════════════════════════════════════ --}}
@extends('tenant.sms.layouts.app')
@section('content')
    <x-form-page title="Add New Teacher" subtitle="Back to Teacher List" :back-url="route('admin.teachers.index')" :action="route('admin.teachers.store')" method="POST"
        :enctype="true" icon="bi-person-workspace" icon-color="warning" submit-text="Create Teacher"
        submit-icon="bi-person-plus-fill" submit-color="btn-warning">
        @include('tenant.sms.admin.staff._form', ['record' => null])
    </x-form-page>
@endsection
@push('scripts')
    @include('tenant.sms.admin.staff._scripts')
@endpush
