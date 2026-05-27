@extends('tenant.sms.layouts.app')

@section('style')
@include('tenant.admin.frontend.layouts._styles')
<style>
    .edit-wrap { padding:24px; max-width:980px; }
    .edit-card { background:var(--fe-card); border:1px solid var(--fe-border); border-radius:8px; box-shadow:var(--fe-shadow-s); padding:22px; }
    .edit-title { color:var(--fe-text); font-size:22px; font-weight:800; margin:0 0 18px; }
    .add-grid { display:grid; gap:12px; grid-template-columns:repeat(2,minmax(0,1fr)); }
    .json-area { font-family:ui-monospace,SFMono-Regular,Menlo,monospace; min-height:150px; }
    @media(max-width:800px){ .add-grid{grid-template-columns:1fr} }
</style>
@endsection

@section('content')
<div class="edit-wrap">
    <a href="{{ route('admin.frontend.page-section.index', $page->slug) }}" class="btn btn-outline" style="margin-bottom:14px;"><i class="bi bi-arrow-left"></i> Back</a>
    @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
    <div class="edit-card">
        <div class="text-muted">{{ $page->title }}</div>
        <h2 class="edit-title">Edit Section</h2>
        <form method="POST" action="{{ route('admin.frontend.page-section.sections.update', [$page->slug, $block]) }}" enctype="multipart/form-data" class="js-homepage-form">
            @csrf
            @method('PUT')
            @include('tenant.admin.frontend.page-section.partials.section-form', [
                'block' => $block,
                'layouts' => $layouts,
                'layoutGuides' => $layoutGuides,
                'layoutExamples' => $layoutExamples,
                'brandColors' => $brandColors,
                'extraJson' => $extraJson,
                'settingsJson' => $settingsJson,
                'submitLabel' => 'Update Section',
            ])
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/homepage-builder.js') }}"></script>
@endpush
