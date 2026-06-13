@extends('tenant.sms.layouts.app')

@section('content')
<x-inventory.page title="Inventory Sales" subtitle="Sell stock to staff by designation and post paid sales into office accounting." icon="bi-receipt" active="sales">
    <x-inventory.panel title="Add Sales Bill" icon="bi-pencil-square">
        <form method="POST" action="{{ route('admin.inventory.sales.store') }}" id="saleForm">
            @csrf
            <div class="row g-3">
                <div class="col-lg-4"><label class="form-label">Designation *</label><select name="designation_id" id="designationSelect" class="form-select" required><option value="">Select designation</option>@foreach($designations as $designation)<option value="{{ $designation->id }}">{{ $designation->name }}</option>@endforeach</select></div>
                <div class="col-lg-4"><label class="form-label">Sale To *</label><select name="sale_to_user_id" id="personSelect" class="form-select" required><option value="">First select designation</option></select></div>
                <div class="col-lg-2"><label class="form-label">Bill No *</label><input name="bill_no" class="form-control" value="{{ old('bill_no', 'SAL-'.date('Y').'-'.str_pad(($sales->total() + 1), 4, '0', STR_PAD_LEFT)) }}" required></div>
                <div class="col-lg-2"><label class="form-label">Date *</label><input name="sale_date" type="date" class="form-control" value="{{ date('Y-m-d') }}" required></div>
                <div class="col-12"><label class="form-label">Remarks</label><textarea name="remarks" class="form-control"></textarea></div>
            </div>

            <div class="mt-4" id="saleRows">
                <div class="inventory-item-row">
                    <div><label class="form-label">Category</label><select name="items[0][inventory_category_id]" class="form-select"><option value="">Select category</option>@foreach($categories as $category)<option value="{{ $category->id }}">{{ $category->name }}</option>@endforeach</select></div>
                    <div><label class="form-label">Product *</label><select name="items[0][inventory_product_id]" class="form-select inv-product" required><option value="">Select product</option>@foreach($products as $product)<option value="{{ $product->id }}" data-sale="{{ $product->sale_price }}">{{ $product->name }} (Stock {{ number_format($product->stock_qty, 2) }})</option>@endforeach</select></div>
                    <div><label class="form-label">Unit Price</label><input name="items[0][unit_price]" type="number" step="0.01" min="0" class="form-control inv-price" value="0"></div>
                    <div><label class="form-label">Quantity *</label><input name="items[0][quantity]" type="number" step="0.01" min="0.01" class="form-control inv-qty" value="1" required></div>
                    <div><label class="form-label">Discount</label><input name="items[0][discount]" type="number" step="0.01" min="0" class="form-control inv-discount" value="0"></div>
                    <button type="button" class="btn btn-outline-danger inv-remove"><i class="bi bi-x-lg"></i></button>
                    <input class="form-control inv-total d-none" value="0.00" readonly>
                </div>
            </div>
            <button type="button" class="btn btn-outline-success" id="addSaleRow"><i class="bi bi-plus-circle me-1"></i>Add Row</button>

            <div class="row g-3 mt-3 justify-content-end">
                <div class="col-lg-5">
                    <x-inventory.panel title="Bill Summary" icon="bi-calculator">
                        <div class="mb-3"><label class="form-label">Net Payable</label><input id="saleNet" class="form-control" value="0.00" readonly></div>
                        <div class="mb-3"><label class="form-label">Received Amount</label><input name="paid_amount" type="number" step="0.01" min="0" class="form-control" value="0"></div>
                        <div class="mb-3"><label class="form-label">Pay Via</label><select name="pay_via" class="form-select"><option value="">Select</option>@foreach($payMethods as $method)<option value="{{ $method }}">{{ $method }}</option>@endforeach</select></div>
                        <div class="mb-3"><label class="form-label">Office Account</label><select name="office_account_id" class="form-select"><option value="">Select when paid</option>@foreach($accounts as $account)<option value="{{ $account->id }}">{{ $account->account_name }} - Rs. {{ number_format($account->current_balance, 2) }}</option>@endforeach</select><div class="form-text">Paid sales become Office Accounting income.</div></div>
                    </x-inventory.panel>
                </div>
            </div>
            <button class="btn btn-success w-100"><i class="bi bi-check-circle me-1"></i>Create Sales Bill</button>
        </form>
    </x-inventory.panel>

    <x-inventory.panel title="Sales List" icon="bi-list-ul" padding="p-0">
        <div class="table-responsive"><table class="table inventory-table"><thead><tr><th class="ps-3">Bill</th><th>Designation</th><th>Sale To</th><th>Payment</th><th>Date</th><th>Net</th><th>Paid</th><th>Due</th></tr></thead><tbody>
        @forelse($sales as $sale)
            <tr><td class="ps-3 fw-bold">{{ $sale->bill_no }}</td><td>{{ $sale->designation?->name ?? '-' }}</td><td>{{ $sale->saleTo?->name ?? '-' }}</td><td><span class="badge bg-{{ $sale->payment_status === 'paid' ? 'success' : ($sale->payment_status === 'partial' ? 'warning' : 'info') }}">{{ ucfirst($sale->payment_status) }}</span></td><td>{{ bs_date($sale->sale_date, 'd M Y') }}</td><td>Rs. {{ number_format($sale->net_payable, 2) }}</td><td>Rs. {{ number_format($sale->paid_amount, 2) }}</td><td>Rs. {{ number_format($sale->due_amount, 2) }}</td></tr>
        @empty
            <tr><td colspan="8" class="inventory-empty">No sales found.</td></tr>
        @endforelse
        </tbody></table></div><div class="p-3">{{ $sales->links() }}</div>
    </x-inventory.panel>
</x-inventory.page>

@include('tenant.sms.admin.inventory.scripts.bill-calculator', ['prefix' => 'sale', 'priceKey' => 'sale'])
@include('tenant.sms.admin.inventory.scripts.people-loader')
@endsection
