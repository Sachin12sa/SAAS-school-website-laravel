@extends('tenant.sms.layouts.app')
@section('content')
@php $edit = $editRecord; @endphp
<main class="app-main">
    <div class="app-content-header"><div class="container-fluid"><div class="row align-items-center py-1">
        <div class="col">
            <h4 class="mb-0 fw-semibold"><i class="bi bi-card-heading me-2 text-primary"></i>Admit Card Builder</h4>
            <small class="text-muted">Design your school's exam admit card, then print one per student.</small>
        </div>
        <div class="col-auto">
            <a href="{{ route('admin.report-card.admit-card.generate') }}" class="btn btn-success btn-sm"><i class="bi bi-printer me-1"></i>Generate &amp; Print</a>
        </div>
    </div></div></div>

    <div class="app-content"><div class="container-fluid">
        @include('tenant.sms.admin.finance._alerts')

        {{-- ══ BUILT-IN PREMIUM TEMPLATES — one-click to use ══ --}}
        @unless($edit)
        <div class="card border-0 shadow-sm rounded-3 mb-3">
            <div class="card-header bg-white border-0 d-flex align-items-center justify-content-between">
                <h6 class="mb-0 fw-bold"><i class="bi bi-stars text-warning me-1"></i>Ready-to-Use Templates</h6>
                <small class="text-muted">Pick one, then customize — or build your own below</small>
            </div>
            <div class="card-body">
                <div class="row g-2">
                    @foreach($builtIns as $key => $preset)
                    <div class="col-md-4 col-lg-2-4" style="flex:0 0 20%;max-width:20%">
                        <div class="border rounded-3 p-2 h-100 d-flex flex-column" style="border-top:4px solid {{ $preset['accent'] }}!important">
                            {{-- mini preview --}}
                            <div style="background:#f8fafc;border:1px solid #eef2f7;border-radius:6px;padding:6px;margin-bottom:8px">
                                <div style="height:6px;background:{{ $preset['accent'] }};border-radius:2px;width:60%;margin:0 auto 4px"></div>
                                <div style="display:flex;gap:4px">
                                    <div style="flex:1">
                                        <div style="height:3px;background:#cbd5e1;border-radius:2px;margin-bottom:2px"></div>
                                        <div style="height:3px;background:#e2e8f0;border-radius:2px;width:80%;margin-bottom:2px"></div>
                                        <div style="height:3px;background:#e2e8f0;border-radius:2px;width:70%"></div>
                                    </div>
                                    <div style="width:16px;height:16px;background:#e2e8f0;border-radius:{{ $key==='elegant'?'50%':'2px' }}"></div>
                                </div>
                                <div style="height:3px;background:{{ $preset['accent'] }};opacity:.4;border-radius:2px;margin-top:4px"></div>
                            </div>
                            <div class="fw-semibold small">{{ $preset['name'] }}</div>
                            <div class="text-muted" style="font-size:.7rem;line-height:1.25;flex:1">{{ $preset['desc'] }}</div>
                            <a href="{{ route('admin.report-card.admit-card.use', $key) }}" class="btn btn-sm w-100 mt-2 text-white" style="background:{{ $preset['accent'] }}">
                                <i class="bi bi-magic me-1"></i>Use this
                            </a>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>
        @endunless

        <div class="row g-3">
            {{-- ── Builder form ── --}}
            <div class="col-lg-7">
                <div class="card border-0 shadow-sm rounded-3">
                    <div class="card-header bg-primary bg-opacity-10 border-0">
                        <h6 class="mb-0 fw-bold text-primary">{{ $edit ? 'Edit Template' : 'New Template' }}</h6>
                    </div>
                    <div class="card-body">
                        <form action="{{ route('admin.report-card.admit-card.store') }}" method="POST" enctype="multipart/form-data">
                            @csrf
                            @if($edit)<input type="hidden" name="id" value="{{ $edit->id }}">@endif

                            <div class="row g-2 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">Template Name <span class="text-danger">*</span></label>
                                    <input type="text" name="name" class="form-control" value="{{ $edit->name ?? '' }}" placeholder="e.g. Terminal Exam Admit Card" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold small">Visual Style</label>
                                    <select name="style" class="form-select">
                                        @foreach(['classic'=>'Classic Bordered','modern'=>'Modern Accent','elegant'=>'Elegant Gradient','official'=>'Board (Official)','compact'=>'Compact'] as $v=>$l)
                                            <option value="{{ $v }}" @selected(($edit->style ?? 'classic')===$v)>{{ $l }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label fw-semibold small">Accent</label>
                                    <input type="color" name="accent_color" class="form-control form-control-color w-100" value="{{ $edit->accent_color ?? '#0f172a' }}">
                                </div>
                            </div>

                            <div class="row g-2 mb-3">
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold small">Page Layout</label>
                                    <select name="page_layout" class="form-select form-select-sm">
                                        <option value="a4_portrait" @selected(($edit->page_layout ?? '')==='a4_portrait')>A4 Portrait</option>
                                        <option value="a4_landscape" @selected(($edit->page_layout ?? '')==='a4_landscape')>A4 Landscape</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold small">Cards / Page</label>
                                    <select name="cards_per_page" class="form-select form-select-sm">
                                        @foreach([1,2,4] as $n)<option value="{{ $n }}" @selected(($edit->cards_per_page ?? 2)==$n)>{{ $n }} per page</option>@endforeach
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold small">Signature Label</label>
                                    <input type="text" name="signature_label" class="form-control form-control-sm" value="{{ $edit->signature_label ?? 'Exam Controller' }}">
                                </div>
                            </div>

                            <div class="row g-2 mb-3">
                                @foreach(['top_space'=>'Top','bottom_space'=>'Bottom','left_space'=>'Left','right_space'=>'Right'] as $k=>$lbl)
                                <div class="col-3">
                                    <label class="form-label fw-semibold small">{{ $lbl }} (px)</label>
                                    <input type="number" name="{{ $k }}" class="form-control form-control-sm" value="{{ $edit->$k ?? 24 }}" min="0" max="200">
                                </div>
                                @endforeach
                            </div>

                            <hr>
                            <div class="row g-2 mb-3">
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold small">Photo Style</label>
                                    <select name="photo_style" class="form-select form-select-sm">
                                        @foreach(['square'=>'Square','rounded'=>'Rounded','circle'=>'Circle'] as $v=>$l)<option value="{{ $v }}" @selected(($edit->photo_style ?? 'square')===$v)>{{ $l }}</option>@endforeach
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold small">Photo Size (px)</label>
                                    <input type="number" name="photo_size" class="form-control form-control-sm" value="{{ $edit->photo_size ?? 90 }}" min="40" max="200">
                                </div>
                            </div>

                            <label class="form-label fw-semibold small">Show on card</label>
                            <div class="d-flex flex-wrap gap-3 mb-3">
                                @php $flags = ['show_photo'=>'Photo','show_roll_no'=>'Roll No','show_symbol_no'=>'Symbol/Adm No','show_section'=>'Section','show_room'=>'Exam Room','show_schedule'=>'Exam Schedule']; @endphp
                                @foreach($flags as $f=>$lbl)
                                <div class="form-check">
                                    <input type="checkbox" name="{{ $f }}" value="1" class="form-check-input" id="f_{{ $f }}" {{ ($edit ? $edit->$f : true) ? 'checked' : '' }}>
                                    <label class="form-check-label small" for="f_{{ $f }}">{{ $lbl }}</label>
                                </div>
                                @endforeach
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold small">Header (HTML) — use {{ '{{school_name}}' }}, {{ '{{school_address}}' }}</label>
                                <textarea name="header_content" class="form-control font-monospace" rows="2">{{ $edit->header_content ?? $defaultHeader }}</textarea>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-semibold small">Instructions (one per line)</label>
                                <textarea name="instructions" class="form-control" rows="4">{{ $edit->instructions ?? $defaultInstructions }}</textarea>
                            </div>

                            <div class="row g-2 mb-3">
                                <div class="col-md-4"><label class="form-label fw-semibold small">Logo</label><input type="file" name="logo_image" class="form-control form-control-sm" accept="image/*"></div>
                                <div class="col-md-4"><label class="form-label fw-semibold small">Signature</label><input type="file" name="signature_image" class="form-control form-control-sm" accept="image/*"></div>
                                <div class="col-md-4"><label class="form-label fw-semibold small">Background (watermark)</label><input type="file" name="background_image" class="form-control form-control-sm" accept="image/*"></div>
                            </div>

                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-primary px-4"><i class="bi bi-save me-1"></i>{{ $edit ? 'Update' : 'Create' }} Template</button>
                                @if($edit)<a href="{{ route('admin.report-card.admit-card.index') }}" class="btn btn-light border">Cancel</a>@endif
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            {{-- ── Existing templates ── --}}
            <div class="col-lg-5">
                <div class="card border-0 shadow-sm rounded-3">
                    <div class="card-header bg-white border-0"><h6 class="mb-0 fw-bold">Saved Templates ({{ $templates->count() }})</h6></div>
                    <div class="card-body p-0">
                        <div class="list-group list-group-flush">
                            @forelse($templates as $tpl)
                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="fw-semibold">{{ $tpl->name }}</div>
                                    <small class="text-muted">{{ str_replace('_',' ',$tpl->page_layout) }} · {{ $tpl->cards_per_page }}/page</small>
                                </div>
                                <div class="d-flex gap-1">
                                    <a href="{{ route('admin.report-card.admit-card.index', ['edit'=>$tpl->id]) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                                    <a href="{{ route('admin.report-card.admit-card.generate', ['template_id'=>$tpl->id]) }}" class="btn btn-sm btn-outline-success" title="Print"><i class="bi bi-printer"></i></a>
                                    <form action="{{ route('admin.report-card.admit-card.destroy', $tpl->id) }}" method="POST" onsubmit="return confirm('Delete this template?')">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                    </form>
                                </div>
                            </div>
                            @empty
                            <div class="text-center text-muted py-4"><i class="bi bi-card-heading fs-3 d-block mb-2 opacity-50"></i>No templates yet. Create one to get started.</div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div></div>
</main>
@endsection
