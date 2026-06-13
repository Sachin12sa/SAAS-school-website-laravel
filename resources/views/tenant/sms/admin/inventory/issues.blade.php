@extends('tenant.sms.layouts.app')

@section('content')
<x-inventory.page title="Inventory Issue" subtitle="Issue stock to staff without payment and keep return tracking." icon="bi-box-arrow-up" active="issues">
    <x-inventory.panel title="Add Issue" icon="bi-pencil-square">
        <form method="POST" action="{{ route('admin.inventory.issues.store') }}">
            @csrf
            <div class="row g-3">
                <div class="col-lg-4"><label class="form-label">Designation *</label><select name="designation_id" id="designationSelect" class="form-select" required><option value="">Select designation</option>@foreach($designations as $designation)<option value="{{ $designation->id }}">{{ $designation->name }}</option>@endforeach</select></div>
                <div class="col-lg-4"><label class="form-label">Issue To *</label><select name="issue_to_user_id" id="personSelect" class="form-select" required><option value="">First select designation</option></select></div>
                <div class="col-lg-2"><label class="form-label">Issue Date *</label><input name="issue_date" type="date" class="form-control" value="{{ date('Y-m-d') }}" required></div>
                <div class="col-lg-2"><label class="form-label">Due Date</label><input name="due_date" type="date" class="form-control"></div>
                <div class="col-12"><label class="form-label">Remarks</label><textarea name="remarks" class="form-control"></textarea></div>
            </div>

            <div class="mt-4" id="issueRows">
                <div class="inventory-item-row" style="grid-template-columns:1fr 1.4fr .7fr 44px">
                    <div><label class="form-label">Category</label><select name="items[0][inventory_category_id]" class="form-select"><option value="">Select category</option>@foreach($categories as $category)<option value="{{ $category->id }}">{{ $category->name }}</option>@endforeach</select></div>
                    <div><label class="form-label">Product *</label><select name="items[0][inventory_product_id]" class="form-select" required><option value="">Select product</option>@foreach($products as $product)<option value="{{ $product->id }}">{{ $product->name }} (Stock {{ number_format($product->stock_qty, 2) }})</option>@endforeach</select></div>
                    <div><label class="form-label">Quantity *</label><input name="items[0][quantity]" type="number" step="0.01" min="0.01" class="form-control" value="1" required></div>
                    <button type="button" class="btn btn-outline-danger inv-remove"><i class="bi bi-x-lg"></i></button>
                </div>
            </div>
            <button type="button" class="btn btn-outline-success" id="addIssueRow"><i class="bi bi-plus-circle me-1"></i>Add Row</button>
            <button class="btn btn-success w-100 mt-3"><i class="bi bi-save me-1"></i>Save Issue</button>
        </form>
    </x-inventory.panel>

    <x-inventory.panel title="Issue List" icon="bi-list-ul" padding="p-0">
        <div class="table-responsive"><table class="table inventory-table"><thead><tr><th class="ps-3">Designation</th><th>Issue To</th><th>Issue Date</th><th>Due Date</th><th>Return Date</th><th>Issued By</th></tr></thead><tbody>
        @forelse($issues as $issue)
            <tr><td class="ps-3">{{ $issue->designation?->name ?? '-' }}</td><td class="fw-bold">{{ $issue->issueTo?->name ?? '-' }}</td><td>{{ bs_date($issue->issue_date, 'd M Y') }}</td><td>{{ bs_date($issue->due_date, 'd M Y') ?? '-' }}</td><td>{{ bs_date($issue->return_date, 'd M Y') ?? '-' }}</td><td>{{ $issue->issuer?->name ?? '-' }}</td></tr>
        @empty
            <tr><td colspan="6" class="inventory-empty">No issued inventory found.</td></tr>
        @endforelse
        </tbody></table></div><div class="p-3">{{ $issues->links() }}</div>
    </x-inventory.panel>
</x-inventory.page>

@include('tenant.sms.admin.inventory.scripts.people-loader')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const rows = document.getElementById('issueRows');
    let index = 1;
    document.getElementById('addIssueRow')?.addEventListener('click', function () {
        const clone = rows.querySelector('.inventory-item-row').cloneNode(true);
        clone.querySelectorAll('input, select').forEach(el => {
            el.name = el.name.replace(/items\[\d+\]/, `items[${index}]`);
            if (el.tagName === 'SELECT') el.selectedIndex = 0;
            else el.value = '1';
        });
        rows.appendChild(clone);
        index++;
    });
    rows?.addEventListener('click', function (event) {
        const btn = event.target.closest('.inv-remove');
        if (btn && rows.querySelectorAll('.inventory-item-row').length > 1) btn.closest('.inventory-item-row').remove();
    });
});
</script>
@endsection
