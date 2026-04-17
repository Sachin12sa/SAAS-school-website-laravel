@php $opt = $sections['options'] ?? []; @endphp

<div class="card">
    <div class="card-header"><span class="card-title">Teachers</span></div>
    <div class="card-body">
        <div style="border-bottom:2px solid var(--red);padding-bottom:6px;margin-bottom:14px;">
            <span style="font-size:12px;font-weight:600;color:var(--red-light);">Teachers</span>
        </div>
        <form method="POST" action="{{ route('admin.frontend.page-section.save', ['teachers','options']) }}" enctype="multipart/form-data">
            @csrf
            <div class="form-row-label"><label>Page Title <span class="req">*</span></label><input type="text" name="page_title" class="form-control" value="{{ old('page_title',$opt['page_title']??'Teachers') }}" required></div>
            <div class="form-row-label">
                <label>Banner Photo <span class="req">*</span></label>
                <div>
                    @if(!empty($opt['banner_photo']))<img src="{{ asset('storage/'.$opt['banner_photo']) }}" style="max-height:70px;margin-bottom:8px;border-radius:3px;width:100%;max-width:380px;object-fit:cover;">@endif
                    <label class="img-upload-box" style="cursor:pointer;max-width:380px;height:90px;" onclick="this.querySelector('input').click()">
                        <span class="upload-icon"><i class="fas fa-cloud-arrow-up"></i></span>
                        <span class="upload-text">Click to upload banner photo</span>
                        <input type="file" name="banner_photo" accept="image/*" onchange="previewInBox(this)">
                    </label>
                </div>
            </div>
            <div class="form-row-label"><label>Meta Keyword</label><input type="text" name="meta_keyword" class="form-control" value="{{ old('meta_keyword',$opt['meta_keyword']??'') }}"></div>
            <div class="form-row-label"><label>Meta Description</label><textarea name="meta_description" class="form-control" rows="3">{{ old('meta_description',$opt['meta_description']??'') }}</textarea></div>
            <div class="save-row"><button type="submit" class="btn btn-save"><i class="fas fa-circle-plus btn-icon"></i> Save</button></div>
        </form>
    </div>
</div>

<script>
function previewInBox(input) {
    const file = input.files[0]; if (!file) return;
    const reader = new FileReader();
    reader.onload = e => {
        const box = input.closest('label');
        box.innerHTML = '<img src="'+e.target.result+'" style="max-height:80px;width:100%;object-fit:cover;border-radius:2px;">' +
            '<input type="file" name="'+input.name+'" accept="image/*" onchange="previewInBox(this)" style="display:none">';
    };
    reader.readAsDataURL(file);
}
</script>
