@extends('tenant.sms.layouts.app')
@section('style')
@include('tenant.admin.frontend.layouts._styles')
@endsection
@section('title', 'Manage Page')

@section('content')
<div class="page-wrap">
    <div class="page-header">
        <span class="page-title"><i class="fas fa-file-alt" style="color:var(--red);margin-right:6px;"></i>Manage Page</span>
    </div>

    @if(session('success'))
        <div class="alert-success">{{ session('success') }}</div>
    @endif

    <div id="mp-tabs">
        <div class="tabs">
            <span class="tab-item active" data-tab="mp_list"  onclick="showTab('mp-tabs','mp_list')">Page List</span>
            <span class="tab-item"        data-tab="mp_add"   onclick="showTab('mp-tabs','mp_add')">Add Page</span>
        </div>

        {{-- LIST TAB --}}
        <div id="tab-mp_list" class="tab-content">
            <div class="card" style="margin-top:14px;">
                <div class="card-body" style="padding:0;">
                    <div class="table-toolbar">
                        <input type="text" class="tbl-search" id="pageSearch" placeholder="Search pages…" onkeyup="filterTable('pageTable',this.value)">
                    </div>
                    <table class="data-table" id="pageTable">
                        <thead>
                            <tr>
                                <th style="width:44px;">SI</th>
                                <th>Page Title</th>
                                <th>Menu Title</th>
                                <th>URL</th>
                                <th style="width:100px;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                        @forelse($pages as $i => $page)
                            <tr>
                                <td>{{ $i+1 }}</td>
                                <td>{{ $page->title }}</td>
                                <td>{{ $page->menu?->title ?? '—' }}</td>
                                <td style="font-size:11px;color:var(--text-muted);">{{ $page->url ?? '/'.$page->slug }}</td>
                                <td>
                                    <div class="action-btns">
                                        <button class="btn-icon-sm btn-edit" onclick="openEditModal({{ $page->id }})" title="Edit">
                                            <i class="fas fa-pen"></i>
                                        </button>
                                        <form method="POST" action="{{ route('admin.frontend.manage-page.destroy', $page->id) }}" onsubmit="return confirm('Delete this page?')">
                                            @csrf @method('DELETE')
                                            <button class="btn-icon-sm btn-del" title="Delete"><i class="fas fa-trash"></i></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" style="text-align:center;color:var(--text-muted);padding:28px;">No pages yet.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- ADD TAB --}}
        <div id="tab-mp_add" class="tab-content" style="display:none;">
            <div class="card" style="margin-top:14px;">
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.frontend.manage-page.store') }}" enctype="multipart/form-data">
                        @csrf
                        <div class="form-row-label">
                            <label>Page Title <span class="req">*</span></label>
                            <input type="text" name="title" class="form-control" required>
                        </div>
                        <div class="form-row-label">
                            <label>Select Menu</label>
                            <div class="form-select-wrap" style="max-width:340px;">
                                <select name="menu_id" class="form-control">
                                    <option value="">— Select Menu —</option>
                                    @foreach($menus as $menu)
                                        <option value="{{ $menu->id }}">{{ $menu->title }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="form-row-label">
                            <label>Content</label>
                            <textarea name="content" class="form-control rich-editor" rows="8"></textarea>
                        </div>
                        <div class="form-row-label">
                            <label>Banner Photo</label>
                            <div>
                                <label class="img-upload-box" style="cursor:pointer;max-width:380px;height:90px;" onclick="this.querySelector('input').click()">
                                    <span class="upload-icon"><i class="fas fa-cloud-arrow-up"></i></span>
                                    <span class="upload-text">Upload banner</span>
                                    <input type="file" name="banner_photo" accept="image/*" onchange="previewInBox(this)">
                                </label>
                            </div>
                        </div>
                        <div class="form-row-label">
                            <label>Meta Keyword</label>
                            <input type="text" name="meta_keyword" class="form-control">
                        </div>
                        <div class="form-row-label">
                            <label>Meta Description</label>
                            <textarea name="meta_description" class="form-control" rows="3"></textarea>
                        </div>
                        <div class="save-row">
                            <button type="submit" class="btn btn-save"><i class="fas fa-circle-plus btn-icon"></i> Save</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Edit Modal --}}
<div id="editModal" style="display:none;position:fixed;inset:0;z-index:1000;background:rgba(0,0,0,0.6);align-items:center;justify-content:center;">
    <div style="background:var(--bg-card);border:1px solid var(--border);border-radius:8px;width:100%;max-width:640px;max-height:90vh;overflow-y:auto;padding:24px;position:relative;">
        <button onclick="closeEditModal()" style="position:absolute;top:12px;right:14px;background:none;border:none;color:var(--text-muted);font-size:18px;cursor:pointer;">×</button>
        <div style="font-size:13px;font-weight:600;color:var(--text);margin-bottom:16px;">Edit Page</div>
        <form id="editForm" method="POST" enctype="multipart/form-data">
            @csrf @method('PUT')
            <div class="form-row-label">
                <label>Page Title <span class="req">*</span></label>
                <input type="text" name="title" id="edit_title" class="form-control" required>
            </div>
            <div class="form-row-label">
                <label>Select Menu</label>
                <div class="form-select-wrap" style="max-width:340px;">
                    <select name="menu_id" id="edit_menu_id" class="form-control">
                        <option value="">— Select Menu —</option>
                        @foreach($menus as $menu)
                            <option value="{{ $menu->id }}">{{ $menu->title }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="form-row-label">
                <label>Content</label>
                <textarea name="content" id="edit_content" class="form-control" rows="6"></textarea>
            </div>
            <div class="form-row-label">
                <label>Banner Photo</label>
                <div>
                    <img id="edit_banner_preview" src="" style="max-height:70px;margin-bottom:8px;border-radius:3px;display:none;">
                    <label class="img-upload-box" style="cursor:pointer;max-width:340px;height:80px;" onclick="this.querySelector('input').click()">
                        <span class="upload-icon"><i class="fas fa-cloud-arrow-up"></i></span>
                        <span class="upload-text">Upload banner</span>
                        <input type="file" name="banner_photo" accept="image/*" onchange="previewInBox(this)">
                    </label>
                </div>
            </div>
            <div class="form-row-label">
                <label>Meta Keyword</label>
                <input type="text" name="meta_keyword" id="edit_meta_keyword" class="form-control">
            </div>
            <div class="form-row-label">
                <label>Meta Description</label>
                <textarea name="meta_description" id="edit_meta_description" class="form-control" rows="3"></textarea>
            </div>
            <div class="save-row">
                <button type="submit" class="btn btn-save"><i class="fas fa-floppy-disk btn-icon"></i> Update</button>
            </div>
        </form>
    </div>
</div>

<script>
const pageData = @json($pages->keyBy('id'));

function openEditModal(id) {
    const p = pageData[id];
    if (!p) return;
    document.getElementById('editForm').action = '/admin/frontend/manage-page/' + id;
    document.getElementById('edit_title').value           = p.title || '';
    document.getElementById('edit_content').value         = p.content || '';
    document.getElementById('edit_meta_keyword').value    = p.meta_keyword || '';
    document.getElementById('edit_meta_description').value= p.meta_description || '';
    const menuSel = document.getElementById('edit_menu_id');
    menuSel.value = p.menu_id || '';
    const preview = document.getElementById('edit_banner_preview');
    if (p.banner_photo) { preview.src = '/storage/' + p.banner_photo; preview.style.display='block'; }
    else { preview.style.display='none'; }
    document.getElementById('editModal').style.display = 'flex';
}
function closeEditModal() {
    document.getElementById('editModal').style.display = 'none';
}
document.addEventListener('DOMContentLoaded', () => showTab('mp-tabs', 'mp_list'));
</script>
@include('tenant.admin.frontend.page-section.pages._preview_script')
@endsection
