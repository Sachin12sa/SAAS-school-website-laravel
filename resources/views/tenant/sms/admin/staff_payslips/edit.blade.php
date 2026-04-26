@extends('tenant.sms.layouts.app')

@section('style')
    @include('tenant.sms.admin.payroll._styles')
@endsection

@section('content')
    <x-form-page title="Edit Staff Payslip" subtitle="Back to Payslips" :back-url="route('admin.staff-payslips.index')"
        :action="route('admin.staff-payslips.update', $staffPayslip->id)" method="PUT" icon="bi-pencil-square" icon-color="warning"
        submit-text="Update Payslip" submit-icon="bi-floppy-fill" :record="$staffPayslip->employee">
        @include('tenant.sms.admin.staff_payslips._form', [
            'record' => $staffPayslip,
            'earnings' => old('earnings', $staffPayslip->earnings->map(fn($i) => ['title' => $i->title, 'amount' => $i->amount])->values()->all()),
            'deductions' => old('deductions', $staffPayslip->deductions->map(fn($i) => ['title' => $i->title, 'amount' => $i->amount])->values()->all()),
        ])
    </x-form-page>
@endsection
