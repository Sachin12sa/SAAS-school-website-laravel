@extends('tenant.sms.layouts.app')
@section('style')
@include('tenant.admin.frontend.layouts._styles')
<style>
    .hb-shell { padding: 20px; }
    .hb-edit-card { background:var(--fe-card); border:1px solid var(--fe-border); border-radius:10px; box-shadow:var(--fe-shadow-s); padding:24px; margin-top:14px; }
    .hb-grid { display:grid; gap:14px; grid-template-columns:repeat(2,minmax(0,1fr)); }
    .hb-grid.full { grid-template-columns:1fr; }
    .hb-json { font-family:ui-monospace,SFMono-Regular,Menlo,Monaco,Consolas,monospace; min-height:150px; }
    .hb-guide { background:var(--fe-warning-s); border:1px solid rgba(217,119,6,.22); border-radius:8px; color:var(--fe-text); margin-bottom:14px; padding:12px 14px; font-size:13px; }
    @media(max-width:900px){ .hb-grid{grid-template-columns:1fr;} }
</style>
@endsection

@push('scripts')
<script>
window.homepageLayoutExamples = @json($layoutExamples);
window.homepageLayoutGuides   = @json($layoutGuides);
</script>
@endpush

@section('content')
<div class="hb-shell">
    <div style="display:flex;align-items:center;gap:12px;margin-bottom:16px;">
        <a href="{{ route('admin.frontend.homepage-blocks.index') }}" class="btn btn-sm" style="display:inline-flex;align-items:center;gap:6px;">
            <i class="fas fa-arrow-left"></i> Back
        </a>
        <div>
            <h3 style="margin:0;font-size:20px;font-weight:800;color:var(--fe-text);">Edit Block — {{ $block->title ?: ucfirst($block->type) }}</h3>
            <p style="margin:4px 0 0;font-size:12px;color:var(--fe-text-m);">{{ $templateLabel }} &rsaquo; Homepage Block</p>
        </div>
    </div>

    @if(session('success'))
        <div style="background:#dcfce7;border:1px solid #86efac;border-radius:8px;color:#166534;padding:12px 16px;margin-bottom:16px;">
            {{ session('success') }}
        </div>
    @endif
    @if($errors->any())
        <div style="background:#fee2e2;border:1px solid #fca5a5;border-radius:8px;color:#991b1b;padding:12px 16px;margin-bottom:16px;">
            <ul style="margin:0;padding-left:18px;">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="POST" action="{{ route('admin.frontend.homepage-blocks.update', $block->id) }}" enctype="multipart/form-data">
        @csrf @method('PUT')

        <div class="hb-edit-card">
            @if(isset($layouts[$block->type]))
                <div class="hb-guide">
                    <strong>{{ $layouts[$block->type] ?? $block->type }}</strong>
                    @if(isset($layoutGuides[$block->type]))
                        — {{ $layoutGuides[$block->type] }}
                    @endif
                </div>
            @endif

            <div class="hb-grid" style="margin-bottom:14px;">
                <div>
                    <label class="form-row-label" style="display:block;margin-bottom:4px;font-size:12px;font-weight:700;color:var(--fe-text-m);">Title</label>
                    <input type="text" name="title" class="form-control" value="{{ old('title', $block->title) }}" placeholder="Section title">
                </div>
                <div>
                    <label class="form-row-label" style="display:block;margin-bottom:4px;font-size:12px;font-weight:700;color:var(--fe-text-m);">Subtitle</label>
                    <input type="text" name="subtitle" class="form-control" value="{{ old('subtitle', $block->subtitle) }}" placeholder="Optional subtitle">
                </div>
                <div class="hb-grid full">
                    <label style="display:block;margin-bottom:4px;font-size:12px;font-weight:700;color:var(--fe-text-m);">Content</label>
                    <textarea name="content" class="form-control" rows="6" placeholder="Main content for this block">{{ old('content', $block->content) }}</textarea>
                </div>
                <div>
                    <label style="display:block;margin-bottom:4px;font-size:12px;font-weight:700;color:var(--fe-text-m);">Button Text</label>
                    <input type="text" name="button_text" class="form-control" value="{{ old('button_text', $block->button_text) }}" placeholder="e.g. Learn More">
                </div>
                <div>
                    <label style="display:block;margin-bottom:4px;font-size:12px;font-weight:700;color:var(--fe-text-m);">Button URL</label>
                    <input type="text" name="button_url" class="form-control" value="{{ old('button_url', $block->button_url) }}" placeholder="e.g. /admissions">
                </div>
                <div>
                    <label style="display:block;margin-bottom:4px;font-size:12px;font-weight:700;color:var(--fe-text-m);">Display Order</label>
                    <input type="number" name="order" class="form-control" value="{{ old('order', $block->order ?? 0) }}" min="0">
                </div>
                <div style="display:flex;align-items:center;gap:10px;padding-top:24px;">
                    <label style="display:flex;align-items:center;gap:8px;cursor:pointer;font-size:13px;color:var(--fe-text);">
                        <input type="checkbox" name="is_visible" value="1" @checked(old('is_visible', $block->is_visible ?? true))>
                        Visible on homepage
                    </label>
                </div>
            </div>

            {{-- Image upload --}}
            <div style="margin-bottom:14px;">
                <label style="display:block;margin-bottom:4px;font-size:12px;font-weight:700;color:var(--fe-text-m);">Image</label>
                @if($block->image_path)
                    <div style="margin-bottom:8px;">
                        <img src="{{ url(\Storage::url($block->image_path)) }}" style="max-height:80px;border-radius:6px;" alt="Current image">
                        <div style="font-size:11px;color:var(--fe-text-m);margin-top:4px;">Current image</div>
                    </div>
                @endif
                <label class="img-upload-box" style="cursor:pointer;max-width:280px;" onclick="this.querySelector('input').click()">
                    <span class="upload-icon"><i class="fas fa-cloud-arrow-up"></i></span>
                    <span class="upload-text">Upload new image</span>
                    <input type="file" name="image_path" accept="image/*" onchange="previewInBox(this)">
                </label>
            </div>

            {{-- Structured data (extra_json) --}}
            <div style="margin-bottom:14px;">
                <label style="display:block;margin-bottom:4px;font-size:12px;font-weight:700;color:var(--fe-text-m);">
                    Structured Items (JSON)
                    <span style="font-weight:400;color:var(--fe-text-m);"> — for cards, stats, tabs, routes, etc.</span>
                </label>
                <textarea name="extra_json" class="form-control hb-json" rows="8" placeholder='[{"title":"Item 1","description":"..."}]'>{{ old('extra_json', $extraJson) }}</textarea>
            </div>

            {{-- Settings JSON --}}
            <div style="margin-bottom:20px;">
                <label style="display:block;margin-bottom:4px;font-size:12px;font-weight:700;color:var(--fe-text-m);">
                    Style / Settings (JSON)
                    <span style="font-weight:400;color:var(--fe-text-m);"> — colors, alignment, padding, etc.</span>
                </label>
                <textarea name="settings_json" class="form-control hb-json" rows="5" placeholder='{"bg_color":"#fff","text_align":"left"}'>{{ old('settings_json', $settingsJson) }}</textarea>
            </div>

            <div class="save-row">
                <button type="submit" class="btn btn-save"><i class="fas fa-circle-check btn-icon"></i> Save Changes</button>
            </div>
        </div>
    </form>
</div>
@endsection
