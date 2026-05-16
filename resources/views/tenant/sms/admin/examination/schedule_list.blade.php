@extends('tenant.sms.layouts.app')

@section('content')
    <main class="app-main">
        <div class="app-content-header"><div class="container-fluid"><h4 class="mb-4 fw-semibold text-dark"><i class="bi bi-hourglass-split text-danger me-2"></i>Exam Schedule</h4></div></div>
        <div class="app-content"><div class="container-fluid"><x-alert />
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header border-bottom py-3"><strong>Select Ground</strong></div>
                <div class="card-body">
                    <form method="GET" class="row g-3 align-items-end">
                        <div class="col-12">
                            @include('tenant.sms.admin._partials.he_filter', [
                                'heClasses'  => $getClass,
                                'hePrograms' => $programs ?? collect(),
                                'heBatches'  => $heBatches ?? collect(),
                            ])
                            <script>
                            function heOnClassChange(classId) {
                                const $section = $('#schedule_section_id').html('<option value="">Loading…</option>');
                                if (!classId) { $section.html('<option value="">All Sections</option>'); return; }
                                $.get('{{ route('admin.examination.ajax.sections') }}', { class_id: classId }, function(rows) {
                                    let html = '<option value="">All Sections</option>';
                                    rows.forEach(row => html += `<option value="${row.id}">Section ${row.name}</option>`);
                                    $section.html(html);
                                });
                            }
                            </script>
                        </div>
                        <div class="col-md-4 he-k12-field">
                            <label class="form-label small fw-semibold text-secondary">Section</label>
                            <select name="section_id" id="schedule_section_id" class="form-select"><option value="">All Sections</option></select>
                        </div>
                        <div class="col-md-2"><button class="btn btn-danger w-100"><i class="bi bi-funnel-fill me-1"></i>Filter</button></div>
                    </form>
                </div>
            </div>
            <div class="card border-0 shadow-sm">
                <div class="card-header border-bottom py-3 d-flex justify-content-between"><strong><i class="bi bi-clock me-1"></i>Schedule List</strong><a href="{{ route('admin.examination.schedule') }}" class="btn btn-sm btn-danger"><i class="bi bi-plus-circle me-1"></i>Add Schedule</a></div>
                <div class="table-responsive"><table class="table table-hover align-middle mb-0">
                    <thead><tr class="table-light text-uppercase text-secondary small"><th class="ps-4">#</th><th>Exam Name</th><th>Class</th><th class="text-center pe-4">Action</th></tr></thead>
                    <tbody>
                    @forelse($getRecord as $row)
                        <tr><td class="ps-4">{{ $loop->iteration }}</td><td class="fw-semibold text-dark">{{ $row->exam_name }}</td><td>{{ $row->class_id }}</td><td class="text-center pe-4"><a class="btn btn-sm btn-outline-primary" href="{{ route('admin.examination.schedule', ['exam_id' => $row->exam_id, 'class_id' => $row->class_id]) }}"><i class="bi bi-eye"></i></a></td></tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted py-5">Select a class to view schedules.</td></tr>
                    @endforelse
                    </tbody>
                </table></div>
            </div>
        </div></div>
    </main>
@endsection

@section('script')
    <script>
        $('#schedule_class_id').on('change', function() {
            const classId = $(this).val();
            const $section = $('#schedule_section_id').html('<option value="">Loading…</option>');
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
