@php $ev=$sections['events']??[]; $opt=$sections['options']??[]; @endphp

<div id="events-tabs">
    <div class="tabs">
        <span class="tab-item" data-tab="ev_events" onclick="showTab('events-tabs','ev_events')">Events</span>
        <span class="tab-item" data-tab="ev_options" onclick="showTab('events-tabs','ev_options')">Options</span>
    </div>

    <div id="tab-ev_events" class="tab-content">
        <form method="POST" action="{{ route('admin.frontend.page-section.save', ['events','events']) }}">
            @csrf
            <div class="card" style="margin-top:14px;"><div class="card-body">
                <div class="form-row-label"><label>Title <span class="req">*</span></label><input type="text" name="title" class="form-control" value="{{ old('title',$ev['title']??'Upcoming Events') }}" required></div>
                <div class="form-row-label"><label>Description <span class="req">*</span></label><textarea name="description" class="form-control" rows="6">{{ old('description',$ev['description']??'') }}</textarea></div>
                <div class="save-row"><button type="submit" class="btn btn-save"><i class="fas fa-circle-plus btn-icon"></i> Save</button></div>
            </div></div>
        </form>
    </div>

    <div id="tab-ev_options" class="tab-content">
        <form method="POST" action="{{ route('admin.frontend.page-section.save', ['events','options']) }}" enctype="multipart/form-data">
            @csrf
            <div class="card" style="margin-top:14px;"><div class="card-body">
                                <div style="background:rgba(99,102,241,.07);border:1px solid rgba(99,102,241,.2);border-radius:8px;padding:10px 14px;font-size:12px;color:var(--fe-text-d);margin-bottom:8px;">
                    <i class="fas fa-circle-info" style="color:#6366f1;margin-right:5px;"></i>
                    Hero banner is now managed in <a href="{{ route('admin.frontend.heroes.index') }}" style="color:var(--fe-accent);font-weight:600;">Page Heroes ↗</a>.
                </div>
<div class="form-row-label"><label>Page Title <span class="req">*</span></label><input type="text" name="page_title" class="form-control" value="{{ old('page_title',$opt['page_title']??'Events') }}"></div>
                <div class="form-row-label"><label>Meta Keyword</label><input type="text" name="meta_keyword" class="form-control" value="{{ old('meta_keyword',$opt['meta_keyword']??'') }}"></div>
                <div class="form-row-label"><label>Meta Description</label><textarea name="meta_description" class="form-control" rows="3">{{ old('meta_description',$opt['meta_description']??'') }}</textarea></div>
                <div class="save-row"><button type="submit" class="btn btn-save"><i class="fas fa-circle-plus btn-icon"></i> Save</button></div>
            </div></div>
        </form>
    </div>
</div>
<script>document.addEventListener('DOMContentLoaded',()=>showTab('events-tabs','ev_events'));</script>
@include('tenant.admin.frontend.page-section.pages._preview_script')
