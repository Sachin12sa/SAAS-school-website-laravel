@extends('tenant.sms.layouts.app')

@section('page-title', 'Reception')

@section('content')
    <x-account.shell title="Reception" subtitle="Front desk operations, enquiries, visits, calls, and complaints."
        icon="bi-person-lines-fill" accent="#0d9488" :back-url="route('admin.dashboard')">
        <div class="reception-page">
            @include('tenant.sms.admin.reception._styles')
            @include('tenant.sms.admin.reception._nav')

            <div class="reception-stat-grid">
                <div class="reception-stat">
                    <span class="reception-stat-icon"><i class="bi bi-person-lines-fill"></i></span>
                    <div><span>Enquiries</span><strong>{{ $stats['enquiries'] }}</strong></div>
                </div>
                <div class="reception-stat">
                    <span class="reception-stat-icon"><i class="bi bi-person-walking"></i></span>
                    <div><span>Today Visitors</span><strong>{{ $stats['today_visitors'] }}</strong></div>
                </div>
                <div class="reception-stat">
                    <span class="reception-stat-icon"><i class="bi bi-telephone-inbound"></i></span>
                    <div><span>Follow Ups</span><strong>{{ ($stats['follow_ups_today'] ?? 0) + ($stats['follow_ups_overdue'] ?? 0) }}</strong></div>
                </div>
                <div class="reception-stat">
                    <span class="reception-stat-icon"><i class="bi bi-chat-left-text"></i></span>
                    <div><span>Pending Complaints</span><strong>{{ $stats['pending_complaints'] }}</strong></div>
                </div>
            </div>

            <div class="reception-grid">
                <div class="reception-card">
                    <div class="reception-card-header">
                        <h2><i class="bi bi-person-lines-fill me-2 text-success"></i>Recent Enquiries</h2>
                        <a href="{{ route('admin.reception.enquiries') }}" class="btn btn-sm btn-outline-success">Open</a>
                    </div>
                    <div class="reception-card-body p-0">
                        <div class="reception-table-wrap">
                            <table class="table reception-table">
                                <thead><tr><th>Name</th><th>Mobile</th><th>Class</th><th>Status</th></tr></thead>
                                <tbody>
                                    @forelse ($recentEnquiries as $row)
                                        <tr>
                                            <td class="fw-semibold">{{ $row->name }}</td>
                                            <td>{{ $row->mobile_no }}</td>
                                            <td>{{ $row->applyingClass?->name ?? 'Any' }}</td>
                                            <td><span class="reception-pill">{{ ucfirst(str_replace('_', ' ', $row->status)) }}</span></td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="4" class="text-center py-4 text-muted">No enquiries yet.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="reception-card">
                    <div class="reception-card-header">
                        <h2><i class="bi bi-chat-left-text me-2 text-success"></i>Recent Complaints</h2>
                        <a href="{{ route('admin.reception.complaints') }}" class="btn btn-sm btn-outline-success">Open</a>
                    </div>
                    <div class="reception-card-body p-0">
                        <div class="reception-table-wrap">
                            <table class="table reception-table">
                                <thead><tr><th>Complainant</th><th>Type</th><th>Assigned</th><th>Status</th></tr></thead>
                                <tbody>
                                    @forelse ($recentComplaints as $row)
                                        <tr>
                                            <td class="fw-semibold">{{ $row->complainant_name }}</td>
                                            <td>{{ $row->type?->name ?? 'General' }}</td>
                                            <td>{{ $row->assignedUser?->name ?? 'Unassigned' }}</td>
                                            <td><span class="reception-pill">{{ ucfirst(str_replace('_', ' ', $row->status)) }}</span></td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="4" class="text-center py-4 text-muted">No complaints yet.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </x-account.shell>
@endsection
