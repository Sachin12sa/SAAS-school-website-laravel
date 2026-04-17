@extends('tenant.sms.layouts.app')
@section('style')
@include('tenant.admin.frontend.layouts._styles')
@endsection
@section('title', 'Features')

@section('content')
<div class="page-wrap">
    <div class="page-header">
        <span class="page-title"><i class="fas fa-star" style="color:var(--red);margin-right:6px;"></i>Features</span>
    </div>

    @if(session('success'))
        <div class="alert-success">{{ session('success') }}</div>
    @endif

    <div id="ft-tabs">
        <div class="tabs">
            <span class="tab-item active" data-tab="ft_list" onclick="showTab('ft-tabs','ft_list')">Features List</span>
            <span class="tab-item"        data-tab="ft_add"  onclick="showTab('ft-tabs','ft_add')">Add Features</span>
        </div>

        {{-- LIST --}}
        <div id="tab-ft_list" class="tab-content">
            <div class="card" style="margin-top:14px;">
                <div class="card-body" style="padding:0;">
                    <div class="table-toolbar">
                        <input type="text" class="tbl-search" placeholder="Search…" onkeyup="filterTable('featTable',this.value)">
                    </div>
                    <table class="data-table" id="featTable">
                        <thead>
                            <tr>
                                <th style="width:44px;">SI</th>
                                <th style="width:60px;">Icon</th>
                                <th>Title</th>
                                <th>Btn Text</th>
                                <th>Btn URL</th>
                                <th>Description</th>
                                <th style="width:90px;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                        @forelse($features as $i => $f)
                            <tr>
                                <td>{{ $i+1 }}</td>
                                <td style="text-align:center;font-size:18px;"><i class="{{ $f->icon ?? 'fas fa-star' }}" style="color:var(--red-light);"></i></td>
                                <td>{{ $f->title }}</td>
                                <td style="font-size:11px;">{{ $f->btn_text ?? '—' }}</td>
                                <td style="font-size:11px;color:var(--text-muted);">{{ $f->btn_url ?? '—' }}</td>
                                <td style="font-size:11px;color:var(--text-muted);max-width:160px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">{{ $f->description ?? '—' }}</td>
                                <td>
                                    <div class="action-btns">
                                        <button class="btn-icon-sm btn-edit" onclick="openFeatEdit({{ $f->id }})" title="Edit"><i class="fas fa-pen"></i></button>
                                        <form method="POST" action="{{ route('admin.frontend.features.destroy', $f->id) }}" onsubmit="return confirm('Delete feature?')">
                                            @csrf @method('DELETE')
                                            <button class="btn-icon-sm btn-del" title="Delete"><i class="fas fa-trash"></i></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" style="text-align:center;color:var(--text-muted);padding:28px;">No features yet.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- ADD --}}
        <div id="tab-ft_add" class="tab-content" style="display:none;">
            <div class="card" style="margin-top:14px;">
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.frontend.features.store') }}">
                        @csrf
                        <div class="form-row-label">
                            <label>Title <span class="req">*</span></label>
                            <input type="text" name="title" class="form-control" required>
                        </div>
                        <div class="form-row-label">
                            <label>Button Text</label>
                            <input type="text" name="btn_text" class="form-control">
                        </div>
                        <div class="form-row-label">
                            <label>Button URL</label>
                            <input type="text" name="btn_url" class="form-control" placeholder="https://...">
                        </div>
                        <div class="form-row-label">
                            <label>Icon</label>
                            <div>
                                <input type="text" name="icon" id="icon_input" class="form-control" placeholder="e.g. fas fa-star" style="margin-bottom:8px;">
                                <div style="display:flex;flex-wrap:wrap;gap:10px;max-width:400px;">
                                    @foreach(['fas fa-star','fas fa-graduation-cap','fas fa-book','fas fa-chalkboard-teacher','fas fa-users','fas fa-award','fas fa-laptop','fas fa-globe','fas fa-shield-alt','fas fa-lightbulb','fas fa-clock','fas fa-chart-line'] as $ico)
                                        <button type="button" onclick="selectIcon('{{ $ico }}')"
                                            style="width:36px;height:36px;background:var(--bg-input);border:1px solid var(--border);border-radius:4px;cursor:pointer;color:var(--text-muted);font-size:15px;"
                                            title="{{ $ico }}"><i class="{{ $ico }}"></i></button>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                        <div class="form-row-label">
                            <label>Description</label>
                            <textarea name="description" class="form-control" rows="4"></textarea>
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
<div id="featModal" style="display:none;position:fixed;inset:0;z-index:1000;background:rgba(0,0,0,0.6);align-items:center;justify-content:center;">
    <div style="background:var(--bg-card);border:1px solid var(--border);border-radius:8px;width:100%;max-width:560px;max-height:90vh;overflow-y:auto;padding:24px;position:relative;">
        <button onclick="document.getElementById('featModal').style.display='none'" style="position:absolute;top:12px;right:14px;background:none;border:none;color:var(--text-muted);font-size:18px;cursor:pointer;">×</button>
        <div style="font-size:13px;font-weight:600;color:var(--text);margin-bottom:16px;">Edit Feature</div>
        <form id="featEditForm" method="POST">
            @csrf @method('PUT')
            <div class="form-row-label"><label>Title <span class="req">*</span></label><input type="text" name="title" id="fe_title" class="form-control" required></div>
            <div class="form-row-label"><label>Button Text</label><input type="text" name="btn_text" id="fe_btn" class="form-control"></div>
            <div class="form-row-label"><label>Button URL</label><input type="text" name="btn_url" id="fe_url" class="form-control"></div>
            <div class="form-row-label"><label>Icon</label><input type="text" name="icon" id="fe_icon" class="form-control" placeholder="fas fa-star"></div>
            <div class="form-row-label"><label>Description</label><textarea name="description" id="fe_desc" class="form-control" rows="4"></textarea></div>
            <div class="save-row">
                <button type="submit" class="btn btn-save"><i class="fas fa-floppy-disk btn-icon"></i> Update</button>
            </div>
        </form>
    </div>
</div>

<script>
const featData = @json($features->keyBy('id'));
function selectIcon(cls) {
    document.getElementById('icon_input').value = cls;
}
function openFeatEdit(id) {
    const f = featData[id];
    if (!f) return;
    document.getElementById('featEditForm').action = '/admin/frontend/features/' + id;
    document.getElementById('fe_title').value = f.title || '';
    document.getElementById('fe_btn').value   = f.btn_text || '';
    document.getElementById('fe_url').value   = f.btn_url || '';
    document.getElementById('fe_icon').value  = f.icon || '';
    document.getElementById('fe_desc').value  = f.description || '';
    document.getElementById('featModal').style.display = 'flex';
}
document.addEventListener('DOMContentLoaded', () => showTab('ft-tabs', 'ft_list'));
</script>
@endsection
