@extends('tenant.sms.layouts.app')

@section('content')
<x-inventory.page title="Inventory Categories" subtitle="Group products for clean billing and stock reports." icon="bi-tags" active="categories">
    <div class="row g-4">
        <div class="col-xl-5">
            <x-inventory.panel title="Add Category" icon="bi-pencil-square">
                <form method="POST" action="{{ route('admin.inventory.categories.store') }}">
                    @csrf
                    <label class="form-label">Category Name *</label>
                    <input name="name" class="form-control mb-3" value="{{ old('name') }}" required>
                    <button class="btn btn-success w-100"><i class="bi bi-save me-1"></i>Save Category</button>
                </form>
            </x-inventory.panel>
        </div>
        <div class="col-xl-7">
            <x-inventory.panel title="Category List" icon="bi-list-ul" padding="p-0">
                <div class="table-responsive"><table class="table inventory-table"><thead><tr><th class="ps-3">SL</th><th>Name</th><th class="text-end pe-3">Action</th></tr></thead><tbody>
                @forelse($records as $row)
                    <tr><td class="ps-3">{{ $loop->iteration }}</td><td class="fw-bold">{{ $row->name }}</td><td class="text-end pe-3"><form method="POST" action="{{ route('admin.inventory.categories.destroy', $row) }}" onsubmit="return confirm('Delete this category?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form></td></tr>
                @empty
                    <tr><td colspan="3" class="inventory-empty">No categories found.</td></tr>
                @endforelse
                </tbody></table></div><div class="p-3">{{ $records->links() }}</div>
            </x-inventory.panel>
        </div>
    </div>
</x-inventory.page>
@endsection
