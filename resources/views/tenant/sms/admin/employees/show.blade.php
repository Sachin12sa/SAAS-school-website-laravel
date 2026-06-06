@extends('tenant.sms.layouts.app')

@section('content')
    @php
        $pageUser = auth()->user();
        $canEditEmployee = $pageUser?->canAccess('create_user') ?? false;
        $canViewEmployeeLogin = $pageUser?->canAccessAny(['staff_password_view', 'create_user']) ?? false;
        $sections = [
            [
                'title' => 'Employee Identity',
                'icon' => 'bi-person-badge',
                'fields' => [
                    'Full Name' => trim($employee->name . ' ' . $employee->last_name),
                    'Gender' => $employee->gender,
                    'Date of Birth' => optional($employee->date_of_birth)->format('d M Y'),
                    'Blood Group' => $employee->blood_group,
                    'Religion' => $employee->religion,
                    'Status' => ($employee->status ?? 1) ? 'Enabled' : 'Disabled',
                ],
            ],
            [
                'title' => 'Job Details',
                'icon' => 'bi-briefcase',
                'fields' => [
                    'Role' => $roleLabels[$employee->user_type] ?? 'Staff',
                    'Designation' => $employee->designation?->name,
                    'Department' => $employee->department?->name,
                    'Joining Date' => $employee->joining_date ? \Carbon\Carbon::parse($employee->joining_date)->format('d M Y') : null,
                    'Qualification' => $employee->qualification,
                    'Experience' => $employee->total_experience ?: $employee->work_experience,
                ],
            ],
            [
                'title' => 'Contact',
                'icon' => 'bi-telephone',
                'fields' => [
                    'Mobile' => $employee->mobile_number,
                    'Email' => $employee->email,
                    'Facebook' => $employee->facebook,
                    'Twitter' => $employee->twitter,
                    'LinkedIn' => $employee->linkedin,
                ],
            ],
            [
                'title' => 'Address',
                'icon' => 'bi-geo-alt',
                'fields' => [
                    'Permanent Province' => $employee->perm_province,
                    'Permanent District' => $employee->perm_district,
                    'Permanent Municipality' => $employee->perm_municipality,
                    'Permanent Address' => $employee->perm_address,
                    'Temporary Province'     => $employee->temp_province,
                    'Temporary District'     => $employee->temp_district,
                    'Temporary Municipality' => $employee->temp_municipality,
                    'Temporary Address'      => $employee->temp_address,
                ],
            ],
        ];

        if ($canViewEmployeeLogin) {
            $sections[] = [
                'title' => 'Login Details',
                'icon' => 'bi-shield-lock',
                'fields' => [
                    'Username' => $employee->username,
                    'Email Login' => $employee->email,
                    'Access Level' => $roleLabels[$employee->user_type] ?? 'Staff',
                    'Permission Source' => $employee->designation?->name ? 'Designation: ' . $employee->designation->name : 'No designation',
                ],
            ];
        }

        $sections[] =
            [
                'title' => 'Bank Details',
                'icon' => 'bi-bank',
                'fields' => [
                    'Bank Name' => $employee->bank_name,
                    'Account Holder' => $employee->holder_name,
                    'Branch' => $employee->bank_branch,
                    'Account No.' => $employee->account_no,
                    'IFSC Code' => $employee->ifsc_code,
                    'Bank Address' => $employee->bank_address,
                ],
            ];
    @endphp

    <x-people.detail
        :person="$employee"
        :title="trim($employee->name . ' ' . $employee->last_name)"
        :subtitle="'Employee details • ' . ($employee->designation?->name ?: 'Staff')"
        :back-url="route('admin.employees.index')"
        :edit-url="$canEditEmployee ? route('admin.employees.edit', $employee->id) : null"
        :sections="$sections" />
@endsection
