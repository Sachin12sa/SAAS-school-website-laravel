@extends('tenant.sms.layouts.app')

@section('page-title', 'Complaint')

@section('content')
    <x-account.shell title="Complaint" subtitle="Track issues, assignments, and resolution dates."
        icon="bi-chat-left-text" accent="#0d9488" :back-url="route('admin.reception.dashboard')" back-label="Reception">
        <div class="reception-page">
            @include('tenant.sms.admin.reception._styles')
            @include('tenant.sms.admin.reception._nav')

            <div class="reception-grid">
                <div class="reception-card">
                    <div class="reception-card-header"><h2><i class="bi bi-plus-circle me-2 text-success"></i>Add Complaint</h2></div>
                    <div class="reception-card-body">
                        <form action="{{ route('admin.reception.complaints.store') }}" method="POST" class="reception-form">
                            @csrf
                            @include('tenant.sms.admin.reception.forms.complaint', ['record' => null])
                            <button class="btn btn-success fw-bold w-100 mt-2">Save Complaint</button>
                        </form>
                    </div>
                </div>

                <div class="reception-card">
                    <div class="reception-card-header"><h2>Complaint List</h2></div>
                    <div class="reception-card-body">
                        @include('tenant.sms.admin.reception._search', ['placeholder' => 'Search complainant or mobile...'])
                        <div class="reception-table-wrap">
                            <table class="table reception-table">
                                <thead><tr><th>Complainant</th><th>Type</th><th>Mobile</th><th>Date</th><th>Assigned</th><th>Status</th><th class="text-end">Action</th></tr></thead>
                                <tbody>
                                    @forelse ($records as $row)
                                        <tr>
                                            <td class="fw-semibold">{{ $row->complainant_name }}</td>
                                            <td>{{ $row->type?->name ?? '-' }}</td>
                                            <td>{{ $row->mobile_no ?? '-' }}</td>
                                            <td>{{ $row->complaint_date?->format('d M Y') }}</td>
                                            <td>{{ $row->assignedUser?->name ?? 'Unassigned' }}</td>
                                            <td><span class="reception-pill">{{ ucfirst(str_replace('_', ' ', $row->status)) }}</span></td>
                                            <td>@include('tenant.sms.admin.reception._actions', ['editModalId' => 'editComplaint'.$row->id, 'deleteUrl' => route('admin.reception.complaints.destroy', $row)])</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="7" class="text-center py-4 text-muted">No complaints found.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        {{ $records->links() }}
                    </div>
                </div>
            </div>

            @foreach ($records as $row)
                <div class="modal fade" id="editComplaint{{ $row->id }}" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-lg modal-dialog-scrollable">
                        <div class="modal-content">
                            <form action="{{ route('admin.reception.complaints.update', $row) }}" method="POST" class="reception-form">
                                @csrf @method('PUT')
                                <div class="modal-header"><h5 class="modal-title">Edit Complaint</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                                <div class="modal-body">@include('tenant.sms.admin.reception.forms.complaint', ['record' => $row])</div>
                                <div class="modal-footer"><button class="btn btn-success fw-bold">Update</button></div>
                            </form>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </x-account.shell>
@endsection
