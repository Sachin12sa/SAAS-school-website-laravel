@extends('tenant.sms.layouts.app')
@section('style')
@include('tenant.admin.frontend.layouts._styles')
@endsection
@section('title', 'Gallery')

@section('content')
<div class="page-wrap">
    <div class="page-header">
        <span class="page-title"><i class="fas fa-photo-film" style="color:var(--red);margin-right:6px;"></i>Gallery</span>
    </div>

    @if(session('success'))
        <div class="alert-success">{{ session('success') }}</div>
    @endif

    <div id="gl-tabs">
        <div class="tabs">
            <span class="tab-item active" data-tab="gl_list" onclick="showTab('gl-tabs','gl_list')">Gallery List</span>
            <span class="tab-item"        data-tab="gl_add"  onclick="showTab('gl-tabs','gl_add')">Add Gallery</span>
        </div>

        {{-- LIST --}}
        <div id="tab-gl_list" class="tab-content">
            <div class="card" style="margin-top:14px;">
                <div class="card-body" style="padding:0;">
                    <div class="table-toolbar">
                        <input type="text" class="tbl-search" placeholder="Search…" onkeyup="filterTable('glTable',this.value)">
                    </div>
                    <table class="data-table" id="glTable">
                        <thead>
                            <tr>
                                <th style="width:44px;">SI</th>
                                <th style="width:70px;">Thumb</th>
                                <th>Gallery Title</th>
                                <th>Category</th>
                                <th>Description</th>
                                <th style="width:70px;">Images</th>
                                <th style="width:90px;">Show</th>
                                <th style="width:100px;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                        @forelse($galleries as $i => $g)
                            <tr>
                                <td>{{ $i+1 }}</td>
                                <td>
                                    @if($g->thumb_image)
                                        <img src="{{ asset('storage/'.$g->thumb_image) }}" style="width:50px;height:36px;object-fit:cover;border-radius:3px;">
                                    @else
                                        <div style="width:50px;height:36px;background:var(--bg-input);border-radius:3px;display:flex;align-items:center;justify-content:center;color:var(--text-muted);font-size:12px;"><i class="fas fa-image"></i></div>
                                    @endif
                                </td>
                                <td>{{ $g->title }}</td>
                                <td style="font-size:11px;color:var(--text-muted);">{{ $g->category?->name ?? '—' }}</td>
                                <td style="font-size:11px;color:var(--text-muted);max-width:140px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">{{ $g->description ?? '—' }}</td>
                                <td style="text-align:center;">
                                    <span style="font-size:11px;font-weight:600;color:var(--red-light);">{{ $g->images_count }}</span>
                                </td>
                                <td>
                                    <label class="toggle-switch" title="Show on Website">
                                        <input type="checkbox" {{ $g->show_on_website ? 'checked' : '' }}
                                               onchange="toggleGalleryWebsite({{ $g->id }}, this)">
                                        <span class="toggle-slider"></span>
                                    </label>
                                </td>
                                <td>
                                    <div class="action-btns">
                                        <a href="{{ route('admin.frontend.galleries.edit', $g->id) }}" class="btn-icon-sm btn-edit" title="Edit"><i class="fas fa-pen"></i></a>
                                        <a href="#" class="btn-icon-sm" style="background:rgba(96,165,250,0.15);color:#60a5fa;" title="Upload Images" onclick="openUploadModal({{ $g->id }}, '{{ addslashes($g->title) }}'); return false;"><i class="fas fa-upload"></i></a>
                                        <form method="POST" action="{{ route('admin.frontend.galleries.destroy', $g->id) }}" onsubmit="return confirm('Delete gallery?')">
                                            @csrf @method('DELETE')
                                            <button class="btn-icon-sm btn-del" title="Delete"><i class="fas fa-trash"></i></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" style="text-align:center;color:var(--text-muted);padding:28px;">No galleries yet.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- ADD --}}
        <div id="tab-gl_add" class="tab-content" style="display:none;">
            <div class="card" style="margin-top:14px;">
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.frontend.galleries.store') }}" enctype="multipart/form-data">
                        @csrf
                        <div class="form-row-label">
                            <label>Gallery Title <span class="req">*</span></label>
                            <input type="text" name="title" class="form-control" required>
                        </div>
                        <div class="form-row-label">
                            <label>Description</label>
                            <textarea name="description" class="form-control" rows="3"></textarea>
                        </div>
                        <div class="form-row-label">
                            <label>Category</label>
                            <div class="form-select-wrap" style="max-width:300px;">
                                <select name="category_id" class="form-control">
                                    <option value="">— Select Category —</option>
                                    @foreach($categories as $cat)
                                        <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="form-row-label">
                            <label>Thumb Image</label>
                            <div>
                                <label class="img-upload-box" style="cursor:pointer;max-width:200px;height:90px;" onclick="this.querySelector('input').click()">
                                    <span class="upload-icon"><i class="fas fa-cloud-arrow-up"></i></span>
                                    <span class="upload-text">Upload thumbnail</span>
                                    <input type="file" name="thumb_image" accept="image/*" onchange="previewInBox(this)">
                                </label>
                            </div>
                        </div>
                        <div class="form-row-label">
                            <label>Show on Website</label>
                            <label class="toggle-switch" style="margin-top:4px;">
                                <input type="checkbox" name="show_on_website" value="1" checked>
                                <span class="toggle-slider"></span>
                            </label>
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

{{-- Upload Images Modal --}}
<div id="uploadModal" style="display:none;position:fixed;inset:0;z-index:1000;background:rgba(0,0,0,0.6);align-items:center;justify-content:center;">
    <div style="background:var(--bg-card);border:1px solid var(--border);border-radius:8px;width:100%;max-width:480px;padding:24px;position:relative;">
        <button onclick="document.getElementById('uploadModal').style.display='none'" style="position:absolute;top:12px;right:14px;background:none;border:none;color:var(--text-muted);font-size:18px;cursor:pointer;">×</button>
        <div id="uploadModalTitle" style="font-size:13px;font-weight:600;color:var(--text);margin-bottom:16px;">Upload Images</div>
        <form id="uploadForm" method="POST" enctype="multipart/form-data">
            @csrf
            <div style="border:2px dashed var(--border);border-radius:6px;padding:20px;text-align:center;cursor:pointer;" onclick="this.querySelector('input').click()">
                <i class="fas fa-cloud-arrow-up" style="font-size:28px;color:var(--red-light);margin-bottom:8px;"></i>
                <div style="font-size:12px;color:var(--text-muted);">Click or drag to upload multiple images</div>
                <input type="file" name="images[]" multiple accept="image/*" style="display:none;">
            </div>
            <div class="save-row" style="margin-top:14px;">
                <button type="submit" class="btn btn-save"><i class="fas fa-upload btn-icon"></i> Upload</button>
            </div>
        </form>
    </div>
</div>

<script>
function toggleGalleryWebsite(id, el) {
    fetch('/admin/frontend/galleries/' + id + '/toggle', {
        method: 'PATCH',
        headers: {'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || '{{ csrf_token() }}', 'Content-Type': 'application/json'},
    }).catch(() => { el.checked = !el.checked; });
}
function openUploadModal(id, title) {
    document.getElementById('uploadModalTitle').textContent = 'Upload Images — ' + title;
    document.getElementById('uploadForm').action = '/admin/frontend/galleries/' + id + '/upload-images';
    document.getElementById('uploadModal').style.display = 'flex';
}
document.addEventListener('DOMContentLoaded', () => showTab('gl-tabs', 'gl_list'));
</script>
@include('tenant.admin.frontend.page-section.pages._preview_script')
@endsection
