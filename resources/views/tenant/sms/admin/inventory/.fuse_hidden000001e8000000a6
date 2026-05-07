@extends('tenant.sms.layouts.app')

@section('content')
<x-inventory.page title="Inventory Purchases" subtitle="Receive stock and post paid purchases into office accounting." icon="bi-cart-plus" active="purchases">
    <x-inventory.panel title="Add Purchase" icon="bi-pencil-square">
        <form method="POST" action="{{ route('admin.inventory.purchases.store') }}" id="purchaseForm">
            @csrf
            <div class="row g-3">
                <div class="col-lg-3"><label class="form-label">Supplier *</label><select name="inventory_supplier_id" class="form-select" required><option value="">Select supplier</option>@foreach($suppliers as $supplier)<option value="{{ $supplier->id }}">{{ $supplier->name }}</option>@endforeach</select></div>
                <div class="col-lg-3"><label class="form-label">Store</label><select name="inventory_store_id" class="form-select"><option value="">Select store</option>@foreach($stores as $store)<option value="{{ $store->id }}">{{ $store->name }}</option>@endforeach</select></div>
                <div class="col-lg-2"><label class="form-label">Bill No *</label><input name="bill_no" class="form-control" value="{{ old('bill_no', 'PUR-'.date('Y').'-'.str_pad(($purchases->total() + 1), 4, '0', STR_PAD_LEFT)) }}" required></div>
                <div class="col-lg-2"><label class="form-label">Status *</label><select name="purchase_status" class="form-select" required><option value="received">Received</option><option value="ordered">Ordered</option><option value="cancelled">Cancelled</option></select></div>
                <div class="col-lg-2"><label class="form-label">Date *</label><input name="purchase_date" type="date" class="form-control" value="{{ date('Y-m-d') }}" required></div>
                <div class="col-12"><label class="form-label">Remarks</label><textarea name="remarks" class="form-control"></textarea></div>
            </div>

            <div class="mt-4" id="purchaseRows">
                <div class="inventory-item-row">
                    <div><label class="form-label">Product *</label><select name="items[0][inventory_product_id]" class="form-select inv-product" required><option value="">Select product</option>@foreach($products as $product)<option value="{{ $product->id }}" data-purchase="{{ $product->purchase_price }}">{{ $product->name }}</option>@endforeach</select></div>
                    <div><label class="form-label">Unit Price</label><input name="items[0][unit_price]" type="number" step="0.01" min="0" class="form-control inv-price" value="0"></div>
                    <div><label class="form-label">Quantity *</label><input name="items[0][quantity]" type="number" step="0.01" min="0.01" class="form-control inv-qty" value="1" required></div>
                    <div><label class="form-label">Discount</label><input name="items[0][discount]" type="number" step="0.01" min="0" class="form-control inv-discount" value="0"></div>
                    <div><label class="form-label">Total</label><input class="form-control inv-total" value="0.00" readonly></div>
                    <button type="button" class="btn btn-outline-danger inv-remove" title="Remove row"><i class="bi bi-x-lg"></i></button>
                </div>
            </div>
            <button type="button" class="btn btn-outline-success" id="addPurchaseRow"><i class="bi bi-plus-circle me-1"></i>Add Row</button>

            <div class="row g-3 mt-3 justify-content-end">
                <div class="col-lg-5">
                    <x-inventory.panel title="Bill Summary" icon="bi-calculator">
                        <div class="mb-3"><label class="form-label">Net Payable</label><input id="purchaseNet" class="form-control" value="0.00" readonly></div>
                        <div class="mb-3"><label class="form-label">Paid Amount</label><input name="paid_amount" id="purchasePaid" type="number" step="0.01" min="0" class="form-control" value="0"></div>
                        <div class="mb-3"><label class="form-label">Pay Via</label><select name="pay_via" class="form-select"><option value="">Select</option>@foreach($payMethods as $method)<option value="{{ $method }}">{{ $method }}</option>@endforeach</select></div>
                        <div class="mb-3"><label class="form-label">Office Account</label><select name="office_account_id" class="form-select"><option value="">Select when paid</option>@foreach($accounts as $account)<option value="{{ $account->id }}">{{ $account->account_name }} - Rs. {{ number_format($account->current_balance, 2) }}</option>@endforeach</select><div class="form-text">Paid purchases become Office Accounting expenses.</div></div>
                    </x-inventory.panel>
                </div>
            </div>
            <button class="btn btn-success w-100"><i class="bi bi-check-circle me-1"></i>Create Purchase</button>
        </form>
    </x-inventory.panel>

    <x-inventory.panel title="Purchase List" icon="bi-list-ul" padding="p-0">
        <div class="table-responsive"><table class="table inventory-table"><thead><tr><th class="ps-3">Bill</th><th>Supplier</th><th>Status</th><th>Payment</th><th>Date</th><th>Net</th><th>Paid</th><th>Due</th></tr></thead><tbody>
        @forelse($purchases as $purchase)
            <tr><td class="ps-3 fw-bold">{{ $purchase->bill_no }}</td><td>{{ $purchase->supplier?->name }}</td><td>{{ ucfirst($purchase->purchase_status) }}</td><td><span class="badge bg-{{ $purchase->payment_status === 'paid' ? 'success' : ($purchase->payment_status === 'partial' ? 'warning' : 'info') }}">{{ ucfirst($purchase->payment_status) }}</span></td><td>{{ $purchase->purchase_date?->format('d M Y') }}</td><td>Rs. {{ number_format($purchase->net_payable, 2) }}</td><td>Rs. {{ number_format($purchase->paid_amount, 2) }}</td><td>Rs. {{ number_format($purchase->due_amount, 2) }}</td></tr>
        @empty
            <tr><td colspan="8" class="inventory-empty">No purchases found.</td></tr>
        @endforelse
        </tbody></table></div><div class="p-3">{{ $purchases->links() }}</div>
    </x-inventory.panel>
</x-inventory.page>

@include('tenant.sms.admin.inventory.scripts.bill-calculator', ['prefix' => 'purchase', 'priceKey' => 'purchase'])
@endsection
