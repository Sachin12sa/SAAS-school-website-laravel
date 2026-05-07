@extends('tenant.sms.layouts.app')
@section('style')
@include('tenant.admin.frontend.layouts._styles')
<link href="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-bs5.min.css" rel="stylesheet">
<style>
/* Summernote dark mode overrides */
html.dark .note-editor.note-frame          { background:var(--fe-input-bg);  border-color:var(--fe-border); }
html.dark .note-editor .note-toolbar       { background:var(--fe-card);      border-color:var(--fe-border); }
html.dark .note-editor .note-editable      { background:var(--fe-input-bg);  color:var(--fe-text); }
html.dark .note-editor .note-statusbar     { background:var(--fe-card);      border-color:var(--fe-border); }
html.dark .note-btn                        { background:var(--fe-card);      border-color:var(--fe-border); color:var(--fe-text); }
html.dark .note-btn:hover                  { background:var(--fe-border);    color:var(--fe-text); }
html.dark .note-dropdown-menu             { background:var(--fe-card);      border-color:var(--fe-border); }
html.dark .note-dropdown-item:hover       { background:var(--fe-border); }
html.dark .note-color-all .note-dropdown-menu { background:var(--fe-card); }
html.dark .modal .note-modal-content      { background:var(--fe-card);      border-color:var(--fe-border); }
</style>
@endsection
@section('title', 'FAQ')

@section('content')
<div class="page-wrap">
    <div class="page-header">
        <span class="page-title"><i class="fas fa-question-circle" style="color:var(--red);margin-right:6px;"></i>FAQ</span>
    </div>

    @if(session('success'))
        <div class="alert-success">{{ session('success') }}</div>
    @endif

    <div id="fq-tabs">
        <div class="tabs">
            <span class="tab-item active" data-tab="fq_list" onclick="showTab('fq-tabs','fq_list')">FAQ List</span>
            <span class="tab-item"        data-tab="fq_add"  onclick="showTab('fq-tabs','fq_add')">Add FAQ</span>
        </div>

        {{-- LIST --}}
        <div id="tab-fq_list" class="tab-content">
            <div class="card" style="margin-top:14px;">
                <div class="card-body" style="padding:0;">
                    <div class="table-toolbar">
                        <input type="text" class="tbl-search" placeholder="Search…" onkeyup="filterTable('fqTable',this.value)">
                    </div>
                    <table class="data-table" id="fqTable">
                        <thead>
                            <tr>
                                <th style="width:44px;">SI</th>
                                <th>Title (Question)</th>
                                <th style="width:90px;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                        @forelse($faqs as $i => $f)
                            <tr>
                                <td>{{ $i+1 }}</td>
                                <td>{{ $f->question }}</td>
                                <td>
                                    <div class="action-btns">
                                        <button class="btn-icon-sm btn-edit" onclick="openFqEdit({{ $f->id }})" title="Edit"><i class="fas fa-pen"></i></button>
                                        <form method="POST" action="{{ route('admin.frontend.faqs.destroy', $f->id) }}" onsubmit="return confirm('Delete FAQ?')">
                                            @csrf @method('DELETE')
                                            <button class="btn-icon-sm btn-del" title="Delete"><i class="fas fa-trash"></i></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="3" style="text-align:center;color:var(--text-muted);padding:28px;">No FAQs yet.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- ADD --}}
        <div id="tab-fq_add" class="tab-content">
            <div class="card" style="margin-top:14px;">
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.frontend.faqs.store') }}">
                        @csrf
                        <div class="form-row-label">
                            <label>Title / Question <span class="req">*</span></label>
                            <input type="text" name="question" class="form-control" required placeholder="Enter the question…">
                        </div>
                        <div class="form-row-label">
                            <label>Description / Answer <span class="req">*</span></label>
                            <textarea name="answer" id="fq_add_answer" class="form-control" rows="7"></textarea>
                        </div>
                        <div class="save-row">
                            <button type="submit" class="btn btn-save"><i class="fas fa-circle-plus btn-icon"></i> Save FAQ</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Edit Modal --}}
<div id="fqModal" style="display:none;position:fixed;inset:0;z-index:1050;background:rgba(0,0,0,0.65);align-items:center;justify-content:center;">
    <div style="background:var(--fe-card);border:1px solid var(--fe-border);border-radius:10px;width:100%;max-width:580px;max-height:90vh;overflow-y:auto;padding:24px;position:relative;box-shadow:0 24px 60px rgba(0,0,0,.35);">
        <button onclick="closeFqModal()" style="position:absolute;top:12px;right:14px;background:none;border:none;color:var(--fe-text-d);font-size:20px;cursor:pointer;line-height:1;">×</button>
        <div style="font-size:13px;font-weight:700;color:var(--fe-text);margin-bottom:4px;">Edit FAQ</div>
        <div style="font-size:11px;color:var(--fe-text-d);margin-bottom:18px;">Update the question and its answer below.</div>
        <form id="fqEditForm" method="POST">
            @csrf @method('PUT')
            <div class="form-row-label">
                <label>Title / Question <span class="req">*</span></label>
                <input type="text" name="question" id="fe_fq_q" class="form-control" required>
            </div>
            <div class="form-row-label">
                <label>Description / Answer <span class="req">*</span></label>
                <textarea name="answer" id="fe_fq_a" class="form-control" rows="6"></textarea>
            </div>
            <div class="save-row" style="margin-top:20px;">
                <button type="button" onclick="closeFqModal()" class="btn btn-outline" style="margin-right:8px;">Cancel</button>
                <button type="submit" class="btn btn-save"><i class="fas fa-floppy-disk btn-icon"></i> Update</button>
            </div>
        </form>
    </div>
</div>
@endsection

@section('script')
<script src="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-bs5.min.js"></script>
<script>
$(function() {
    var snOptions = {
        height: 220,
        toolbar: [
            ['style',  ['bold','italic','underline','clear']],
            ['para',   ['ul','ol','paragraph']],
            ['insert', ['link']],
            ['view',   ['fullscreen','codeview']],
        ],
        placeholder: 'Write the answer here…',
    };

    $('#fq_add_answer').summernote(snOptions);
    $('#fe_fq_a').summernote($.extend({}, snOptions, { placeholder: '' }));
});

/* ── Modal helpers ─────────────────────────────────────────────── */
var fqData = @json($faqs->keyBy('id'));

function openFqEdit(id) {
    var f = fqData[id];
    if (!f) return;
    document.getElementById('fqEditForm').action = '/admin/frontend/faqs/' + id;
    document.getElementById('fe_fq_q').value = f.question || '';
    // Set Summernote content
    $('#fe_fq_a').summernote('code', f.answer || '');
    document.getElementById('fqModal').style.display = 'flex';
}

function closeFqModal() {
    document.getElementById('fqModal').style.display = 'none';
}

// Close on backdrop click
document.getElementById('fqModal').addEventListener('click', function(e) {
    if (e.target === this) closeFqModal();
});

document.addEventListener('DOMContentLoaded', () => showTab('fq-tabs', 'fq_list'));
</script>
@endsection

