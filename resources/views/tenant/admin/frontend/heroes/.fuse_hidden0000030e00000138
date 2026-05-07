@extends('tenant.sms.layouts.app')
@section('style')
@include('tenant.admin.frontend.layouts._styles')
@endsection
@section('title', 'Page Heroes')

@section('content')
<div class="page-wrap">
    <div class="page-header">
        <span class="page-title">
            <i class="fas fa-images" style="color:var(--red);margin-right:6px;"></i>Page Heroes
        </span>
        <p style="font-size:12px;color:var(--fe-text-d);margin-top:4px;">
            Control the hero/banner section for every page on your public website.
        </p>
    </div>

    @if(session('success'))
        <div class="alert-success">{{ session('success') }}</div>
    @endif

    <div class="card" style="margin-top:14px;">
        <div class="card-body" style="padding:0;">
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width:44px;">SI</th>
                        <th>Page</th>
                        <th>Heading</th>
                        <th style="width:90px;">Status</th>
                        <th style="width:80px;">Action</th>
                    </tr>
                </thead>
                <tbody>
                @foreach($heroes as $i => $hero)
                    <tr>
                        <td>{{ $i + 1 }}</td>
                        <td>
                            <div style="font-weight:600;color:var(--fe-text);">{{ $hero->page_label }}</div>
                            <div style="font-size:11px;color:var(--fe-text-d);">slug: {{ $hero->page_slug }}</div>
                        </td>
                        <td style="max-width:260px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                            {{ $hero->heading ?: '—' }}
                        </td>
                        <td>
                            <span style="display:inline-block;padding:2px 10px;border-radius:20px;font-size:11px;font-weight:600;
                                {{ $hero->is_active ? 'background:rgba(16,185,129,.12);color:#10b981' : 'background:rgba(239,68,68,.10);color:#ef4444' }}">
                                {{ $hero->is_active ? 'Active' : 'Hidden' }}
                            </span>
                        </td>
                        <td>
                            <a href="{{ route('admin.frontend.heroes.edit', $hero) }}"
                               class="btn-icon-sm btn-edit" title="Edit">
                                <i class="fas fa-pen"></i>
                            </a>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
