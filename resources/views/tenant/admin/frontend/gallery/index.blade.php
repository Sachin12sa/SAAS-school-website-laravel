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
                                        <img src="{{ url(Storage::url($g->thumb_image)) }}" style="width:50px;height:36px;object-fit:cover;border-radius:3px;">
                                    @else
                                        <div style="width:50px;height:36px;background:var(--bg-input);border-radius:3px;display:flex;align-items:center;justify-content:center;color:var(--text-muted);font-size:12px;"><i class="fas fa-image"></i></div>
                                    @endif
                                </td>
                                <td>{{ $g->title }}</td>
                                <td style="font-size:11px;color:var(--text-muted);">{{ $g->category?->name ?? '—' }}</td>
                                <td style="font-size:11px;color:var(--text-muted);max-width:140px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">{{ $g->description ?? '—' }}</td>
                                <td style="text-align:center;">
                                    <button onclick="openImagesModal({{ $g->id }}, '{{ addslashes($g->title) }}')"
                                        style="background:none;border:none;cursor:pointer;font-size:11px;font-weight:700;color:var(--fe-primary);text-decoration:underline;padding:0;"
                                        title="View uploaded images">
                                        {{ $g->images_count }} {{ $g->images_count == 1 ? 'image' : 'images' }}
                                    </button>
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
                                        <button class="btn-icon-sm" style="background:rgba(96,165,250,0.15);color:#60a5fa;" title="Upload Images" onclick="openUploadModal({{ $g->id }}, '{{ addslashes($g->title) }}')"><i class="fas fa-upload"></i></button>
                                        <button class="btn-icon-sm" style="background:rgba(52,211,153,0.15);color:#34d399;" title="View Images" onclick="openImagesModal({{ $g->id }}, '{{ addslashes($g->title) }}')"><i class="fas fa-images"></i></button>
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
        <div id="tab-gl_add" class="tab-content">
            <div class="card" style="margin-top:14px;">
                <div class="card-body">
                    @php $editingGallery = isset($gallery); @endphp
                    @if($editingGallery)
                        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px;">
                            <strong style="color:#071A2F;">Editing: {{ $gallery->title }}</strong>
                            <a href="{{ route('admin.frontend.galleries.index') }}" style="font-size:13px;color:#8a94a6;">+ New gallery instead</a>
                        </div>
                    @endif
                    <form method="POST" action="{{ $editingGallery ? route('admin.frontend.galleries.update', $gallery->id) : route('admin.frontend.galleries.store') }}" enctype="multipart/form-data">
                        @csrf
                        @if($editingGallery) @method('PUT') @endif
                        <div class="form-row-label">
                            <label>Gallery Title <span class="req">*</span></label>
                            <input type="text" name="title" class="form-control" value="{{ old('title', $gallery->title ?? '') }}" required>
                        </div>
                        <div class="form-row-label">
                            <label>Description</label>
                            <textarea name="description" class="form-control" rows="3">{{ old('description', $gallery->description ?? '') }}</textarea>
                        </div>
                        <div class="form-row-label">
                            <label>Category</label>
                            <div class="form-select-wrap" style="max-width:300px;">
                                <select name="category_id" class="form-control">
                                    <option value="">— Select Category —</option>
                                    @foreach($categories as $cat)
                                        <option value="{{ $cat->id }}" {{ (string) old('category_id', $gallery->category_id ?? '') === (string) $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="form-row-label">
                            <label>Program Page</label>
                            <div class="form-select-wrap" style="max-width:300px;">
                                <select name="program_id" class="form-control">
                                    <option value="">General gallery album</option>
                                    @foreach($programs ?? [] as $prog)
                                        <option value="{{ $prog->id }}" {{ (isset($gallery) && $gallery->program_id == $prog->id) ? 'selected' : '' }}>{{ $prog->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div style="color:#8a94a6;font-size:12px;margin-top:6px;">Choose a program only when this album should also appear on that program's Gallery / Video tabs.</div>
                        </div>
                        <div class="form-row-label">
                            <label>Show in Main Gallery</label>
                            <label class="toggle-switch" style="margin-top:4px;">
                                <input type="checkbox" name="main_gallery" value="1" {{ old('main_gallery', ($gallery->main_gallery ?? true)) ? 'checked' : '' }}>
                                <span class="toggle-slider"></span>
                            </label>
                        </div>
                        <div class="form-row-label">
                            <label>Thumb Image</label>
                            <div>
                                <label class="img-upload-box" style="cursor:pointer;max-width:200px;height:90px;" onclick="this.querySelector('input').click()">
                                    <span class="upload-icon"><i class="fas fa-cloud-arrow-up"></i></span>
                                    <span class="upload-text">Upload thumbnail</span>
                                    <input type="file" name="thumb_image" accept="image/*" data-optimize-image onchange="previewInBox(this)">
                                </label>
                            </div>
                        </div>
                        <div class="form-row-label">
                            <label>Show on Website</label>
                            <label class="toggle-switch" style="margin-top:4px;">
                                <input type="checkbox" name="show_on_website" value="1" {{ old('show_on_website', ($gallery->show_on_website ?? true)) ? 'checked' : '' }}>
                                <span class="toggle-slider"></span>
                            </label>
                        </div>
                        <div class="form-row-label">
                            <label>Video URLs <span style="color:#8a94a6;font-weight:400;">(optional, one per line)</span></label>
                            <textarea name="video_urls" class="form-control" rows="3" placeholder="https://youtu.be/...&#10;https://vimeo.com/..."></textarea>
                            <div style="color:#8a94a6;font-size:12px;margin-top:6px;">Paste YouTube / Vimeo links to add videos — they show on the program's Video tab.</div>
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
<div id="uploadModal" style="display:none;position:fixed;inset:0;z-index:9999;background:rgba(0,0,0,0.65);align-items:center;justify-content:center;">
    <div style="background:var(--fe-card);border:1px solid var(--fe-border);border-radius:10px;width:100%;max-width:520px;padding:24px;position:relative;box-shadow:0 24px 60px rgba(0,0,0,.4);">
        <button onclick="closeUploadModal()" style="position:absolute;top:12px;right:14px;background:none;border:none;color:var(--fe-text-d);font-size:20px;cursor:pointer;line-height:1;">×</button>
        <div id="uploadModalTitle" style="font-size:13px;font-weight:700;color:var(--fe-text);margin-bottom:4px;">Upload Images</div>
        <div style="font-size:11px;color:var(--fe-text-d);margin-bottom:16px;">Select multiple images at once. Max 5MB each.</div>

        <form id="uploadForm" method="POST" enctype="multipart/form-data" onsubmit="submitUpload(event)">
            @csrf
            {{-- Drop zone --}}
            <div id="dropZone"
                 style="border:2px dashed var(--fe-border-s);border-radius:8px;padding:28px 20px;text-align:center;cursor:pointer;transition:border-color .15s,background .15s;"
                 onclick="document.getElementById('modalFileInput').click()"
                 ondragover="event.preventDefault();this.style.borderColor='var(--fe-primary)';this.style.background='var(--fe-primary-s)'"
                 ondragleave="this.style.borderColor='';this.style.background=''"
                 ondrop="handleDrop(event)">
                <i class="fas fa-cloud-arrow-up" style="font-size:30px;color:var(--fe-primary);margin-bottom:10px;display:block;"></i>
                <div style="font-size:13px;font-weight:600;color:var(--fe-text);">Click or drag images here</div>
                <div style="font-size:11px;color:var(--fe-text-d);margin-top:4px;">JPG, PNG, WEBP — multiple files supported</div>
                <input id="modalFileInput" type="file" name="images[]" multiple accept="image/*" data-optimize-image style="display:none;" onchange="previewFiles(this.files)">
            </div>

            {{-- Preview grid --}}
            <div id="modalPreviews" style="display:none;margin-top:14px;">
                <div style="font-size:11px;font-weight:600;color:var(--fe-text-m);margin-bottom:8px;" id="previewCount"></div>
                <div id="previewGrid" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(72px,1fr));gap:6px;"></div>
            </div>

            <div style="display:flex;align-items:center;justify-content:space-between;margin-top:18px;gap:10px;">
                <button type="button" onclick="closeUploadModal()" class="btn btn-outline" style="flex:1;">Cancel</button>
                <button type="submit" id="uploadBtn" class="btn btn-primary" style="flex:2;justify-content:center;" disabled>
                    <i class="fas fa-upload btn-icon"></i> <span id="uploadBtnText">Select images first</span>
                </button>
            </div>
        </form>

        {{-- Progress bar (shown during upload) --}}
        <div id="uploadProgress" style="display:none;margin-top:14px;">
            <div style="height:4px;background:var(--fe-border);border-radius:2px;overflow:hidden;">
                <div id="progressBar" style="height:100%;width:0%;background:var(--fe-primary);transition:width .3s;"></div>
            </div>
            <div style="font-size:11px;color:var(--fe-text-d);margin-top:6px;text-align:center;" id="progressText">Uploading…</div>
        </div>
    </div>
</div>

<script>
/* ── Gallery toggle ───────────────────────────────────────────── */
function toggleGalleryWebsite(id, el) {
    fetch('{{ url('admin/frontend/galleries') }}/' + id + '/toggle', {
        method: 'PATCH',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || '{{ csrf_token() }}',
            'Accept': 'application/json'
        },
    }).catch(() => { el.checked = !el.checked; });
}

/* ── Upload modal ─────────────────────────────────────────────── */
var _currentGalleryId = null;
var _selectedFiles    = new DataTransfer();

function openUploadModal(id, title) {
    _currentGalleryId = id;
    _selectedFiles    = new DataTransfer();
    document.getElementById('uploadModalTitle').textContent = 'Upload Images — ' + title;
    document.getElementById('previewGrid').innerHTML = '';
    document.getElementById('modalPreviews').style.display = 'none';
    document.getElementById('uploadProgress').style.display = 'none';
    document.getElementById('uploadBtn').disabled = true;
    document.getElementById('uploadBtnText').textContent = 'Select images first';
    document.getElementById('modalFileInput').value = '';
    document.getElementById('uploadModal').style.display = 'flex';
}

function closeUploadModal() {
    document.getElementById('uploadModal').style.display = 'none';
}

function handleDrop(e) {
    e.preventDefault();
    document.getElementById('dropZone').style.borderColor = '';
    document.getElementById('dropZone').style.background = '';
    previewFiles(e.dataTransfer.files);
}

function previewFiles(files) {
    if (!files || !files.length) return;
    _selectedFiles = new DataTransfer();
    Array.from(files).forEach(f => _selectedFiles.items.add(f));
    document.getElementById('modalFileInput').files = _selectedFiles.files;

    const grid  = document.getElementById('previewGrid');
    const count = document.getElementById('previewCount');
    grid.innerHTML = '';
    count.textContent = files.length + ' image' + (files.length > 1 ? 's' : '') + ' selected';
    document.getElementById('modalPreviews').style.display = 'block';
    document.getElementById('uploadBtn').disabled = false;
    document.getElementById('uploadBtnText').textContent = 'Upload ' + files.length + ' image' + (files.length > 1 ? 's' : '');

    Array.from(files).slice(0, 16).forEach(function(f) {
        const reader = new FileReader();
        reader.onload = function(e) {
            const div = document.createElement('div');
            div.style.cssText = 'position:relative;aspect-ratio:1;border-radius:5px;overflow:hidden;background:var(--fe-input-bg);';
            div.innerHTML = '<img src="' + e.target.result + '" style="width:100%;height:100%;object-fit:cover;">';
            grid.appendChild(div);
        };
        reader.readAsDataURL(f);
    });
    if (files.length > 16) {
        const more = document.createElement('div');
        more.style.cssText = 'aspect-ratio:1;border-radius:5px;background:var(--fe-input-bg);display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:700;color:var(--fe-text-m);';
        more.textContent = '+' + (files.length - 16);
        document.getElementById('previewGrid').appendChild(more);
    }
}

function submitUpload(e) {
    e.preventDefault();
    if (!_currentGalleryId) return;
    const form = document.getElementById('uploadForm');
    const btn  = document.getElementById('uploadBtn');
    btn.disabled = true;
    document.getElementById('uploadProgress').style.display = 'block';

    const formData = new FormData(form);
    const xhr = new XMLHttpRequest();
    xhr.upload.onprogress = function(ev) {
        if (ev.lengthComputable) {
            const pct = Math.round(ev.loaded / ev.total * 100);
            document.getElementById('progressBar').style.width = pct + '%';
            document.getElementById('progressText').textContent = 'Uploading… ' + pct + '%';
        }
    };
    xhr.onload = function() {
        if (xhr.status >= 200 && xhr.status < 300) {
            document.getElementById('progressText').textContent = 'Upload complete! Refreshing…';
            document.getElementById('progressBar').style.width = '100%';
            setTimeout(() => window.location.reload(), 800);
        } else {
            document.getElementById('progressText').textContent = 'Upload failed. Please try again.';
            btn.disabled = false;
        }
    };
    xhr.onerror = function() {
        document.getElementById('progressText').textContent = 'Network error. Please try again.';
        btn.disabled = false;
    };
    xhr.open('POST', '{{ url('admin/frontend/galleries') }}/' + _currentGalleryId + '/upload-images');
    xhr.setRequestHeader('X-CSRF-TOKEN', document.querySelector('meta[name=csrf-token]')?.content || '{{ csrf_token() }}');
    xhr.setRequestHeader('Accept', 'application/json');
    xhr.send(formData);
}

/* ── Close on backdrop click ──────────────────────────────────── */
document.getElementById('uploadModal').addEventListener('click', function(e) {
    if (e.target === this) closeUploadModal();
});

document.addEventListener('DOMContentLoaded', () => showTab('gl-tabs', 'gl_list'));
</script>
{{-- ── Gallery Images Viewer Modal ──────────────────────────────────────── --}}
<div id="imagesModal" style="display:none;position:fixed;inset:0;z-index:10000;background:rgba(0,0,0,0.75);align-items:center;justify-content:center;">
    <div style="background:var(--fe-card);border:1px solid var(--fe-border);border-radius:12px;width:100%;max-width:820px;max-height:90vh;display:flex;flex-direction:column;box-shadow:0 32px 80px rgba(0,0,0,.5);">
        {{-- Header --}}
        <div style="display:flex;align-items:center;justify-content:space-between;padding:16px 20px;border-bottom:1px solid var(--fe-border);flex-shrink:0;">
            <div>
                <div id="imagesModalTitle" style="font-size:13px;font-weight:700;color:var(--fe-text);">Gallery Images</div>
                <div id="imagesModalCount" style="font-size:11px;color:var(--fe-text-d);margin-top:2px;"></div>
            </div>
            <div style="display:flex;align-items:center;gap:8px;">
                <button id="addMoreBtn" onclick="openUploadFromImages()" class="btn btn-save" style="font-size:11px;padding:6px 12px;">
                    <i class="fas fa-plus btn-icon"></i> Add More
                </button>
                <button onclick="closeImagesModal()" style="background:none;border:none;color:var(--fe-text-d);font-size:22px;cursor:pointer;line-height:1;padding:0 4px;">×</button>
            </div>
        </div>
        {{-- Image Grid --}}
        <div id="imagesGrid" style="flex:1;overflow-y:auto;padding:16px;">
            <div id="imagesGridInner" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(140px,1fr));gap:10px;"></div>
            <div id="imagesEmpty" style="display:none;text-align:center;padding:40px;color:var(--fe-text-d);">
                <i class="fas fa-images" style="font-size:32px;margin-bottom:10px;display:block;opacity:.4;"></i>
                No images uploaded yet. Click "Add More" to upload.
            </div>
        </div>
    </div>
</div>

@php
    $galleryData = $galleries->keyBy('id')->map(function ($gallery) {
        return [
            'id' => $gallery->id,
            'title' => $gallery->title,
            'images' => $gallery->images->map(function ($image) {
                return [
                    'id' => $image->id,
                    'path' => $image->image_path,
                ];
            })->values(),
        ];
    });
@endphp

<script>
/* ── Gallery Data (for image viewer) ────────────────────── */
var _galleryData = @json($galleryData);
var _viewingGalleryId = null;

function openImagesModal(id, title) {
    _viewingGalleryId = id;
    var gallery = _galleryData[id];
    document.getElementById('imagesModalTitle').textContent = title + ' — Images';
    var images = gallery ? gallery.images : [];
    document.getElementById('imagesModalCount').textContent = images.length + ' image' + (images.length !== 1 ? 's' : '');
    var grid = document.getElementById('imagesGridInner');
    var empty = document.getElementById('imagesEmpty');
    grid.innerHTML = '';
    if (!images.length) {
        empty.style.display = 'block';
        grid.style.display = 'none';
    } else {
        empty.style.display = 'none';
        grid.style.display = 'grid';
        images.forEach(function(img) {
            var div = document.createElement('div');
            div.style.cssText = 'position:relative;border-radius:8px;overflow:hidden;aspect-ratio:1;background:var(--fe-input-bg);border:1px solid var(--fe-border);group;';
            div.innerHTML =
                '<img src="/storage/' + img.path + '" style="width:100%;height:100%;object-fit:cover;" loading="lazy">' +
                '<button onclick="deleteGalleryImage(' + id + ',' + img.id + ',this)" ' +
                '  title="Delete image" ' +
                '  style="position:absolute;top:5px;right:5px;background:rgba(239,68,68,.9);border:none;border-radius:50%;' +
                '  width:26px;height:26px;display:flex;align-items:center;justify-content:center;cursor:pointer;color:#fff;font-size:11px;' +
                '  opacity:0;transition:opacity .15s;" ' +
                '  onmouseenter="this.style.opacity=1" onmouseleave="this.style.opacity=0">' +
                '  <i class="fas fa-trash"></i>' +
                '</button>';
            div.addEventListener('mouseenter', function() { div.querySelector('button').style.opacity = '1'; });
            div.addEventListener('mouseleave', function() { div.querySelector('button').style.opacity = '0'; });
            grid.appendChild(div);
        });
    }
    document.getElementById('imagesModal').style.display = 'flex';
}

function closeImagesModal() {
    document.getElementById('imagesModal').style.display = 'none';
}

function openUploadFromImages() {
    if (!_viewingGalleryId) return;
    var gallery = _galleryData[_viewingGalleryId];
    closeImagesModal();
    openUploadModal(_viewingGalleryId, gallery ? gallery.title : '');
}

function deleteGalleryImage(galleryId, imageId, btn) {
    if (!confirm('Delete this image?')) return;
    var card = btn.closest('div[style]');
    card.style.opacity = '0.4';
    fetch('/admin/frontend/galleries/' + galleryId + '/images/' + imageId, {
        method: 'DELETE',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || '{{ csrf_token() }}',
            'Accept': 'application/json'
        }
    }).then(function(r) {
        if (r.ok) {
            card.remove();
            // Update count
            var gallery = _galleryData[galleryId];
            if (gallery) {
                gallery.images = gallery.images.filter(function(i) { return i.id !== imageId; });
                var count = gallery.images.length;
                document.getElementById('imagesModalCount').textContent = count + ' image' + (count !== 1 ? 's' : '');
                if (!count) {
                    document.getElementById('imagesEmpty').style.display = 'block';
                    document.getElementById('imagesGridInner').style.display = 'none';
                }
            }
        } else {
            card.style.opacity = '1';
            alert('Failed to delete image.');
        }
    }).catch(function() { card.style.opacity = '1'; alert('Network error.'); });
}

document.getElementById('imagesModal').addEventListener('click', function(e) {
    if (e.target === this) closeImagesModal();
});
</script>

@include('tenant.admin.frontend.page-section.pages._preview_script')
@endsection
