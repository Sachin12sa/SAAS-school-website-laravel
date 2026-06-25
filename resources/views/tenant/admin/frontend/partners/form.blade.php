@extends('tenant.sms.layouts.app')
@section('style')
@include('tenant.admin.frontend.layouts._styles')
<style>
    .prog-card{background:var(--fe-card);border:1px solid var(--fe-border);border-radius:14px;padding:22px 24px;margin-bottom:18px}
    .prog-card h3{font-size:15px;font-weight:800;color:var(--fe-text);margin:0 0 16px}
    .prog-grid{display:grid;grid-template-columns:1fr 1fr;gap:16px}
    @media(max-width:760px){.prog-grid{grid-template-columns:1fr}}
    .prog-check{display:flex;align-items:center;gap:10px;padding:12px 14px;border:1px solid var(--fe-border);border-radius:10px;background:var(--fe-input-bg)}
    .prog-check input{width:18px;height:18px}
    .pchips{display:flex;flex-wrap:wrap;gap:10px}
    .pchip{display:flex;align-items:center;gap:8px;border:1px solid var(--fe-border);border-radius:10px;padding:9px 13px;background:var(--fe-input-bg);font-size:14px;cursor:pointer;color:var(--fe-text)}
    .logo-prev{width:80px;height:80px;border-radius:10px;object-fit:contain;border:1px solid var(--fe-border);background:var(--fe-input-bg);padding:6px}
</style>
@endsection
@section('title', $partner->exists ? 'Edit Partner' : 'Add Partner')

@section('content')
@php $editing = $partner->exists; $attached = $editing ? $partner->programs->pluck('id')->all() : []; @endphp
<div class="page-wrap">
    <div class="page-header"><span class="page-title"><i class="fas fa-handshake" style="color:var(--red);margin-right:6px;"></i>{{ $editing ? 'Edit Partner' : 'Add Partner' }}</span></div>

    @if($errors->any())
        <div class="alert-danger" style="background:var(--fe-danger-s);color:var(--fe-danger);padding:12px 16px;border-radius:10px;margin-bottom:14px;">
            <strong>Please fix:</strong><ul style="margin:6px 0 0 18px;">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="POST" enctype="multipart/form-data" action="{{ $editing ? route('admin.frontend.partners.update', $partner->id) : route('admin.frontend.partners.store') }}">
        @csrf
        @if($editing) @method('PUT') @endif

        <div class="prog-card">
            <h3>Partner Details</h3>
            <div class="prog-grid">
                <div class="form-row-label">
                    <label>Partner Name <span class="req">*</span></label>
                    <input type="text" name="name" class="form-control" value="{{ old('name', $partner->name) }}" placeholder="e.g. Karkhana" required>
                </div>
                <div class="form-row-label">
                    <label>Category <span class="req">*</span></label>
                    <select name="category" class="form-control">
                        <option value="academic"     {{ old('category', $partner->category) === 'academic' ? 'selected' : '' }}>Academic &amp; Innovation</option>
                        <option value="co_curricular" {{ old('category', $partner->category) === 'co_curricular' ? 'selected' : '' }}>Co-Curricular</option>
                    </select>
                </div>
            </div>
            <div class="form-row-label">
                <label>Description</label>
                <textarea name="description" class="form-control" rows="2" placeholder="What this partner provides.">{{ old('description', $partner->description) }}</textarea>
            </div>
            <div class="prog-grid">
                <div class="form-row-label">
                    <label>Website URL</label>
                    <input type="text" name="url" class="form-control" value="{{ old('url', $partner->url) }}" placeholder="https://...">
                </div>
                <div class="form-row-label">
                    <label>Logo</label>
                    <input type="file" name="logo" class="form-control" accept="image/*">
                    @if($partner->logoUrl())<img src="{{ $partner->logoUrl() }}" class="logo-prev" style="margin-top:8px;" alt="logo">@endif
                </div>
            </div>
        </div>

        <div class="prog-card">
            <h3>Attach to Programs</h3>
            <p style="margin:-8px 0 14px;color:var(--fe-text-d);font-size:13px;">This partner will also appear on the selected programs' pages.</p>
            @if($programs->isEmpty())
                <div style="color:var(--fe-text-d);font-size:14px;">No programs yet — create programs first.</div>
            @else
                <div class="pchips">
                    @foreach($programs as $prog)
                        <label class="pchip">
                            <input type="checkbox" name="programs[]" value="{{ $prog->id }}" {{ in_array($prog->id, old('programs', $attached)) ? 'checked' : '' }}>
                            {{ $prog->name }}
                        </label>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="prog-card">
            <h3>Visibility</h3>
            <label class="prog-check" style="max-width:360px;">
                <input type="checkbox" name="is_published" value="1" {{ old('is_published', $partner->is_published ?? true) ? 'checked' : '' }}>
                <span><strong>Published</strong><br><span style="font-size:12px;color:var(--fe-text-d);">Show this partner on the public website.</span></span>
            </label>
        </div>

        <div style="display:flex;gap:10px;">
            <button type="submit" class="btn" style="background:var(--red,#ef233c);color:#fff;border-radius:10px;padding:11px 22px;font-weight:700;border:none;cursor:pointer;"><i class="fas fa-check"></i> {{ $editing ? 'Update Partner' : 'Create Partner' }}</button>
            <a href="{{ route('admin.frontend.partners.index') }}" class="btn" style="border:1px solid var(--fe-border);border-radius:10px;padding:11px 22px;font-weight:600;text-decoration:none;color:var(--fe-text);">Cancel</a>
        </div>
    </form>
</div>
@endsection
