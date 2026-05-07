@extends('tenant.sms.layouts.app')

@section('content')
<x-inventory.page title="Inventory Products" subtitle="Define product codes, units, prices, and live stock balance." icon="bi-box-seam" active="products">
    <x-inventory.panel title="Create Product" icon="bi-pencil-square">
        <form method="POST" action="{{ route('admin.inventory.products.store') }}" class="row g-3">
            @csrf
            <div class="col-lg-4"><label class="form-label">Product Name *</label><input name="name" class="form-control" value="{{ old('name') }}" required></div>
            <div class="col-lg-2"><label class="form-label">Product Code *</label><input name="code" class="form-control" value="{{ old('code') }}" required></div>
            <div class="col-lg-3"><label class="form-label">Category *</label><select name="inventory_category_id" class="form-select" required><option value="">Select category</option>@foreach($categories as $category)<option value="{{ $category->id }}">{{ $category->name }}</option>@endforeach</select></div>
            <div class="col-lg-3"><label class="form-label">Unit Ratio *</label><input name="unit_ratio" type="number" min="0.0001" step="0.0001" class="form-control" value="{{ old('unit_ratio', 1) }}" required></div>
            <div class="col-lg-3"><label class="form-label">Purchase Unit</label><select name="purchase_unit_id" class="form-select"><option value="">Select</option>@foreach($units as $unit)<option value="{{ $unit->id }}">{{ $unit->name }}</option>@endforeach</select></div>
            <div class="col-lg-3"><label class="form-label">Sale Unit</label><select name="sale_unit_id" class="form-select"><option value="">Select</option>@foreach($units as $unit)<option value="{{ $unit->id }}">{{ $unit->name }}</option>@endforeach</select></div>
            <div class="col-lg-3"><label class="form-label">Purchase Price</label><input name="purchase_price" type="number" min="0" step="0.01" class="form-control" value="{{ old('purchase_price', 0) }}"></div>
            <div class="col-lg-3"><label class="form-label">Sales Price</label><input name="sale_price" type="number" min="0" step="0.01" class="form-control" value="{{ old('sale_price', 0) }}"></div>
            <div class="col-12"><label class="form-label">Remarks</label><input name="remarks" class="form-control" value="{{ old('remarks') }}"></div>
            <div class="col-12"><button class="btn btn-success w-100"><i class="bi bi-save me-1"></i>Save Product</button></div>
        </form>
    </x-inventory.panel>

    <x-inventory.panel title="Product List" icon="bi-list-ul" padding="p-0">
        <div class="table-responsive"><table class="table inventory-table"><thead><tr><th class="ps-3">Product</th><th>Code</th><th>Category</th><th>Units</th><th>Purchase</th><th>Sales</th><th>Stock</th><th class="text-end pe-3">Action</th></tr></thead><tbody>
        @forelse($productRecords as $product)
            <tr><td class="ps-3 fw-bold">{{ $product->name }}<div class="small text-muted">{{ $product->remarks }}</div></td><td>{{ $product->code }}</td><td>{{ $product->category?->name ?? '-' }}</td><td>{{ $product->purchaseUnit?->name ?? '-' }} / {{ $product->saleUnit?->name ?? '-' }}<div class="small text-muted">Ratio {{ $product->unit_ratio }}</div></td><td>Rs. {{ number_format($product->purchase_price, 2) }}</td><td>Rs. {{ number_format($product->sale_price, 2) }}</td><td class="fw-bold">{{ number_format($product->stock_qty, 2) }}</td><td class="text-end pe-3"><form method="POST" action="{{ route('admin.inventory.products.destroy', $product) }}" onsubmit="return confirm('Delete this product?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form></td></tr>
        @empty
            <tr><td colspan="8" class="inventory-empty">No products found.</td></tr>
        @endforelse
        </tbody></table></div><div class="p-3">{{ $productRecords->links() }}</div>
    </x-inventory.panel>
</x-inventory.page>
@endsection
