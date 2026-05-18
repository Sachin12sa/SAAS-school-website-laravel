@extends('tenant.sms.layouts.app')
@section('style')
@include('tenant.admin.frontend.layouts._styles')
@endsection
@section('title', 'Slider')

@section('content')
<div class="page-wrap">
    <div class="page-header">
        <span class="page-title"><i class="fas fa-images" style="color:var(--red);margin-right:6px;"></i>Slider</span>
    </div>

    @if(session('success'))
        <div class="alert-success">{{ session('success') }}</div>
    @endif

    <div id="sl-tabs">
        <div class="tabs">
            <span class="tab-item active" data-tab="sl_list" onclick="showTab('sl-tabs','sl_list')">Slider List</span>
            <span class="tab-item"        data-tab="sl_add"  onclick="showTab('sl-tabs','sl_add')">Add Slider</span>
        </div>

        {{-- LIST --}}
        <div id="tab-sl_list" class="tab-content">
            <div class="card" style="margin-top:14px;">
                <div class="card-body" style="padding:0;">
                    <div class="table-toolbar">
                        <input type="text" class="tbl-search" placeholder="Search…" onkeyup="filterTable('sliderTable',this.value)">
                    </div>
                    <table class="data-table" id="sliderTable">
                        <thead>
                            <tr>
                                <th style="width:44px;">SI</th>
                                <th style="width:70px;">Photo</th>
                                <th>Title</th>
                                <th>Btn Text 1</th>
                                <th>Btn URL 1</th>
                                <th>Btn Text 2</th>
                                <th>Btn URL 2</th>
                                <th style="width:60px;">Position</th>
                                <th style="width:90px;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                        @forelse($sliders as $i => $s)
                            <tr>
                                <td>{{ $i+1 }}</td>
                                <td>
                                    @if($s->photo)
                                        <img src="{{ url(Storage::url($s->photo)) }}" style="width:50px;height:34px;object-fit:cover;border-radius:3px;">
                                    @else
                                        <span style="color:var(--text-muted);">—</span>
                                    @endif
                                </td>
                                <td>{{ $s->title ?? '—' }}</td>
                                <td style="font-size:11px;">{{ $s->btn_text_1 ?? '—' }}</td>
                                <td style="font-size:11px;color:var(--text-muted);">{{ $s->btn_url_1 ?? '—' }}</td>
                                <td style="font-size:11px;">{{ $s->btn_text_2 ?? '—' }}</td>
                                <td style="font-size:11px;color:var(--text-muted);">{{ $s->btn_url_2 ?? '—' }}</td>
                                <td><span style="font-size:10px;padding:2px 8px;border-radius:10px;background:rgba(229,57,53,0.15);color:var(--red-light);">{{ ucfirst($s->position) }}</span></td>
                                <td>
                                    <div class="action-btns">
                                        <button class="btn-icon-sm btn-edit" onclick="openSliderEdit({{ $s->id }})" title="Edit"><i class="fas fa-pen"></i></button>
                                        <form method="POST" action="{{ route('admin.frontend.sliders.destroy', $s->id) }}" onsubmit="return confirm('Delete slider?')">
                                            @csrf @method('DELETE')
                                            <button class="btn-icon-sm btn-del" title="Delete"><i class="fas fa-trash"></i></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="9" style="text-align:center;color:var(--text-muted);padding:28px;">No sliders yet.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- ADD --}}
        <div id="tab-sl_add" class="tab-content">
            <div class="card" style="margin-top:14px;">
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.frontend.sliders.store') }}" enctype="multipart/form-data">
                        @csrf
                        <div class="form-row-label">
                            <label>Title</label>
                            <input type="text" name="title" class="form-control">
                        </div>
                        <div class="form-row-label">
                            <label>Button Text 1</label>
                            <input type="text" name="btn_text_1" class="form-control">
                        </div>
                        <div class="form-row-label">
                            <label>Button URL 1</label>
                            <input type="text" name="btn_url_1" class="form-control" placeholder="https://...">
                        </div>
                        <div class="form-row-label">
                            <label>Button Text 2</label>
                            <input type="text" name="btn_text_2" class="form-control">
                        </div>
                        <div class="form-row-label">
                            <label>Button URL 2</label>
                            <input type="text" name="btn_url_2" class="form-control" placeholder="https://...">
                        </div>
                        <div class="form-row-label">
                            <label>Description</label>
                            <textarea name="description" class="form-control" rows="4"></textarea>
                        </div>
                        <div class="form-row-label">
                            <label>Position <span class="req">*</span></label>
                            <div style="display:flex;gap:20px;padding-top:6px;">
                                <label style="display:flex;align-items:center;gap:6px;cursor:pointer;font-size:12px;color:var(--text);">
                                    <input type="radio" name="position" value="left" checked style="accent-color:var(--red);">Left
                                </label>
                                <label style="display:flex;align-items:center;gap:6px;cursor:pointer;font-size:12px;color:var(--text);">
                                    <input type="radio" name="position" value="right" style="accent-color:var(--red);">Right
                                </label>
                            </div>
                        </div>
                        <div class="form-row-label">
                            <label>Photo</label>
                            <div>
                                <label class="img-upload-box" style="cursor:pointer;max-width:380px;height:100px;" onclick="this.querySelector('input').click()">
                                    <span class="upload-icon"><i class="fas fa-cloud-arrow-up"></i></span>
                                    <span class="upload-text">Upload photo</span>
                                    <input type="file" name="photo" accept="image/*" data-optimize-image onchange="previewInBox(this)">
                                </label>
                            </div>
                        </div>
                        <div class="save-row">
                            <button type="submit" class="btn btn-save"><i class="fas fa-circle-plus btn-icon"></i> Save</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Edit Modal --}}
<div id="sliderModal" style="display:none;position:fixed;inset:0;z-index:1000;background:rgba(0,0,0,0.6);align-items:center;justify-content:center;">
    <div style="background:var(--bg-card);border:1px solid var(--border);border-radius:8px;width:100%;max-width:600px;max-height:90vh;overflow-y:auto;padding:24px;position:relative;">
        <button onclick="document.getElementById('sliderModal').style.display='none'" style="position:absolute;top:12px;right:14px;background:none;border:none;color:var(--text-muted);font-size:18px;cursor:pointer;">×</button>
        <div style="font-size:13px;font-weight:600;color:var(--text);margin-bottom:16px;">Edit Slider</div>
        <form id="sliderEditForm" method="POST" enctype="multipart/form-data">
            @csrf @method('PUT')
            <div class="form-row-label"><label>Title</label><input type="text" name="title" id="se_title" class="form-control"></div>
            <div class="form-row-label"><label>Button Text 1</label><input type="text" name="btn_text_1" id="se_btn1" class="form-control"></div>
            <div class="form-row-label"><label>Button URL 1</label><input type="text" name="btn_url_1" id="se_url1" class="form-control"></div>
            <div class="form-row-label"><label>Button Text 2</label><input type="text" name="btn_text_2" id="se_btn2" class="form-control"></div>
            <div class="form-row-label"><label>Button URL 2</label><input type="text" name="btn_url_2" id="se_url2" class="form-control"></div>
            <div class="form-row-label"><label>Description</label><textarea name="description" id="se_desc" class="form-control" rows="3"></textarea></div>
            <div class="form-row-label">
                <label>Position</label>
                <div style="display:flex;gap:20px;padding-top:6px;">
                    <label style="display:flex;align-items:center;gap:6px;cursor:pointer;font-size:12px;color:var(--text);">
                        <input type="radio" name="position" id="se_pos_left"  value="left" style="accent-color:var(--red);">Left
                    </label>
                    <label style="display:flex;align-items:center;gap:6px;cursor:pointer;font-size:12px;color:var(--text);">
                        <input type="radio" name="position" id="se_pos_right" value="right" style="accent-color:var(--red);">Right
                    </label>
                </div>
            </div>
            <div class="form-row-label">
                <label>Photo</label>
                <div>
                    <img id="se_photo_preview" src="" style="max-height:70px;margin-bottom:8px;border-radius:3px;display:none;">
                    <label class="img-upload-box" style="cursor:pointer;max-width:340px;height:80px;" onclick="this.querySelector('input').click()">
                        <span class="upload-icon"><i class="fas fa-cloud-arrow-up"></i></span>
                        <span class="upload-text">Change photo</span>
                        <input type="file" name="photo" accept="image/*" data-optimize-image onchange="previewInBox(this)">
                    </label>
                </div>
            </div>
            <div class="save-row">
                <button type="submit" class="btn btn-save"><i class="fas fa-floppy-disk btn-icon"></i> Update</button>
            </div>
        </form>
    </div>
</div>

<script>
const sliderData = @json($sliders->keyBy('id'));
function openSliderEdit(id) {
    const s = sliderData[id];
    if (!s) return;
    document.getElementById('sliderEditForm').action = '/admin/frontend/sliders/' + id;
    document.getElementById('se_title').value = s.title || '';
    document.getElementById('se_btn1').value  = s.btn_text_1 || '';
    document.getElementById('se_url1').value  = s.btn_url_1 || '';
    document.getElementById('se_btn2').value  = s.btn_text_2 || '';
    document.getElementById('se_url2').value  = s.btn_url_2 || '';
    document.getElementById('se_desc').value  = s.description || '';
    document.getElementById('se_pos_left').checked  = s.position === 'left';
    document.getElementById('se_pos_right').checked = s.position === 'right';
    const prev = document.getElementById('se_photo_preview');
    if (s.photo) { prev.src = '/storage/' + s.photo; prev.style.display = 'block'; }
    else { prev.style.display = 'none'; }
    document.getElementById('sliderModal').style.display = 'flex';
}
document.addEventListener('DOMContentLoaded', () => showTab('sl-tabs', 'sl_list'));
</script>
@include('tenant.admin.frontend.page-section.pages._preview_script')
@endsection
