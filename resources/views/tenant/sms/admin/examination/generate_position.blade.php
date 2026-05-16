@extends('tenant.sms.layouts.app')

@section('content')
    <main class="app-main">
        <div class="app-content-header"><div class="container-fluid"><h4 class="mb-4 fw-semibold text-dark"><i class="bi bi-people-fill text-danger me-2"></i>Generate Position</h4></div></div>
        <div class="app-content"><div class="container-fluid"><x-alert />
            <div class="card border-0 shadow-sm">
                <div class="card-header border-bottom py-3"><strong>Select Ground</strong></div>
                <div class="card-body">
                    <form method="GET" class="row g-3 align-items-end">
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold text-secondary">Exam</label>
                            <select name="exam_id" class="form-select">
                                @foreach($getExam as $exam)
                                    <option value="{{ $exam->id }}" @selected(request('exam_id') == $exam->id)>{{ $exam->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-8">
                            @include('tenant.sms.admin._partials.he_filter', [
                                'heClasses'  => $getClass,
                                'hePrograms' => $programs ?? collect(),
                                'heBatches'  => $heBatches ?? collect(),
                            ])
                            <script>
                            function heOnClassChange(classId) {
                                const $section = $('#position_section_id').html('<option value="">Loading…</option>');
                                if (!classId) { $section.html('<option value="">All Sections</option>'); return; }
                                $.get('{{ route('admin.examination.ajax.sections') }}', { class_id: classId }, function(rows) {
                                    let html = '<option value="">All Sections</option>';
                                    rows.forEach(row => html += `<option value="${row.id}">Section ${row.name}</option>`);
                                    $section.html(html);
                                });
                            }
                            </script>
                        </div>
                        <div class="col-md-3 he-k12-field">
                            <label class="form-label small fw-semibold text-secondary">Section</label>
                            <select name="section_id" id="position_section_id" class="form-select"><option value="">All Sections</option></select>
                        </div>
                        <div class="col-md-2"><button class="btn btn-danger w-100"><i class="bi bi-funnel-fill me-1"></i>Filter</button></div>
                    </form>
                </div>
            </div>
            <div class="alert alert-info mt-4 mb-0">NEB mode uses grade/GPA status. Students with any NG remain NG and should not receive a ranked GPA position.</div>
        </div></div>
    </main>
@endsection

@section('script')
    <script>
        $('#position_class_id').on('change', function() {
            const classId = $(this).val();
            const $section = $('#position_section_id').html('<option value="">Loading…</option>');
            if (!classId) {
                $section.html('<option value="">All Sections</option>');
                return;
            }
            $.get('{{ route('admin.examination.ajax.sections') }}', { class_id: classId }, function(rows) {
                let html = '<option value="">All Sections</option>';
                rows.forEach(row => html += `<option value="${row.id}">Section ${row.name}</option>`);
                $section.html(html);
            });
        });
    </script>
@endsection
