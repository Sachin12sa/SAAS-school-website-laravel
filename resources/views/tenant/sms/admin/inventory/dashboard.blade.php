@extends('tenant.sms.layouts.app')

@section('content')
<x-inventory.page title="Inventory" subtitle="Track stock, purchases, sales, issued items, and accounting movement." icon="bi-boxes" active="dashboard">
    <div class="inventory-grid">
        <div class="inventory-stat"><i class="bi bi-box-seam"></i><div><span>Products</span><strong>{{ number_format($summary['products']) }}</strong></div></div>
        <div class="inventory-stat"><i class="bi bi-archive"></i><div><span>Stock Value</span><strong>Rs. {{ number_format($summary['stockValue'], 2) }}</strong></div></div>
        <div class="inventory-stat"><i class="bi bi-cart-check"></i><div><span>Sales</span><strong>Rs. {{ number_format($summary['sales'], 2) }}</strong></div></div>
        <div class="inventory-stat"><i class="bi bi-truck"></i><div><span>Purchases</span><strong>Rs. {{ number_format($summary['purchases'], 2) }}</strong></div></div>
    </div>

    <div class="row g-4">
        <div class="col-xl-6">
            <x-inventory.panel title="Low Stock" icon="bi-exclamation-triangle" padding="p-0">
                <div class="table-responsive">
                    <table class="table inventory-table">
                        <thead><tr><th class="ps-3">Product</th><th>Category</th><th class="text-end pe-3">Stock</th></tr></thead>
                        <tbody>
                            @forelse($lowStock as $product)
                                <tr><td class="ps-3 fw-bold">{{ $product->name }}</td><td>{{ $product->category?->name ?? '-' }}</td><td class="text-end pe-3 fw-bold">{{ number_format($product->stock_qty, 2) }}</td></tr>
                            @empty
                                <tr><td colspan="3" class="inventory-empty">No low-stock products.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-inventory.panel>
        </div>
        <div class="col-xl-6">
            <x-inventory.panel title="Recent Sales" icon="bi-receipt" padding="p-0">
                <div class="table-responsive">
                    <table class="table inventory-table">
                        <thead><tr><th class="ps-3">Bill</th><th>Sale To</th><th>Status</th><th class="text-end pe-3">Amount</th></tr></thead>
                        <tbody>
                            @forelse($recentSales as $sale)
                                <tr>
                                    <td class="ps-3 fw-bold">{{ $sale->bill_no }}</td>
                                    <td>{{ $sale->saleTo?->name ?? '-' }}<div class="small text-muted">{{ $sale->designation?->name }}</div></td>
                                    <td><span class="badge bg-{{ $sale->payment_status === 'paid' ? 'success' : ($sale->payment_status === 'partial' ? 'warning' : 'info') }}">{{ ucfirst($sale->payment_status) }}</span></td>
                                    <td class="text-end pe-3 fw-bold">Rs. {{ number_format($sale->net_payable, 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="inventory-empty">No sales recorded yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-inventory.panel>
        </div>
    </div>
</x-inventory.page>
@endsection
