@extends('tenant.sms.layouts.app')

@section('content')
<x-inventory.page title="Procurement" subtitle="Request first, get Finance approval, then record the real bill only when goods arrive." icon="bi-cart-plus" active="purchases">
    <div class="alert alert-info border-0 mb-4">
        <strong>Procurement flow:</strong> Inventory Request → Finance Approval → Add Final Bill & Receive Goods → Stock + Accounting update.
    </div>

    <div class="row g-4">
        <div class="col-xl-5">
            <x-inventory.panel title="1. Request Purchase" icon="bi-send">
                <form method="POST" action="{{ route('admin.inventory.purchases.requests.store') }}">
                    @csrf
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label">Preferred Supplier</label><select name="inventory_supplier_id" class="form-select"><option value="">Not decided yet</option>@foreach($suppliers as $supplier)<option value="{{ $supplier->id }}">{{ $supplier->name }}</option>@endforeach</select></div>
                        <div class="col-md-6"><label class="form-label">Store</label><select name="inventory_store_id" class="form-select"><option value="">Select store</option>@foreach($stores as $store)<option value="{{ $store->id }}">{{ $store->name }}</option>@endforeach</select></div>
                        <div class="col-md-6"><label class="form-label">Needed By *</label><input name="needed_by" type="date" class="form-control" value="{{ date('Y-m-d') }}" required></div>
                        <div class="col-md-6"><label class="form-label">Urgency *</label><select name="urgency" class="form-select" required><option value="normal">Normal</option><option value="urgent">Urgent</option></select></div>
                        <div class="col-12"><label class="form-label">Reason *</label><textarea name="reason" class="form-control" rows="2" placeholder="Why these items are needed" required></textarea></div>
                    </div>

                    <div class="mt-4" id="requestRows">
                        <div class="inventory-item-row">
                            <div><label class="form-label">Product *</label><select name="items[0][inventory_product_id]" class="form-select inv-product" required><option value="">Select product</option>@foreach($products as $product)<option value="{{ $product->id }}" data-estimate="{{ $product->purchase_price }}">{{ $product->name }}</option>@endforeach</select></div>
                            <div><label class="form-label">Estimated Price</label><input name="items[0][estimated_unit_price]" type="number" step="0.01" min="0" class="form-control inv-price" value="0" required></div>
                            <div><label class="form-label">Qty *</label><input name="items[0][quantity]" type="number" step="0.01" min="0.01" class="form-control inv-qty" value="1" required></div>
                            <div><label class="form-label">Line Total</label><input class="form-control inv-total" value="0.00" readonly></div>
                            <button type="button" class="btn btn-outline-danger inv-remove" title="Remove row"><i class="bi bi-x-lg"></i></button>
                        </div>
                    </div>
                    <button type="button" class="btn btn-outline-success mt-2" id="addRequestRow"><i class="bi bi-plus-circle me-1"></i>Add Item</button>
                    <div class="mt-3"><label class="form-label">Estimated Request Amount</label><input id="requestNet" class="form-control fw-bold" value="0.00" readonly></div>
                    <button class="btn btn-success w-100 mt-3"><i class="bi bi-send-check me-1"></i>Send to Finance</button>
                </form>
            </x-inventory.panel>
        </div>

        <div class="col-xl-7">
            <x-inventory.panel title="2. Purchase Requests" icon="bi-list-check" padding="p-0">
                <div class="table-responsive"><table class="table inventory-table"><thead><tr><th class="ps-3">Request</th><th>Needed By</th><th>Estimate</th><th>Approved</th><th>Status</th></tr></thead><tbody>
                @forelse($requests as $purchaseRequest)
                    <tr><td class="ps-3"><strong>#{{ $purchaseRequest->id }}</strong><div class="small text-muted">{{ $purchaseRequest->reason }}</div></td><td>{{ $purchaseRequest->needed_by?->format('d M Y') }}</td><td>Rs. {{ number_format($purchaseRequest->estimated_amount, 2) }}</td><td>{{ $purchaseRequest->approved_amount !== null ? 'Rs. '.number_format($purchaseRequest->approved_amount, 2) : '—' }}</td><td><span class="badge bg-{{ ['approved'=>'success','rejected'=>'danger','purchased'=>'primary','pending'=>'warning text-dark'][$purchaseRequest->status] ?? 'secondary' }}">{{ ucfirst($purchaseRequest->status) }}</span></td></tr>
                @empty
                    <tr><td colspan="5" class="inventory-empty">No purchase requests yet.</td></tr>
                @endforelse
                </tbody></table></div><div class="p-3">{{ $requests->links() }}</div>
            </x-inventory.panel>
        </div>
    </div>

    <x-inventory.panel title="3. Approved to Buy — Add Final Bill & Receive" icon="bi-box-seam" padding="p-3">
        @forelse($approvedRequests as $purchaseRequest)
            <details class="border rounded-3 p-3 mb-3">
                <summary class="fw-bold">Request #{{ $purchaseRequest->id }} · Approved Rs. {{ number_format($purchaseRequest->approved_amount, 2) }} · {{ $purchaseRequest->items->count() }} item(s)</summary>
                <form method="POST" action="{{ route('admin.inventory.purchases.receive', $purchaseRequest) }}" class="mt-3">
                    @csrf
                    <div class="row g-3 mb-3">
                        <div class="col-md-3"><label class="form-label">Supplier *</label><select name="inventory_supplier_id" class="form-select" required><option value="">Select supplier</option>@foreach($suppliers as $supplier)<option value="{{ $supplier->id }}" @selected($purchaseRequest->inventory_supplier_id === $supplier->id)>{{ $supplier->name }}</option>@endforeach</select></div>
                        <div class="col-md-3"><label class="form-label">Store</label><select name="inventory_store_id" class="form-select"><option value="">Select store</option>@foreach($stores as $store)<option value="{{ $store->id }}" @selected($purchaseRequest->inventory_store_id === $store->id)>{{ $store->name }}</option>@endforeach</select></div>
                        <div class="col-md-3"><label class="form-label">Bill No *</label><input name="bill_no" class="form-control" required></div>
                        <div class="col-md-3"><label class="form-label">Received Date *</label><input name="purchase_date" type="date" class="form-control" value="{{ date('Y-m-d') }}" required></div>
                        <div class="col-12"><label class="form-label">Remarks</label><textarea name="remarks" class="form-control"></textarea></div>
                    </div>
                    @foreach($purchaseRequest->items as $index => $item)
                        <div class="inventory-item-row mb-2">
                            <div><label class="form-label">Product</label><select name="items[{{ $index }}][inventory_product_id]" class="form-select" required><option value="{{ $item->inventory_product_id }}">{{ $item->product?->name }}</option></select></div>
                            <div><label class="form-label">Actual Price</label><input name="items[{{ $index }}][unit_price]" type="number" step="0.01" min="0" class="form-control" value="{{ $item->estimated_unit_price }}" required></div>
                            <div><label class="form-label">Qty</label><input name="items[{{ $index }}][quantity]" type="number" step="0.01" min="0.01" class="form-control" value="{{ $item->quantity }}" required></div>
                            <div><label class="form-label">Discount</label><input name="items[{{ $index }}][discount]" type="number" step="0.01" min="0" class="form-control" value="0"></div>
                        </div>
                    @endforeach
                    <input type="hidden" name="paid_amount" value="0">
                    <button class="btn btn-primary mt-2">Record Final Bill & Receive Goods</button>
                </form>
            </details>
        @empty
            <div class="inventory-empty">No approved requests waiting for receiving.</div>
        @endforelse
    </x-inventory.panel>

    <x-inventory.panel title="4. Completed Purchases" icon="bi-receipt" padding="p-0">
        <div class="table-responsive"><table class="table inventory-table"><thead><tr><th class="ps-3">Bill</th><th>Request</th><th>Supplier</th><th>Date</th><th>Amount</th><th>Payment</th></tr></thead><tbody>
        @forelse($purchases as $purchase)
            <tr><td class="ps-3 fw-bold">{{ $purchase->bill_no }}</td><td>{{ $purchase->inventory_purchase_request_id ? '#'.$purchase->inventory_purchase_request_id : 'Legacy' }}</td><td>{{ $purchase->supplier?->name }}</td><td>{{ $purchase->purchase_date?->format('d M Y') }}</td><td>Rs. {{ number_format($purchase->net_payable, 2) }}</td><td><span class="badge bg-success">{{ ucfirst($purchase->payment_status) }}</span></td></tr>
        @empty
            <tr><td colspan="6" class="inventory-empty">No completed purchases yet.</td></tr>
        @endforelse
        </tbody></table></div><div class="p-3">{{ $purchases->links() }}</div>
    </x-inventory.panel>
</x-inventory.page>
@endsection

@section('script')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const rows = document.getElementById('requestRows');
    const addBtn = document.getElementById('addRequestRow');
    const netInput = document.getElementById('requestNet');
    let index = rows.querySelectorAll('.inventory-item-row').length;
    function recalc() {
        let net = 0;
        rows.querySelectorAll('.inventory-item-row').forEach(row => {
            const price = parseFloat(row.querySelector('.inv-price')?.value || 0);
            const qty = parseFloat(row.querySelector('.inv-qty')?.value || 0);
            const total = price * qty;
            row.querySelector('.inv-total').value = total.toFixed(2);
            net += total;
        });
        netInput.value = net.toFixed(2);
    }
    rows.addEventListener('input', recalc);
    rows.addEventListener('change', function (event) {
        if (event.target.classList.contains('inv-product')) {
            const price = event.target.selectedOptions[0]?.dataset?.estimate || 0;
            event.target.closest('.inventory-item-row').querySelector('.inv-price').value = price;
        }
        recalc();
    });
    rows.addEventListener('click', function (event) {
        const btn = event.target.closest('.inv-remove');
        if (btn && rows.querySelectorAll('.inventory-item-row').length > 1) {
            btn.closest('.inventory-item-row').remove();
            recalc();
        }
    });
    addBtn.addEventListener('click', function () {
        const clone = rows.querySelector('.inventory-item-row').cloneNode(true);
        clone.querySelectorAll('input, select').forEach(el => {
            el.name = el.name.replace(/items\[\d+\]/, `items[${index}]`);
            if (el.tagName === 'SELECT') el.selectedIndex = 0;
            else el.value = el.classList.contains('inv-qty') ? '1' : (el.classList.contains('inv-total') ? '0.00' : '0');
        });
        rows.appendChild(clone);
        index++;
        recalc();
    });
    recalc();
});
</script>
@endsection
