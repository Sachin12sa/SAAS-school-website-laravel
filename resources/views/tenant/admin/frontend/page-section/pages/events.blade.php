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
                <div class="form-row-label"><label>Page Title <span class="req">*</span></label><input type="text" name="page_title" class="form-control" value="{{ old('page_title',$opt['page_title']??'Events') }}"></div>
                <div class="form-row-label">
                    <label>Banner Photo <span class="req">*</span></label>
                    <div>
                        @if(!empty($opt['banner_photo']))<img src="{{ asset('storage/'.$opt['banner_photo']) }}" style="max-height:70px;margin-bottom:8px;width:100%;max-width:380px;object-fit:cover;">@endif
                        <label class="img-upload-box" style="cursor:pointer;max-width:380px;height:90px;" onclick="this.querySelector('input').click()"><span class="upload-icon"><i class="fas fa-cloud-arrow-up"></i></span><span class="upload-text">Upload banner</span><input type="file" name="banner_photo" accept="image/*" onchange="previewInBox(this)"></label>
                    </div>
                </div>
                <div class="form-row-label"><label>Meta Keyword</label><input type="text" name="meta_keyword" class="form-control" value="{{ old('meta_keyword',$opt['meta_keyword']??'') }}"></div>
                <div class="form-row-label"><label>Meta Description</label><textarea name="meta_description" class="form-control" rows="3">{{ old('meta_description',$opt['meta_description']??'') }}</textarea></div>
                <div class="save-row"><button type="submit" class="btn btn-save"><i class="fas fa-circle-plus btn-icon"></i> Save</button></div>
            </div></div>
        </form>
    </div>
</div>
<script>document.addEventListener('DOMContentLoaded',()=>showTab('events-tabs','ev_events'));</script>
@include('tenant.admin.frontend.page-section.pages._preview_script')
