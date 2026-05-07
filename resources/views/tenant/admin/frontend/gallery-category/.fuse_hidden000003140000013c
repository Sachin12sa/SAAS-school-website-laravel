@extends('tenant.sms.layouts.app')
@section('style')
@include('tenant.admin.frontend.layouts._styles')
@endsection
@section('title', 'Gallery Category')

@section('content')
<div class="page-wrap">
    <div class="page-header">
        <span class="page-title"><i class="fas fa-folder-open" style="color:var(--red);margin-right:6px;"></i>Gallery Category</span>
    </div>

    @if(session('success'))
        <div class="alert-success">{{ session('success') }}</div>
    @endif

    {{-- Split layout: Add form left + List right --}}
    <div style="display:grid;grid-template-columns:320px 1fr;gap:16px;margin-top:16px;align-items:start;">

        {{-- LEFT: Add Form --}}
        <div class="card">
            <div class="card-header"><span class="card-title">Add Category</span></div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.frontend.gallery-categories.store') }}">
                    @csrf
                    <div class="form-row-label" style="grid-template-columns:1fr;">
                        <label style="margin-bottom:6px;">Category Name <span class="req">*</span></label>
                        <input type="text" name="name" class="form-control" placeholder="e.g. Annual Day 2024" required>
                    </div>
                    <div class="save-row" style="justify-content:flex-start;margin-top:14px;">
                        <button type="submit" class="btn btn-save"><i class="fas fa-circle-plus btn-icon"></i> Add Category</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- RIGHT: Category List --}}
        <div class="card">
            <div class="card-header"><span class="card-title">Category List</span></div>
            <div class="card-body" style="padding:0;">
                <div class="table-toolbar">
                    <input type="text" class="tbl-search" placeholder="Search…" onkeyup="filterTable('catTable',this.value)">
                </div>
                <table class="data-table" id="catTable">
                    <thead>
                        <tr>
                            <th style="width:44px;">SI</th>
                            <th>Name</th>
                            <th style="width:90px;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse($categories as $i => $cat)
                        <tr>
                            <td>{{ $i+1 }}</td>
                            <td>{{ $cat->name }}</td>
                            <td>
                                <div class="action-btns">
                                    <button class="btn-icon-sm btn-edit" onclick="openCatEdit({{ $cat->id }}, '{{ addslashes($cat->name) }}')" title="Edit">
                                        <i class="fas fa-pen"></i>
                                    </button>
                                    <form method="POST" action="{{ route('admin.frontend.gallery-categories.destroy', $cat->id) }}" onsubmit="return confirm('Delete category?')">
                                        @csrf @method('DELETE')
                                        <button class="btn-icon-sm btn-del" title="Delete"><i class="fas fa-trash"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="3" style="text-align:center;color:var(--text-muted);padding:28px;">No categories yet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

{{-- Edit Modal --}}
<div id="catModal" style="display:none;position:fixed;inset:0;z-index:1000;background:rgba(0,0,0,0.6);align-items:center;justify-content:center;">
    <div style="background:var(--bg-card);border:1px solid var(--border);border-radius:8px;width:100%;max-width:420px;padding:24px;position:relative;">
        <button onclick="document.getElementById('catModal').style.display='none'" style="position:absolute;top:12px;right:14px;background:none;border:none;color:var(--text-muted);font-size:18px;cursor:pointer;">×</button>
        <div style="font-size:13px;font-weight:600;color:var(--text);margin-bottom:16px;">Edit Category</div>
        <form id="catEditForm" method="POST">
            @csrf @method('PUT')
            <div class="form-row-label" style="grid-template-columns:1fr;">
                <label style="margin-bottom:6px;">Category Name <span class="req">*</span></label>
                <input type="text" name="name" id="edit_cat_name" class="form-control" required>
            </div>
            <div class="save-row" style="justify-content:flex-start;margin-top:14px;">
                <button type="submit" class="btn btn-save"><i class="fas fa-floppy-disk btn-icon"></i> Update</button>
            </div>
        </form>
    </div>
</div>

<script>
function openCatEdit(id, name) {
    document.getElementById('catEditForm').action = '/admin/frontend/gallery-categories/' + id;
    document.getElementById('edit_cat_name').value = name;
    document.getElementById('catModal').style.display = 'flex';
}
</script>
@endsection
