@extends('tenant.sms.layouts.app')

@section('content')
    <x-operations.page
        title="Document Builder"
        subtitle="Create, manage, and print certificate and ID card templates from one place."
        icon="bi-patch-check-fill"
    >
        <x-slot:actions>
            <a href="{{ url('admin/certificate/student-generate') }}" class="btn btn-outline-success">
                <i class="bi bi-mortarboard me-1"></i>Student Certificates
            </a>
            <a href="{{ url('admin/certificate/employee-generate') }}" class="btn btn-outline-info">
                <i class="bi bi-person-badge me-1"></i>Staff Certificates
            </a>
            <a href="{{ url('admin/id_card/student_generate') }}" class="btn btn-outline-primary">
                <i class="bi bi-credit-card-2-front me-1"></i>Student IDs
            </a>
            <a href="{{ url('admin/id_card/staff_generate') }}" class="btn btn-outline-secondary">
                <i class="bi bi-person-vcard me-1"></i>Staff IDs
            </a>
            <a href="{{ url('admin/id_card/add') }}" class="btn btn-outline-dark"
               onclick="sessionStorage.setItem('builder_active_tab','#id-card-templates')">
                <i class="bi bi-plus-square me-1"></i>ID Card Template
            </a>
            <a href="{{ url('admin/certificate/add') }}" class="btn btn-primary">
                <i class="bi bi-plus-circle me-1"></i>Certificate Template
            </a>
        </x-slot:actions>

        <ul class="nav nav-pills gap-2 mb-3" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#certificate-templates" type="button" role="tab">
                    <i class="bi bi-patch-check me-1"></i>Certificate Templates
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" data-bs-toggle="tab" data-bs-target="#id-card-templates" type="button" role="tab">
                    <i class="bi bi-credit-card-2-front me-1"></i>ID Card Templates
                </button>
            </li>
        </ul>

        <div class="tab-content">
            <div class="tab-pane fade show active" id="certificate-templates" role="tabpanel">
                <x-operations.panel title="Certificate List" icon="bi-list-ul" padding="p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th class="ps-4" width="70">SL</th>
                                    <th>Certificate</th>
                                    <th>For</th>
                                    <th>Layout</th>
                                    <th>Assets</th>
                                    <th>Created</th>
                                    <th class="text-center pe-4" width="150">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($getRecord as $i => $row)
                                    <tr>
                                        <td class="ps-4 text-muted">{{ $i + 1 }}</td>
                                        <td>
                                            <div class="fw-bold">{{ $row->name }}</div>
                                            <div class="small text-muted">{{ $row->photo_style_label ?? ucfirst($row->photo_style ?? 'Photo') }} photo</div>
                                        </td>
                                        <td>
                                            <span class="badge rounded-pill {{ $row->applicable_user === 'student' ? 'bg-info text-dark' : 'bg-success' }}">
                                                {{ $row->applicable_user_label }}
                                            </span>
                                        </td>
                                        <td>{{ $row->page_layout_label }}</td>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                @foreach (['background_image' => 'Background', 'logo_image' => 'Logo', 'signature_image' => 'Signature'] as $field => $label)
                                                    @if ($row->$field)
                                                        <span class="badge bg-success-subtle text-success border border-success-subtle">{{ $label }}</span>
                                                    @endif
                                                @endforeach
                                                @unless($row->background_image || $row->logo_image || $row->signature_image)
                                                    <span class="text-muted small">No files</span>
                                                @endunless
                                            </div>
                                        </td>
                                        <td class="text-muted">{{ optional($row->created_at)->format('d M Y') ?? '-' }}</td>
                                        <td class="text-center pe-4">
                                            <a href="{{ url('admin/certificate/edit/' . $row->id) }}" class="btn btn-outline-primary btn-sm" title="Edit">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <a href="{{ url('admin/certificate/delete/' . $row->id) }}" class="btn btn-outline-danger btn-sm" onclick="return confirm('Delete this certificate template?')" title="Delete">
                                                <i class="bi bi-trash"></i>
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center py-5">
                                            <i class="bi bi-patch-check d-block mb-2 text-muted" style="font-size:2.4rem;opacity:.45;"></i>
                                            <div class="fw-bold">No certificate templates found</div>
                                            <div class="small text-muted mb-3">Create one template, then generate certificates from this same builder.</div>
                                            <a href="{{ url('admin/certificate/add') }}" class="btn btn-primary btn-sm">
                                                <i class="bi bi-plus-circle me-1"></i>Create Certificate Template
                                            </a>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </x-operations.panel>
            </div>

            <div class="tab-pane fade" id="id-card-templates" role="tabpanel">
                <x-operations.panel title="ID Card Template List" icon="bi-credit-card-2-front" padding="p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th class="ps-4" width="70">SL</th>
                                    <th>ID Card</th>
                                    <th>For</th>
                                    <th>Layout</th>
                                    <th>Assets</th>
                                    <th>Created</th>
                                    <th class="text-center pe-4" width="190">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse(($idCardTemplates ?? collect()) as $i => $row)
                                    <tr>
                                        <td class="ps-4 text-muted">{{ $i + 1 }}</td>
                                        <td>
                                            <div class="fw-bold">{{ $row->name }}</div>
                                            <div class="small text-muted">{{ ucfirst($row->photo_style ?? 'Square') }} photo, {{ $row->photo_size ?? 80 }}px</div>
                                        </td>
                                        <td>
                                            <span class="badge rounded-pill {{ $row->applicable_user === 'student' ? 'bg-info text-dark' : 'bg-success' }}">
                                                {{ $row->applicable_user_label }}
                                            </span>
                                        </td>
                                        <td>{{ $row->layout_label }}</td>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                @foreach (['background_image' => 'Background', 'logo_image' => 'Logo', 'signature_image' => 'Signature'] as $field => $label)
                                                    @if ($row->$field)
                                                        <span class="badge bg-success-subtle text-success border border-success-subtle">{{ $label }}</span>
                                                    @endif
                                                @endforeach
                                                @unless($row->background_image || $row->logo_image || $row->signature_image)
                                                    <span class="text-muted small">No files</span>
                                                @endunless
                                            </div>
                                        </td>
                                        <td class="text-muted">{{ optional($row->created_at)->format('d M Y') ?? '-' }}</td>
                                        <td class="text-center pe-4">
                                            @php
                                                $generateUrl = $row->applicable_user === 'student'
                                                    ? url('admin/id_card/student_generate')
                                                    : url('admin/id_card/staff_generate');
                                            @endphp
                                            <a href="{{ $generateUrl }}" class="btn btn-outline-success btn-sm" title="Generate">
                                                <i class="bi bi-printer"></i>
                                            </a>
                                            <a href="{{ url('admin/id_card/edit/' . $row->id) }}" class="btn btn-outline-primary btn-sm" title="Edit">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <a href="{{ url('admin/id_card/delete/' . $row->id) }}" class="btn btn-outline-danger btn-sm" onclick="return confirm('Delete this ID card template?')" title="Delete">
                                                <i class="bi bi-trash"></i>
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center py-5">
                                            <i class="bi bi-credit-card-2-front d-block mb-2 text-muted" style="font-size:2.4rem;opacity:.45;"></i>
                                            <div class="fw-bold">No ID card templates found</div>
                                            <div class="small text-muted mb-3">Create ID card templates and generate cards without leaving Document Builder.</div>
                                            <a href="{{ url('admin/id_card/add') }}" class="btn btn-primary btn-sm">
                                                <i class="bi bi-plus-circle me-1"></i>Create ID Card Template
                                            </a>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </x-operations.panel>
            </div>
        </div>
    </x-operations.page>
@push('scripts')
<script>
// Remember active tab across page loads and redirect-backs
const TAB_KEY = 'builder_active_tab';
const savedTab = sessionStorage.getItem(TAB_KEY);
if (savedTab) {
    const btn = document.querySelector(`[data-bs-target="${savedTab}"]`);
    if (btn) { const t = new bootstrap.Tab(btn); t.show(); }
}
document.querySelectorAll('[data-bs-toggle="tab"]').forEach(btn => {
    btn.addEventListener('shown.bs.tab', () => sessionStorage.setItem(TAB_KEY, btn.dataset.bsTarget));
});

// Also switch to ID card tab if URL has #id-cards hash
if (window.location.hash === '#id-cards') {
    const btn = document.querySelector('[data-bs-target="#id-card-templates"]');
    if (btn) new bootstrap.Tab(btn).show();
}
</script>
@endpush

@endsection
