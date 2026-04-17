@extends('tenant.sms.layouts.app')
@section('style')
@include('tenant.admin.frontend.layouts._styles')
@endsection
@section('page-title', 'Frontend')
@section('title', 'Menu Management')

@section('content')
<div style="padding:20px;">

    {{-- Tabs --}}
    <div id="menu-tabs">
        <div class="tabs">
            <span class="tab-item {{ request('tab','list') === 'list' ? 'active' : '' }}"
                  data-tab="list" onclick="showTab('menu-tabs','list')">
                <i class="fas fa-bars" style="font-size:10px;margin-right:4px;"></i> Menu List
            </span>
            <span class="tab-item {{ request('tab') === 'add' ? 'active' : '' }}"
                  data-tab="add" onclick="showTab('menu-tabs','add')">
                <i class="fas fa-pen-to-square" style="font-size:10px;margin-right:4px;"></i> Add Menu
            </span>
        </div>

        {{-- ── LIST TAB ── --}}
        <div id="tab-list" class="tab-content {{ request('tab','list') === 'list' ? 'active' : '' }}" style="padding:16px 0 0;">

            {{-- Table controls --}}
            <div style="display:flex;align-items:center;justify-content:space-between;padding:0 0 10px;">
                <div class="rpp-wrap">
                    <select id="rpp" onchange="changeRpp(this.value)">
                        <option>25</option><option>50</option><option>100</option>
                    </select>
                    <span>rows per page</span>
                </div>
                <input type="text" class="search-input" placeholder="Search..." id="menu-search"
                       oninput="filterTable()" style="width:200px;">
            </div>

            <div class="table-wrap">
                <table class="data-table" id="menu-table">
                    <thead>
                        <tr>
                            <th style="width:40px;">Sl</th>
                            <th>Menu Type</th>
                            <th>Title</th>
                            <th>Position</th>
                            <th>Sub Menu</th>
                            <th>Publish</th>
                            <th style="width:60px;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($menus as $i => $menu)
                        <tr>
                            <td>{{ $i + 1 }}</td>
                            <td>
                                <span class="badge {{ $menu->menu_type === 'system' ? 'badge-system' : 'badge-custom' }}">
                                    {{ ucfirst($menu->menu_type) }} Menu
                                </span>
                            </td>
                            <td>{{ $menu->title }}</td>
                            <td>{{ $menu->position }}</td>
                            <td>
                                @if($menu->children->isNotEmpty())
                                    <div style="display:flex;flex-direction:column;gap:2px;">
                                        @foreach($menu->children as $child)
                                            <span style="font-size:11px;color:var(--text-muted);">
                                                <i class="fas fa-arrow-down" style="font-size:9px;margin-right:3px;"></i>{{ $child->title }}
                                            </span>
                                        @endforeach
                                    </div>
                                @else
                                    <span style="color:var(--text-dim);">-</span>
                                @endif
                            </td>
                            <td>
                                <label class="toggle" title="{{ $menu->publish ? 'Published' : 'Unpublished' }}"
                                       onclick="toggleMenuPublish({{ $menu->id }}, this)">
                                    <input type="checkbox" {{ $menu->publish ? 'checked' : '' }}>
                                    <span class="toggle-slider"></span>
                                </label>
                            </td>
                            <td>
                                <button class="action-btn" onclick="openEditModal({{ $menu->id }})" title="Edit">
                                    <i class="fas fa-pen"></i>
                                </button>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" style="text-align:center;color:var(--text-dim);padding:28px;">
                                No menu items found. <a href="#" onclick="showTab('menu-tabs','add')" style="color:var(--red-light);">Add one</a>.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Pagination --}}
            <div style="display:flex;justify-content:flex-end;padding:10px 0 0;">
                <div class="pagination">
                    <button class="page-btn">‹</button>
                    <button class="page-btn active">1</button>
                    <button class="page-btn">›</button>
                </div>
            </div>
        </div>

        {{-- ── ADD MENU TAB ── --}}
        <div id="tab-add" class="tab-content {{ request('tab') === 'add' ? 'active' : '' }}" style="padding:16px 0 0;">
            <div class="card">
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.frontend.menus.store') }}" id="add-menu-form">
                        @csrf

                        {{-- Branch --}}
                        <div class="form-row-label">
                            <label>Branch <span class="req">*</span></label>
                            <div class="form-select-wrap" style="max-width:400px;">
                                <select name="branch_id" class="form-control">
                                    <option value="{{ tenant('id') }}">{{ $settings['school_name'] ?? tenant('name') }}</option>
                                </select>
                            </div>
                        </div>

                        {{-- Title --}}
                        <div class="form-row-label">
                            <label>Title <span class="req">*</span></label>
                            <input type="text" name="title" class="form-control" required
                                   value="{{ old('title') }}" style="max-width:400px;">
                        </div>

                        {{-- Position --}}
                        <div class="form-row-label">
                            <label>Position <span class="req">*</span></label>
                            <input type="number" name="position" class="form-control" required
                                   value="{{ old('position', ($menus->count() + 1)) }}" min="1" style="max-width:120px;">
                        </div>

                        {{-- Publish --}}
                        <div class="form-row-label">
                            <label>Publish</label>
                            <div class="toggle-wrap">
                                <label class="toggle">
                                    <input type="checkbox" name="publish" value="1" {{ old('publish', '1') ? 'checked' : '' }}>
                                    <span class="toggle-slider"></span>
                                </label>
                            </div>
                        </div>

                        {{-- Target New Window --}}
                        <div class="form-row-label">
                            <label>Target New Window</label>
                            <div class="toggle-wrap">
                                <label class="toggle">
                                    <input type="checkbox" name="target_new_window" value="1">
                                    <span class="toggle-slider"></span>
                                </label>
                            </div>
                        </div>

                        {{-- External URL --}}
                        <div class="form-row-label">
                            <label>External Url</label>
                            <div class="toggle-wrap">
                                <label class="toggle">
                                    <input type="checkbox" name="is_external" value="1" id="ext-toggle"
                                           onchange="toggleExternalLink(this)">
                                    <span class="toggle-slider"></span>
                                </label>
                            </div>
                        </div>

                        {{-- External Link --}}
                        <div class="form-row-label" id="ext-link-row" style="display:none;">
                            <label>External Link</label>
                            <input type="url" name="external_link" class="form-control" style="max-width:400px;"
                                   value="{{ old('external_link') }}">
                        </div>

                        {{-- Parent Menu --}}
                        <div class="form-row-label">
                            <label>Parent Menu</label>
                            <div class="form-select-wrap" style="max-width:400px;">
                                <select name="parent_id" class="form-control">
                                    <option value="">Select</option>
                                    @foreach($parents as $p)
                                        <option value="{{ $p->id }}" {{ old('parent_id') == $p->id ? 'selected' : '' }}>
                                            {{ $p->title }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="save-row">
                            <button type="submit" class="btn btn-save">
                                <i class="fas fa-circle-plus btn-icon"></i> Save
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

</div>

{{-- Edit Modal --}}
<div id="edit-modal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.6);z-index:999;align-items:center;justify-content:center;">
    <div class="card" style="width:500px;max-height:80vh;overflow-y:auto;">
        <div class="card-header" style="justify-content:space-between;">
            <span class="card-title">Edit Menu</span>
            <button onclick="closeEditModal()" style="background:none;border:none;color:var(--text-muted);cursor:pointer;font-size:16px;">✕</button>
        </div>
        <div class="card-body">
            <form method="POST" id="edit-form">
                @csrf @method('PUT')
                <div class="form-row-label">
                    <label>Title <span class="req">*</span></label>
                    <input type="text" name="title" id="edit-title" class="form-control" required>
                </div>
                <div class="form-row-label">
                    <label>Position <span class="req">*</span></label>
                    <input type="number" name="position" id="edit-position" class="form-control" min="1" style="max-width:120px;">
                </div>
                <div class="form-row-label">
                    <label>Publish</label>
                    <div class="toggle-wrap">
                        <label class="toggle">
                            <input type="checkbox" name="publish" id="edit-publish" value="1">
                            <span class="toggle-slider"></span>
                        </label>
                    </div>
                </div>
                <div class="form-row-label">
                    <label>Target New Window</label>
                    <div class="toggle-wrap">
                        <label class="toggle">
                            <input type="checkbox" name="target_new_window" id="edit-target" value="1">
                            <span class="toggle-slider"></span>
                        </label>
                    </div>
                </div>
                <div class="form-row-label">
                    <label>External Url</label>
                    <div class="toggle-wrap">
                        <label class="toggle">
                            <input type="checkbox" name="is_external" id="edit-external" value="1"
                                   onchange="document.getElementById('edit-ext-link-row').style.display=this.checked?'grid':'none'">
                            <span class="toggle-slider"></span>
                        </label>
                    </div>
                </div>
                <div class="form-row-label" id="edit-ext-link-row" style="display:none;">
                    <label>External Link</label>
                    <input type="url" name="external_link" id="edit-ext-link" class="form-control">
                </div>
                <div class="form-row-label">
                    <label>Parent Menu</label>
                    <div class="form-select-wrap">
                        <select name="parent_id" id="edit-parent" class="form-control">
                            <option value="">Select</option>
                            @foreach($parents as $p)
                                <option value="{{ $p->id }}">{{ $p->title }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="save-row">
                    <button type="submit" class="btn btn-save"><i class="fas fa-circle-check btn-icon"></i> Update</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
// Store menu data for JS use
const menuData = @json($menus->keyBy('id'));

function filterTable() {
    const q = document.getElementById('menu-search').value.toLowerCase();
    document.querySelectorAll('#menu-table tbody tr').forEach(row => {
        row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
}

function toggleMenuPublish(id, label) {
    fetch('{{ url('/admin/frontend/menus') }}/' + id + '/toggle', {
        method: 'PATCH',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
            'Accept': 'application/json'
        }
    }).then(r => r.json()).then(data => {
        label.querySelector('input').checked = data.publish;
    });
}

function openEditModal(id) {
    const m = menuData[id];
    if (!m) return;
    document.getElementById('edit-form').action = '/admin/frontend/menus/' + id;
    document.getElementById('edit-title').value    = m.title;
    document.getElementById('edit-position').value = m.position;
    document.getElementById('edit-publish').checked  = m.publish;
    document.getElementById('edit-target').checked   = m.target_new_window;
    document.getElementById('edit-external').checked = m.is_external;
    document.getElementById('edit-ext-link').value   = m.external_link || '';
    document.getElementById('edit-parent').value     = m.parent_id || '';
    document.getElementById('edit-ext-link-row').style.display = m.is_external ? 'grid' : 'none';
    document.getElementById('edit-modal').style.display = 'flex';
}

function closeEditModal() {
    document.getElementById('edit-modal').style.display = 'none';
}

function toggleExternalLink(el) {
    document.getElementById('ext-link-row').style.display = el.checked ? 'grid' : 'none';
}

// Close modal on backdrop click
document.getElementById('edit-modal').addEventListener('click', function(e) {
    if (e.target === this) closeEditModal();
});

// Open add tab if redirected with error on store
@if($errors->any() && old('_form') === 'add')
    showTab('menu-tabs','add');
@endif
</script>
@endpush
