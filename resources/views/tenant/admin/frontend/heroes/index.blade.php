@extends('tenant.sms.layouts.app')
@section('style')
@include('tenant.admin.frontend.layouts._styles')
@endsection
@section('title', 'Page Heroes')

@section('content')
<div class="page-wrap">
    <div class="page-header">
        <span class="page-title">
            <i class="fas fa-images" style="color:var(--red);margin-right:6px;"></i>Page Heroes
        </span>
        <p style="font-size:12px;color:var(--fe-text-d);margin-top:4px;">
            Control the hero/banner section for every page on your public website.
        </p>
    </div>

    @if(session('success'))
        <div class="alert-success">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="alert-danger" style="background:var(--fe-danger-s);color:var(--fe-danger);padding:12px 16px;border-radius:10px;margin-bottom:14px;">{{ $errors->first() }}</div>
    @endif

    {{-- ── Hero Slides — the home page hero carousel ────────────────────── --}}
    @php $hsGrid = 'display:grid;grid-template-columns:1fr 1fr;gap:12px;'; @endphp
    <div class="card" style="margin-top:14px;">
        <div class="card-body">
            <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:10px;">
                <div>
                    <h3 style="margin:0;font-size:16px;font-weight:800;color:var(--fe-text);"><i class="fas fa-images" style="color:var(--fe-warning);margin-right:6px;"></i>Hero Slides</h3>
                    <p style="margin:4px 0 0;font-size:12px;color:var(--fe-text-d);">
                        @if($template === 'template_2')
                            Template 2 opens with a single immersive hero — edit it in the “Home” row below.
                        @else
                            The home page hero. Add 1–5 slides; with 2 or more they auto-rotate as a carousel. Only slides you add appear.
                        @endif
                    </p>
                </div>
                <span style="padding:4px 11px;border-radius:20px;font-size:11px;font-weight:700;background:var(--fe-warning-s);color:var(--fe-warning);">{{ $template === 'template_2' ? 'Single hero' : $sliders->count().' slide'.($sliders->count() === 1 ? '' : 's') }}</span>
            </div>

            @if($template === 'template_2')
                <p style="font-size:12px;color:var(--fe-text-d);margin:0;">Template 2’s homepage uses one cinematic Aurora hero rather than a slider. Edit its heading, scene, and motion from the <strong>Home</strong> hero in the list below.</p>
            @else
                @forelse($sliders as $slide)
                    <form method="POST" action="{{ route('admin.frontend.sliders.update', $slide) }}" enctype="multipart/form-data" style="border:1px solid var(--fe-border);border-radius:10px;padding:14px;margin-bottom:10px;">
                        @csrf @method('PUT')
                        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
                            <strong style="color:var(--fe-text);">Slide {{ $loop->iteration }}</strong>
                            <span style="font-size:12px;color:var(--fe-text-d);">order {{ $slide->sort_order }}</span>
                        </div>
                        <div class="form-row-label"><label>Heading</label><input class="form-control" name="title" value="{{ $slide->title }}" placeholder="Welcome to our school"></div>
                        <div class="form-row-label"><label>Description</label><textarea class="form-control" name="description" rows="2" placeholder="Short supporting line">{{ $slide->description }}</textarea></div>
                        <div style="{{ $hsGrid }}">
                            <div class="form-row-label"><label>Button 1 Text</label><input class="form-control" name="btn_text_1" value="{{ $slide->btn_text_1 }}" placeholder="Apply Now"></div>
                            <div class="form-row-label"><label>Button 1 URL</label><input class="form-control" name="btn_url_1" value="{{ $slide->btn_url_1 }}" placeholder="/admissions"></div>
                            <div class="form-row-label"><label>Button 2 Text</label><input class="form-control" name="btn_text_2" value="{{ $slide->btn_text_2 }}" placeholder="Learn More"></div>
                            <div class="form-row-label"><label>Button 2 URL</label><input class="form-control" name="btn_url_2" value="{{ $slide->btn_url_2 }}" placeholder="/about"></div>
                            <div class="form-row-label"><label>Text Position</label><select class="form-control" name="position"><option value="left" @selected($slide->position === 'left')>Left</option><option value="right" @selected($slide->position === 'right')>Right</option></select></div>
                            <div class="form-row-label"><label>Background Photo (optional)</label><input class="form-control" type="file" name="photo" accept="image/*" data-optimize-image>
                                @if($slide->photo)<div style="margin-top:6px;"><img src="{{ url('storage/'.$slide->photo) }}" style="max-height:46px;border-radius:5px;"></div>@endif
                            </div>
                        </div>
                        <button class="btn btn-save" type="submit" style="margin-top:6px;"><i class="fas fa-circle-check btn-icon"></i> Save Slide</button>
                    </form>
                    <form method="POST" action="{{ route('admin.frontend.sliders.destroy', $slide) }}" onsubmit="return confirm('Delete this hero slide?')" style="margin:-4px 0 16px;">
                        @csrf @method('DELETE')
                        <button class="btn btn-outline" type="submit"><i class="fas fa-trash"></i> Delete Slide</button>
                    </form>
                @empty
                    <p style="font-size:12px;color:var(--fe-text-d);margin-bottom:12px;">No hero slides yet. Add your first slide below — it becomes the top of your homepage.</p>
                @endforelse

                <div style="border:1px dashed var(--fe-border);border-radius:10px;padding:14px;">
                    <strong style="color:var(--fe-text);display:block;margin-bottom:10px;"><i class="fas fa-plus-circle"></i> Add a hero slide</strong>
                    <form method="POST" action="{{ route('admin.frontend.sliders.store') }}" enctype="multipart/form-data">
                        @csrf
                        <div class="form-row-label"><label>Heading</label><input class="form-control" name="title" placeholder="Admissions open for the new year"></div>
                        <div class="form-row-label"><label>Description</label><textarea class="form-control" name="description" rows="2" placeholder="Short supporting line"></textarea></div>
                        <div style="{{ $hsGrid }}">
                            <div class="form-row-label"><label>Button 1 Text</label><input class="form-control" name="btn_text_1" placeholder="Apply Now"></div>
                            <div class="form-row-label"><label>Button 1 URL</label><input class="form-control" name="btn_url_1" placeholder="/admissions"></div>
                            <div class="form-row-label"><label>Button 2 Text</label><input class="form-control" name="btn_text_2" placeholder="Learn More"></div>
                            <div class="form-row-label"><label>Button 2 URL</label><input class="form-control" name="btn_url_2" placeholder="/about"></div>
                            <div class="form-row-label"><label>Text Position</label><select class="form-control" name="position"><option value="left">Left</option><option value="right">Right</option></select></div>
                            <div class="form-row-label"><label>Background Photo (optional)</label><input class="form-control" type="file" name="photo" accept="image/*" data-optimize-image></div>
                        </div>
                        <button class="btn btn-save" type="submit" style="margin-top:6px;"><i class="fas fa-plus-circle btn-icon"></i> Add Slide</button>
                    </form>
                </div>
            @endif
        </div>
    </div>

    <div class="card" style="margin-top:14px;">
        <div class="card-body" style="padding:0;">
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width:44px;">SI</th>
                        <th>Page</th>
                        <th>Heading</th>
                        <th style="width:90px;">Status</th>
                        <th style="width:80px;">Action</th>
                    </tr>
                </thead>
                <tbody>
                @foreach($heroes as $i => $hero)
                    <tr>
                        <td>{{ $i + 1 }}</td>
                        <td>
                            <div style="font-weight:600;color:var(--fe-text);">{{ $hero->page_label }}</div>
                            <div style="font-size:11px;color:var(--fe-text-d);">slug: {{ $hero->page_slug }}</div>
                        </td>
                        <td style="max-width:260px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                            {{ $hero->heading ?: '—' }}
                        </td>
                        <td>
                            <span style="display:inline-block;padding:2px 10px;border-radius:20px;font-size:11px;font-weight:600;
                                {{ $hero->is_active ? 'background:rgba(16,185,129,.12);color:#10b981' : 'background:rgba(239,68,68,.10);color:#ef4444' }}">
                                {{ $hero->is_active ? 'Active' : 'Hidden' }}
                            </span>
                        </td>
                        <td>
                            <a href="{{ route('admin.frontend.heroes.edit', $hero) }}"
                               class="btn-icon-sm btn-edit" title="Edit">
                                <i class="fas fa-pen"></i>
                            </a>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
