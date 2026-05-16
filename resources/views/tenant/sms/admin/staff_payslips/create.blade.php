@extends('tenant.sms.layouts.app')

@section('style')
    @include('tenant.sms.admin.payroll._styles')
@endsection

@section('content')
    @php
        $template = $selectedEmployee?->salaryAssignment?->template;
        $templateEarnings = $template
            ? $template->items->where('type', 'allowance')->values()->map(fn ($item) => ['title' => $item->title, 'amount' => $item->amount])->all()
            : [['title' => 'Allowance', 'amount' => '']];
        $templateEarnings = array_merge($templateEarnings, $workloadItems['earnings'] ?? []);
        $templateDeductions = $template
            ? $template->items->where('type', 'deduction')->values()->map(fn ($item) => ['title' => $item->title, 'amount' => $item->amount])->all()
            : [['title' => 'Tax', 'amount' => '']];
        $templateDeductions = array_merge($templateDeductions, $workloadItems['deductions'] ?? []);
        if (($selectedAdvance ?? 0) > 0) {
            $templateDeductions[] = ['title' => 'Advance Salary', 'amount' => $selectedAdvance];
        }
    @endphp
    <x-form-page title="Generate Staff Payslip" subtitle="Back to Payslips" :back-url="route('admin.staff-payslips.index')"
        :action="route('admin.staff-payslips.store')" method="POST" icon="bi-receipt-cutoff" icon-color="success"
        submit-text="Generate Payslip" submit-icon="bi-check2-circle">
        @include('tenant.sms.admin.staff_payslips._form', [
            'record' => $payslip,
            'earnings' => old('earnings', $templateEarnings),
            'deductions' => old('deductions', $templateDeductions),
            'employeePayrollData' => $employeePayrollData,
        ])
    </x-form-page>
@endsection
