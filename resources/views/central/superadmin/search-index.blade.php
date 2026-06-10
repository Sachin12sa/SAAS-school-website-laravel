@extends('central.superadmin.layouts.app')

@section('heading', 'Global Search')
@section('subheading', 'Find a school, then browse its students, teachers, parents & admins')

@section('content')
<div class="container-fluid py-4">

    {{-- ── Page Header ─────────────────────────────────────────────── --}}
    <div class="d-flex align-items-center gap-3 mb-4">
        <div class="rounded-3 bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center flex-shrink-0"
             style="width:46px;height:46px;font-size:1.4rem;">
            <i class="bi bi-search"></i>
        </div>
        <div>
            <h4 class="mb-0 fw-semibold">Global search</h4>
            <span class="text-muted small">Search students, teachers, parents across any school</span>
        </div>
    </div>

    {{-- ── Step 1: Find a school ────────────────────────────────────── --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white border-bottom d-flex align-items-center gap-2 py-3">
            <i class="bi bi-building text-primary"></i>
            <h6 class="mb-0 fw-semibold">Step 1 — Find school</h6>
        </div>
        <div class="card-body">
            <form method="GET" action="{{ route('superadmin.search.index') }}">
                <div class="row g-3 align-items-end">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small text-secondary">
                            <i class="bi bi-building me-1"></i>School name or subdomain
                        </label>
                        <input type="text" name="school" value="{{ request('school') }}"
                               class="form-control form-control-lg"
                               placeholder="e.g. Green Valley, greenvalley…"
                               autocomplete="off">
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary btn-lg w-100">
                            <i class="bi bi-search me-1"></i>Search
                        </button>
                    </div>
                    @if(request('school'))
                    <div class="col-md-2">
                        <a href="{{ route('superadmin.search.index') }}" class="btn btn-outline-secondary btn-lg w-100">
                            <i class="bi bi-arrow-counterclockwise me-1"></i>Clear
                        </a>
                    </div>
                    @endif
                </div>
            </form>
        </div>
    </div>

    {{-- ── School results ───────────────────────────────────────────── --}}
    @if($tenants->isNotEmpty())
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white border-bottom py-3">
            <h6 class="mb-0 fw-semibold">
                <i class="bi bi-grid-3x3-gap me-2 text-primary"></i>
                {{ $tenants->count() }} school(s) found for "{{ request('school') }}"
            </h6>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr class="table-light text-uppercase text-secondary" style="font-size:.72rem;letter-spacing:.05em">
                            <th class="ps-4">School</th>
                            <th>Domain</th>
                            <th>Plan</th>
                            <th>Status</th>
                            <th class="text-center pe-4">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($tenants as $tenant)
                        <tr>
                            <td class="ps-4">
                                <div class="fw-semibold small">{{ $tenant->name ?? $tenant->id }}</div>
                                <div class="text-muted" style="font-size:.72rem">ID: {{ $tenant->id }}</div>
                            </td>
                            <td class="small text-muted">{{ $tenant->primaryDomain() }}</td>
                            <td>
                                <span class="badge bg-warning bg-opacity-10 text-warning small">
                                    {{ $tenant->planModel()?->name ?? 'No plan' }}
                                </span>
                            </td>
                            <td>
                                <x-status :value="$tenant->subscriptionStatus() === 'active' ? 1 : 0" />
                            </td>
                            <td class="text-center pe-4">
                                <div class="d-flex justify-content-center gap-2">
                                    {{-- Browse this school's data --}}
                                    <a href="{{ route('superadmin.search.index', ['school' => request('school'), 'tenant_id' => $tenant->id, 'type' => 'students']) }}"
                                       class="btn btn-sm btn-outline-primary px-3">
                                        <i class="bi bi-people me-1"></i>Browse data
                                    </a>
                                    {{-- Enter school as admin (full Super Admin only) --}}
                                    @if(auth('admin')->user()?->isSuperAdmin())
                                    <form action="{{ route('superadmin.schools.impersonate', $tenant->id) }}" method="POST">
                                        @csrf
                                        <input type="hidden" name="reason" value="Direct superadmin access from global search">
                                        <button type="submit" class="btn btn-sm btn-outline-success px-3">
                                            <i class="bi bi-box-arrow-in-right me-1"></i>Enter school
                                        </button>
                                    </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    @elseif(request('school'))
    <div class="alert border-0 shadow-sm" style="background:#FAEEDA;color:#633806">
        <i class="bi bi-info-circle me-2"></i>No schools found for "{{ request('school') }}".
    </div>
    @endif

    {{-- ── Step 2: Browse selected school's users ──────────────────── --}}
    @if($selectedTenant)
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white border-bottom py-3">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
                <h6 class="mb-0 fw-semibold">
                    <i class="bi bi-people me-2 text-primary"></i>
                    {{ $selectedTenant->name ?? $selectedTenant->id }}
                </h6>

                {{-- Type tabs --}}
                <div class="d-flex gap-2 flex-wrap">
                    @foreach(['students' => 'Students', 'teachers' => 'Teachers', 'parents' => 'Parents', 'admins' => 'Admins'] as $key => $label)
                    <a href="{{ route('superadmin.search.index', ['school' => request('school'), 'tenant_id' => $selectedTenant->id, 'type' => $key, 'q' => request('q')]) }}"
                       class="btn btn-sm {{ request('type', 'students') === $key ? 'btn-primary' : 'btn-outline-secondary' }}">
                        {{ $label }}
                    </a>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- User search within this school --}}
        <div class="card-body bg-light bg-opacity-50 border-bottom py-3">
            <form method="GET" action="{{ route('superadmin.search.index') }}" class="d-flex gap-3 align-items-end flex-wrap">
                <input type="hidden" name="school"    value="{{ request('school') }}">
                <input type="hidden" name="tenant_id" value="{{ $selectedTenant->id }}">
                <input type="hidden" name="type"      value="{{ request('type', 'students') }}">
                <div class="flex-grow-1" style="max-width:400px">
                    <label class="form-label fw-semibold small text-secondary mb-1">
                        Search by name, email, mobile or admission no.
                    </label>
                    <input type="text" name="q" value="{{ request('q') }}"
                           class="form-control" placeholder="Search…">
                </div>
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-search me-1"></i>Search
                </button>
            </form>
        </div>

        {{-- Results table --}}
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr class="table-light text-uppercase text-secondary" style="font-size:.72rem;letter-spacing:.05em">
                            <th class="ps-4">#</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Mobile</th>
                            @if(request('type', 'students') === 'students')
                                <th>Admission No</th>
                                <th>Class</th>
                            @endif
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($users as $k => $user)
                        <tr>
                            <td class="ps-4 text-muted small">{{ $k + 1 }}</td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    @if($user->profile_pic)
                                        <img src="{{ url(Storage::url($user->profile_pic)) }}"
                                             class="rounded-circle" style="width:34px;height:34px;object-fit:cover">
                                    @else
                                        <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center fw-bold"
                                             style="width:34px;height:34px;font-size:.8rem;flex-shrink:0">
                                            {{ strtoupper(substr($user->name,0,1)) }}{{ strtoupper(substr($user->last_name??'',0,1)) }}
                                        </div>
                                    @endif
                                    <div>
                                        <div class="fw-semibold small">{{ $user->name }} {{ $user->last_name }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="small text-muted">{{ $user->email }}</td>
                            <td class="small text-muted">{{ $user->mobile_number ?? '—' }}</td>
                            @if(request('type', 'students') === 'students')
                                <td class="small">{{ $user->admission_number ?? '—' }}</td>
                                <td class="small">{{ $user->class_name ?? '—' }}</td>
                            @endif
                            <td><x-status :value="$user->status ?? 1" /></td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                <i class="bi bi-inbox d-block mb-2" style="font-size:2.5rem;opacity:.3"></i>
                                <div class="fw-semibold small">No records found</div>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if($users->isNotEmpty())
        <div class="card-footer bg-white py-2">
            <span class="text-muted small">Showing {{ $users->count() }} record(s) — max 50 shown. Use export for full list.</span>
        </div>
        @endif
    </div>
    @endif

</div>
@endsection
