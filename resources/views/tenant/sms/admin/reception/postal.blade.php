@extends('tenant.sms.layouts.app')

@section('page-title', 'Postal Record')

@section('content')
    <x-account.shell title="Postal Record" subtitle="Track incoming and outgoing documents from reception."
        icon="bi-envelope-paper" accent="#0d9488" :back-url="route('admin.reception.dashboard')" back-label="Reception">
        <div class="reception-page">
            @include('tenant.sms.admin.reception._styles')
            @include('tenant.sms.admin.reception._nav')

            <div class="reception-grid">
                <div class="reception-card">
                    <div class="reception-card-header"><h2><i class="bi bi-plus-circle me-2 text-success"></i>Add Postal Record</h2></div>
                    <div class="reception-card-body">
                        <form action="{{ route('admin.reception.postal.store') }}" method="POST" enctype="multipart/form-data" class="reception-form">
                            @csrf
                            @include('tenant.sms.admin.reception.forms.postal', ['record' => null])
                            <button class="btn btn-success fw-bold w-100 mt-2">Save Postal Record</button>
                        </form>
                    </div>
                </div>

                <div class="reception-card">
                    <div class="reception-card-header"><h2>Postal List</h2></div>
                    <div class="reception-card-body">
                        @include('tenant.sms.admin.reception._search', ['placeholder' => 'Search reference, sender, receiver...'])
                        <div class="reception-table-wrap">
                            <table class="table reception-table">
                                <thead><tr><th>Reference</th><th>Type</th><th>Sender</th><th>Receiver</th><th>Date</th><th>File</th><th class="text-end">Action</th></tr></thead>
                                <tbody>
                                    @forelse ($records as $row)
                                        <tr>
                                            <td class="fw-semibold">{{ $row->reference_no }}</td>
                                            <td><span class="reception-pill">{{ ucfirst($row->type) }}</span></td>
                                            <td>{{ $row->sender_title }}</td>
                                            <td>{{ $row->receiver_title ?? '-' }}</td>
                                            <td>{{ $row->record_date?->format('d M Y') }}</td>
                                            <td>
                                                @if ($row->document_path)
                                                    <a href="{{ url(Storage::url($row->document_path))) }}" target="_blank">Open</a>
                                                @else
                                                    <span class="text-muted">None</span>
                                                @endif
                                            </td>
                                            <td>@include('tenant.sms.admin.reception._actions', ['editModalId' => 'editPostal'.$row->id, 'deleteUrl' => route('admin.reception.postal.destroy', $row)])</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="7" class="text-center py-4 text-muted">No postal records found.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        {{ $records->links() }}
                    </div>
                </div>
            </div>

            @foreach ($records as $row)
                <div class="modal fade" id="editPostal{{ $row->id }}" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-lg modal-dialog-scrollable">
                        <div class="modal-content">
                            <form action="{{ route('admin.reception.postal.update', $row) }}" method="POST" enctype="multipart/form-data" class="reception-form">
                                @csrf @method('PUT')
                                <div class="modal-header"><h5 class="modal-title">Edit Postal Record</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                                <div class="modal-body">@include('tenant.sms.admin.reception.forms.postal', ['record' => $row])</div>
                                <div class="modal-footer"><button class="btn btn-success fw-bold">Update</button></div>
                            </form>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </x-account.shell>
@endsection
