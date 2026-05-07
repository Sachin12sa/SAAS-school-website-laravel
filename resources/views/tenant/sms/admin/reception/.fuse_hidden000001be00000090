@extends('tenant.sms.layouts.app')

@section('page-title', 'Config Reception')

@section('content')
    <x-account.shell title="Config Reception" subtitle="Manage dropdown options used by the reception module."
        icon="bi-sliders" accent="#0d9488" :back-url="route('admin.reception.dashboard')" back-label="Reception">
        <div class="reception-page">
            @include('tenant.sms.admin.reception._styles')
            @include('tenant.sms.admin.reception._nav')

            <div class="reception-tabs">
                @foreach (\App\Models\ReceptionReference::TYPES as $key => $label)
                    <a href="{{ route('admin.reception.config', ['type' => $key]) }}" class="{{ $type === $key ? 'active' : '' }}">
                        <i class="bi bi-pencil-square"></i>{{ $label }}
                    </a>
                @endforeach
            </div>

            <div class="reception-grid">
                <div class="reception-card">
                    <div class="reception-card-header"><h2>Add {{ $typeLabel }}</h2></div>
                    <div class="reception-card-body">
                        <form action="{{ route('admin.reception.config.store') }}" method="POST" class="reception-form">
                            @csrf
                            <input type="hidden" name="type" value="{{ $type }}">
                            <label>Name <span class="text-danger">*</span></label>
                            <input class="form-control mb-3" name="name" value="{{ old('name') }}" required>
                            <button class="btn btn-success fw-bold w-100">Save {{ $typeLabel }}</button>
                        </form>
                    </div>
                </div>

                <div class="reception-card">
                    <div class="reception-card-header"><h2>{{ $typeLabel }} List</h2></div>
                    <div class="reception-card-body p-0">
                        <div class="reception-table-wrap">
                            <table class="table reception-table">
                                <thead><tr><th>Name</th><th>Status</th><th class="text-end">Action</th></tr></thead>
                                <tbody>
                                    @forelse ($records as $row)
                                        <tr>
                                            <td class="fw-semibold">{{ $row->name }}</td>
                                            <td><span class="reception-pill">{{ $row->is_active ? 'Active' : 'Inactive' }}</span></td>
                                            <td>@include('tenant.sms.admin.reception._actions', ['editModalId' => 'editConfig'.$row->id, 'deleteUrl' => route('admin.reception.config.destroy', $row)])</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="3" class="text-center py-4 text-muted">No {{ strtolower($typeLabel) }} configured.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        <div class="p-3">{{ $records->links() }}</div>
                    </div>
                </div>
            </div>

            @foreach ($records as $row)
                <div class="modal fade" id="editConfig{{ $row->id }}" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <form action="{{ route('admin.reception.config.update', $row) }}" method="POST" class="reception-form">
                                @csrf @method('PUT')
                                <div class="modal-header"><h5 class="modal-title">Edit {{ $typeLabel }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                                <div class="modal-body">
                                    <label>Name</label>
                                    <input class="form-control mb-3" name="name" value="{{ $row->name }}" required>
                                    <label class="d-flex align-items-center gap-2">
                                        <input type="checkbox" name="is_active" value="1" @checked($row->is_active)> Active
                                    </label>
                                </div>
                                <div class="modal-footer"><button class="btn btn-success fw-bold">Update</button></div>
                            </form>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </x-account.shell>
@endsection
