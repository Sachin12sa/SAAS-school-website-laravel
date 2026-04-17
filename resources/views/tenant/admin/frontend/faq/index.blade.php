@extends('tenant.sms.layouts.app')
@section('style')
@include('tenant.admin.frontend.layouts._styles')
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
        <div id="tab-fq_add" class="tab-content" style="display:none;">
            <div class="card" style="margin-top:14px;">
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.frontend.faqs.store') }}">
                        @csrf
                        <div class="form-row-label">
                            <label>Title / Question <span class="req">*</span></label>
                            <input type="text" name="question" class="form-control" required>
                        </div>
                        <div class="form-row-label">
                            <label>Description / Answer <span class="req">*</span></label>
                            <textarea name="answer" class="form-control rich-editor" rows="7" required></textarea>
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
<div id="fqModal" style="display:none;position:fixed;inset:0;z-index:1000;background:rgba(0,0,0,0.6);align-items:center;justify-content:center;">
    <div style="background:var(--bg-card);border:1px solid var(--border);border-radius:8px;width:100%;max-width:560px;max-height:90vh;overflow-y:auto;padding:24px;position:relative;">
        <button onclick="document.getElementById('fqModal').style.display='none'" style="position:absolute;top:12px;right:14px;background:none;border:none;color:var(--text-muted);font-size:18px;cursor:pointer;">×</button>
        <div style="font-size:13px;font-weight:600;color:var(--text);margin-bottom:16px;">Edit FAQ</div>
        <form id="fqEditForm" method="POST">
            @csrf @method('PUT')
            <div class="form-row-label"><label>Title / Question <span class="req">*</span></label><input type="text" name="question" id="fe_fq_q" class="form-control" required></div>
            <div class="form-row-label"><label>Description / Answer <span class="req">*</span></label><textarea name="answer" id="fe_fq_a" class="form-control" rows="6" required></textarea></div>
            <div class="save-row">
                <button type="submit" class="btn btn-save"><i class="fas fa-floppy-disk btn-icon"></i> Update</button>
            </div>
        </form>
    </div>
</div>

<script>
const fqData = @json($faqs->keyBy('id'));
function openFqEdit(id) {
    const f = fqData[id];
    if (!f) return;
    document.getElementById('fqEditForm').action = '/admin/frontend/faqs/' + id;
    document.getElementById('fe_fq_q').value = f.question || '';
    document.getElementById('fe_fq_a').value = f.answer || '';
    document.getElementById('fqModal').style.display = 'flex';
}
document.addEventListener('DOMContentLoaded', () => showTab('fq-tabs', 'fq_list'));
</script>
@endsection
