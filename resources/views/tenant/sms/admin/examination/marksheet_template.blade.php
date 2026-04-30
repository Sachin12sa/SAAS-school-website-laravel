@extends('tenant.sms.layouts.app')

@section('content')
    @php
        $sections = ['attendance_percentage' => 'Attendance Percentage', 'grading_scale' => 'Grading Scale', 'position' => 'Position', 'cumulative_average' => 'Cumulative Average', 'class_average' => 'Class Average', 'subject_position' => 'Subject Position', 'remark' => 'Remark', 'result' => 'Result'];
        $enabled = old('enabled_sections', $editRecord->enabled_sections ?? ['attendance_percentage', 'grading_scale', 'remark', 'result']);
    @endphp
    <main class="app-main">
        <div class="app-content-header"><div class="container-fluid"><h4 class="mb-4 fw-semibold text-dark"><i class="bi bi-file-earmark-richtext text-danger me-2"></i>Marksheet Template</h4></div></div>
        <div class="app-content"><div class="container-fluid"><x-alert />
            <div class="card border-0 shadow-sm">
                <div class="card-header border-bottom py-3"><strong>{{ $editRecord ? 'Edit' : 'Add' }} Template</strong></div>
                <form method="POST" action="{{ route('admin.examination.marksheet-template.store') }}">
                    @csrf
                    <input type="hidden" name="id" value="{{ $editRecord->id ?? '' }}">
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-8"><label class="form-label small fw-semibold text-secondary">Template Name <span class="text-danger">*</span></label><input class="form-control" name="name" value="{{ old('name', $editRecord->name ?? '') }}" required></div>
                            <div class="col-md-4"><label class="form-label small fw-semibold text-secondary">Page Layout</label><select class="form-select" name="page_layout"><option value="a4_portrait" @selected(old('page_layout', $editRecord->page_layout ?? '') === 'a4_portrait')>A4 Portrait</option><option value="a4_landscape" @selected(old('page_layout', $editRecord->page_layout ?? '') === 'a4_landscape')>A4 Landscape</option></select></div>
                            <div class="col-md-4"><label class="form-label small fw-semibold text-secondary">User Photo Style</label><select class="form-select" name="photo_style"><option value="square">Square</option><option value="rounded">Rounded</option><option value="circle">Circle</option></select></div>
                            <div class="col-md-2"><label class="form-label small fw-semibold text-secondary">Photo Size</label><input class="form-control" type="number" name="photo_size" value="{{ old('photo_size', $editRecord->photo_size ?? 120) }}"></div>
                            <div class="col-md-6"><label class="form-label small fw-semibold text-secondary">Layout Spacing</label><div class="input-group"><input class="form-control" type="number" name="top_space" placeholder="Top" value="{{ old('top_space', $editRecord->top_space ?? 20) }}"><input class="form-control" type="number" name="bottom_space" placeholder="Bottom" value="{{ old('bottom_space', $editRecord->bottom_space ?? 20) }}"><input class="form-control" type="number" name="left_space" placeholder="Left" value="{{ old('left_space', $editRecord->left_space ?? 20) }}"><input class="form-control" type="number" name="right_space" placeholder="Right" value="{{ old('right_space', $editRecord->right_space ?? 20) }}"></div></div>
                            <div class="col-12"><label class="form-label small fw-semibold text-secondary">Header Content</label><textarea class="form-control" rows="5" name="header_content">{{ old('header_content', $editRecord->header_content ?? '') }}</textarea></div>
                            <div class="col-12"><label class="form-label small fw-semibold text-secondary">Footer Content</label><textarea class="form-control" rows="5" name="footer_content">{{ old('footer_content', $editRecord->footer_content ?? '') }}</textarea></div>
                            <div class="col-12"><div class="row g-2">@foreach($sections as $key => $label)<div class="col-md-3"><label class="form-check small"><input class="form-check-input" type="checkbox" name="enabled_sections[]" value="{{ $key }}" @checked(in_array($key, $enabled, true))> {{ $label }}</label></div>@endforeach</div></div>
                        </div>
                    </div>
                    <div class="card-footer text-end"><button class="btn btn-danger px-5"><i class="bi bi-floppy-fill me-1"></i>Save</button></div>
                </form>
            </div>
            @if($getRecord->count())
                <div class="card border-0 shadow-sm mt-4"><div class="card-header border-bottom py-3"><strong>Template List</strong></div><div class="table-responsive"><table class="table mb-0"><tbody>@foreach($getRecord as $row)<tr><td class="ps-4 fw-semibold">{{ $row->name }}</td><td>{{ strtoupper(str_replace('_', ' ', $row->page_layout)) }}</td><td class="text-end pe-4"><a class="btn btn-sm btn-outline-primary" href="{{ route('admin.examination.marksheet-template', ['edit' => $row->id]) }}"><i class="bi bi-pencil"></i></a> <a class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this template?')" href="{{ route('admin.examination.marksheet-template.delete', $row->id) }}"><i class="bi bi-trash3"></i></a></td></tr>@endforeach</tbody></table></div></div>
            @endif
        </div></div>
    </main>
@endsection
