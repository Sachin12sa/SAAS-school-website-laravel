@php
$wm  = $sections['welcome_message'] ?? [];
$tch = $sections['teachers'] ?? [];
$tes = $sections['testimonial'] ?? [];
$svc = $sections['services'] ?? [];
$sta = $sections['statistics'] ?? [];
$cta = $sections['cta'] ?? [];
$opt = $sections['options'] ?? [];
@endphp

<div id="home-tabs">
    <div class="tabs">
        @foreach(['welcome_message'=>'Welcome Message','teachers'=>'Teachers','testimonial'=>'Testimonial','services'=>'Services','statistics'=>'Statistics','cta'=>'Call To Action Section','options'=>'Options'] as $k=>$l)
        <span class="tab-item" data-tab="{{ $k }}" onclick="showTab('home-tabs','{{ $k }}')">{{ $l }}</span>
        @endforeach
    </div>

    {{-- Welcome Message --}}
    <div id="tab-welcome_message" class="tab-content">
        <form method="POST" action="{{ route('admin.frontend.page-section.save', ['home','welcome_message']) }}" enctype="multipart/form-data">
            @csrf
            <div class="card" style="margin-top:14px;">
                <div class="card-body">
                    <div style="background:rgba(99,102,241,.07);border:1px solid rgba(99,102,241,.2);border-radius:8px;padding:10px 14px;font-size:12px;color:var(--fe-text-d);margin-bottom:12px;">
                        <i class="fas fa-circle-info" style="color:#6366f1;margin-right:5px;"></i>
                        For full hero control (background image, buttons, overlay, stats), use
                        <a href="{{ route('admin.frontend.heroes.index') }}" style="color:var(--fe-accent);font-weight:600;">Page Heroes ↗</a>.
                        This section is a fallback used only when no sliders are active.
                    </div>
                    <div class="form-row-label">
                        <label>Title <span class="req">*</span></label>
                        <input type="text" name="title" class="form-control" value="{{ old('title',$wm['title']??'Welcome To Education') }}" required>
                    </div>
                    <div class="form-row-label">
                        <label>Subtitle <span class="req">*</span></label>
                        <input type="text" name="subtitle" class="form-control" value="{{ old('subtitle',$wm['subtitle']??'We will give you future') }}">
                    </div>
                    <div class="form-row-label">
                        <label>Description <span class="req">*</span></label>
                        <textarea name="description" class="form-control" rows="5">{{ old('description',$wm['description']??'') }}</textarea>
                    </div>
                    <div class="form-row-label">
                        <label>Photo <span class="req">*</span></label>
                        <div>
                            @if(!empty($wm['photo']))
                                <img src="{{ url(Storage::url($wm['photo'])) }}" style="max-height:80px;margin-bottom:8px;border-radius:3px;">
                            @endif
                            <label class="img-upload-box" style="cursor:pointer;max-width:280px;" onclick="this.querySelector('input').click()">
                                <span class="upload-icon"><i class="fas fa-cloud-arrow-up"></i></span>
                                <span class="upload-text">Click to upload photo</span>
                                <input type="file" name="photo" accept="image/*" onchange="previewInBox(this)">
                            </label>
                        </div>
                    </div>
                    <div class="form-row-label">
                        <label>Title Text Color <span class="req">*</span></label>
                        @php $ttc = $wm['title_text_color']??'#000'; @endphp
                        <div class="color-input-group" style="max-width:200px;">
                            <input type="text" name="title_text_color" id="wm-ttc" class="form-control" value="{{ $ttc }}">
                            <input type="color" value="{{ $ttc }}" oninput="document.getElementById('wm-ttc').value=this.value">
                        </div>
                    </div>
                    <div class="form-row-label">
                        <label>Show Website</label>
                        <div class="toggle-wrap">
                            <label class="toggle">
                                <input type="checkbox" name="show_website" value="1" {{ ($wm['show_website']??'1')==='1'?'checked':'' }}>
                                <span class="toggle-slider"></span>
                            </label>
                        </div>
                    </div>
                    <div class="save-row"><button type="submit" class="btn btn-save"><i class="fas fa-circle-plus btn-icon"></i> Save</button></div>
                </div>
            </div>
        </form>
    </div>

    {{-- Teachers section --}}
    <div id="tab-teachers" class="tab-content">
        <form method="POST" action="{{ route('admin.frontend.page-section.save', ['home','teachers']) }}" enctype="multipart/form-data">
            @csrf
            <div class="card" style="margin-top:14px;">
                <div class="card-body">
                    <div class="form-row-label">
                        <label>Title <span class="req">*</span></label>
                        <input type="text" name="title" class="form-control" value="{{ old('title',$tch['title']??'Experience Teachers Team') }}">
                    </div>
                    <div class="form-row-label">
                        <label>Start No Of Teacher <span class="req">*</span></label>
                        <input type="number" name="start_no_of_teacher" class="form-control" style="max-width:120px;" value="{{ old('start_no_of_teacher',$tch['start_no_of_teacher']??'0') }}" min="0">
                    </div>
                    <div class="form-row-label">
                        <label>Description <span class="req">*</span></label>
                        <textarea name="description" class="form-control" rows="4">{{ old('description',$tch['description']??'') }}</textarea>
                    </div>
                    <div class="form-row-label">
                        <label>Photo <span class="req">*</span></label>
                        <div>
                            @if(!empty($tch['photo']))<img src="{{ url(Storage::url($tch['photo'])) }}" style="max-height:70px;margin-bottom:8px;">@endif
                            <label class="img-upload-box" style="cursor:pointer;max-width:280px;" onclick="this.querySelector('input').click()">
                                <span class="upload-icon"><i class="fas fa-cloud-arrow-up"></i></span>
                                <span class="upload-text">Click to upload</span>
                                <input type="file" name="photo" accept="image/*" onchange="previewInBox(this)">
                            </label>
                        </div>
                    </div>
                    @php $ttc2=$tch['title_text_color']??'#fff'; $dtc=$tch['desc_text_color']??'#fff'; @endphp
                    <div class="form-row-label">
                        <label>Title Text Color <span class="req">*</span></label>
                        <div class="color-input-group" style="max-width:200px;">
                            <input type="text" name="title_text_color" id="tch-ttc" class="form-control" value="{{ $ttc2 }}">
                            <input type="color" value="{{ $ttc2 }}" oninput="document.getElementById('tch-ttc').value=this.value">
                        </div>
                    </div>
                    <div class="form-row-label">
                        <label>Description Text Color <span class="req">*</span></label>
                        <div class="color-input-group" style="max-width:200px;">
                            <input type="text" name="desc_text_color" id="tch-dtc" class="form-control" value="{{ $dtc }}">
                            <input type="color" value="{{ $dtc }}" oninput="document.getElementById('tch-dtc').value=this.value">
                        </div>
                    </div>
                    <div class="form-row-label">
                        <label>Show Website</label>
                        <div class="toggle-wrap"><label class="toggle"><input type="checkbox" name="show_website" value="1" {{ ($tch['show_website']??'1')==='1'?'checked':'' }}><span class="toggle-slider"></span></label></div>
                    </div>
                    <div class="save-row"><button type="submit" class="btn btn-save"><i class="fas fa-circle-plus btn-icon"></i> Save</button></div>
                </div>
            </div>
        </form>
    </div>

    {{-- Testimonial --}}
    <div id="tab-testimonial" class="tab-content">
        <form method="POST" action="{{ route('admin.frontend.page-section.save', ['home','testimonial']) }}">
            @csrf
            <div class="card" style="margin-top:14px;">
                <div class="card-body">
                    <div class="form-row-label">
                        <label>Title <span class="req">*</span></label>
                        <input type="text" name="title" class="form-control" value="{{ old('title',$tes['title']??'WHAT PEOPLE SAYS') }}">
                    </div>
                    <div class="form-row-label">
                        <label>Description <span class="req">*</span></label>
                        <textarea name="description" class="form-control" rows="4">{{ old('description',$tes['description']??'') }}</textarea>
                    </div>
                    <div class="form-row-label">
                        <label>Show Website</label>
                        <div class="toggle-wrap"><label class="toggle"><input type="checkbox" name="show_website" value="1" {{ ($tes['show_website']??'1')==='1'?'checked':'' }}><span class="toggle-slider"></span></label></div>
                    </div>
                    <div class="save-row"><button type="submit" class="btn btn-save"><i class="fas fa-circle-plus btn-icon"></i> Save</button></div>
                </div>
            </div>
        </form>
    </div>

    {{-- Services --}}
    <div id="tab-services" class="tab-content">
        <form method="POST" action="{{ route('admin.frontend.page-section.save', ['home','services']) }}">
            @csrf
            <div class="card" style="margin-top:14px;">
                <div class="card-body">
                    <div class="form-row-label">
                        <label>Title <span class="req">*</span></label>
                        <input type="text" name="title" class="form-control" value="{{ old('title',$svc['title']??'WHY CHOOSE US') }}">
                    </div>
                    <div class="form-row-label">
                        <label>Description <span class="req">*</span></label>
                        <textarea name="description" class="form-control" rows="4">{{ old('description',$svc['description']??'') }}</textarea>
                    </div>
                    @php $stc=$svc['title_text_color']??'#000'; $sbc=$svc['bg_color']??'#fff'; @endphp
                    <div class="form-row-label">
                        <label>Title Text Color <span class="req">*</span></label>
                        <div class="color-input-group" style="max-width:200px;"><input type="text" name="title_text_color" id="svc-ttc" class="form-control" value="{{ $stc }}"><input type="color" value="{{ $stc }}" oninput="document.getElementById('svc-ttc').value=this.value"></div>
                    </div>
                    <div class="form-row-label">
                        <label>Background Color <span class="req">*</span></label>
                        <div class="color-input-group" style="max-width:200px;"><input type="text" name="bg_color" id="svc-bc" class="form-control" value="{{ $sbc }}"><input type="color" value="{{ $sbc }}" oninput="document.getElementById('svc-bc').value=this.value"></div>
                    </div>
                    <div class="form-row-label">
                        <label>Show Website</label>
                        <div class="toggle-wrap"><label class="toggle"><input type="checkbox" name="show_website" value="1" {{ ($svc['show_website']??'1')==='1'?'checked':'' }}><span class="toggle-slider"></span></label></div>
                    </div>
                    <div class="save-row"><button type="submit" class="btn btn-save"><i class="fas fa-circle-plus btn-icon"></i> Save</button></div>
                </div>
            </div>
        </form>
    </div>

    {{-- Statistics --}}
    <div id="tab-statistics" class="tab-content">
        <form method="POST" action="{{ route('admin.frontend.page-section.save', ['home','statistics']) }}" enctype="multipart/form-data">
            @csrf
            <div class="card" style="margin-top:14px;">
                <div class="card-body">
                    <div class="form-row-label"><label>Title <span class="req">*</span></label><input type="text" name="title" class="form-control" value="{{ old('title',$sta['title']??'20 years experience in the field of study') }}"></div>
                    <div class="form-row-label"><label>Description <span class="req">*</span></label><textarea name="description" class="form-control" rows="3">{{ old('description',$sta['description']??'') }}</textarea></div>
                    <div class="form-row-label">
                        <label>Photo <span class="req">*</span></label>
                        <div>
                            @if(!empty($sta['photo']))<img src="{{ url(Storage::url($sta['photo'])) }}" style="max-height:70px;margin-bottom:8px;">@endif
                            <label class="img-upload-box" style="cursor:pointer;max-width:280px;" onclick="this.querySelector('input').click()"><span class="upload-icon"><i class="fas fa-cloud-arrow-up"></i></span><span class="upload-text">Click to upload</span><input type="file" name="photo" accept="image/*" onchange="previewInBox(this)"></label>
                        </div>
                    </div>
                    @php $sttc=$sta['title_text_color']??'#fff'; $sdtc=$sta['desc_text_color']??'#fff'; @endphp
                    <div class="form-row-label"><label>Title Text Color <span class="req">*</span></label><div class="color-input-group" style="max-width:200px;"><input type="text" name="title_text_color" id="sta-ttc" class="form-control" value="{{ $sttc }}"><input type="color" value="{{ $sttc }}" oninput="document.getElementById('sta-ttc').value=this.value"></div></div>
                    <div class="form-row-label"><label>Description Text Color <span class="req">*</span></label><div class="color-input-group" style="max-width:200px;"><input type="text" name="desc_text_color" id="sta-dtc" class="form-control" value="{{ $sdtc }}"><input type="color" value="{{ $sdtc }}" oninput="document.getElementById('sta-dtc').value=this.value"></div></div>

                    {{-- Widgets 1-4 --}}
                    @php
                    $statTypes = ['Teacher','Student','Live Class','Branch'];
                    $widgetDefaults = [
                        ['widget_title'=>'Certified Teachers','widget_icon'=>'fas fa-user-tie','statistics_type'=>'Teacher'],
                        ['widget_title'=>'Students Enrolled','widget_icon'=>'fas fa-user-graduate','statistics_type'=>'Student'],
                        ['widget_title'=>'Live Classes','widget_icon'=>'far fa-file-video','statistics_type'=>'Live Class'],
                        ['widget_title'=>'Branch','widget_icon'=>'fas fa-school','statistics_type'=>'Branch'],
                    ];
                    $widgets = $sta['widgets'] ?? $widgetDefaults;
                    @endphp
                    @for($w = 0; $w < 4; $w++)
                    @php $wd = $widgets[$w] ?? $widgetDefaults[$w]; @endphp
                    <div class="widget-box">
                        <div class="widget-header"><i class="fas fa-border-all"></i> Widget {{ $w+1 }}</div>
                        <div class="form-row-label"><label>Widget Title <span class="req">*</span></label><input type="text" name="widgets[{{ $w }}][widget_title]" class="form-control" value="{{ old('widgets.'.$w.'.widget_title', $wd['widget_title']??'') }}"></div>
                        <div class="form-row-label"><label>Widget Icon <span class="req">*</span></label><input type="text" name="widgets[{{ $w }}][widget_icon]" class="form-control" value="{{ old('widgets.'.$w.'.widget_icon', $wd['widget_icon']??'') }}" placeholder="e.g. fas fa-user-tie"></div>
                        <div class="form-row-label">
                            <label>Statistics Type <span class="req">*</span></label>
                            <div class="form-select-wrap" style="max-width:220px;">
                                <select name="widgets[{{ $w }}][statistics_type]" class="form-control">
                                    @foreach($statTypes as $st)
                                        <option value="{{ $st }}" {{ ($wd['statistics_type']??'')===$st?'selected':'' }}>{{ $st }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                    @endfor

                    <div class="form-row-label"><label>Show Website</label><div class="toggle-wrap"><label class="toggle"><input type="checkbox" name="show_website" value="1" {{ ($sta['show_website']??'1')==='1'?'checked':'' }}><span class="toggle-slider"></span></label></div></div>
                    <div class="save-row"><button type="submit" class="btn btn-save"><i class="fas fa-circle-plus btn-icon"></i> Save</button></div>
                </div>
            </div>
        </form>
    </div>

    {{-- Call To Action --}}
    <div id="tab-cta" class="tab-content">
        <form method="POST" action="{{ route('admin.frontend.page-section.save', ['home','cta']) }}">
            @csrf
            <div class="card" style="margin-top:14px;">
                <div class="card-body">
                    <div class="form-row-label"><label>CTA Title <span class="req">*</span></label><input type="text" name="cta_title" class="form-control" value="{{ old('cta_title',$cta['cta_title']??'Ready to Enroll?') }}"></div>
                    <div class="form-row-label"><label>Button Text <span class="req">*</span></label><input type="text" name="button_text" class="form-control" value="{{ old('button_text',$cta['button_text']??'Apply Now') }}"></div>
                    <div class="form-row-label"><label>Button URL <span class="req">*</span></label><input type="text" name="button_url" class="form-control" value="{{ old('button_url',$cta['button_url']??'admission') }}"></div>
                    <div class="save-row"><button type="submit" class="btn btn-save"><i class="fas fa-circle-plus btn-icon"></i> Save</button></div>
                </div>
            </div>
        </form>
    </div>

    {{-- Options --}}
    <div id="tab-options" class="tab-content">
        <form method="POST" action="{{ route('admin.frontend.page-section.save', ['home','options']) }}">
            @csrf
            <div class="card" style="margin-top:14px;">
                <div class="card-body">
                    <div class="form-row-label"><label>Page Title <span class="req">*</span></label><input type="text" name="page_title" class="form-control" value="{{ old('page_title',$opt['page_title']??'Home') }}"></div>
                    <div class="form-row-label"><label>Meta Keyword</label><input type="text" name="meta_keyword" class="form-control" value="{{ old('meta_keyword',$opt['meta_keyword']??'') }}"></div>
                    <div class="form-row-label"><label>Meta Description</label><textarea name="meta_description" class="form-control" rows="3">{{ old('meta_description',$opt['meta_description']??'') }}</textarea></div>
                    <div class="save-row"><button type="submit" class="btn btn-save"><i class="fas fa-circle-plus btn-icon"></i> Save</button></div>
                </div>
            </div>
        </form>
    </div>

</div>

<script>
document.addEventListener('DOMContentLoaded', () => showTab('home-tabs','welcome_message'));
function previewInBox(input) {
    const file = input.files[0]; if (!file) return;
    const reader = new FileReader();
    reader.onload = e => {
        const box = input.closest('label');
        box.innerHTML = '<img src="'+e.target.result+'" style="max-height:70px;max-width:240px;object-fit:contain;">' +
            '<input type="file" name="'+input.name+'" accept="image/*" onchange="previewInBox(this)" style="display:none">';
    };
    reader.readAsDataURL(file);
}
</script>
