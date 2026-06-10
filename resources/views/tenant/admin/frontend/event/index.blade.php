@extends('tenant.sms.layouts.app')
@section('style')
@include('tenant.admin.frontend.layouts._styles')
@endsection
@section('title', 'Events')

@section('content')
<div class="page-wrap">
    <div class="page-header">
        <span class="page-title"><i class="fas fa-calendar-days" style="color:var(--red);margin-right:6px;"></i>Events</span>
    </div>

    @if(session('success'))
        <div class="alert-success">{{ session('success') }}</div>
    @endif

    <div id="ev-tabs">
        <div class="tabs">
            <span class="tab-item active" data-tab="ev_list" onclick="showTab('ev-tabs','ev_list')">Event List</span>
            <span class="tab-item" data-tab="ev_add" onclick="showTab('ev-tabs','ev_add')">{{ isset($event) ? 'Edit Event' : 'Add Event' }}</span>
        </div>

        <div id="tab-ev_list" class="tab-content">
            <div class="card" style="margin-top:14px;">
                <div class="card-body" style="padding:0;">
                    <div class="table-toolbar">
                        <input type="text" class="tbl-search" placeholder="Search..." onkeyup="filterTable('evTable',this.value)">
                    </div>
                    <table class="data-table" id="evTable">
                        <thead>
                            <tr>
                                <th style="width:44px;">SI</th>
                                <th style="width:70px;">Image</th>
                                <th>Event</th>
                                <th style="width:145px;">Date</th>
                                <th style="width:110px;">Status</th>
                                <th style="width:110px;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                        @forelse($events as $i => $row)
                            <tr>
                                <td>{{ $i + 1 }}</td>
                                <td>
                                    @if($row->featured_image)
                                        <img src="{{ url(Storage::url($row->featured_image)) }}" style="width:54px;height:36px;object-fit:cover;border-radius:3px;">
                                    @else
                                        <div style="width:54px;height:36px;background:var(--fe-input-bg);border-radius:3px;display:flex;align-items:center;justify-content:center;color:var(--fe-text-d);font-size:12px;"><i class="fas fa-calendar"></i></div>
                                    @endif
                                </td>
                                <td>
                                    <strong>{{ $row->title }}</strong>
                                    <div style="font-size:11px;color:var(--fe-text-d);">{{ $row->venue ?: 'No venue added' }}</div>
                                </td>
                                <td style="font-size:11px;color:var(--fe-text-d);">
                                    {{ $row->start_date?->format('M d, Y g:i A') ?? '—' }}
                                </td>
                                <td>
                                    <span style="display:inline-flex;padding:4px 8px;border-radius:999px;background:var(--fe-input-bg);font-size:11px;font-weight:700;color:var(--fe-text);">
                                        {{ ucfirst($row->status) }}
                                    </span>
                                </td>
                                <td>
                                    <div class="action-btns">
                                        <a href="{{ route('admin.frontend.events.edit', $row->id) }}" class="btn-icon-sm btn-edit" title="Edit"><i class="fas fa-pen"></i></a>
                                        <form method="POST" action="{{ route('admin.frontend.events.destroy', $row->id) }}" onsubmit="return confirm('Delete event?')">
                                            @csrf @method('DELETE')
                                            <button class="btn-icon-sm btn-del" title="Delete"><i class="fas fa-trash"></i></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" style="text-align:center;color:var(--fe-text-d);padding:28px;">No events yet.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div id="tab-ev_add" class="tab-content">
            <div class="card" style="margin-top:14px;">
                <div class="card-body">
                    <form method="POST" action="{{ isset($event) ? route('admin.frontend.events.update', $event->id) : route('admin.frontend.events.store') }}" enctype="multipart/form-data">
                        @csrf
                        @if(isset($event)) @method('PUT') @endif

                        <div class="form-row-label">
                            <label>Title <span class="req">*</span></label>
                            <input type="text" name="title" class="form-control" required value="{{ old('title', $event->title ?? '') }}" placeholder="Annual Day, Sports Meet...">
                        </div>
                        <div class="form-row-label">
                            <label>Description</label>
                            <textarea name="description" class="form-control" rows="6">{{ old('description', $event->description ?? '') }}</textarea>
                        </div>
                        <div class="form-row-label">
                            <label>Venue</label>
                            <input type="text" name="venue" class="form-control" value="{{ old('venue', $event->venue ?? '') }}" placeholder="School auditorium">
                        </div>
                        <div class="form-row-label">
                            <label>Photo Gallery</label>
                            <div class="form-select-wrap" style="max-width:300px;">
                                <select name="gallery_id" class="form-control">
                                    <option value="">— No gallery —</option>
                                    @foreach($galleries ?? [] as $gal)
                                        <option value="{{ $gal->id }}" {{ (string) old('gallery_id', $event->gallery_id ?? '') === (string) $gal->id ? 'selected' : '' }}>{{ $gal->title }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div style="color:#8a94a6;font-size:12px;margin-top:6px;">Link an album — its photos show on this event's page.</div>
                        </div>
                        <div class="form-row-label">
                            <label>Start Date <span class="req">*</span></label>
                            <input type="datetime-local" name="start_date" class="form-control" style="max-width:260px;" required value="{{ old('start_date', isset($event) && $event->start_date ? $event->start_date->format('Y-m-d\TH:i') : '') }}">
                        </div>
                        <div class="form-row-label">
                            <label>End Date</label>
                            <input type="datetime-local" name="end_date" class="form-control" style="max-width:260px;" value="{{ old('end_date', isset($event) && $event->end_date ? $event->end_date->format('Y-m-d\TH:i') : '') }}">
                        </div>
                        <div class="form-row-label">
                            <label>Status</label>
                            <div class="form-select-wrap" style="max-width:260px;">
                                <select name="status" class="form-control">
                                    @foreach(['upcoming', 'ongoing', 'completed', 'cancelled'] as $status)
                                        <option value="{{ $status }}" @selected(old('status', $event->status ?? 'upcoming') === $status)>{{ ucfirst($status) }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="form-row-label">
                            <label>Featured Image</label>
                            <div>
                                @if(isset($event) && $event->featured_image)
                                    <img src="{{ url(Storage::url($event->featured_image)) }}" style="max-height:70px;margin-bottom:8px;border-radius:4px;">
                                @endif
                                <label class="img-upload-box" style="cursor:pointer;max-width:380px;height:90px;" onclick="this.querySelector('input').click()">
                                    <span class="upload-icon"><i class="fas fa-cloud-arrow-up"></i></span>
                                    <span class="upload-text">Upload event image</span>
                                    <input type="file" name="featured_image" accept="image/*" data-optimize-image onchange="previewInBox(this)">
                                </label>
                            </div>
                        </div>
                        <div class="form-row-label">
                            <label>Feature on Homepage</label>
                            <label class="toggle-switch" style="margin-top:4px;">
                                <input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $event->is_featured ?? false))>
                                <span class="toggle-slider"></span>
                            </label>
                        </div>
                        <div class="save-row">
                            <button type="submit" class="btn btn-save"><i class="fas fa-circle-plus btn-icon"></i> {{ isset($event) ? 'Update Event' : 'Save Event' }}</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('script')
<script>
document.addEventListener('DOMContentLoaded', function () {
    @if(isset($event))
        showTab('ev-tabs', 'ev_add');
    @else
        showTab('ev-tabs', 'ev_list');
    @endif
});
</script>
@endsection
