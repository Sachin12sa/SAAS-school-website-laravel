@extends('tenant.sms.layouts.app')
@section('style')
@include('tenant.admin.frontend.layouts._styles')
<style>
    .prog-table{width:100%;border-collapse:collapse;background:var(--fe-card);border:1px solid var(--fe-border);border-radius:12px;overflow:hidden}
    .prog-table th{text-align:left;padding:12px 14px;font-size:11px;text-transform:uppercase;letter-spacing:.04em;color:var(--fe-text-d);background:var(--fe-input-bg);border-bottom:1px solid var(--fe-border)}
    .prog-table td{padding:13px 14px;border-bottom:1px solid var(--fe-border);vertical-align:middle;font-size:14px;color:var(--fe-text)}
    .prog-table tr:last-child td{border-bottom:none}
    .prog-badge{display:inline-block;padding:2px 9px;border-radius:999px;font-size:11px;font-weight:700}
    .pb-acad{background:#e7f0ff;color:#1d4ed8}.pb-cocur{background:#fdecef;color:#8B1538}
    .pb-on{background:#e7f7ef;color:#0f7b4f}.pb-off{background:#f1f3f7;color:#7a8699}
    .prog-act a,.prog-act button{border:1px solid var(--fe-border);background:var(--fe-input-bg);border-radius:8px;padding:6px 10px;font-size:13px;cursor:pointer;color:var(--fe-text);text-decoration:none}
    .prog-act a:hover{border-color:var(--fe-primary);color:var(--fe-primary)}.prog-act .del:hover{border-color:var(--fe-danger);color:var(--fe-danger)}
</style>
@endsection
@section('title', 'Learning Partners')

@section('content')
<div class="page-wrap">
    <div class="page-header" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;">
        <span class="page-title"><i class="fas fa-handshake" style="color:var(--red);margin-right:6px;"></i>Learning Partners</span>
        <div style="display:flex;gap:8px;">
            <form method="POST" action="{{ route('admin.frontend.partners.restore-defaults') }}" class="m-0">@csrf
                <button type="submit" class="btn btn-light" style="border:1px solid var(--fe-border);border-radius:10px;padding:9px 14px;font-weight:600;color:var(--fe-text);"><i class="fas fa-rotate-left"></i> Restore defaults</button>
            </form>
            <a href="{{ route('admin.frontend.partners.create') }}" class="btn" style="background:var(--red,#ef233c);color:#fff;border-radius:10px;padding:9px 16px;font-weight:700;text-decoration:none;"><i class="fas fa-plus"></i> Add Partner</a>
        </div>
    </div>

    @if(session('success'))<div class="alert-success">{{ session('success') }}</div>@endif

    <p style="margin:0 0 16px;color:var(--fe-text-d);font-size:13px;">Partners appear on your <strong>Academics</strong> landing page and on each program's pages they're attached to.</p>

    <table class="prog-table">
        <thead><tr><th style="width:50px;">#</th><th>Partner</th><th>Category</th><th>Programs</th><th>Status</th><th style="text-align:right;">Actions</th></tr></thead>
        <tbody>
            @forelse($partners as $i => $partner)
                <tr>
                    <td style="color:var(--fe-text-d);">{{ $i + 1 }}</td>
                    <td>
                        <div style="font-weight:700;color:var(--fe-text);">{{ $partner->name }}</div>
                        @if($partner->description)<div style="font-size:12px;color:var(--fe-text-d);">{{ \Illuminate\Support\Str::limit($partner->description, 60) }}</div>@endif
                    </td>
                    <td><span class="prog-badge {{ $partner->category === 'co_curricular' ? 'pb-cocur' : 'pb-acad' }}">{{ $partner->category === 'co_curricular' ? 'Co-Curricular' : 'Academic' }}</span></td>
                    <td>{{ $partner->programs_count }}</td>
                    <td><span class="prog-badge {{ $partner->is_published ? 'pb-on' : 'pb-off' }}">{{ $partner->is_published ? 'Published' : 'Draft' }}</span></td>
                    <td style="text-align:right;">
                        <div class="prog-act" style="display:inline-flex;gap:6px;justify-content:flex-end;">
                            <a href="{{ route('admin.frontend.partners.edit', $partner->id) }}"><i class="fas fa-pen"></i> Edit</a>
                            <form method="POST" action="{{ route('admin.frontend.partners.destroy', $partner->id) }}" class="m-0" onsubmit="return confirm('Delete partner &quot;{{ $partner->name }}&quot;?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="del"><i class="fas fa-trash"></i></button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" style="text-align:center;padding:40px;color:var(--fe-text-d);">No partners yet. Click <strong>Restore defaults</strong> or <strong>Add Partner</strong>.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
