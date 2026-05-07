@extends('tenant.sms.layouts.app')

@section('content')
<x-inventory.page title="Inventory Suppliers" subtitle="Keep supplier contacts ready for purchase records." icon="bi-truck" active="suppliers">
    <div class="row g-4">
        <div class="col-xl-5">
            <x-inventory.panel title="Create Supplier" icon="bi-pencil-square">
                <form method="POST" action="{{ route('admin.inventory.suppliers.store') }}">
                    @csrf
                    <div class="mb-3"><label class="form-label">Supplier Name *</label><input name="name" class="form-control" value="{{ old('name') }}" required></div>
                    <div class="mb-3"><label class="form-label">Contact Number</label><input name="contact_number" class="form-control" value="{{ old('contact_number') }}"></div>
                    <div class="mb-3"><label class="form-label">Email</label><input name="email" type="email" class="form-control" value="{{ old('email') }}"></div>
                    <div class="mb-3"><label class="form-label">Company Name</label><input name="company_name" class="form-control" value="{{ old('company_name') }}"></div>
                    <div class="mb-3"><label class="form-label">Product List</label><textarea name="product_list" class="form-control">{{ old('product_list') }}</textarea></div>
                    <div class="mb-3"><label class="form-label">Address</label><textarea name="address" class="form-control">{{ old('address') }}</textarea></div>
                    <button class="btn btn-success w-100"><i class="bi bi-save me-1"></i>Save Supplier</button>
                </form>
            </x-inventory.panel>
        </div>
        <div class="col-xl-7">
            <x-inventory.panel title="Supplier List" icon="bi-list-ul" padding="p-0">
                <div class="table-responsive"><table class="table inventory-table"><thead><tr><th class="ps-3">Supplier</th><th>Contact</th><th>Email</th><th>Products</th><th class="text-end pe-3">Action</th></tr></thead><tbody>
                @forelse($records as $row)
                    <tr><td class="ps-3 fw-bold">{{ $row->name }}<div class="small text-muted">{{ $row->company_name }}</div></td><td>{{ $row->contact_number ?: '-' }}</td><td>{{ $row->email ?: '-' }}</td><td>{{ $row->product_list ?: '-' }}</td><td class="text-end pe-3"><form method="POST" action="{{ route('admin.inventory.suppliers.destroy', $row) }}" onsubmit="return confirm('Delete this supplier?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form></td></tr>
                @empty
                    <tr><td colspan="5" class="inventory-empty">No suppliers found.</td></tr>
                @endforelse
                </tbody></table></div><div class="p-3">{{ $records->links() }}</div>
            </x-inventory.panel>
        </div>
    </div>
</x-inventory.page>
@endsection
