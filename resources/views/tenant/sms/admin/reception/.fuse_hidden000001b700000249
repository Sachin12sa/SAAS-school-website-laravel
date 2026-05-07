@extends('tenant.sms.layouts.app')

@section('page-title', 'Visitor Log')

@section('content')
    <x-account.shell title="Visitor Log" subtitle="Log gate passes, entry times, and visitor purpose."
        icon="bi-person-walking" accent="#0d9488" :back-url="route('admin.reception.dashboard')" back-label="Reception">
        <div class="reception-page">
            @include('tenant.sms.admin.reception._styles')
            @include('tenant.sms.admin.reception._nav')

            <div class="reception-grid">
                <div class="reception-card">
                    <div class="reception-card-header"><h2><i class="bi bi-plus-circle me-2 text-success"></i>Add Visitor</h2></div>
                    <div class="reception-card-body">
                        <form action="{{ route('admin.reception.visitors.store') }}" method="POST" class="reception-form">
                            @csrf
                            @include('tenant.sms.admin.reception.forms.visitor', ['record' => null])
                            <button class="btn btn-success fw-bold w-100 mt-2">Save Visitor</button>
                        </form>
                    </div>
                </div>

                <div class="reception-card">
                    <div class="reception-card-header"><h2>Visitor List</h2></div>
                    <div class="reception-card-body">
                        @include('tenant.sms.admin.reception._search', ['placeholder' => 'Search name, mobile, pass...'])
                        <div class="reception-table-wrap">
                            <table class="table reception-table">
                                <thead><tr><th>Name</th><th>Mobile</th><th>Purpose</th><th>Date</th><th>Time</th><th>Visitors</th><th class="text-end">Action</th></tr></thead>
                                <tbody>
                                    @forelse ($records as $row)
                                        <tr>
                                            <td class="fw-semibold">{{ $row->name }}</td>
                                            <td>{{ $row->mobile_no ?? '-' }}</td>
                                            <td>{{ $row->purpose?->name ?? '-' }}</td>
                                            <td>{{ $row->visit_date?->format('d M Y') }}</td>
                                            <td>{{ $row->entry_time ?? '-' }} - {{ $row->exit_time ?? '-' }}</td>
                                            <td>{{ $row->number_of_visitors }}</td>
                                            <td>@include('tenant.sms.admin.reception._actions', ['editModalId' => 'editVisitor'.$row->id, 'deleteUrl' => route('admin.reception.visitors.destroy', $row)])</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="7" class="text-center py-4 text-muted">No visitors found.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        {{ $records->links() }}
                    </div>
                </div>
            </div>

            @foreach ($records as $row)
                <div class="modal fade" id="editVisitor{{ $row->id }}" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-lg modal-dialog-scrollable">
                        <div class="modal-content">
                            <form action="{{ route('admin.reception.visitors.update', $row) }}" method="POST" class="reception-form">
                                @csrf @method('PUT')
                                <div class="modal-header"><h5 class="modal-title">Edit Visitor</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                                <div class="modal-body">@include('tenant.sms.admin.reception.forms.visitor', ['record' => $row])</div>
                                <div class="modal-footer"><button class="btn btn-success fw-bold">Update</button></div>
                            </form>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </x-account.shell>
@endsection
