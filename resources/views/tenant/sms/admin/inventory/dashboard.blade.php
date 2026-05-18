@extends('tenant.sms.layouts.app')

@section('content')
<x-inventory.page title="Inventory Dashboard" subtitle="Live stock value, sales, purchases, issues, and replenishment signals." icon="bi-boxes" active="dashboard">
    <x-slot:actions>
        <a href="{{ route('admin.inventory.purchases') }}" class="btn btn-success"><i class="bi bi-cart-plus me-1"></i>Request Purchase</a>
        <a href="{{ route('admin.inventory.sales') }}" class="btn btn-outline-light"><i class="bi bi-receipt me-1"></i>Sale</a>
    </x-slot:actions>

    <div class="inventory-grid">
        <div class="inventory-stat"><i class="bi bi-box-seam"></i><div><span>Products</span><strong>{{ number_format($summary['products']) }}</strong></div></div>
        <div class="inventory-stat"><i class="bi bi-archive"></i><div><span>Stock Value</span><strong>Rs. {{ number_format($summary['stockValue'], 2) }}</strong></div></div>
        <div class="inventory-stat"><i class="bi bi-cart-check"></i><div><span>Sales</span><strong>Rs. {{ number_format($summary['sales'], 2) }}</strong></div></div>
        <div class="inventory-stat"><i class="bi bi-truck"></i><div><span>Purchase Requests</span><strong>Rs. {{ number_format($summary['purchases'], 2) }}</strong></div></div>
    </div>
    <div class="inventory-grid">
        <div class="inventory-stat"><i class="bi bi-tags"></i><div><span>Categories</span><strong>{{ number_format($summary['categories']) }}</strong></div></div>
        <div class="inventory-stat"><i class="bi bi-shop"></i><div><span>Stores</span><strong>{{ number_format($summary['stores']) }}</strong></div></div>
        <div class="inventory-stat"><i class="bi bi-cash-coin"></i><div><span>Sales Due</span><strong>Rs. {{ number_format($summary['saleDue'], 2) }}</strong></div></div>
        <div class="inventory-stat"><i class="bi bi-box-arrow-up"></i><div><span>Issues</span><strong>{{ number_format($summary['issued']) }}</strong></div></div>
    </div>

    <div class="row g-4">
        <div class="col-xl-8">
            <x-inventory.panel title="Sales vs Purchases" icon="bi-bar-chart-line">
                <canvas id="inventoryFlowChart" height="115"></canvas>
            </x-inventory.panel>
        </div>
        <div class="col-xl-4">
            <x-inventory.panel title="Stock Value by Category" icon="bi-pie-chart">
                <canvas id="stockCategoryChart" height="230"></canvas>
            </x-inventory.panel>
        </div>
    </div>

    <div class="row g-4 mt-1">
        <div class="col-xl-4">
            <x-inventory.panel title="Payment Status" icon="bi-credit-card">
                <canvas id="paymentStatusChart" height="220"></canvas>
            </x-inventory.panel>
        </div>
        <div class="col-xl-4">
            <x-inventory.panel title="Top Stock Products" icon="bi-stack" padding="p-0">
                <div class="table-responsive"><table class="table inventory-table"><thead><tr><th class="ps-3">Product</th><th>Category</th><th class="text-end pe-3">Stock</th></tr></thead><tbody>
                    @forelse($topProducts as $product)
                        <tr><td class="ps-3 fw-bold">{{ $product->name }}</td><td>{{ $product->category?->name ?? '-' }}</td><td class="text-end pe-3 fw-bold">{{ number_format($product->stock_qty, 2) }}</td></tr>
                    @empty
                        <tr><td colspan="3" class="inventory-empty">No products found.</td></tr>
                    @endforelse
                </tbody></table></div>
            </x-inventory.panel>
        </div>
        <div class="col-xl-4">
            <x-inventory.panel title="Low Stock" icon="bi-exclamation-triangle" padding="p-0">
                <div class="table-responsive"><table class="table inventory-table"><thead><tr><th class="ps-3">Product</th><th>Category</th><th class="text-end pe-3">Stock</th></tr></thead><tbody>
                    @forelse($lowStock as $product)
                        <tr><td class="ps-3 fw-bold">{{ $product->name }}</td><td>{{ $product->category?->name ?? '-' }}</td><td class="text-end pe-3 fw-bold">{{ number_format($product->stock_qty, 2) }}</td></tr>
                    @empty
                        <tr><td colspan="3" class="inventory-empty">No low-stock products.</td></tr>
                    @endforelse
                </tbody></table></div>
            </x-inventory.panel>
        </div>
    </div>

    <div class="row g-4 mt-1">
        <div class="col-xl-6">
            <x-inventory.panel title="Recent Sales" icon="bi-receipt" padding="p-0">
                <div class="table-responsive"><table class="table inventory-table"><thead><tr><th class="ps-3">Bill</th><th>Sale To</th><th>Status</th><th class="text-end pe-3">Amount</th></tr></thead><tbody>
                    @forelse($recentSales as $sale)
                        <tr><td class="ps-3 fw-bold">{{ $sale->bill_no }}</td><td>{{ $sale->saleTo?->name ?? '-' }}<div class="small text-muted">{{ $sale->designation?->name }}</div></td><td><span class="badge bg-{{ $sale->payment_status === 'paid' ? 'success' : ($sale->payment_status === 'partial' ? 'warning' : 'info') }}">{{ ucfirst($sale->payment_status) }}</span></td><td class="text-end pe-3 fw-bold">Rs. {{ number_format($sale->net_payable, 2) }}</td></tr>
                    @empty
                        <tr><td colspan="4" class="inventory-empty">No sales recorded yet.</td></tr>
                    @endforelse
                </tbody></table></div>
            </x-inventory.panel>
        </div>
        <div class="col-xl-6">
            <x-inventory.panel title="Recent Purchase Requests" icon="bi-cart-plus" padding="p-0">
                <div class="table-responsive"><table class="table inventory-table"><thead><tr><th class="ps-3">Bill</th><th>Supplier</th><th>Status</th><th class="text-end pe-3">Amount</th></tr></thead><tbody>
                    @forelse($recentPurchases as $purchase)
                        <tr><td class="ps-3 fw-bold">{{ $purchase->bill_no }}</td><td>{{ $purchase->supplier?->name ?? '-' }}<div class="small text-muted">{{ $purchase->store?->name }}</div></td><td><span class="badge bg-{{ $purchase->payment_status === 'paid' ? 'success' : ($purchase->payment_status === 'partial' ? 'warning' : 'info') }}">{{ ucfirst($purchase->payment_status) }}</span></td><td class="text-end pe-3 fw-bold">Rs. {{ number_format($purchase->net_payable, 2) }}</td></tr>
                    @empty
                        <tr><td colspan="4" class="inventory-empty">No purchases recorded yet.</td></tr>
                    @endforelse
                </tbody></table></div>
            </x-inventory.panel>
        </div>
    </div>
</x-inventory.page>
@endsection

@section('script')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    const inventoryMonthly = @json($monthly);
    const stockByCategory = @json($stockByCategory->map(fn($row) => ['name' => $row->category?->name ?? 'Unassigned', 'value' => (float) $row->value])->values());
    const paymentStatus = @json($paymentStatus);

    new Chart(document.getElementById('inventoryFlowChart'), {
        type: 'bar',
        data: { labels: inventoryMonthly.labels, datasets: [
            { label: 'Sales', data: inventoryMonthly.sales, backgroundColor: '#22c55e', borderRadius: 8 },
            { label: 'Purchases', data: inventoryMonthly.purchases, backgroundColor: '#06b6d4', borderRadius: 8 }
        ] },
        options: { plugins: { legend: { position: 'bottom' } }, scales: { y: { beginAtZero: true } } }
    });

    new Chart(document.getElementById('stockCategoryChart'), {
        type: 'doughnut',
        data: { labels: stockByCategory.map(row => row.name), datasets: [{ data: stockByCategory.map(row => row.value), backgroundColor: ['#22c55e','#06b6d4','#6366f1','#f59e0b','#ef4444','#14b8a6','#84cc16','#a855f7'] }] },
        options: { plugins: { legend: { position: 'bottom' } }, cutout: '62%' }
    });

    new Chart(document.getElementById('paymentStatusChart'), {
        type: 'radar',
        data: { labels: paymentStatus.labels, datasets: [
            { label: 'Sales', data: paymentStatus.sales, borderColor: '#22c55e', backgroundColor: 'rgba(34,197,94,.18)' },
            { label: 'Purchases', data: paymentStatus.purchases, borderColor: '#06b6d4', backgroundColor: 'rgba(6,182,212,.18)' }
        ] },
        options: { plugins: { legend: { position: 'bottom' } }, scales: { r: { beginAtZero: true, ticks: { precision: 0 } } } }
    });
</script>
@endsection
