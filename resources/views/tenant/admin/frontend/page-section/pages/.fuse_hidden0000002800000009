@php $ct=$sections['contact']??[]; $opt=$sections['options']??[]; @endphp

<div id="ct-tabs">
    <div class="tabs">
        <span class="tab-item" data-tab="ct_contact" onclick="showTab('ct-tabs','ct_contact')">Contact</span>
        <span class="tab-item" data-tab="ct_options" onclick="showTab('ct-tabs','ct_options')">Options</span>
    </div>

    <div id="tab-ct_contact" class="tab-content">
        <form method="POST" action="{{ route('admin.frontend.page-section.save',['contact','contact']) }}" enctype="multipart/form-data">
            @csrf
            <div class="card" style="margin-top:14px;"><div class="card-body">
                <div class="form-row-label"><label>Box Title <span class="req">*</span></label><input type="text" name="box_title" class="form-control" value="{{ $ct['box_title']??"WE'D LOVE TO HEAR FROM YOU" }}" required></div>
                <div class="form-row-label"><label>Box Description <span class="req">*</span></label><textarea name="box_description" class="form-control" rows="4">{{ $ct['box_description']??'' }}</textarea></div>
                <div class="form-row-label"><label>Box Photo <span class="req">*</span></label>
                    <div>
                        @if(!empty($ct['box_photo']))<img src="{{ asset('storage/'.$ct['box_photo']) }}" style="max-height:80px;margin-bottom:8px;border-radius:3px;">@endif
                        <label class="img-upload-box" style="cursor:pointer;max-width:200px;" onclick="this.querySelector('input').click()"><span class="upload-icon"><i class="fas fa-cloud-arrow-up"></i></span><span class="upload-text">Upload photo</span><input type="file" name="box_photo" accept="image/*" onchange="previewInBox(this)"></label>
                    </div>
                </div>
                <div class="form-row-label"><label>Form Title <span class="req">*</span></label><input type="text" name="form_title" class="form-control" value="{{ $ct['form_title']??'Get in touch by filling the form below' }}"></div>
                <div class="form-row-label"><label>Address <span class="req">*</span></label><textarea name="address" class="form-control" rows="3">{{ $ct['address']??'' }}</textarea></div>
                <div class="form-row-label"><label>Phone <span class="req">*</span></label><textarea name="phone" class="form-control" rows="2">{{ $ct['phone']??'' }}</textarea></div>
                <div class="form-row-label"><label>Email <span class="req">*</span></label><textarea name="email" class="form-control" rows="2">{{ $ct['email']??'' }}</textarea></div>
                <div class="form-row-label"><label>Submit Button Text <span class="req">*</span></label><input type="text" name="submit_button_text" class="form-control" value="{{ $ct['submit_button_text']??'Send' }}"></div>
                <div class="form-row-label"><label>Map Iframe</label><textarea name="map_iframe" class="form-control" rows="4">{{ $ct['map_iframe']??'' }}</textarea></div>
                <div class="save-row"><button type="submit" class="btn btn-save"><i class="fas fa-circle-plus btn-icon"></i> Save</button></div>
            </div></div>
        </form>
    </div>

    <div id="tab-ct_options" class="tab-content">
        <form method="POST" action="{{ route('admin.frontend.page-section.save',['contact','options']) }}" enctype="multipart/form-data">
            @csrf
            <div class="card" style="margin-top:14px;"><div class="card-body">
                <div class="form-row-label"><label>Page Title <span class="req">*</span></label><input type="text" name="page_title" class="form-control" value="{{ $opt['page_title']??'Contact Us' }}"></div>
                <div class="form-row-label"><label>Banner Photo <span class="req">*</span></label>
                    <div>
                        @if(!empty($opt['banner_photo']))<img src="{{ asset('storage/'.$opt['banner_photo']) }}" style="max-height:70px;margin-bottom:8px;width:100%;max-width:380px;object-fit:cover;">@endif
                        <label class="img-upload-box" style="cursor:pointer;max-width:380px;height:90px;" onclick="this.querySelector('input').click()"><span class="upload-icon"><i class="fas fa-cloud-arrow-up"></i></span><span class="upload-text">Upload banner</span><input type="file" name="banner_photo" accept="image/*" onchange="previewInBox(this)"></label>
                    </div>
                </div>
                <div class="form-row-label"><label>Meta Keyword</label><input type="text" name="meta_keyword" class="form-control" value="{{ $opt['meta_keyword']??'' }}"></div>
                <div class="form-row-label"><label>Meta Description</label><textarea name="meta_description" class="form-control" rows="3">{{ $opt['meta_description']??'' }}</textarea></div>
                <div class="save-row"><button type="submit" class="btn btn-save"><i class="fas fa-circle-plus btn-icon"></i> Save</button></div>
            </div></div>
        </form>
    </div>
</div>
<script>document.addEventListener('DOMContentLoaded',()=>showTab('ct-tabs','ct_contact'));</script>
@include('tenant.admin.frontend.page-section.pages._preview_script')
