@extends('tenant.sms.layouts.app')

@section('style')
    <x-communication.styles />
@endsection

@section('content')
    <x-operations.page title="Notice Board" subtitle="Publish school-wide announcements for staff, students, and parents."
        icon="bi-megaphone-fill">
        <x-slot name="actions">
            <a href="{{ url('admin/communicate/send_email') }}" class="btn btn-outline-info">
                <i class="bi bi-envelope me-1"></i>Email
            </a>
            @canFeature('ai_notices')
            <a href="{{ route('admin.communicate.notice_board.ai.create') }}"
                class="btn btn-sm fw-semibold"
                style="background:linear-gradient(135deg,#6366f1,#8b5cf6);color:#fff;border:none;">
                <i class="bi bi-stars me-1"></i>Generate with AI
            </a>
            @endcanFeature
            <a href="{{ url('admin/communicate/notice_board/add') }}" class="btn btn-success">
                <i class="bi bi-plus-circle me-1"></i>Add Notice
            </a>
        </x-slot>

        <div class="comm-page">
            <div class="comm-toolbar mb-4">
                <form method="get" action="{{ url('admin/communicate/notice_board') }}">
                    <div class="row g-3 align-items-end">
                        <div class="col-lg-3 col-md-6">
                            <label class="form-label">Title</label>
                            <input type="text" name="title" value="{{ request('title') }}" class="form-control"
                                placeholder="Search title">
                        </div>
                        <div class="col-lg-2 col-md-6">
                            <label class="form-label">Notice Date</label>
                            <x-bs-date-input name="notice_date" id="notice_date"
                                value="{{ request('notice_date') ? date('Y-m-d', strtotime(request('notice_date'))) : '' }}"
                                class="form-control" />
                        </div>
                        <div class="col-lg-2 col-md-6">
                            <label class="form-label">Publish Date</label>
                            <x-bs-date-input name="publish_date" id="publish_date"
                                value="{{ request('publish_date') ? date('Y-m-d', strtotime(request('publish_date'))) : '' }}"
                                class="form-control" />
                        </div>
                        <div class="col-lg-3 col-md-6">
                            <label class="form-label">Message</label>
                            <input type="text" name="message" value="{{ request('message') }}" class="form-control"
                                placeholder="Search message">
                        </div>
                        <div class="col-lg-2 d-flex gap-2">
                            <button type="submit" class="btn btn-success flex-fill">
                                <i class="bi bi-search me-1"></i>Search
                            </button>
                            <a href="{{ url('admin/communicate/notice_board') }}" class="btn btn-outline-secondary">
                                <i class="bi bi-arrow-counterclockwise"></i>
                            </a>
                        </div>
                    </div>
                </form>
            </div>

            <div class="comm-panel">
                <div class="comm-panel__head d-flex align-items-center justify-content-between gap-3 flex-wrap">
                    <span><i class="bi bi-list-ul me-2 text-success"></i>All Notices</span>
                    <span class="badge text-bg-success">{{ $getRecord->total() }}
                        {{ \Illuminate\Support\Str::plural('notice', $getRecord->total()) }}</span>
                </div>

                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th class="ps-4" width="70">#</th>
                                <th>Title</th>
                                <th>Notice Date</th>
                                <th>Publish Date</th>
                                <th>Recipients</th>
                                <th>Created By</th>
                                <th>Created</th>
                                <th class="text-end pe-4" width="150">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($getRecord as $key => $notice)
                                <tr>
                                    <td class="ps-4 text-muted">{{ $getRecord->firstItem() + $key }}</td>
                                    <td>
                                        <div class="fw-semibold">{{ $notice->title }}</div>
                                        <div class="small text-muted">{{ \Illuminate\Support\Str::limit(strip_tags($notice->message), 72) }}</div>
                                    </td>
                                    <td>
                                        <div>{{ \Carbon\Carbon::parse($notice->notice_date)->format('d M Y') }}</div>
                                        <div class="small text-muted">@bsDate($notice->notice_date)</div>
                                    </td>
                                    <td>
                                        <div>{{ \Carbon\Carbon::parse($notice->publish_date)->format('d M Y') }}</div>
                                        <div class="small text-muted">@bsDate($notice->publish_date)</div>
                                    </td>
                                    <td>
                                        @php
                                            $labels = [2 => 'Employee', 3 => 'Student', 4 => 'Parent'];
                                        @endphp
                                        <div class="d-flex flex-wrap gap-1">
                                            @forelse ($notice->getMessage as $target)
                                                @if (isset($labels[$target->message_to]))
                                                    <span class="badge rounded-pill text-bg-info">{{ $labels[$target->message_to] }}</span>
                                                @endif
                                            @empty
                                                <span class="small text-muted">No groups</span>
                                            @endforelse
                                        </div>
                                    </td>
                                    <td>{{ $notice->created_by_name }}</td>
                                    <td>
                                        <div>{{ \Carbon\Carbon::parse($notice->created_at)->format('d M Y') }}</div>
                                        <div class="small text-muted">{{ \Carbon\Carbon::parse($notice->created_at)->format('h:i A') }}</div>
                                    </td>
                                    <td class="text-end pe-4">
                                        <a href="{{ url('admin/communicate/notice_board/edit/' . $notice->id) }}"
                                            class="btn btn-sm btn-outline-info">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <a href="{{ url('admin/communicate/notice_board/delete/' . $notice->id) }}"
                                            class="btn btn-sm btn-outline-danger"
                                            onclick="return confirm('Delete this notice?')">
                                            <i class="bi bi-trash3"></i>
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8">
                                        <div class="comm-empty">
                                            <i class="bi bi-megaphone"></i>
                                            <div class="fw-semibold">No notices found</div>
                                            <div>Add a notice to publish announcements here.</div>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="comm-panel__head d-flex align-items-center justify-content-between gap-3 flex-wrap">
                    <span class="small text-muted">
                        Showing {{ $getRecord->firstItem() ?? 0 }}-{{ $getRecord->lastItem() ?? 0 }} of
                        {{ $getRecord->total() }}
                    </span>
                    {{ $getRecord->appends(request()->query())->links() }}
                </div>
            </div>
        </div>
    </x-operations.page>
@endsection
