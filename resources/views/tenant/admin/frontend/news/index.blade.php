@extends('tenant.sms.layouts.app')
@section('style')
@include('tenant.admin.frontend.layouts._styles')
<link href="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-bs5.min.css" rel="stylesheet">
<style>
html.dark .note-editor.note-frame          { background:var(--fe-input-bg);  border-color:var(--fe-border); }
html.dark .note-editor .note-toolbar       { background:var(--fe-card);      border-color:var(--fe-border); }
html.dark .note-editor .note-editable      { background:var(--fe-input-bg);  color:var(--fe-text); }
html.dark .note-editor .note-statusbar     { background:var(--fe-card);      border-color:var(--fe-border); }
html.dark .note-btn                        { background:var(--fe-card);      border-color:var(--fe-border); color:var(--fe-text); }
html.dark .note-btn:hover                  { background:var(--fe-border);    color:var(--fe-text); }
html.dark .note-dropdown-menu             { background:var(--fe-card);      border-color:var(--fe-border); }
html.dark .note-dropdown-item:hover       { background:var(--fe-border); }
</style>
@endsection
@section('title', 'News')

@section('content')
<div class="page-wrap">
    <div class="page-header d-flex align-items-center justify-content-between flex-wrap gap-2">
        <span class="page-title"><i class="fas fa-newspaper" style="color:var(--red);margin-right:6px;"></i>News</span>
        @if(auth()->user()->tenant?->hasFeature('ai_website_content'))
        <a href="{{ route('admin.frontend.ai.website-content.create') }}"
            class="btn btn-sm"
            style="background:linear-gradient(135deg,#6366f1,#8b5cf6);color:#fff;font-weight:700;border:none;display:inline-flex;align-items:center;gap:.4rem;">
            <i class="bi bi-stars"></i> Generate with AI
        </a>
        @endif
    </div>

    @if(session('success'))
        <div class="alert-success">{{ session('success') }}</div>
    @endif

    <div id="nw-tabs">
        <div class="tabs">
            <span class="tab-item active" data-tab="nw_list" onclick="showTab('nw-tabs','nw_list')">News List</span>
            <span class="tab-item"        data-tab="nw_add"  onclick="showTab('nw-tabs','nw_add')">Add News</span>
        </div>

        {{-- LIST --}}
        <div id="tab-nw_list" class="tab-content">
            <div class="card" style="margin-top:14px;">
                <div class="card-body" style="padding:0;">
                    <div class="table-toolbar">
                        <input type="text" class="tbl-search" placeholder="Search…" onkeyup="filterTable('nwTable',this.value)">
                    </div>
                    <table class="data-table" id="nwTable">
                        <thead>
                            <tr>
                                <th style="width:44px;">SI</th>
                                <th style="width:70px;">Image</th>
                                <th>Title</th>
                                <th style="width:90px;">Date</th>
                                <th style="width:90px;">Show</th>
                                <th style="width:90px;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                        @forelse($newsPosts as $i => $n)
                            <tr>
                                <td>{{ $i+1 }}</td>
                                <td>
                                    @if($n->featured_image)
                                        <img src="{{ url(Storage::url($n->featured_image)) }}" style="width:54px;height:36px;object-fit:cover;border-radius:3px;">
                                    @else
                                        <div style="width:54px;height:36px;background:var(--fe-input-bg);border-radius:3px;display:flex;align-items:center;justify-content:center;color:var(--fe-text-d);font-size:12px;"><i class="fas fa-newspaper"></i></div>
                                    @endif
                                </td>
                                <td>{{ $n->title }}</td>
                                <td style="font-size:11px;color:var(--fe-text-d);">{{ $n->news_date ? \Carbon\Carbon::parse($n->news_date)->format('M d, Y') : ($n->published_at ? $n->published_at->format('M d, Y') : '—') }}</td>
                                <td>
                                    <label class="toggle-switch">
                                        <input type="checkbox" {{ $n->show_on_website ? 'checked' : '' }}
                                               onchange="toggleNewsWebsite({{ $n->id }}, this)">
                                        <span class="toggle-slider"></span>
                                    </label>
                                </td>
                                <td>
                                    <div class="action-btns">
                                        <button class="btn-icon-sm btn-edit" onclick="openNwEdit({{ $n->id }})" title="Edit"><i class="fas fa-pen"></i></button>
                                        <form method="POST" action="{{ route('admin.frontend.news.destroy', $n->id) }}" onsubmit="return confirm('Delete news post?')">
                                            @csrf @method('DELETE')
                                            <button class="btn-icon-sm btn-del" title="Delete"><i class="fas fa-trash"></i></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" style="text-align:center;color:var(--fe-text-d);padding:28px;">No news posts yet.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- ADD --}}
        <div id="tab-nw_add" class="tab-content">
            <div class="card" style="margin-top:14px;">
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.frontend.news.store') }}" enctype="multipart/form-data">
                        @csrf
                        <div class="form-row-label">
                            <label>Title <span class="req">*</span></label>
                            <input type="text" name="title" class="form-control" required placeholder="News headline…">
                        </div>
                        <div class="form-row-label">
                            <label>Date</label>
                            <input type="date" name="news_date" class="form-control" style="max-width:200px;" value="{{ date('Y-m-d') }}">
                        </div>
                        <div class="form-row-label">
                            <label>Description <span class="req">*</span></label>
                            <textarea name="body" id="nw_add_body" class="form-control" rows="8"></textarea>
                        </div>
                        <div class="form-row-label">
                            <label>Featured Image</label>
                            <div>
                                <label class="img-upload-box" style="cursor:pointer;max-width:380px;height:90px;" onclick="this.querySelector('input').click()">
                                    <span class="upload-icon"><i class="fas fa-cloud-arrow-up"></i></span>
                                    <span class="upload-text">Upload image</span>
                                    <input type="file" name="featured_image" accept="image/*" onchange="previewInBox(this)">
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
                            <button type="submit" class="btn btn-save"><i class="fas fa-circle-plus btn-icon"></i> Save News</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Edit Modal --}}
<div id="nwModal" style="display:none;position:fixed;inset:0;z-index:1050;background:rgba(0,0,0,0.65);align-items:center;justify-content:center;">
    <div style="background:var(--fe-card);border:1px solid var(--fe-border);border-radius:10px;width:100%;max-width:640px;max-height:90vh;overflow-y:auto;padding:24px;position:relative;box-shadow:0 24px 60px rgba(0,0,0,.35);">
        <button onclick="closeNwModal()" style="position:absolute;top:12px;right:14px;background:none;border:none;color:var(--fe-text-d);font-size:20px;cursor:pointer;line-height:1;">×</button>
        <div style="font-size:13px;font-weight:700;color:var(--fe-text);margin-bottom:4px;">Edit News</div>
        <div style="font-size:11px;color:var(--fe-text-d);margin-bottom:18px;">Update the news article details below.</div>
        <form id="nwEditForm" method="POST" enctype="multipart/form-data">
            @csrf @method('PUT')
            <div class="form-row-label">
                <label>Title <span class="req">*</span></label>
                <input type="text" name="title" id="ne_title" class="form-control" required>
            </div>
            <div class="form-row-label">
                <label>Date</label>
                <input type="date" name="news_date" id="ne_date" class="form-control" style="max-width:200px;">
            </div>
            <div class="form-row-label">
                <label>Description <span class="req">*</span></label>
                <textarea name="body" id="ne_body" class="form-control" rows="7"></textarea>
            </div>
            <div class="form-row-label">
                <label>Featured Image</label>
                <div>
                    <img id="ne_img_prev" src="" style="max-height:70px;margin-bottom:8px;border-radius:4px;display:none;">
                    <label class="img-upload-box" style="cursor:pointer;max-width:340px;height:80px;" onclick="this.querySelector('input').click()">
                        <span class="upload-icon"><i class="fas fa-cloud-arrow-up"></i></span>
                        <span class="upload-text">Change image</span>
                        <input type="file" name="featured_image" accept="image/*" onchange="previewInBox(this)">
                    </label>
                </div>
            </div>
            <div class="form-row-label">
                <label>Show on Website</label>
                <label class="toggle-switch" style="margin-top:4px;">
                    <input type="checkbox" name="show_on_website" id="ne_show" value="1">
                    <span class="toggle-slider"></span>
                </label>
            </div>
            <div class="save-row" style="margin-top:20px;">
                <button type="button" onclick="closeNwModal()" class="btn btn-outline" style="margin-right:8px;">Cancel</button>
                <button type="submit" class="btn btn-save"><i class="fas fa-floppy-disk btn-icon"></i> Update</button>
            </div>
        </form>
    </div>
</div>
@endsection

@section('script')
<script src="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-bs5.min.js"></script>
<script>
$(function() {
    var snOptions = {
        height: 240,
        toolbar: [
            ['style',  ['bold','italic','underline','clear']],
            ['font',   ['strikethrough']],
            ['para',   ['ul','ol','paragraph']],
            ['insert', ['link','picture']],
            ['view',   ['fullscreen','codeview']],
        ],
        placeholder: 'Write the news content here…',
    };

    $('#nw_add_body').summernote(snOptions);
    $('#ne_body').summernote($.extend({}, snOptions, { placeholder: '' }));
});

var nwData = @json($newsPosts->keyBy('id'));

function openNwEdit(id) {
    var n = nwData[id];
    if (!n) return;
    document.getElementById('nwEditForm').action = '/admin/frontend/news/' + id;
    document.getElementById('ne_title').value  = n.title || '';
    document.getElementById('ne_date').value   = (n.news_date || '').substring(0, 10);
    document.getElementById('ne_show').checked = !!n.show_on_website;
    $('#ne_body').summernote('code', n.body || '');
    var prev = document.getElementById('ne_img_prev');
    if (n.featured_image) {
        prev.src = '/storage/' + n.featured_image;
        prev.style.display = 'block';
    } else {
        prev.style.display = 'none';
    }
    document.getElementById('nwModal').style.display = 'flex';
}

function closeNwModal() {
    document.getElementById('nwModal').style.display = 'none';
}

function toggleNewsWebsite(id, el) {
    fetch('/admin/frontend/news/' + id + '/toggle', {
        method: 'PATCH',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || '{{ csrf_token() }}',
            'Content-Type': 'application/json'
        },
    }).catch(() => { el.checked = !el.checked; });
}

document.getElementById('nwModal').addEventListener('click', function(e) {
    if (e.target === this) closeNwModal();
});

document.addEventListener('DOMContentLoaded', () => showTab('nw-tabs', 'nw_list'));
</script>
@endsection
