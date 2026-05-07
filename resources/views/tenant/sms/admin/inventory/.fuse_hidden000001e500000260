@extends('tenant.sms.layouts.app')

@section('content')
<x-inventory.page title="Inventory Stores" subtitle="Manage stock locations, counters, or school store rooms." icon="bi-shop" active="stores">
    <div class="row g-4">
        <div class="col-xl-5">
            <x-inventory.panel title="Create Store" icon="bi-pencil-square">
                <form method="POST" action="{{ route('admin.inventory.stores.store') }}">
                    @csrf
                    <div class="mb-3"><label class="form-label">Store Name *</label><input name="name" class="form-control" value="{{ old('name') }}" required></div>
                    <div class="mb-3"><label class="form-label">Store Code</label><input name="code" class="form-control" value="{{ old('code') }}"></div>
                    <div class="mb-3"><label class="form-label">Mobile No</label><input name="mobile_no" class="form-control" value="{{ old('mobile_no') }}"></div>
                    <div class="mb-3"><label class="form-label">Address</label><input name="address" class="form-control" value="{{ old('address') }}"></div>
                    <div class="mb-3"><label class="form-label">Description</label><textarea name="description" class="form-control">{{ old('description') }}</textarea></div>
                    <button class="btn btn-success w-100"><i class="bi bi-save me-1"></i>Save Store</button>
                </form>
            </x-inventory.panel>
        </div>
        <div class="col-xl-7">
            <x-inventory.panel title="Store List" icon="bi-list-ul" padding="p-0">
                <div class="table-responsive"><table class="table inventory-table"><thead><tr><th class="ps-3">Store</th><th>Code</th><th>Mobile</th><th>Address</th><th class="text-end pe-3">Action</th></tr></thead><tbody>
                @forelse($records as $row)
                    <tr><td class="ps-3 fw-bold">{{ $row->name }}<div class="small text-muted">{{ $row->description }}</div></td><td>{{ $row->code ?: '-' }}</td><td>{{ $row->mobile_no ?: '-' }}</td><td>{{ $row->address ?: '-' }}</td><td class="text-end pe-3"><form method="POST" action="{{ route('admin.inventory.stores.destroy', $row) }}" onsubmit="return confirm('Delete this store?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form></td></tr>
                @empty
                    <tr><td colspan="5" class="inventory-empty">No stores found.</td></tr>
                @endforelse
                </tbody></table></div><div class="p-3">{{ $records->links() }}</div>
            </x-inventory.panel>
        </div>
    </div>
</x-inventory.page>
@endsection
