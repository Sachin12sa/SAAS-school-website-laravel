@extends('tenant.sms.layouts.app')
@section('style')
@include('tenant.admin.frontend.layouts._styles')
<style>
    .prog-table{width:100%;border-collapse:collapse;background:var(--fe-card);border:1px solid var(--fe-border);border-radius:12px;overflow:hidden}
    .prog-table th{text-align:left;padding:12px 14px;font-size:11px;text-transform:uppercase;letter-spacing:.04em;color:var(--fe-text-d);background:var(--fe-input-bg);border-bottom:1px solid var(--fe-border)}
    .prog-table td{padding:13px 14px;border-bottom:1px solid var(--fe-border);vertical-align:middle;font-size:14px;color:var(--fe-text)}
    .prog-table tr:last-child td{border-bottom:none}
    .prog-badge{display:inline-block;padding:2px 9px;border-radius:999px;font-size:11px;font-weight:700}
    .pb-school{background:#e7f0ff;color:#1d4ed8}.pb-college{background:#fdecef;color:#8B1538}
    .pb-on{background:#e7f7ef;color:#0f7b4f}.pb-off{background:#f1f3f7;color:#7a8699}
    .prog-act{display:inline-flex;gap:6px}
    .prog-act a,.prog-act button{border:1px solid var(--fe-border);background:var(--fe-input-bg);border-radius:8px;padding:6px 10px;font-size:13px;cursor:pointer;color:var(--fe-text);text-decoration:none}
    .prog-act a:hover{border-color:var(--fe-primary);color:var(--fe-primary)}.prog-act .del:hover{border-color:var(--fe-danger);color:var(--fe-danger)}
</style>
@endsection
@section('title', 'Programs')

@section('content')
<div class="page-wrap">
    <div class="page-header" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;">
        <span class="page-title"><i class="fas fa-graduation-cap" style="color:var(--red);margin-right:6px;"></i>Academics Programs</span>
        <div style="display:flex;gap:8px;">
            <form method="POST" action="{{ route('admin.frontend.programs.restore-defaults') }}" class="m-0">@csrf
                <button type="submit" class="btn btn-light" style="border:1px solid var(--fe-border);border-radius:10px;padding:9px 14px;font-weight:600;color:var(--fe-text);">
                    <i class="fas fa-rotate-left"></i> Restore defaults
                </button>
            </form>
            <a href="{{ route('admin.frontend.programs.create') }}" class="btn" style="background:var(--red,#ef233c);color:#fff;border-radius:10px;padding:9px 16px;font-weight:700;text-decoration:none;">
                <i class="fas fa-plus"></i> Add Program
            </a>
        </div>
    </div>

    @if(session('success'))<div class="alert-success">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="alert-danger" style="background:var(--fe-danger-s);color:var(--fe-danger);padding:12px 16px;border-radius:10px;margin-bottom:14px;">{{ session('error') }}</div>@endif

    <p class="settings-panel-note" style="display:block;margin:0 0 16px;color:var(--fe-text-d);font-size:13px;">
        These programs power your public <strong>Academics</strong> section, the home-page program cards, and the program Gallery / Video tabs. Edit freely — changes appear on the website instantly.
    </p>

    <table class="prog-table">
        <thead>
            <tr><th style="width:50px;">#</th><th>Program</th><th>Level</th><th>Galleries</th><th>Home</th><th>Status</th><th style="text-align:right;">Actions</th></tr>
        </thead>
        <tbody>
            @forelse($programs as $i => $program)
                <tr>
                    <td style="color:var(--fe-text-d);">{{ $i + 1 }}</td>
                    <td>
                        <div style="font-weight:700;color:var(--fe-text);">{{ $program->name }}</div>
                        @if($program->badge)<div style="font-size:12px;color:var(--fe-text-d);">{{ $program->badge }} · /{{ $program->slug }}</div>@endif
                    </td>
                    <td><span class="prog-badge {{ $program->level_group === 'college' ? 'pb-college' : 'pb-school' }}">{{ ucfirst($program->level_group) }}</span></td>
                    <td>{{ $program->galleries_count }}</td>
                    <td><span class="prog-badge {{ $program->show_on_home ? 'pb-on' : 'pb-off' }}">{{ $program->show_on_home ? 'Shown' : 'Hidden' }}</span></td>
                    <td><span class="prog-badge {{ $program->is_published ? 'pb-on' : 'pb-off' }}">{{ $program->is_published ? 'Published' : 'Draft' }}</span></td>
                    <td style="text-align:right;">
                        <div class="prog-act" style="justify-content:flex-end;">
                            <a href="{{ route('admin.frontend.programs.edit', $program->id) }}"><i class="fas fa-pen"></i> Edit</a>
                            <form method="POST" action="{{ route('admin.frontend.programs.destroy', $program->id) }}" class="m-0" onsubmit="return confirm('Delete program &quot;{{ $program->name }}&quot;? This cannot be undone.')">
                                @csrf @method('DELETE')
                                <button type="submit" class="del"><i class="fas fa-trash"></i></button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" style="text-align:center;padding:40px;color:var(--fe-text-d);">
                    No programs yet. Click <strong>Restore defaults</strong> to add the standard programs, or <strong>Add Program</strong>.
                </td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
