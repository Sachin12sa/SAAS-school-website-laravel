@extends('tenant.sms.layouts.app')
@section('style')
@include('tenant.admin.frontend.layouts._styles')
@endsection
@section('title', 'Service')

@section('content')
<div class="page-wrap">
    <div class="page-header">
        <span class="page-title"><i class="fas fa-concierge-bell" style="color:var(--red);margin-right:6px;"></i>Service</span>
    </div>

    @if(session('success'))
        <div class="alert-success">{{ session('success') }}</div>
    @endif

    <div id="sv-tabs">
        <div class="tabs">
            <span class="tab-item active" data-tab="sv_list" onclick="showTab('sv-tabs','sv_list')">Service List</span>
            <span class="tab-item"        data-tab="sv_add"  onclick="showTab('sv-tabs','sv_add')">Add Service</span>
        </div>

        {{-- LIST --}}
        <div id="tab-sv_list" class="tab-content">
            <div class="card" style="margin-top:14px;">
                <div class="card-body" style="padding:0;">
                    <div class="table-toolbar">
                        <input type="text" class="tbl-search" placeholder="Search…" onkeyup="filterTable('svTable',this.value)">
                    </div>
                    <table class="data-table" id="svTable">
                        <thead>
                            <tr>
                                <th style="width:44px;">SI</th>
                                <th style="width:60px;">Icon</th>
                                <th>Title</th>
                                <th>Description</th>
                                <th style="width:90px;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                        @forelse($services as $i => $s)
                            <tr>
                                <td>{{ $i+1 }}</td>
                                <td style="text-align:center;font-size:18px;"><i class="{{ $s->icon ?? 'fas fa-cog' }}" style="color:var(--red-light);"></i></td>
                                <td>{{ $s->title }}</td>
                                <td style="font-size:11px;color:var(--text-muted);max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">{{ $s->description ?? '—' }}</td>
                                <td>
                                    <div class="action-btns">
                                        <button class="btn-icon-sm btn-edit" onclick="openSvEdit({{ $s->id }})" title="Edit"><i class="fas fa-pen"></i></button>
                                        <form method="POST" action="{{ route('admin.frontend.services.destroy', $s->id) }}" onsubmit="return confirm('Delete service?')">
                                            @csrf @method('DELETE')
                                            <button class="btn-icon-sm btn-del" title="Delete"><i class="fas fa-trash"></i></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" style="text-align:center;color:var(--text-muted);padding:28px;">No services yet.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- ADD --}}
        <div id="tab-sv_add" class="tab-content" style="display:none;">
            <div class="card" style="margin-top:14px;">
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.frontend.services.store') }}">
                        @csrf
                        <div class="form-row-label">
                            <label>Title <span class="req">*</span></label>
                            <input type="text" name="title" class="form-control" required>
                        </div>
                        <div class="form-row-label">
                            <label>Icon</label>
                            <div>
                                <input type="text" name="icon" id="sv_icon_input" class="form-control" placeholder="e.g. fas fa-cog" style="margin-bottom:8px;">
                                <div style="display:flex;flex-wrap:wrap;gap:10px;max-width:420px;">
                                    @foreach(['fas fa-cog','fas fa-school','fas fa-book-open','fas fa-users-cog','fas fa-chalkboard','fas fa-medal','fas fa-bus','fas fa-utensils','fas fa-heartbeat','fas fa-music','fas fa-football-ball','fas fa-palette'] as $ico)
                                        <button type="button" onclick="document.getElementById('sv_icon_input').value='{{ $ico }}'"
                                            style="width:36px;height:36px;background:var(--bg-input);border:1px solid var(--border);border-radius:4px;cursor:pointer;color:var(--text-muted);font-size:15px;"
                                            title="{{ $ico }}"><i class="{{ $ico }}"></i></button>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                        <div class="form-row-label">
                            <label>Description</label>
                            <textarea name="description" class="form-control" rows="5"></textarea>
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
<div id="svModal" style="display:none;position:fixed;inset:0;z-index:1000;background:rgba(0,0,0,0.6);align-items:center;justify-content:center;">
    <div style="background:var(--bg-card);border:1px solid var(--border);border-radius:8px;width:100%;max-width:520px;max-height:90vh;overflow-y:auto;padding:24px;position:relative;">
        <button onclick="document.getElementById('svModal').style.display='none'" style="position:absolute;top:12px;right:14px;background:none;border:none;color:var(--text-muted);font-size:18px;cursor:pointer;">×</button>
        <div style="font-size:13px;font-weight:600;color:var(--text);margin-bottom:16px;">Edit Service</div>
        <form id="svEditForm" method="POST">
            @csrf @method('PUT')
            <div class="form-row-label"><label>Title <span class="req">*</span></label><input type="text" name="title" id="se_sv_title" class="form-control" required></div>
            <div class="form-row-label"><label>Icon</label><input type="text" name="icon" id="se_sv_icon" class="form-control" placeholder="fas fa-cog"></div>
            <div class="form-row-label"><label>Description</label><textarea name="description" id="se_sv_desc" class="form-control" rows="4"></textarea></div>
            <div class="save-row">
                <button type="submit" class="btn btn-save"><i class="fas fa-floppy-disk btn-icon"></i> Update</button>
            </div>
        </form>
    </div>
</div>

<script>
const svData = @json($services->keyBy('id'));
function openSvEdit(id) {
    const s = svData[id];
    if (!s) return;
    document.getElementById('svEditForm').action = '/admin/frontend/services/' + id;
    document.getElementById('se_sv_title').value = s.title || '';
    document.getElementById('se_sv_icon').value  = s.icon || '';
    document.getElementById('se_sv_desc').value  = s.description || '';
    document.getElementById('svModal').style.display = 'flex';
}
document.addEventListener('DOMContentLoaded', () => showTab('sv-tabs', 'sv_list'));
</script>
@endsection
