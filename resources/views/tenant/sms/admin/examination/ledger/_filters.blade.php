{{-- Shared exam+class+section filter bar for ledger pages --}}
<div class="card border-0 shadow-sm mb-4 no-print"><div class="card-body">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label small fw-semibold text-secondary">Exam</label>
            <select name="exam_id" class="form-select" onchange="this.form.submit()">
                <option value="">Select exam…</option>
                @foreach($getExam as $e)
                    <option value="{{ $e->id }}" @selected($examId == $e->id)>{{ $e->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold text-secondary">Class</label>
            <select name="class_id" class="form-select" onchange="this.form.submit()">
                <option value="">Select class…</option>
                @foreach($getClass as $c)
                    <option value="{{ $c->id }}" @selected($classId == $c->id)>{{ $c->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold text-secondary">Section</label>
            <select name="section_id" class="form-select" onchange="this.form.submit()">
                <option value="">All</option>
                @foreach(($getClass->firstWhere('id', $classId)?->activeSections ?? []) as $sec)
                    <option value="{{ $sec->id }}" @selected($sectionId == $sec->id)>{{ $sec->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
            @if($matrix && count($matrix['rows']))
                <button type="button" class="btn btn-outline-secondary" onclick="window.print()"><i class="bi bi-printer me-1"></i>Print</button>
            @endif
            @hasSection('ledger-actions')@yield('ledger-actions')@endif
        </div>
    </form>
</div></div>
