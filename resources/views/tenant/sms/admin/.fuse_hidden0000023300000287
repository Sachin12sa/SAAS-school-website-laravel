{{-- ============================================================
     LOGIN DEACTIVATE — Admin Control Panel
     Reusable for: students, parents, employees
     Usage: @include or yield from dedicated controller views

     Required variables:
       $userType     — 'students' | 'parents' | 'employees'
       $title        — page heading (e.g. "Student Login Access")
       $users        — paginated/collection of User models
       $columns      — array of column definitions for the table
       $toggleRoute  — route name for AJAX toggle (e.g. 'admin.login.toggle')
     ============================================================ --}}

@extends('tenant.sms.layouts.app')
@section('title', $title ?? 'Login Access Control')

@section('style')
<style>
    /* ── Page wrapper gradient ──────────────────────────────────────── */
    .ld-page-bg {
        min-height: 100vh;
        background: linear-gradient(135deg, #3730a3 0%, #0d9488 55%, #06b6d4 100%);
    }

    /* ── Glass card ─────────────────────────────────────────────────── */
    .ld-card {
        background: rgba(255,255,255,0.12);
        backdrop-filter: blur(20px) saturate(160%);
        -webkit-backdrop-filter: blur(20px) saturate(160%);
        border: 1px solid rgba(255,255,255,0.20);
        border-radius: 18px;
        box-shadow: 0 8px 32px rgba(0,0,0,0.18), inset 0 1px 0 rgba(255,255,255,0.18);
        transition: box-shadow 0.3s ease;
        overflow: hidden;
    }
    html.dark .ld-card {
        background: rgba(0,0,0,0.35);
        border-color: rgba(255,255,255,0.08);
    }

    /* ── Table ──────────────────────────────────────────────────────── */
    .ld-table { width:100%; border-collapse:collapse; }
    .ld-table thead th {
        padding: 11px 14px;
        font-size: .72rem; font-weight: 700; letter-spacing: .07em; text-transform: uppercase;
        color: rgba(255,255,255,0.60);
        border-bottom: 1px solid rgba(255,255,255,0.10);
        background: rgba(0,0,0,0.12);
        white-space: nowrap;
    }
    .ld-table tbody tr {
        border-bottom: 1px solid rgba(255,255,255,0.06);
        transition: background 0.15s;
    }
    .ld-table tbody tr:hover { background: rgba(255,255,255,0.06); }
    .ld-table tbody td {
        padding: 10px 14px; font-size: .83rem;
        color: rgba(255,255,255,0.85); vertical-align: middle;
    }

    /* ── Toggle switch ──────────────────────────────────────────────── */
    .vs-toggle {
        position: relative; display: inline-block; width: 48px; height: 26px; cursor: pointer;
    }
    .vs-toggle input { opacity: 0; width: 0; height: 0; }
    .vs-toggle-slider {
        position: absolute; inset: 0;
        background: rgba(239,68,68,0.6);
        border-radius: 26px;
        transition: background 0.3s, box-shadow 0.3s;
        border: 1px solid rgba(255,255,255,0.15);
    }
    .vs-toggle-slider::before {
        content: '';
        position: absolute; height: 18px; width: 18px;
        left: 3px; bottom: 3px;
        background: white; border-radius: 50%;
        transition: transform 0.25s cubic-bezier(0.34,1.56,0.64,1);
        box-shadow: 0 1px 4px rgba(0,0,0,0.3);
    }
    .vs-toggle input:checked + .vs-toggle-slider {
        background: linear-gradient(135deg, #0d9488, #06b6d4);
        box-shadow: 0 0 10px rgba(6,182,212,0.5);
    }
    .vs-toggle input:checked + .vs-toggle-slider::before { transform: translateX(22px); }

    /* ── Status badge ───────────────────────────────────────────────── */
    .vs-badge-active {
        display: inline-flex; align-items: center; gap: 5px;
        padding: 3px 10px; border-radius: 20px; font-size: .71rem; font-weight: 700;
        background: rgba(34,197,94,0.15); color: #4ade80; border: 1px solid rgba(34,197,94,0.3);
    }
    .vs-badge-inactive {
        display: inline-flex; align-items: center; gap: 5px;
        padding: 3px 10px; border-radius: 20px; font-size: .71rem; font-weight: 700;
        background: rgba(239,68,68,0.15); color: #f87171; border: 1px solid rgba(239,68,68,0.3);
    }
    .vs-dot { width: 6px; height: 6px; border-radius: 50%; flex-shrink: 0; }

    /* ── Search bar ─────────────────────────────────────────────────── */
    .ld-search {
        background: rgba(255,255,255,0.10); border: 1px solid rgba(255,255,255,0.20);
        border-radius: 10px; padding: 8px 14px; color: #fff; font-size: .84rem;
        outline: none; transition: border-color .2s, background .2s;
        width: 100%; max-width: 280px;
    }
    .ld-search::placeholder { color: rgba(255,255,255,0.40); }
    .ld-search:focus { border-color: rgba(6,182,212,0.60); background: rgba(255,255,255,0.15); }

    /* ── Filter tabs ────────────────────────────────────────────────── */
    .ld-filter-tab {
        padding: 6px 16px; border-radius: 10px; font-size: .78rem; font-weight: 600; cursor: pointer;
        background: transparent; border: 1px solid rgba(255,255,255,0.15); color: rgba(255,255,255,0.65);
        transition: all .2s;
    }
    .ld-filter-tab.active, .ld-filter-tab:hover {
        background: linear-gradient(135deg, rgba(13,148,136,0.4), rgba(6,182,212,0.4));
        border-color: rgba(6,182,212,0.50); color: #fff;
    }

    /* ── Avatar ─────────────────────────────────────────────────────── */
    .ld-avatar {
        width: 34px; height: 34px; border-radius: 9px; object-fit: cover;
        border: 2px solid rgba(255,255,255,0.15);
    }

    /* ── Empty state ────────────────────────────────────────────────── */
    .ld-empty { text-align:center; padding: 48px 20px; color: rgba(255,255,255,0.40); }
    .ld-empty i { font-size: 2.5rem; display:block; margin-bottom: 12px; opacity:.4; }

    /* ── Bulk action bar ────────────────────────────────────────────── */
    .ld-bulk-bar {
        display: none; align-items: center; gap: 10px; padding: 10px 16px;
        background: rgba(55,48,163,0.35); border-radius: 10px;
        border: 1px solid rgba(55,48,163,0.4); margin-bottom: 12px;
        backdrop-filter: blur(10px);
    }
    .ld-bulk-bar.visible { display: flex; }
</style>
@endsection

@section('content')
<div class="app-content">
    <div class="container-fluid py-4 px-3 px-md-4">

        {{-- ── Page header ── --}}
        <div class="d-flex align-items-start justify-content-between mb-4 gap-3 flex-wrap">
            <div>
                <h4 class="fw-bold mb-1" style="color:#fff;text-shadow:0 1px 8px rgba(0,0,0,.3);">
                    <i class="bi bi-person-x-fill me-2" style="color:#06b6d4;"></i>
                    {{ $title ?? 'Login Access Control' }}
                </h4>
                <p class="mb-0" style="color:rgba(255,255,255,.55);font-size:.84rem;">
                    Enable or disable login access for users. Deactivated users cannot sign in.
                </p>
            </div>
            {{-- Stats chips --}}
            <div class="d-flex gap-2 flex-wrap">
                <div class="d-flex align-items-center gap-2 px-3 py-2 rounded-3"
                     style="background:rgba(34,197,94,.15);border:1px solid rgba(34,197,94,.25);">
                    <span style="width:8px;height:8px;border-radius:50%;background:#4ade80;box-shadow:0 0 6px #4ade80;"></span>
                    <span style="font-size:.78rem;color:#4ade80;font-weight:600;">
                        {{ $users->where('status', 1)->count() }} Active
                    </span>
                </div>
                <div class="d-flex align-items-center gap-2 px-3 py-2 rounded-3"
                     style="background:rgba(239,68,68,.15);border:1px solid rgba(239,68,68,.25);">
                    <span style="width:8px;height:8px;border-radius:50%;background:#f87171;"></span>
                    <span style="font-size:.78rem;color:#f87171;font-weight:600;">
                        {{ $users->where('status', 0)->count() }} Deactivated
                    </span>
                </div>
            </div>
        </div>

        {{-- ── Flash messages ── --}}
        @if(session('success'))
        <div class="alert mb-3 d-flex align-items-center gap-2 rounded-3"
             style="background:rgba(34,197,94,.15);border:1px solid rgba(34,197,94,.3);color:#4ade80;">
            <i class="bi bi-check-circle-fill"></i> {{ session('success') }}
        </div>
        @endif

        {{-- ── Main card ── --}}
        <div class="ld-card">
            {{-- Toolbar ── --}}
            <div class="d-flex align-items-center justify-content-between gap-2 flex-wrap p-4 pb-3"
                 style="border-bottom:1px solid rgba(255,255,255,.08);">

                {{-- Filter tabs --}}
                <div class="d-flex gap-2 flex-wrap">
                    <button class="ld-filter-tab active" data-filter="all"
                            onclick="ldFilter(this,'all')">All Users</button>
                    <button class="ld-filter-tab" data-filter="active"
                            onclick="ldFilter(this,'active')">Active</button>
                    <button class="ld-filter-tab" data-filter="inactive"
                            onclick="ldFilter(this,'inactive')">Deactivated</button>
                </div>

                {{-- Search --}}
                <div class="position-relative">
                    <i class="bi bi-search position-absolute" style="top:50%;transform:translateY(-50%);left:12px;color:rgba(255,255,255,.35);font-size:.8rem;"></i>
                    <input type="text" class="ld-search" id="ldSearchInput"
                           placeholder="Search by name or username…" style="padding-left:36px;"
                           oninput="ldSearch(this.value)">
                </div>
            </div>

            {{-- Bulk action bar --}}
            <div class="ld-bulk-bar mx-4 mt-3" id="ldBulkBar">
                <i class="bi bi-check2-square" style="color:#06b6d4;"></i>
                <span id="ldBulkCount" style="font-size:.83rem;color:rgba(255,255,255,.80);font-weight:600;">0 selected</span>
                <div class="ms-auto d-flex gap-2">
                    <button onclick="ldBulkAction('activate')"
                            class="btn btn-sm px-3 fw-semibold"
                            style="background:linear-gradient(135deg,#0d9488,#06b6d4);color:#fff;border:none;border-radius:8px;">
                        <i class="bi bi-check-circle me-1"></i>Activate All
                    </button>
                    <button onclick="ldBulkAction('deactivate')"
                            class="btn btn-sm px-3 fw-semibold"
                            style="background:rgba(239,68,68,.6);color:#fff;border:none;border-radius:8px;">
                        <i class="bi bi-x-circle me-1"></i>Deactivate All
                    </button>
                </div>
            </div>

            {{-- Table ── --}}
            <div class="table-responsive">
                <table class="ld-table" id="ldTable">
                    <thead>
                        <tr>
                            <th style="width:40px;">
                                <input type="checkbox" id="ldSelectAll" onchange="ldSelectAll(this)"
                                       class="form-check-input" style="margin:0;">
                            </th>
                            <th>User</th>
                            <th>Username</th>
                            @if(isset($showClass) && $showClass)
                            <th>Class / Section</th>
                            @endif
                            @if(isset($showRole) && $showRole)
                            <th>Role</th>
                            @endif
                            <th>Mobile</th>
                            <th>Status</th>
                            <th style="text-align:center;">Login Access</th>
                        </tr>
                    </thead>
                    <tbody id="ldTableBody">
                        @forelse($users as $u)
                        <tr data-id="{{ $u->id }}"
                            data-status="{{ $u->status ?? 1 }}"
                            data-name="{{ strtolower($u->name . ' ' . $u->last_name) }}">

                            {{-- Checkbox --}}
                            <td>
                                <input type="checkbox" class="form-check-input ld-row-check"
                                       style="margin:0;" onchange="ldUpdateBulk()"
                                       value="{{ $u->id }}">
                            </td>

                            {{-- User --}}
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <img src="{{ $u->profileUrl() }}" alt="{{ $u->name }}" class="ld-avatar"
                                         onerror="this.src='{{ asset('dist/assets/img/default-profile.png') }}';">
                                    <div>
                                        <div style="font-weight:600;font-size:.84rem;">
                                            {{ $u->name }} {{ $u->last_name }}
                                        </div>
                                        @if($u->email)
                                        <div style="font-size:.72rem;color:rgba(255,255,255,.45);">{{ $u->email }}</div>
                                        @endif
                                    </div>
                                </div>
                            </td>

                            {{-- Username (email used as login) --}}
                            <td style="font-size:.8rem;color:rgba(255,255,255,.65);">
                                {{ $u->username ?? $u->email ?? '—' }}
                            </td>

                            @if(isset($showClass) && $showClass)
                            <td style="font-size:.8rem;">
                                @if($u->class)
                                    <span style="color:rgba(255,255,255,.70);">{{ $u->class->name ?? '—' }}</span>
                                    @if($u->section)
                                    <span style="color:rgba(6,182,212,.7);"> / {{ $u->section->name }}</span>
                                    @endif
                                @else
                                    <span style="color:rgba(255,255,255,.30);">—</span>
                                @endif
                            </td>
                            @endif

                            @if(isset($showRole) && $showRole)
                            <td>
                                @php
                                    $roleLabels = [1=>'Admin',2=>'Employee',3=>'Student',4=>'Parent'];
                                    $roleLabel  = $roleLabels[$u->user_type] ?? 'User';
                                @endphp
                                <span style="font-size:.75rem;padding:2px 9px;border-radius:20px;background:rgba(55,48,163,.3);color:#a5b4fc;border:1px solid rgba(55,48,163,.4);font-weight:600;">
                                    {{ $roleLabel }}
                                </span>
                            </td>
                            @endif

                            {{-- Mobile --}}
                            <td style="font-size:.8rem;color:rgba(255,255,255,.60);">
                                {{ $u->mobile_number ?? '—' }}
                            </td>

                            {{-- Status badge --}}
                            <td>
                                @if(($u->status ?? 1) == 1)
                                <span class="vs-badge-active">
                                    <span class="vs-dot" style="background:#4ade80;box-shadow:0 0 4px #4ade80;"></span>Active
                                </span>
                                @else
                                <span class="vs-badge-inactive">
                                    <span class="vs-dot" style="background:#f87171;"></span>Deactivated
                                </span>
                                @endif
                            </td>

                            {{-- Toggle --}}
                            <td style="text-align:center;">
                                <label class="vs-toggle" title="{{ ($u->status ?? 1) == 1 ? 'Click to deactivate' : 'Click to activate' }}">
                                    <input type="checkbox"
                                           {{ ($u->status ?? 1) == 1 ? 'checked' : '' }}
                                           onchange="ldToggle({{ $u->id }}, this)">
                                    <span class="vs-toggle-slider"></span>
                                </label>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="8">
                                <div class="ld-empty">
                                    <i class="bi bi-person-x"></i>
                                    <div style="font-size:.9rem;font-weight:600;color:rgba(255,255,255,.5);">No users found</div>
                                    <div style="font-size:.78rem;margin-top:4px;">No records match the current filter.</div>
                                </div>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Pagination ── --}}
            @if($users instanceof \Illuminate\Pagination\LengthAwarePaginator && $users->hasPages())
            <div class="d-flex justify-content-between align-items-center p-4 pt-3"
                 style="border-top:1px solid rgba(255,255,255,.08);">
                <div style="font-size:.78rem;color:rgba(255,255,255,.45);">
                    Showing {{ $users->firstItem() }}–{{ $users->lastItem() }} of {{ $users->total() }} users
                </div>
                <div>{{ $users->links() }}</div>
            </div>
            @endif
        </div>

    </div>
</div>
@endsection

@section('script')
<script>
(function () {

    /* ── Toggle single user login ────────────────────────────────── */
    window.ldToggle = function (userId, checkbox) {
        var row    = checkbox.closest('tr');
        var active = checkbox.checked ? 1 : 0;
        var csrfToken = document.querySelector('meta[name="csrf-token"]').content;

        fetch('{{ route("admin.login.toggle") }}', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': csrfToken,
                'X-Requested-With': 'XMLHttpRequest',
                'Content-Type': 'application/json',
                'Accept': 'application/json',
            },
            body: JSON.stringify({ user_id: userId, status: active }),
        })
        .then(r => r.json())
        .then(res => {
            if (res.success) {
                // Update data-status
                row.setAttribute('data-status', active);

                // Update badge cell (status column = 6th td, index 5)
                var badgeCell = row.querySelectorAll('td')[5];
                if (badgeCell) {
                    badgeCell.innerHTML = active == 1
                        ? '<span class="vs-badge-active"><span class="vs-dot" style="background:#4ade80;box-shadow:0 0 4px #4ade80;"></span>Active</span>'
                        : '<span class="vs-badge-inactive"><span class="vs-dot" style="background:#f87171;"></span>Deactivated</span>';
                }

                // Brief flash on row
                row.style.transition = 'background 0.3s';
                row.style.background = active == 1 ? 'rgba(34,197,94,0.10)' : 'rgba(239,68,68,0.10)';
                setTimeout(function () { row.style.background = ''; }, 1200);
            } else {
                // Revert the toggle on failure
                checkbox.checked = !checkbox.checked;
                alert(res.message || 'Failed to update. Please try again.');
            }
        })
        .catch(function () {
            checkbox.checked = !checkbox.checked;
            alert('Network error. Please check your connection.');
        });
    };

    /* ── Search ──────────────────────────────────────────────────── */
    window.ldSearch = function (query) {
        var q    = query.toLowerCase().trim();
        var rows = document.querySelectorAll('#ldTableBody tr[data-id]');
        rows.forEach(function (row) {
            var name = row.getAttribute('data-name') || '';
            row.style.display = (!q || name.includes(q)) ? '' : 'none';
        });
    };

    /* ── Filter tabs ─────────────────────────────────────────────── */
    window.ldFilter = function (btn, filter) {
        document.querySelectorAll('.ld-filter-tab').forEach(function (t) { t.classList.remove('active'); });
        btn.classList.add('active');

        var rows = document.querySelectorAll('#ldTableBody tr[data-id]');
        rows.forEach(function (row) {
            var status = parseInt(row.getAttribute('data-status'), 10);
            if (filter === 'all')      row.style.display = '';
            else if (filter === 'active')   row.style.display = (status === 1) ? '' : 'none';
            else if (filter === 'inactive') row.style.display = (status === 0) ? '' : 'none';
        });
    };

    /* ── Select all ──────────────────────────────────────────────── */
    window.ldSelectAll = function (masterCb) {
        document.querySelectorAll('.ld-row-check').forEach(function (cb) {
            cb.checked = masterCb.checked;
        });
        ldUpdateBulk();
    };

    window.ldUpdateBulk = function () {
        var checked = document.querySelectorAll('.ld-row-check:checked');
        var bar     = document.getElementById('ldBulkBar');
        var count   = document.getElementById('ldBulkCount');
        if (checked.length > 0) {
            bar.classList.add('visible');
            count.textContent = checked.length + ' selected';
        } else {
            bar.classList.remove('visible');
        }
    };

    /* ── Bulk action ─────────────────────────────────────────────── */
    window.ldBulkAction = function (action) {
        var ids = Array.from(document.querySelectorAll('.ld-row-check:checked')).map(function (cb) {
            return parseInt(cb.value, 10);
        });
        if (!ids.length) return;

        var status    = action === 'activate' ? 1 : 0;
        var csrfToken = document.querySelector('meta[name="csrf-token"]').content;

        fetch('{{ route("admin.login.toggle.bulk") }}', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': csrfToken,
                'X-Requested-With': 'XMLHttpRequest',
                'Content-Type': 'application/json',
                'Accept': 'application/json',
            },
            body: JSON.stringify({ user_ids: ids, status: status }),
        })
        .then(r => r.json())
        .then(res => {
            if (res.success) {
                // Refresh the page to show updated state
                window.location.reload();
            } else {
                alert(res.message || 'Bulk action failed.');
            }
        })
        .catch(function () { alert('Network error.'); });
    };

})();
</script>
@endsection
