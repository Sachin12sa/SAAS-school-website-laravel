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

    'live_class' => [
        'label' => 'Live Classes',
        'short_label' => 'Live',
        'feature' => 'live_class',
        'route' => 'admin.live-classes.index',
        'icon' => 'bi-camera-video-fill',
        'accent' => '#ef4444',
        'match' => ['admin/live-classes*'],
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

    'chat' => [
        'label' => 'Chat',
        'short_label' => 'Chat',
        'feature' => 'chat',
        'route' => 'admin.chat.index',
        'icon' => 'bi-chat-dots-fill',
        'accent' => '#6366f1',
        'match' => ['admin/chat*'],
    ],
];
