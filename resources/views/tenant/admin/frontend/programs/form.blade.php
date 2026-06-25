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
    .cover-prev{width:90px;height:90px;border-radius:10px;object-fit:cover;border:1px solid var(--fe-border)}
    .section-row{border:1px solid var(--fe-border);border-radius:14px;padding:16px;background:var(--fe-input-bg);margin-top:14px}
    .section-row-head{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:14px}
    .section-row-title{font-size:13px;font-weight:800;color:var(--fe-text)}
    .section-remove{border:1px solid var(--fe-danger);background:var(--fe-danger-s);color:var(--fe-danger);border-radius:9px;padding:8px 11px;font-weight:700;cursor:pointer}
    .section-add{border:1px solid var(--fe-primary);background:var(--fe-primary-s);color:var(--fe-primary);border-radius:10px;padding:10px 14px;font-weight:800;cursor:pointer}
</style>
@endsection
@section('title', $program->exists ? 'Edit Program' : 'Add Program')

@section('content')
@php
    $editing = $program->exists;
    $content = $program->content ?? [];
    $structureText = collect($content['academic_structure'] ?? [])->map(fn ($row) => ($row['title'] ?? '').' | '.($row['description'] ?? ''))->implode("\n");
    $timetableText = collect($content['timetable'] ?? [])->map(fn ($row) => ($row['session'] ?? '').' | '.($row['focus'] ?? ''))->implode("\n");
    $customSections = collect(old('sections', $content['custom_sections'] ?? []))->values();
    $sectionTabs = \App\Models\CmsProgram::TABS;
    // Co-curricular items: normalise legacy string lists into {title,description,image} cards.
    $coItems = collect($content['co_curricular_activities'] ?? [])
        ->map(fn ($a) => is_array($a) ? $a : ['title' => $a, 'description' => '', 'image' => null])
        ->values();
@endphp
<div class="page-wrap">
    <div class="page-header">
        <span class="page-title"><i class="fas fa-graduation-cap" style="color:var(--red);margin-right:6px;"></i>{{ $editing ? 'Edit Program' : 'Add Program' }}</span>
    </div>

    @if($errors->any())
        <div class="alert-danger" style="background:var(--fe-danger-s);color:var(--fe-danger);padding:12px 16px;border-radius:10px;margin-bottom:14px;">
            <strong>Please fix:</strong>
            <ul style="margin:6px 0 0 18px;">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="POST" enctype="multipart/form-data"
          action="{{ $editing ? route('admin.frontend.programs.update', $program->id) : route('admin.frontend.programs.store') }}">
        @csrf
        @if($editing) @method('PUT') @endif

        <div class="prog-card">
            <h3>Program Details</h3>
            <div class="prog-grid">
                <div class="form-row-label">
                    <label>Program Name <span class="req">*</span></label>
                    <input type="text" name="name" class="form-control" value="{{ old('name', $program->name) }}" placeholder="e.g. Primary Level" required>
                </div>
                <div class="form-row-label">
                    <label>Level Group <span class="req">*</span></label>
                    <select name="level_group" class="form-control">
                        <option value="school"  {{ old('level_group', $program->level_group) === 'school' ? 'selected' : '' }}>School Level</option>
                        <option value="college" {{ old('level_group', $program->level_group) === 'college' ? 'selected' : '' }}>College Level</option>
                    </select>
                </div>
                <div class="form-row-label">
                    <label>Badge</label>
                    <input type="text" name="badge" class="form-control" value="{{ old('badge', $program->badge) }}" placeholder="e.g. Grades 1-5">
                </div>
                <div class="form-row-label">
                    <label>URL Slug</label>
                    <input type="text" name="slug" class="form-control" value="{{ old('slug', $program->slug) }}" placeholder="auto from name">
                </div>
            </div>
            <div class="form-row-label">
                <label>Summary <span style="color:var(--fe-text-d);font-weight:400;">(shown on the program card)</span></label>
                <textarea name="summary" class="form-control" rows="2" placeholder="A short description of this program.">{{ old('summary', $program->summary) }}</textarea>
            </div>
            <div class="prog-grid">
                <div class="form-row-label">
                    <label>Cover Image</label>
                    <input type="file" name="cover_image" class="form-control" accept="image/*">
                    @if($program->coverUrl())<img src="{{ $program->coverUrl() }}" class="cover-prev" style="margin-top:8px;" alt="cover">@endif
                </div>
                <div class="form-row-label">
                    <label>Accent Color</label>
                    <input type="text" name="accent_color" class="form-control" value="{{ old('accent_color', $program->accent_color) }}" placeholder="#8B1538">
                </div>
            </div>
        </div>

        <div class="prog-card">
            <h3>Welcome &amp; Academics Content</h3>
            <div class="form-row-label">
                <label>Welcome Intro</label>
                <textarea name="welcome_intro" class="form-control" rows="3" placeholder="Overview shown on the program's Welcome page.">{{ old('welcome_intro', $program->welcome_intro) }}</textarea>
            </div>
            <div class="form-row-label">
                <label>Program Highlights <span style="color:var(--fe-text-d);font-weight:400;">(one per line)</span></label>
                <textarea name="feature_cards" class="form-control" rows="4" placeholder="Caring Guidance&#10;Strong Foundation&#10;Practical Learning">{{ old('feature_cards', implode("\n", $content['feature_cards'] ?? [])) }}</textarea>
            </div>
            <div class="form-row-label">
                <label>Academics Intro</label>
                <textarea name="academics_intro" class="form-control" rows="3" placeholder="Overview shown on the Academics tab.">{{ old('academics_intro', $content['academics_intro'] ?? '') }}</textarea>
            </div>
            <div class="form-row-label">
                <label>Academic Structure <span style="color:var(--fe-text-d);font-weight:400;">(one per line: Title | Description)</span></label>
                <textarea name="academic_structure" class="form-control" rows="5" placeholder="Core Curriculum | Structured subject teaching aligned to the level.&#10;Guided Practice | Daily practice with teacher support.">{{ old('academic_structure', $structureText) }}</textarea>
            </div>
            <div class="form-row-label">
                <label>Period Timetable <span style="color:var(--fe-text-d);font-weight:400;">(one per line: Session | Focus)</span></label>
                <textarea name="timetable" class="form-control" rows="5" placeholder="Morning Assembly | Reflection and announcements&#10;Period 1 | Structured learning">{{ old('timetable', $timetableText) }}</textarea>
            </div>
            <div class="form-row-label">
                <label>Subjects <span style="color:var(--fe-text-d);font-weight:400;">(one per line)</span></label>
                <textarea name="subjects" class="form-control" rows="5" placeholder="English&#10;Mathematics&#10;Science">{{ old('subjects', implode("\n", $content['subjects'] ?? [])) }}</textarea>
            </div>
        </div>

        <div class="prog-card">
            <h3>Co-Curricular Content</h3>
            <div class="form-row-label">
                <label>Co-Curricular Intro</label>
                <textarea name="co_curricular_intro" class="form-control" rows="3" placeholder="Overview shown on the Co-Curricular tab.">{{ old('co_curricular_intro', $content['co_curricular_intro'] ?? '') }}</textarea>
            </div>
            <div class="form-row-label">
                <label>Activities <span style="color:var(--fe-text-d);font-weight:400;">(each is a card with its own image — add, edit, or remove)</span></label>
                <div id="cocur-builder">
                    @foreach($coItems as $index => $item)
                        <div class="section-row" data-cocur-row>
                            <div class="section-row-head">
                                <span class="section-row-title">Activity {{ $index + 1 }}</span>
                                <button type="button" class="section-remove" data-remove-cocur><i class="fas fa-trash"></i> Remove</button>
                            </div>
                            <div class="prog-grid">
                                <div class="form-row-label">
                                    <label>Title</label>
                                    <input type="text" name="cocur[{{ $index }}][title]" class="form-control" value="{{ $item['title'] ?? '' }}" placeholder="e.g. Sports">
                                </div>
                                <div class="form-row-label">
                                    <label>Short Description</label>
                                    <input type="text" name="cocur[{{ $index }}][description]" class="form-control" value="{{ $item['description'] ?? '' }}" placeholder="Optional one-line description">
                                </div>
                            </div>
                            <div class="form-row-label">
                                <label>Image</label>
                                <input type="hidden" name="cocur[{{ $index }}][existing_image]" value="{{ $item['image'] ?? '' }}">
                                <input type="file" name="cocur[{{ $index }}][image]" class="form-control" accept="image/*" data-optimize-image>
                                @if(!empty($item['image']))
                                    <img src="{{ url('storage/'.$item['image']) }}" class="cover-prev" style="margin-top:8px;" alt="{{ $item['title'] ?? '' }}">
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
                <button type="button" class="section-add" data-add-cocur style="margin-top:10px;"><i class="fas fa-plus"></i> Add Activity</button>
            </div>
            <div class="prog-grid">
                <div class="form-row-label">
                    <label>Sports <span style="color:var(--fe-text-d);font-weight:400;">(one per line)</span></label>
                    <textarea name="sports" class="form-control" rows="5" placeholder="Football&#10;Basketball&#10;Athletics">{{ old('sports', implode("\n", $content['sports'] ?? [])) }}</textarea>
                </div>
                <div class="form-row-label">
                    <label>Music <span style="color:var(--fe-text-d);font-weight:400;">(one per line)</span></label>
                    <textarea name="music" class="form-control" rows="5" placeholder="Vocal Music&#10;Instrumental Practice&#10;School Performances">{{ old('music', implode("\n", $content['music'] ?? [])) }}</textarea>
                </div>
            </div>
        </div>

        <div class="prog-card">
            <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:10px;">
                <div>
                    <h3 style="margin-bottom:4px;">Custom Page Sections</h3>
                    <div style="color:var(--fe-text-d);font-size:13px;">Add extra editable sections to any program tab and switch each section visible or hidden.</div>
                </div>
                <button type="button" class="section-add" data-add-program-section><i class="fas fa-plus"></i> Add Section</button>
            </div>

            <div id="program-section-builder">
                @foreach($customSections as $index => $section)
                    <div class="section-row" data-section-row>
                        <div class="section-row-head">
                            <span class="section-row-title">Section {{ $index + 1 }}</span>
                            <button type="button" class="section-remove" data-remove-section><i class="fas fa-trash"></i> Remove</button>
                        </div>
                        <div class="prog-grid">
                            <div class="form-row-label">
                                <label>Show On Tab</label>
                                <select name="sections[{{ $index }}][tab]" class="form-control">
                                    @foreach($sectionTabs as $key => $label)
                                        <option value="{{ $key }}" {{ ($section['tab'] ?? 'welcome') === $key ? 'selected' : '' }}>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-row-label">
                                <label>Sort Order</label>
                                <input type="number" name="sections[{{ $index }}][sort_order]" class="form-control" value="{{ $section['sort_order'] ?? ($index + 1) }}" min="0">
                            </div>
                        </div>
                        <div class="prog-grid">
                            <div class="form-row-label">
                                <label>Section Title</label>
                                <input type="text" name="sections[{{ $index }}][title]" class="form-control" value="{{ $section['title'] ?? '' }}" placeholder="e.g. Student Support">
                            </div>
                            <div class="form-row-label">
                                <label>Small Label</label>
                                <input type="text" name="sections[{{ $index }}][subtitle]" class="form-control" value="{{ $section['subtitle'] ?? '' }}" placeholder="e.g. Guidance">
                            </div>
                        </div>
                        <div class="form-row-label">
                            <label>Section Content</label>
                            <textarea name="sections[{{ $index }}][content]" class="form-control" rows="4" placeholder="Write the section content shown on the public program page.">{{ $section['content'] ?? '' }}</textarea>
                        </div>
                        <div class="prog-grid">
                            <div class="form-row-label">
                                <label>Button Text</label>
                                <input type="text" name="sections[{{ $index }}][button_text]" class="form-control" value="{{ $section['button_text'] ?? '' }}" placeholder="Optional">
                            </div>
                            <div class="form-row-label">
                                <label>Button URL</label>
                                <input type="text" name="sections[{{ $index }}][button_url]" class="form-control" value="{{ $section['button_url'] ?? '' }}" placeholder="/admissions">
                            </div>
                        </div>
                        <label class="prog-check" style="margin-top:10px;">
                            <input type="hidden" name="sections[{{ $index }}][is_visible]" value="0">
                            <input type="checkbox" name="sections[{{ $index }}][is_visible]" value="1" {{ ($section['is_visible'] ?? true) ? 'checked' : '' }}>
                            <span><strong>Visible</strong><br><span style="font-size:12px;color:var(--fe-text-d);">Uncheck to keep this section saved but hidden from the website.</span></span>
                        </label>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="prog-card">
            <h3>Visibility</h3>
            <div class="prog-grid">
                <label class="prog-check">
                    <input type="checkbox" name="is_published" value="1" {{ old('is_published', $program->is_published ?? true) ? 'checked' : '' }}>
                    <span><strong>Published</strong><br><span style="font-size:12px;color:var(--fe-text-d);">Show this program on the public website.</span></span>
                </label>
                <label class="prog-check">
                    <input type="checkbox" name="show_on_home" value="1" {{ old('show_on_home', $program->show_on_home ?? true) ? 'checked' : '' }}>
                    <span><strong>Show on Home</strong><br><span style="font-size:12px;color:var(--fe-text-d);">Include in the home-page programs section.</span></span>
                </label>
            </div>
        </div>

        <div style="display:flex;gap:10px;">
            <button type="submit" class="btn" style="background:var(--red,#ef233c);color:#fff;border-radius:10px;padding:11px 22px;font-weight:700;border:none;cursor:pointer;">
                <i class="fas fa-check"></i> {{ $editing ? 'Update Program' : 'Create Program' }}
            </button>
            <a href="{{ route('admin.frontend.programs.index') }}" class="btn" style="border:1px solid var(--fe-border);border-radius:10px;padding:11px 22px;font-weight:600;text-decoration:none;color:var(--fe-text);">Cancel</a>
        </div>
    </form>
</div>

<template id="program-section-template">
    <div class="section-row" data-section-row>
        <div class="section-row-head">
            <span class="section-row-title">New Section</span>
            <button type="button" class="section-remove" data-remove-section><i class="fas fa-trash"></i> Remove</button>
        </div>
        <div class="prog-grid">
            <div class="form-row-label">
                <label>Show On Tab</label>
                <select name="sections[__INDEX__][tab]" class="form-control">
                    @foreach($sectionTabs as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-row-label">
                <label>Sort Order</label>
                <input type="number" name="sections[__INDEX__][sort_order]" class="form-control" value="99" min="0">
            </div>
        </div>
        <div class="prog-grid">
            <div class="form-row-label">
                <label>Section Title</label>
                <input type="text" name="sections[__INDEX__][title]" class="form-control" placeholder="e.g. Student Support">
            </div>
            <div class="form-row-label">
                <label>Small Label</label>
                <input type="text" name="sections[__INDEX__][subtitle]" class="form-control" placeholder="e.g. Guidance">
            </div>
        </div>
        <div class="form-row-label">
            <label>Section Content</label>
            <textarea name="sections[__INDEX__][content]" class="form-control" rows="4" placeholder="Write the section content shown on the public program page."></textarea>
        </div>
        <div class="prog-grid">
            <div class="form-row-label">
                <label>Button Text</label>
                <input type="text" name="sections[__INDEX__][button_text]" class="form-control" placeholder="Optional">
            </div>
            <div class="form-row-label">
                <label>Button URL</label>
                <input type="text" name="sections[__INDEX__][button_url]" class="form-control" placeholder="/admissions">
            </div>
        </div>
        <label class="prog-check" style="margin-top:10px;">
            <input type="hidden" name="sections[__INDEX__][is_visible]" value="0">
            <input type="checkbox" name="sections[__INDEX__][is_visible]" value="1" checked>
            <span><strong>Visible</strong><br><span style="font-size:12px;color:var(--fe-text-d);">Uncheck to keep this section saved but hidden from the website.</span></span>
        </label>
    </div>
</template>

<template id="cocur-template">
    <div class="section-row" data-cocur-row>
        <div class="section-row-head">
            <span class="section-row-title">New Activity</span>
            <button type="button" class="section-remove" data-remove-cocur><i class="fas fa-trash"></i> Remove</button>
        </div>
        <div class="prog-grid">
            <div class="form-row-label">
                <label>Title</label>
                <input type="text" name="cocur[__INDEX__][title]" class="form-control" placeholder="e.g. Sports">
            </div>
            <div class="form-row-label">
                <label>Short Description</label>
                <input type="text" name="cocur[__INDEX__][description]" class="form-control" placeholder="Optional one-line description">
            </div>
        </div>
        <div class="form-row-label">
            <label>Image</label>
            <input type="hidden" name="cocur[__INDEX__][existing_image]" value="">
            <input type="file" name="cocur[__INDEX__][image]" class="form-control" accept="image/*" data-optimize-image>
        </div>
    </div>
</template>
@endsection

@section('script')
<script>
document.addEventListener('DOMContentLoaded', function () {
    function repeatable(holderId, templateId, addSelector, rowSelector, removeSelector) {
        const holder = document.getElementById(holderId);
        if (!holder) return;

        function bindRemove(row) {
            const button = row.querySelector(removeSelector);
            if (button) button.addEventListener('click', function () { row.remove(); });
        }

        holder.querySelectorAll(rowSelector).forEach(bindRemove);

        const template = document.getElementById(templateId);
        const addButton = document.querySelector(addSelector);
        if (!template || !addButton) return;
        let nextIndex = holder.querySelectorAll(rowSelector).length;

        addButton.addEventListener('click', function () {
            const html = template.innerHTML.replaceAll('__INDEX__', String(nextIndex++));
            const wrap = document.createElement('div');
            wrap.innerHTML = html.trim();
            const row = wrap.firstElementChild;
            holder.appendChild(row);
            bindRemove(row);
        });
    }

    repeatable('program-section-builder', 'program-section-template', '[data-add-program-section]', '[data-section-row]', '[data-remove-section]');
    repeatable('cocur-builder', 'cocur-template', '[data-add-cocur]', '[data-cocur-row]', '[data-remove-cocur]');
});
</script>
@endsection
