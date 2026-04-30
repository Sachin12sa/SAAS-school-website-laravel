@php $opt=$sections['options']??[]; @endphp
<div class="card">
    <div class="card-header"><span class="card-title">Admit Card</span></div>
    <div class="card-body">
        <div style="border-bottom:2px solid var(--red);padding-bottom:6px;margin-bottom:14px;">
            <span style="font-size:12px;font-weight:600;color:var(--red-light);">Admit Card</span>
        </div>
        <form method="POST" action="{{ route('admin.frontend.page-section.save',['admit-card','options']) }}" enctype="multipart/form-data">
            @csrf
            <div class="form-row-label"><label>Page Title <span class="req">*</span></label><input type="text" name="page_title" class="form-control" value="{{ $opt['page_title']??'Admit Card' }}" required></div>
            <div class="form-row-label">
                <label>Default Template <span class="req">*</span></label>
                <div class="form-select-wrap" style="max-width:400px;">
                    <select name="default_template" class="form-control">
                        <option value="">Select Template</option>
                        <option value="first_term" {{ ($opt['default_template']??'')==='first_term'?'selected':'' }}>First Term Exam Admit Card</option>
                        <option value="second_term" {{ ($opt['default_template']??'')==='second_term'?'selected':'' }}>Second Term Exam Admit Card</option>
                        <option value="final" {{ ($opt['default_template']??'')==='final'?'selected':'' }}>Final Exam Admit Card</option>
                    </select>
                </div>
            </div>
            <div class="form-row-label"><label>Description <span class="req">*</span></label><textarea name="description" class="form-control" rows="5">{{ $opt['description']??'' }}</textarea></div>
            <div class="form-row-label"><label>Banner Photo <span class="req">*</span></label>
                <div>
                    @if(!empty($opt['banner_photo']))<img src="{{ asset('storage/'.$opt['banner_photo']) }}" style="max-height:70px;margin-bottom:8px;width:100%;max-width:380px;object-fit:cover;">@endif
                    <label class="img-upload-box" style="cursor:pointer;max-width:380px;height:90px;" onclick="this.querySelector('input').click()"><span class="upload-icon"><i class="fas fa-cloud-arrow-up"></i></span><span class="upload-text">Upload banner</span><input type="file" name="banner_photo" accept="image/*" onchange="previewInBox(this)"></label>
                </div>
            </div>
            <div class="form-row-label"><label>Meta Keyword</label><input type="text" name="meta_keyword" class="form-control" value="{{ $opt['meta_keyword']??'' }}"></div>
            <div class="form-row-label"><label>Meta Description</label><textarea name="meta_description" class="form-control" rows="3">{{ $opt['meta_description']??'' }}</textarea></div>
            <div class="save-row"><button type="submit" class="btn btn-save"><i class="fas fa-circle-plus btn-icon"></i> Save</button></div>
        </form>
    </div>
</div>
@include('tenant.admin.frontend.page-section.pages._preview_script')
