@extends('tenant.sms.layouts.app')
@section('content')
<main class="app-main">
    <div class="app-content-header"><div class="container-fluid"><div class="row align-items-center py-1">
        <div class="col"><h4 class="mb-0 fw-semibold"><i class="bi bi-printer me-2 text-success"></i>Generate Admit Cards</h4><small class="text-muted">Pick exam, class and template, then preview/print</small></div>
        <div class="col-auto"><a href="{{ route('admin.report-card.admit-card.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Builder</a></div>
    </div></div></div>

    <div class="app-content"><div class="container-fluid">
        @include('tenant.sms.admin.finance._alerts')
        <div class="row justify-content-center"><div class="col-lg-7">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-header bg-success bg-opacity-10 border-0"><h6 class="mb-0 fw-bold text-success">Print Setup</h6></div>
                <div class="card-body">
                    @if($templates->isEmpty())
                        <div class="alert alert-warning"><i class="bi bi-exclamation-triangle me-1"></i>No admit card templates yet. <a href="{{ route('admin.report-card.admit-card.index') }}">Create one first →</a></div>
                    @else
                    <form action="{{ route('admin.report-card.admit-card.print') }}" method="GET" target="_blank">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Exam <span class="text-danger">*</span></label>
                            <select name="exam_id" class="form-select" required>
                                <option value="">— Select Exam —</option>
                                @foreach($exams as $e)<option value="{{ $e->id }}">{{ $e->name }}</option>@endforeach
                            </select>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Class <span class="text-danger">*</span></label>
                                <select name="class_id" id="classSel" class="form-select" required>
                                    <option value="">— Select Class —</option>
                                    @foreach($classes as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Section (optional)</label>
                                <select name="section_id" id="sectionSel" class="form-select">
                                    <option value="">All sections</option>
                                </select>
                            </div>
                        </div>
                        <div class="mb-4">
                            <label class="form-label fw-semibold">Admit Card Template <span class="text-danger">*</span></label>
                            <select name="template_id" class="form-select" required>
                                @foreach($templates as $tpl)<option value="{{ $tpl->id }}" @selected(request('template_id')==$tpl->id)>{{ $tpl->name }}</option>@endforeach
                            </select>
                        </div>
                        <button type="submit" class="btn btn-success w-100"><i class="bi bi-printer me-1"></i>Preview / Print Admit Cards</button>
                    </form>
                    @endif
                </div>
            </div>
        </div></div>
    </div></div>
</main>
<script>
// Load sections for the chosen class
document.getElementById('classSel')?.addEventListener('change', function() {
    const sec = document.getElementById('sectionSel');
    sec.innerHTML = '<option value="">All sections</option>';
    if (!this.value) return;
    fetch(`{{ route('admin.examination.ajax.sections') }}?class_id=${this.value}`)
        .then(r => r.json())
        .then(list => (list.sections || list || []).forEach(s => {
            const o = document.createElement('option'); o.value = s.id; o.textContent = s.name; sec.appendChild(o);
        }))
        .catch(()=>{});
});
</script>
@endsection
