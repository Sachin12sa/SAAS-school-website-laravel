{{-- ════════════════════════════════════════
     accountants/create.blade.php
     ════════════════════════════════════════ --}}
@extends('tenant.sms.layouts.app')
@section('content')
    <x-form-page title="Add New Accountant" subtitle="Back to Accountant List" :back-url="route('admin.accountants.index')" :action="route('admin.accountants.store')"
        method="POST" :enctype="true" icon="bi-calculator-fill" icon-color="dark" submit-text="Create Accountant"
        submit-icon="bi-calculator-fill" submit-color="btn-dark">
        @include('tenant.sms.admin.staff._form', ['record' => null, 'color' => 'dark'])
    </x-form-page>
@endsection
@push('scripts')
    @include('tenant.sms.admin.staff._scripts')
@endpush
