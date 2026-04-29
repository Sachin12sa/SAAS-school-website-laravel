@extends('tenant.sms.layouts.app')

@section('content')
    <x-operations.page
        title="Certificate Templates"
        subtitle="Create and manage reusable certificates for students and staff."
        icon="bi-patch-check-fill"
    >
        <x-slot:actions>
            <a href="{{ url('admin/certificate/student-generate') }}" class="btn btn-outline-success">
                <i class="bi bi-mortarboard me-1"></i>Student Certificates
            </a>
            <a href="{{ url('admin/certificate/employee-generate') }}" class="btn btn-outline-info">
                <i class="bi bi-person-badge me-1"></i>Staff Certificates
            </a>
            <a href="{{ url('admin/certificate/add') }}" class="btn btn-primary">
                <i class="bi bi-plus-circle me-1"></i>Add Template
            </a>
        </x-slot:actions>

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
                                    <div class="small text-muted mb-3">Create one template, then generate certificates from the Operations menu.</div>
                                    <a href="{{ url('admin/certificate/add') }}" class="btn btn-primary btn-sm">
                                        <i class="bi bi-plus-circle me-1"></i>Create Template
                                    </a>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-operations.panel>
    </x-operations.page>
@endsection
