@extends('tenant.sms.layouts.app')
@section('content')
    <main class="app-main ops-page">
        <x-operations.styles />

        <div class="app-content-header">
            <div class="container-fluid">
                <div class="row align-items-center py-1">
                    <div class="col-sm-6">
                        <h4 class="mb-0 fw-semibold">
                            <i class="bi bi-people-fill me-2 text-success"></i>Generate Student ID Cards
                        </h4>
                    </div>
                    <div class="col-sm-6 text-sm-end">
                        <a href="{{ url('admin/id_card/list') }}" class="btn btn-outline-secondary btn-sm">
                            <i class="bi bi-arrow-left me-1"></i>Templates
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <div class="app-content">
            <div class="container-fluid">
                @if ($errors->any())
                    <div class="alert alert-danger alert-dismissible fade show">
                        <strong>Please check:</strong>
                        {{ $errors->first() }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif

                {{-- Filter --}}
                <div class="card border-0 shadow-sm rounded-3 mb-3">
                    <div class="card-header bg-transparent border-bottom py-2">
                        <span class="fw-semibold small text-muted text-uppercase" style="letter-spacing:.06em;">
                            <i class="bi bi-funnel me-1"></i>Select Ground
                        </span>
                    </div>
                    <div class="card-body">
                        <form method="GET" class="row g-3 align-items-end">
                            <div class="col-md-4">
                                @include('tenant.sms.admin._partials.he_filter', [
                                    'heClasses'  => $getClass,
                                    'hePrograms' => $programs,
                                    'heBatches'  => $heBatches ?? collect(),
                                ])
                                {{-- K-12 section select (shown when a class is selected in K-12 mode) --}}
                                @if(request('class_id') && request('he_mode', 'k12') !== 'higher_ed')
                                <div class="mt-2">
                                    <select name="section_id" class="form-select" id="sel-section">
                                        <option value="all">All Sections</option>
                                        @foreach ($getSection as $sec)
                                            <option value="{{ $sec->id }}"
                                                {{ request('section_id') == $sec->id ? 'selected' : '' }}>
                                                Section {{ $sec->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                @endif
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold small">Template <span
                                        class="text-danger">*</span></label>
                                <select name="template_id" class="form-select" required id="sel-template">
                                    <option value="">— Select Template —</option>
                                    @foreach ($templates as $tpl)
                                        <option value="{{ $tpl->id }}"
                                            {{ request('template_id') == $tpl->id ? 'selected' : '' }}>
                                            {{ $tpl->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <button type="submit" class="btn btn-primary w-100">
                                    <i class="bi bi-search me-1"></i>Filter
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                @if ($getStudents->isNotEmpty())
                    @if (($missingPhotoCount ?? 0) > 0)
                        <div class="alert alert-warning d-flex align-items-center gap-2">
                            <i class="bi bi-exclamation-triangle-fill"></i>
                            <span>Your school requires a profile photo, but
                                <strong>{{ $missingPhotoCount }}</strong>
                                of these students {{ $missingPhotoCount === 1 ? 'has' : 'have' }} none —
                                their ID cards will print without a photo.</span>
                        </div>
                    @endif
                    {{-- Student list --}}
                    <form action="{{ url('admin/id_card/print') }}" method="POST" target="_blank" id="generate-form">
                        @csrf
                        <input type="hidden" name="template_id" value="{{ request('template_id') }}">

                        <div class="card border-0 shadow-sm rounded-3">
                            <div
                                class="card-header bg-transparent border-bottom d-flex justify-content-between align-items-center py-2">
                                <span class="fw-semibold small text-muted text-uppercase" style="letter-spacing:.06em;">
                                    <i class="bi bi-people me-1"></i>Student List
                                    <span class="badge bg-primary ms-1">{{ $getStudents->count() }}</span>
                                </span>
                                <button type="submit" class="btn btn-success btn-sm fw-semibold" id="gen-btn" disabled>
                                    <i class="bi bi-printer me-1"></i>Generate Selected
                                </button>
                            </div>
                            <div class="card-body p-3">
                                {{-- Dates --}}
                                <div class="row g-3 mb-3">
                                    <div class="col-md-3">
                                        <label class="form-label fw-semibold small">Print Date</label>
                                        <input type="date" name="print_date" class="form-control"
                                            value="{{ now()->toDateString() }}">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label fw-semibold small">Expiry Date</label>
                                        <input type="date" name="expiry_date" class="form-control"
                                            value="{{ now()->addYear()->toDateString() }}">
                                    </div>
                                </div>

                                <div class="table-responsive">
                                    <table class="table table-hover align-middle mb-0">
                                        <thead class="table-light">
                                            <tr>
                                                <th style="width:40px;">
                                                    <input type="checkbox" class="form-check-input" id="chk-all"
                                                        onchange="toggleAll(this.checked)">
                                                </th>
                                                <th class="small text-muted text-uppercase" style="font-size:.68rem;">#</th>
                                                <th class="small text-muted text-uppercase" style="font-size:.68rem;">
                                                    Student Name</th>
                                                <th class="small text-muted text-uppercase" style="font-size:.68rem;">Adm.
                                                    No.</th>
                                                <th class="small text-muted text-uppercase" style="font-size:.68rem;">Roll
                                                </th>
                                                <th class="small text-muted text-uppercase" style="font-size:.68rem;">Class
                                                </th>
                                                <th class="small text-muted text-uppercase" style="font-size:.68rem;">
                                                    Section</th>
                                                <th class="small text-muted text-uppercase" style="font-size:.68rem;">
                                                    Mobile</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($getStudents as $i => $s)
                                                <tr>
                                                    <td>
                                                        <input type="checkbox" name="user_ids[]"
                                                            value="{{ $s->id }}"
                                                            class="form-check-input student-chk" onchange="updateBtn()">
                                                    </td>
                                                    <td class="small text-muted">{{ $i + 1 }}</td>
                                                    <td>
                                                        <div class="d-flex align-items-center gap-2">
                                                            <img src="{{ $s->getProfile() }}"
                                                                class="rounded-circle border"
                                                                style="width:32px;height:32px;object-fit:cover;">
                                                            <div>
                                                                <div class="fw-semibold small">{{ $s->name }}
                                                                    {{ $s->last_name }}</div>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td class="small">{{ $s->admission_number ?? '—' }}</td>
                                                    <td class="small">{{ $s->roll_number ?? '—' }}</td>
                                                    <td class="small">{{ $s->class_name }}</td>
                                                    <td class="small">
                                                        {{ $s->section_name ? 'Sec. ' . $s->section_name : '—' }}</td>
                                                    <td class="small">{{ $s->mobile_number ?? '—' }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </form>
                @elseif((request('class_id') || request('program_id')) && !request('template_id'))
                    <div class="card border-0 shadow-sm rounded-3">
                        <div class="card-body text-center py-5 text-muted">
                            <i class="bi bi-card-heading d-block mb-2" style="font-size:2rem;opacity:.3;"></i>
                            Select an ID card template, then click Filter.
                        </div>
                    </div>
                @elseif(request('class_id') || request('program_id'))
                    <div class="card border-0 shadow-sm rounded-3">
                        <div class="card-body text-center py-5 text-muted">
                            <i class="bi bi-inbox d-block mb-2" style="font-size:2rem;opacity:.3;"></i>
                            No students found for the selected filters.
                        </div>
                    </div>
                @else
                    <div class="card border-0 shadow-sm rounded-3">
                        <div class="card-body text-center py-5 text-muted">
                            <i class="bi bi-filter d-block mb-2" style="font-size:2rem;opacity:.3;"></i>
                            Select a class and template above, then click Filter.
                        </div>
                    </div>
                @endif

            </div>
        </div>
    </main>
@endsection

@section('script')
    <script>
        function toggleAll(checked) {
            document.querySelectorAll('.student-chk').forEach(function(cb) {
                cb.checked = checked;
            });
            updateBtn();
        }

        function updateBtn() {
            var n = document.querySelectorAll('.student-chk:checked').length;
            var btn = document.getElementById('gen-btn');
            btn.disabled = (n === 0);
            btn.innerHTML = n > 0 ?
                '<i class="bi bi-printer me-1"></i>Generate ' + n + ' ID Card' + (n > 1 ? 's' : '') :
                '<i class="bi bi-printer me-1"></i>Generate Selected';
        }

        // K-12 class change → reload sections via GET
        function heOnClassChange(classId) {
            var url = new URL(window.location.href);
            url.searchParams.set('class_id', classId);
            url.searchParams.delete('section_id');
            window.location.href = url.toString();
        }
    </script>
@endsection
