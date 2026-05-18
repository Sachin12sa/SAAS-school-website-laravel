<?php

return [
    'school' => [
        'label' => 'School Management',
        'short_label' => 'School',
        'feature' => 'sms',
        'route' => 'admin.dashboard',
        'icon' => 'bi-speedometer2',
        'accent' => '#0d9488',
        'match' => [
            'admin/dashboard',
            'admin/students*',
            'admin/parents*',
            'admin/employees*',
            'admin/classes*',
            'admin/sections*',
            'admin/subjects*',
            'admin/attendance*',
            'admin/homework*',
            'admin/assignments*',
            'admin/live-classes*',
        ],
    ],


    'inventory' => [
        'label' => 'Inventory',
        'short_label' => 'Inventory',
        'feature' => 'inventory',
        'route' => 'admin.inventory.dashboard',
        'icon' => 'bi-box-seam',
        'accent' => '#06b6d4',
        'match' => ['admin/inventory*'],
    ],

    'reception' => [
        'label' => 'Reception',
        'short_label' => 'Reception',
        'feature' => 'reception',
        'permission' => 'reception',
        'route' => 'admin.reception.dashboard',
        'icon' => 'bi-person-lines-fill',
        'accent' => '#14b8a6',
        'match' => ['admin/reception*'],
    ],

    'website' => [
        'label' => 'CMS Website',
        'short_label' => 'Website',
        'feature' => 'website',
        'route' => 'admin.frontend.dashboard',
        'icon' => 'bi-globe2',
        'accent' => '#8b5cf6',
        'match' => ['admin/frontend*'],
    ],

    'finance' => [
        'label' => 'Finance',
        'short_label' => 'Finance',
        'features' => ['fee_management', 'office_accounting', 'human_resource'],
        'route' => 'admin.finance.dashboard',
        'icon' => 'bi-wallet2',
        'accent' => '#22c55e',
        'match' => [
            'admin/finance*',
            'admin/office-accounting*',
            'admin/fee*',
            'admin/fee_type*',
            'admin/fee_group*',
            'admin/payroll*',
            'admin/staff-payslips*',
        ],
    ],

    'health' => [
        'label' => 'Health',
        'short_label' => 'Health',
        'feature' => 'health',
        'route' => 'admin.health.dashboard',
        'icon' => 'bi-heart-pulse',
        'accent' => '#f43f5e',
        'match' => ['admin/health*'],
    ],

    'hostel' => [
        'label' => 'Hostel',
        'short_label' => 'Hostel',
        'feature' => 'hostel',
        'route' => 'admin.hostel.dashboard',
        'icon' => 'bi-building-fill',
        'accent' => '#f59e0b',
        'match' => ['admin/hostel*'],
    ],

    'transport' => [
        'label' => 'Transport',
        'short_label' => 'Transport',
        'feature' => 'transport',
        'route' => 'admin.transport.dashboard',
        'icon' => 'bi-bus-front-fill',
        'accent' => '#3b82f6',
        'match' => ['admin/transport*'],
    ],

];
