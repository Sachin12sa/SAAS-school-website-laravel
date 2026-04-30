@php $ab=$sections['about']??[]; $sv=$sections['service']??[]; $ct=$sections['cta']??[]; $opt=$sections['options']??[]; @endphp

<div id="about-tabs">
    <div class="tabs">
        <span class="tab-item" data-tab="ab_about"   onclick="showTab('about-tabs','ab_about')">About</span>
        <span class="tab-item" data-tab="ab_service" onclick="showTab('about-tabs','ab_service')">Service</span>
        <span class="tab-item" data-tab="ab_cta"     onclick="showTab('about-tabs','ab_cta')">Call To Action Section</span>
        <span class="tab-item" data-tab="ab_options" onclick="showTab('about-tabs','ab_options')">Options</span>
    </div>

    {{-- About --}}
    <div id="tab-ab_about" class="tab-content">
        <form method="POST" action="{{ route('admin.frontend.page-section.save',['about','about']) }}" enctype="multipart/form-data">
            @csrf
            <div class="card" style="margin-top:14px;"><div class="card-body">
                <div class="form-row-label"><label>Title <span class="req">*</span></label><input type="text" name="title" class="form-control" value="{{ $ab['title']??'Welcome to School' }}" required></div>
                <div class="form-row-label"><label>Subtitle <span class="req">*</span></label><input type="text" name="subtitle" class="form-control" value="{{ $ab['subtitle']??'Best Education Management Systems' }}"></div>
                <div class="form-row-label"><label>Content <span class="req">*</span></label><textarea name="content" class="form-control" rows="7">{{ $ab['content']??'' }}</textarea></div>
                <div class="form-row-label">
                    <label>About Photo <span class="req">*</span></label>
                    <div>
                        @if(!empty($ab['about_photo']))<img src="{{ asset('storage/'.$ab['about_photo']) }}" style="max-height:70px;margin-bottom:8px;border-radius:3px;">@endif
                        <label class="img-upload-box" style="cursor:pointer;max-width:280px;" onclick="this.querySelector('input').click()"><span class="upload-icon"><i class="fas fa-cloud-arrow-up"></i></span><span class="upload-text">Upload photo</span><input type="file" name="about_photo" accept="image/*" onchange="previewInBox(this)"></label>
                    </div>
                </div>
                <div class="save-row"><button type="submit" class="btn btn-save"><i class="fas fa-circle-plus btn-icon"></i> Save</button></div>
            </div></div>
        </form>
    </div>

    {{-- Service --}}
    <div id="tab-ab_service" class="tab-content">
        <form method="POST" action="{{ route('admin.frontend.page-section.save',['about','service']) }}" enctype="multipart/form-data">
            @csrf
            <div class="card" style="margin-top:14px;"><div class="card-body">
                <div class="form-row-label"><label>Title <span class="req">*</span></label><input type="text" name="title" class="form-control" value="{{ $sv['title']??'Get Well Soon' }}"></div>
                <div class="form-row-label"><label>Subtitle <span class="req">*</span></label><input type="text" name="subtitle" class="form-control" value="{{ $sv['subtitle']??'Our Best Services' }}"></div>
                <div class="form-row-label">
                    <label>Parallax Photo <span class="req">*</span></label>
                    <div>
                        @if(!empty($sv['parallax_photo']))<img src="{{ asset('storage/'.$sv['parallax_photo']) }}" style="max-height:70px;margin-bottom:8px;border-radius:3px;width:100%;max-width:280px;object-fit:cover;">@endif
                        <label class="img-upload-box" style="cursor:pointer;max-width:280px;" onclick="this.querySelector('input').click()"><span class="upload-icon"><i class="fas fa-cloud-arrow-up"></i></span><span class="upload-text">Upload parallax photo</span><input type="file" name="parallax_photo" accept="image/*" onchange="previewInBox(this)"></label>
                    </div>
                </div>
                <div class="save-row"><button type="submit" class="btn btn-save"><i class="fas fa-circle-plus btn-icon"></i> Save</button></div>
            </div></div>
        </form>
    </div>

    {{-- CTA --}}
    <div id="tab-ab_cta" class="tab-content">
        <form method="POST" action="{{ route('admin.frontend.page-section.save',['about','cta']) }}">
            @csrf
            <div class="card" style="margin-top:14px;"><div class="card-body">
                <div class="form-row-label"><label>Cta Title <span class="req">*</span></label><input type="text" name="cta_title" class="form-control" value="{{ $ct['cta_title']??'Get in touch to join our community' }}"></div>
                <div class="form-row-label"><label>Button Text <span class="req">*</span></label><input type="text" name="button_text" class="form-control" value="{{ $ct['button_text']??'Contact Our Office' }}"></div>
                <div class="form-row-label"><label>Button Url <span class="req">*</span></label><input type="text" name="button_url" class="form-control" value="{{ $ct['button_url']??'contact' }}"></div>
                <div class="save-row"><button type="submit" class="btn btn-save"><i class="fas fa-circle-plus btn-icon"></i> Save</button></div>
            </div></div>
        </form>
    </div>

    {{-- Options --}}
    <div id="tab-ab_options" class="tab-content">
        <form method="POST" action="{{ route('admin.frontend.page-section.save',['about','options']) }}" enctype="multipart/form-data">
            @csrf
            <div class="card" style="margin-top:14px;"><div class="card-body">
                <div class="form-row-label"><label>Page Title <span class="req">*</span></label><input type="text" name="page_title" class="form-control" value="{{ $opt['page_title']??'About Us' }}"></div>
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
<script>document.addEventListener('DOMContentLoaded',()=>showTab('about-tabs','ab_about'));</script>
@include('tenant.admin.frontend.page-section.pages._preview_script')
