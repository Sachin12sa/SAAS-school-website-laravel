@extends('tenant.sms.layouts.app')
@section('style')
@include('tenant.admin.frontend.layouts._styles')
@endsection
@section('title', 'Testimonial')

@section('content')
<div class="page-wrap">
    <div class="page-header">
        <span class="page-title"><i class="fas fa-comment-dots" style="color:var(--red);margin-right:6px;"></i>Testimonial</span>
    </div>

    @if(session('success'))
        <div class="alert-success">{{ session('success') }}</div>
    @endif

    <div id="tm-tabs">
        <div class="tabs">
            <span class="tab-item active" data-tab="tm_list" onclick="showTab('tm-tabs','tm_list')">Testimonial List</span>
            <span class="tab-item"        data-tab="tm_add"  onclick="showTab('tm-tabs','tm_add')">Add Testimonial</span>
        </div>

        {{-- LIST --}}
        <div id="tab-tm_list" class="tab-content">
            <div class="card" style="margin-top:14px;">
                <div class="card-body" style="padding:0;">
                    <div class="table-toolbar">
                        <input type="text" class="tbl-search" placeholder="Search…" onkeyup="filterTable('tmTable',this.value)">
                    </div>
                    <table class="data-table" id="tmTable">
                        <thead>
                            <tr>
                                <th style="width:44px;">SI</th>
                                <th style="width:56px;">Photo</th>
                                <th>Name</th>
                                <th>Surname</th>
                                <th>Description</th>
                                <th style="width:70px;">Rank</th>
                                <th style="width:90px;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                        @forelse($testimonials as $i => $t)
                            <tr>
                                <td>{{ $i+1 }}</td>
                                <td>
                                    @if($t->avatar)
                                        <img src="{{ asset('storage/'.$t->avatar) }}" style="width:36px;height:36px;border-radius:50%;object-fit:cover;">
                                    @else
                                        <div style="width:36px;height:36px;border-radius:50%;background:var(--bg-input);display:flex;align-items:center;justify-content:center;color:var(--text-muted);font-size:14px;"><i class="fas fa-user"></i></div>
                                    @endif
                                </td>
                                <td>{{ $t->author_name }}</td>
                                <td>{{ $t->surname ?? '—' }}</td>
                                <td style="font-size:11px;color:var(--text-muted);max-width:150px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">{{ $t->content }}</td>
                                <td>
                                    <div style="color:#f59e0b;font-size:11px;">
                                        @for($s=1;$s<=5;$s++)
                                            <i class="fas fa-star{{ $s<=$t->rating ? '' : '-half-stroke' }}" style="{{ $s<=$t->rating ? 'color:#f59e0b' : 'color:var(--border)' }}"></i>
                                        @endfor
                                    </div>
                                </td>
                                <td>
                                    <div class="action-btns">
                                        <button class="btn-icon-sm btn-edit" onclick="openTmEdit({{ $t->id }})" title="Edit"><i class="fas fa-pen"></i></button>
                                        <form method="POST" action="{{ route('admin.frontend.testimonials.destroy', $t->id) }}" onsubmit="return confirm('Delete testimonial?')">
                                            @csrf @method('DELETE')
                                            <button class="btn-icon-sm btn-del" title="Delete"><i class="fas fa-trash"></i></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" style="text-align:center;color:var(--text-muted);padding:28px;">No testimonials yet.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- ADD --}}
        <div id="tab-tm_add" class="tab-content" style="display:none;">
            <div class="card" style="margin-top:14px;">
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.frontend.testimonials.store') }}" enctype="multipart/form-data">
                        @csrf
                        <div class="form-row-label">
                            <label>Name <span class="req">*</span></label>
                            <input type="text" name="author_name" class="form-control" required>
                        </div>
                        <div class="form-row-label">
                            <label>Surname</label>
                            <input type="text" name="surname" class="form-control">
                        </div>
                        <div class="form-row-label">
                            <label>Rank <span class="req">*</span></label>
                            <div class="form-select-wrap" style="max-width:200px;">
                                <select name="rating" class="form-control" required>
                                    <option value="5" selected>5 — Excellent</option>
                                    <option value="4">4 — Very Good</option>
                                    <option value="3">3 — Good</option>
                                    <option value="2">2 — Fair</option>
                                    <option value="1">1 — Poor</option>
                                </select>
                            </div>
                        </div>
                        <div class="form-row-label">
                            <label>Description <span class="req">*</span></label>
                            <textarea name="content" class="form-control" rows="5" required></textarea>
                        </div>
                        <div class="form-row-label">
                            <label>Photo</label>
                            <div>
                                <label class="img-upload-box" style="cursor:pointer;max-width:180px;height:90px;" onclick="this.querySelector('input').click()">
                                    <span class="upload-icon"><i class="fas fa-cloud-arrow-up"></i></span>
                                    <span class="upload-text">Upload photo</span>
                                    <input type="file" name="avatar" accept="image/*" onchange="previewInBox(this)">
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
<div id="tmModal" style="display:none;position:fixed;inset:0;z-index:1000;background:rgba(0,0,0,0.6);align-items:center;justify-content:center;">
    <div style="background:var(--bg-card);border:1px solid var(--border);border-radius:8px;width:100%;max-width:560px;max-height:90vh;overflow-y:auto;padding:24px;position:relative;">
        <button onclick="document.getElementById('tmModal').style.display='none'" style="position:absolute;top:12px;right:14px;background:none;border:none;color:var(--text-muted);font-size:18px;cursor:pointer;">×</button>
        <div style="font-size:13px;font-weight:600;color:var(--text);margin-bottom:16px;">Edit Testimonial</div>
        <form id="tmEditForm" method="POST" enctype="multipart/form-data">
            @csrf @method('PUT')
            <div class="form-row-label"><label>Name <span class="req">*</span></label><input type="text" name="author_name" id="te_name" class="form-control" required></div>
            <div class="form-row-label"><label>Surname</label><input type="text" name="surname" id="te_surname" class="form-control"></div>
            <div class="form-row-label">
                <label>Rank</label>
                <div class="form-select-wrap" style="max-width:200px;">
                    <select name="rating" id="te_rating" class="form-control">
                        <option value="5">5 — Excellent</option>
                        <option value="4">4 — Very Good</option>
                        <option value="3">3 — Good</option>
                        <option value="2">2 — Fair</option>
                        <option value="1">1 — Poor</option>
                    </select>
                </div>
            </div>
            <div class="form-row-label"><label>Description <span class="req">*</span></label><textarea name="content" id="te_content" class="form-control" rows="4" required></textarea></div>
            <div class="form-row-label">
                <label>Photo</label>
                <div>
                    <img id="te_photo_prev" src="" style="width:50px;height:50px;border-radius:50%;object-fit:cover;margin-bottom:8px;display:none;">
                    <label class="img-upload-box" style="cursor:pointer;max-width:180px;height:80px;" onclick="this.querySelector('input').click()">
                        <span class="upload-icon"><i class="fas fa-cloud-arrow-up"></i></span>
                        <span class="upload-text">Change photo</span>
                        <input type="file" name="avatar" accept="image/*" onchange="previewInBox(this)">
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
const tmData = @json($testimonials->keyBy('id'));
function openTmEdit(id) {
    const t = tmData[id];
    if (!t) return;
    document.getElementById('tmEditForm').action = '/admin/frontend/testimonials/' + id;
    document.getElementById('te_name').value    = t.author_name || '';
    document.getElementById('te_surname').value = t.surname || '';
    document.getElementById('te_rating').value  = t.rating || 5;
    document.getElementById('te_content').value = t.content || '';
    const prev = document.getElementById('te_photo_prev');
    if (t.avatar) { prev.src = '/storage/' + t.avatar; prev.style.display = 'block'; }
    else { prev.style.display = 'none'; }
    document.getElementById('tmModal').style.display = 'flex';
}
document.addEventListener('DOMContentLoaded', () => showTab('tm-tabs', 'tm_list'));
</script>
@include('tenant.admin.frontend.page-section.pages._preview_script')
@endsection
