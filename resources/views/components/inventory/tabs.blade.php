@props(['active' => null])

@php
    $tabs = [
        'dashboard' => [route('admin.inventory.dashboard'), 'bi-speedometer2', 'Overview'],
        'products' => [route('admin.inventory.products'), 'bi-box-seam', 'Products'],
        'categories' => [route('admin.inventory.categories'), 'bi-tags', 'Categories'],
        'stores' => [route('admin.inventory.stores'), 'bi-shop', 'Stores'],
        'suppliers' => [route('admin.inventory.suppliers'), 'bi-truck', 'Suppliers'],
        'units' => [route('admin.inventory.units'), 'bi-rulers', 'Units'],
        'purchases' => [route('admin.inventory.purchases'), 'bi-cart-plus', 'Purchases'],
        'sales' => [route('admin.inventory.sales'), 'bi-receipt', 'Sales'],
        'issues' => [route('admin.inventory.issues'), 'bi-box-arrow-up', 'Issue'],
    ];
@endphp

<div class="inventory-tabs">
    @foreach ($tabs as $key => [$url, $icon, $label])
        <a href="{{ $url }}" class="{{ $active === $key ? 'active' : '' }}">
            <i class="bi {{ $icon }}"></i>{{ $label }}
        </a>
    @endforeach
</div>
