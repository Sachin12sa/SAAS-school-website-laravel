@extends('tenant.sms.layouts.app')

@section('page-title', 'Admission Enquiry')

@section('content')
    <x-account.shell title="Admission Enquiry" subtitle="Track prospective students and parent follow-ups."
        icon="bi-person-lines-fill" accent="#0d9488" :back-url="route('admin.reception.dashboard')" back-label="Reception">
        <div class="reception-page">
            @include('tenant.sms.admin.reception._styles')
            @include('tenant.sms.admin.reception._nav')

            <div class="reception-grid">
                <div class="reception-card">
                    <div class="reception-card-header"><h2><i class="bi bi-plus-circle me-2 text-success"></i>Add Enquiry</h2></div>
                    <div class="reception-card-body">
                        <form action="{{ route('admin.reception.enquiries.store') }}" method="POST" class="reception-form">
                            @csrf
                            @include('tenant.sms.admin.reception.forms.enquiry', ['record' => null])
                            <button class="btn btn-success fw-bold w-100 mt-2"><i class="bi bi-check2-circle me-1"></i>Save Enquiry</button>
                        </form>
                    </div>
                </div>

                <div class="reception-card">
                    <div class="reception-card-header"><h2>Enquiry List</h2></div>
                    <div class="reception-card-body">
                        @include('tenant.sms.admin.reception._search', ['placeholder' => 'Search name, mobile, father name...'])
                        <div class="reception-table-wrap">
                            <table class="table reception-table">
                                <thead><tr><th>Name</th><th>Mobile</th><th>Class</th><th>Assigned</th><th>Status</th><th class="text-end">Action</th></tr></thead>
                                <tbody>
                                    @forelse ($records as $row)
                                        <tr>
                                            <td><strong>{{ $row->name }}</strong><div class="small text-muted">{{ $row->father_name }}</div></td>
                                            <td>{{ $row->mobile_no }}</td>
                                            <td>{{ $row->applyingClass?->name ?? 'Any' }}</td>
                                            <td>{{ $row->assignedUser?->name ?? 'Unassigned' }}</td>
                                            <td><span class="reception-pill">{{ ucfirst(str_replace('_', ' ', $row->status)) }}</span></td>
                                            <td>@include('tenant.sms.admin.reception._actions', ['editModalId' => 'editEnquiry'.$row->id, 'deleteUrl' => route('admin.reception.enquiries.destroy', $row)])</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="6" class="text-center py-4 text-muted">No enquiries found.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        {{ $records->links() }}
                    </div>
                </div>
            </div>

            @foreach ($records as $row)
                <div class="modal fade" id="editEnquiry{{ $row->id }}" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-xl modal-dialog-scrollable">
                        <div class="modal-content">
                            <form action="{{ route('admin.reception.enquiries.update', $row) }}" method="POST" class="reception-form">
                                @csrf @method('PUT')
                                <div class="modal-header"><h5 class="modal-title">Edit Enquiry</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                                <div class="modal-body">@include('tenant.sms.admin.reception.forms.enquiry', ['record' => $row])</div>
                                <div class="modal-footer"><button class="btn btn-success fw-bold">Update</button></div>
                            </form>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </x-account.shell>
@endsection
