@extends('tenant.sms.layouts.app')
@section('style')
@include('tenant.admin.frontend.layouts._styles')
@endsection
@section('title', 'Edit Page')

@section('content')
<div class="page-wrap">
    <div class="page-header">
        <span class="page-title"><i class="fas fa-file-alt" style="color:var(--red);margin-right:6px;"></i>Edit Page</span>
        <a href="{{ route('admin.frontend.manage-page.index') }}" class="btn btn-sm" style="margin-left:auto;">
            <i class="fas fa-arrow-left"></i> Back to Pages
        </a>
    </div>

    @if(session('success'))
        <div class="alert-success">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="alert-danger">
            <ul style="margin:0;padding-left:18px;">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <div class="card" style="margin-top:14px;">
        <div class="card-body">
            <form method="POST" action="{{ route('admin.frontend.manage-page.update', $page->id) }}" enctype="multipart/form-data">
                @csrf @method('PUT')

                <div class="form-row-label">
                    <label>Page Title <span class="req">*</span></label>
                    <input type="text" name="title" class="form-control" value="{{ old('title', $page->title) }}" required>
                </div>

                <div class="form-row-label">
                    <label>Select Menu</label>
                    <div class="form-select-wrap" style="max-width:340px;">
                        <select name="menu_id" class="form-control">
                            <option value="">— No Menu —</option>
                            @foreach($menus as $menu)
                                <option value="{{ $menu->id }}" @selected(old('menu_id', $page->menu_id) == $menu->id)>{{ $menu->title }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="form-row-label">
                    <label>Content</label>
                    <textarea name="content" class="form-control" rows="8">{{ old('content', $page->content) }}</textarea>
                </div>

                <div class="form-row-label">
                    <label>Banner Photo</label>
                    @if($page->banner_photo)
                        <div style="margin-bottom:8px;">
                            <img src="{{ url(\Storage::url($page->banner_photo)) }}" style="max-height:80px;border-radius:4px;" alt="Current banner">
                            <div style="font-size:11px;color:var(--text-muted);margin-top:4px;">Current banner</div>
                        </div>
                    @endif
                    <label class="img-upload-box" style="cursor:pointer;max-width:280px;" onclick="this.querySelector('input').click()">
                        <span class="upload-icon"><i class="fas fa-cloud-arrow-up"></i></span>
                        <span class="upload-text">Upload new photo</span>
                        <input type="file" name="banner_photo" accept="image/*" onchange="previewInBox(this)">
                    </label>
                </div>

                <div class="form-row-label">
                    <label>Meta Keywords</label>
                    <input type="text" name="meta_keyword" class="form-control" value="{{ old('meta_keyword', $page->meta_keyword) }}" placeholder="school, education, nepal">
                </div>

                <div class="form-row-label">
                    <label>Meta Description</label>
                    <textarea name="meta_description" class="form-control" rows="2">{{ old('meta_description', $page->meta_description) }}</textarea>
                </div>

                <div class="form-row-label" style="align-items:center;">
                    <label>Visible</label>
                    <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
                        <input type="checkbox" name="is_visible" value="1" @checked(old('is_visible', $page->is_visible))>
                        <span style="font-size:13px;">Show this page on the website</span>
                    </label>
                </div>

                <div class="save-row">
                    <button type="submit" class="btn btn-save"><i class="fas fa-circle-check btn-icon"></i> Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
