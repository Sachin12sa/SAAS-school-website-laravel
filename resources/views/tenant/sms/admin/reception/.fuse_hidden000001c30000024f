@php
    $receptionNav = [
        ['route' => 'admin.reception.dashboard', 'icon' => 'bi-speedometer2', 'label' => 'Dashboard'],
        ['route' => 'admin.reception.enquiries', 'icon' => 'bi-person-lines-fill', 'label' => 'Admission Enquiry'],
        ['route' => 'admin.reception.postal', 'icon' => 'bi-envelope-paper', 'label' => 'Postal Record'],
        ['route' => 'admin.reception.calls', 'icon' => 'bi-telephone-inbound', 'label' => 'Call Log'],
        ['route' => 'admin.reception.visitors', 'icon' => 'bi-person-walking', 'label' => 'Visitor Log'],
        ['route' => 'admin.reception.complaints', 'icon' => 'bi-chat-left-text', 'label' => 'Complaint'],
        ['route' => 'admin.reception.config', 'icon' => 'bi-sliders', 'label' => 'Config Reception'],
    ];
@endphp

<div class="reception-tabs">
    @foreach ($receptionNav as $item)
        @continue(($item['admin'] ?? false) && (int) auth()->user()->user_type !== 1)
        <a href="{{ route($item['route']) }}" class="{{ request()->routeIs($item['route'] . '*') ? 'active' : '' }}">
            <i class="bi {{ $item['icon'] }}"></i>{{ $item['label'] }}
        </a>
    @endforeach
</div>
