@extends('tenant.sms.layouts.app')

@section('style')
@include('tenant.admin.frontend.layouts._styles')
<style>
    .nav-admin { padding:20px; }
    .nav-admin-head { align-items:center; display:flex; justify-content:space-between; gap:12px; margin-bottom:14px; }
    .nav-admin-head h3 { color:var(--fe-text); font-size:20px; font-weight:800; margin:0; }
    .nav-admin-head p { color:var(--fe-text-m); margin:4px 0 0; }
    .nav-grid { display:grid; gap:16px; grid-template-columns:1.2fr .8fr; }
    .nav-card { background:var(--fe-card); border:1px solid var(--fe-border); border-radius:8px; box-shadow:var(--fe-shadow-s); overflow:hidden; }
    .nav-card-head { border-bottom:1px solid var(--fe-border); color:var(--fe-text); font-weight:800; padding:13px 16px; }
    .nav-card-body { padding:16px; }
    .nav-item-row { align-items:center; border-bottom:1px solid var(--fe-border); display:grid; gap:10px; grid-template-columns:42px 1fr 110px 90px 110px; padding:12px 14px; }
    .nav-item-row:last-child { border-bottom:0; }
    .nav-item-title { color:var(--fe-text); font-weight:700; }
    .nav-item-url { color:var(--fe-text-m); font-size:12px; margin-top:2px; }
    .nav-pill { border-radius:99px; background:#e0f2fe; color:#075985; font-size:11px; font-weight:700; padding:4px 8px; text-align:center; }
    .nav-pill.off { background:#fee2e2; color:#991b1b; }
    .nav-actions { display:flex; gap:6px; justify-content:flex-end; }
    @media(max-width:1100px){ .nav-grid{grid-template-columns:1fr;} .nav-item-row{grid-template-columns:34px 1fr;}.nav-item-row > *:nth-child(n+3){grid-column:2;} }
</style>
@endsection

@section('content')
<div class="nav-admin">
    <div class="nav-admin-head">
        <div>
            <h3>Navigation Menus</h3>
            <p>Control which navbar items show for Template 1 now, and Template 2 later.</p>
        </div>
        <a href="{{ route('tenant.home') }}" target="_blank" class="btn btn-outline"><i class="bi bi-box-arrow-up-right"></i> Preview Site</a>
    </div>

    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif

    <div class="nav-grid">
        <div class="nav-card">
            <div class="nav-card-head">Header Menu Items</div>
            <div>
                @forelse($items as $item)
                    <form method="POST" action="{{ route('admin.frontend.menus.update', $item) }}" class="nav-item-row">
                        @csrf
                        @method('PUT')
                        <input type="number" class="form-control" name="sort_order" value="{{ $item->sort_order }}" min="0">
                        <div>
                            <input class="form-control" name="title" value="{{ $item->title }}" required>
                            <input class="form-control mt-2" name="url" value="{{ $item->url }}" required>
                            <div class="nav-item-url">Parent: {{ $item->parent?->title ?? 'Top level' }}</div>
                        </div>
                        <select class="form-control" name="template_key">
                            <option value="template_1" @selected(($item->template_key ?? 'template_1') === 'template_1')>Template 1</option>
                            <option value="template_2" @selected($item->template_key === 'template_2')>Template 2</option>
                            <option value="all" @selected($item->template_key === 'all')>All</option>
                        </select>
                        <select class="form-control" name="target">
                            <option value="_self" @selected($item->target === '_self')>Same tab</option>
                            <option value="_blank" @selected($item->target === '_blank')>New tab</option>
                        </select>
                        <div>
                            <label class="toggle-wrap" style="padding-top:0;">
                                <span class="toggle"><input type="checkbox" name="is_visible" value="1" @checked($item->is_visible ?? true)><span class="toggle-slider"></span></span>
                            </label>
                            <div class="nav-actions mt-2">
                                <button class="btn btn-primary btn-sm" type="submit"><i class="bi bi-check2"></i></button>
                            </div>
                        </div>
                    </form>
                    <form method="POST" action="{{ route('admin.frontend.menus.destroy', $item) }}" onsubmit="return confirm('Delete this menu item?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-outline" style="margin:0 14px 12px 56px;"><i class="bi bi-trash"></i> Delete {{ $item->title }}</button>
                    </form>
                @empty
                    <div class="p-4 text-center text-muted">No navigation items yet.</div>
                @endforelse
            </div>
        </div>

        <div class="nav-card">
            <div class="nav-card-head">Add Navigation Item</div>
            <div class="nav-card-body">
                <form method="POST" action="{{ route('admin.frontend.menus.store') }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label">Title</label>
                        <input class="form-control" name="title" value="{{ old('title') }}" placeholder="Testimonials" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">URL</label>
                        <input class="form-control" name="url" value="{{ old('url') }}" placeholder="/testimonials" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Parent Menu</label>
                        <select class="form-control" name="parent_id">
                            <option value="">Top level</option>
                            @foreach($parents as $parent)
                                <option value="{{ $parent->id }}">{{ $parent->title }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Template</label>
                        <select class="form-control" name="template_key">
                            <option value="template_1">Template 1</option>
                            <option value="template_2">Template 2</option>
                            <option value="all">All templates</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Target</label>
                        <select class="form-control" name="target">
                            <option value="_self">Same tab</option>
                            <option value="_blank">New tab</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Order</label>
                        <input class="form-control" type="number" min="0" name="sort_order" value="{{ old('sort_order', ($items->max('sort_order') ?? 0) + 1) }}">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Visibility</label>
                        <div class="toggle-wrap">
                            <label class="toggle"><input type="checkbox" name="is_visible" value="1" checked><span class="toggle-slider"></span></label>
                            <span class="text-muted">Show in navbar</span>
                        </div>
                    </div>
                    <button class="btn btn-primary" type="submit"><i class="bi bi-plus-circle"></i> Add Item</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
