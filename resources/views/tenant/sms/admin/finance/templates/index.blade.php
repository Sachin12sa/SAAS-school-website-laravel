@extends('tenant.sms.layouts.app')
@section('content')
<main class="app-main">
    <div class="app-content-header">
        <div class="container-fluid">
            <div class="row align-items-center py-1">
                <div class="col-sm-6">
                    <h4 class="mb-0 fw-semibold"><i class="bi bi-layout-text-window me-2 text-info"></i>Document Templates</h4>
                </div>
                <div class="col-sm-6 text-sm-end">
                    <a href="{{ route('admin.finance.templates.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-circle me-1"></i>New Template</a>
                </div>
            </div>
        </div>
    </div>
    <div class="app-content">
        <div class="container-fluid">
            @include('tenant.sms.admin.finance._alerts')

            @php $typeGroups = $templates->groupBy('template_type'); @endphp
            @foreach(['invoice','receipt','statement','credit_note','debit_note'] as $type)
            @php $group = $typeGroups->get($type, collect()); @endphp
            <div class="card border-0 shadow-sm rounded-3 mb-3">
                <div class="card-header bg-info bg-opacity-10 border-0">
                    <h6 class="mb-0 fw-semibold text-info text-capitalize">{{ str_replace('_', ' ', $type) }} Templates</h6>
                </div>
                <div class="card-body p-0">
                    <table class="table table-hover mb-0">
                        <thead class="table-light"><tr><th>Name</th><th>Default</th><th>Status</th><th>Actions</th></tr></thead>
                        <tbody>
                            @forelse($group as $t)
                            <tr>
                                <td class="fw-semibold">{{ $t->name }}</td>
                                <td>@if($t->is_default)<span class="badge bg-success">Default</span>@endif</td>
                                <td>@if($t->is_active)<span class="badge bg-primary">Active</span>@else<span class="badge bg-secondary">Inactive</span>@endif</td>
                                <td>
                                    <a href="{{ route('admin.finance.templates.edit', $t) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                                    @unless($t->is_default)
                                    <form action="{{ route('admin.finance.templates.set-default', $t) }}" method="POST" class="d-inline">
                                        @csrf
                                        <button class="btn btn-sm btn-outline-success" title="Set as default"><i class="bi bi-star"></i></button>
                                    </form>
                                    <form action="{{ route('admin.finance.templates.destroy', $t) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete?')">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                    </form>
                                    @endunless
                                </td>
                            </tr>
                            @empty
                            <tr><td colspan="4" class="text-center text-muted py-2">No {{ $type }} templates. <a href="{{ route('admin.finance.templates.create') }}">Create one</a> or the system default will be used.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @endforeach
        </div>
    </div>
</main>
@endsection
