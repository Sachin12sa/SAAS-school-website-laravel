@php $fq=$sections['faq']??[]; $opt=$sections['options']??[]; @endphp

<div id="faq-tabs">
    <div class="tabs">
        <span class="tab-item" data-tab="fq_faq"     onclick="showTab('faq-tabs','fq_faq')">Faq</span>
        <span class="tab-item" data-tab="fq_options" onclick="showTab('faq-tabs','fq_options')">Options</span>
    </div>

    <div id="tab-fq_faq" class="tab-content">
        <form method="POST" action="{{ route('admin.frontend.page-section.save',['faq','faq']) }}">
            @csrf
            <div class="card" style="margin-top:14px;"><div class="card-body">
                <div class="form-row-label"><label>Title <span class="req">*</span></label><input type="text" name="title" class="form-control" value="{{ $fq['title']??'Frequently Asked Questions' }}" required></div>
                <div class="form-row-label"><label>Description <span class="req">*</span></label><textarea name="description" class="form-control" rows="7">{{ $fq['description']??'' }}</textarea></div>
                <div class="save-row"><button type="submit" class="btn btn-save"><i class="fas fa-circle-plus btn-icon"></i> Save</button></div>
            </div></div>
        </form>
    </div>

    <div id="tab-fq_options" class="tab-content">
        <form method="POST" action="{{ route('admin.frontend.page-section.save',['faq','options']) }}" enctype="multipart/form-data">
            @csrf
            <div class="card" style="margin-top:14px;"><div class="card-body">
                <div class="form-row-label"><label>Page Title <span class="req">*</span></label><input type="text" name="page_title" class="form-control" value="{{ $opt['page_title']??'Faq' }}"></div>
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
<script>document.addEventListener('DOMContentLoaded',()=>showTab('faq-tabs','fq_faq'));</script>
@include('tenant.admin.frontend.page-section.pages._preview_script')
