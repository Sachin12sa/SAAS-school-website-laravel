@extends('tenant.sms.layouts.app')

@section('content')
    <div class="container-fluid py-3 live-class-page">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <h4 class="mb-1 fw-bold text-dark">Live Class Rooms</h4>
                <div class="text-muted small">Schedule Zoom and Google Meet classes for each school tenant.</div>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('admin.live-classes.settings.edit') }}" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-shield-lock me-1"></i>Provider Settings
                </a>
                <a href="{{ route('admin.live-classes.create') }}" class="btn btn-primary btn-sm">
                    <i class="bi bi-plus-circle me-1"></i>Add Live Class
                </a>
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body">
                <form class="row g-3 align-items-end" method="GET">
                    {{-- K-12 Class (shown when no program selected) --}}
                    @if(!request('program_id'))
                    <div class="col-md-3">
                        <label class="form-label">Class (K-12)</label>
                        <select name="class_id" class="form-select" id="filter-class">
                            <option value="">All classes</option>
                            @foreach ($classes as $class)
                                <option value="{{ $class->id }}" @selected(request('class_id') == $class->id)>{{ $class->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Section</label>
                        <select name="section_id" class="form-select" id="filter-section">
                            <option value="">All sections</option>
                            @foreach ($sections as $section)
                                <option value="{{ $section->id }}" @selected(request('section_id') == $section->id)>{{ $section->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    @endif
                    {{-- Higher Ed Program/Batch --}}
                    @if($programs->isNotEmpty())
                    <div class="col-md-3">
                        <label class="form-label">Program (Higher Ed)</label>
                        <select name="program_id" class="form-select" id="filter-program">
                            <option value="">All programs</option>
                            @foreach ($programs as $prog)
                                <option value="{{ $prog->id }}" @selected(request('program_id') == $prog->id)>{{ $prog->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    @if(request('program_id'))
                    <div class="col-md-2">
                        <label class="form-label">Batch</label>
                        <select name="batch_id" class="form-select">
                            <option value="">All batches</option>
                            @foreach ($heBatches as $batch)
                                <option value="{{ $batch->id }}" @selected(request('batch_id') == $batch->id)>{{ $batch->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    @endif
                    @endif
                    <div class="col-md-2">
                        <label class="form-label">Provider</label>
                        <select name="provider" class="form-select">
                            <option value="">All</option>
                            <option value="zoom" @selected(request('provider') === 'zoom')>Zoom</option>
                            <option value="google_meet" @selected(request('provider') === 'google_meet')>Google Meet</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Date</label>
                        <input type="date" name="date" value="{{ request('date') }}" class="form-control">
                    </div>
                    <div class="col-md-2">
                        <button class="btn btn-primary w-100"><i class="bi bi-funnel me-1"></i>Filter</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="ps-4">#</th>
                            <th>Method</th>
                            <th>Title</th>
                            <th>Class</th>
                            <th>Date</th>
                            <th>Time</th>
                            <th>Status</th>
                            <th class="text-end pe-4">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($records as $index => $liveClass)
                            @php
                                $expired = $liveClass->ends_at && $liveClass->ends_at->isPast();
                                $waiting = $liveClass->starts_at->isFuture();
                            @endphp
                            <tr>
                                <td class="ps-4 text-muted small">{{ $records->firstItem() + $index }}</td>
                                <td>
                                    <span class="badge {{ $liveClass->provider === 'zoom' ? 'bg-primary' : 'bg-success' }}">
                                        <i class="bi {{ $liveClass->provider === 'zoom' ? 'bi-camera-video' : 'bi-google' }} me-1"></i>
                                        {{ $liveClass->provider === 'zoom' ? 'Zoom' : 'Google Meet' }}
                                    </span>
                                </td>
                                <td>
                                    <div class="fw-semibold text-dark">{{ $liveClass->title }}</div>
                                    <div class="small text-muted">{{ $liveClass->meeting_id ?: 'Meeting link generated' }}</div>
                                </td>
                                <td>
                                    @if($liveClass->he_mode === 'higher_ed')
                                        <div class="text-dark">
                                            {{ $liveClass->heProgram?->name ?? 'Program' }}
                                        </div>
                                        <div class="small text-muted">
                                            <span class="badge bg-info text-dark me-1">Higher Ed</span>
                                            {{ $liveClass->heBatch?->name ?? 'All batches' }}
                                        </div>
                                    @else
                                        <div class="text-dark">{{ $liveClass->classModel?->name }}</div>
                                        <div class="small text-muted">{{ $liveClass->section?->name ?: 'All sections' }}</div>
                                    @endif
                                </td>
                                <td>{{ bs_date($liveClass->starts_at->timezone($liveClass->timezone), 'd M Y') }}</td>
                                <td>
                                    {{ $liveClass->starts_at->timezone($liveClass->timezone)->format('h:i A') }}
                                    -
                                    {{ $liveClass->ends_at?->timezone($liveClass->timezone)->format('h:i A') }}
                                </td>
                                <td>
                                    <span class="badge {{ $expired ? 'bg-danger' : ($waiting ? 'bg-info text-dark' : 'bg-success') }}">
                                        {{ $expired ? 'Expired' : ($waiting ? 'Waiting' : 'Live') }}
                                    </span>
                                </td>
                                <td class="text-end pe-4">
                                    <div class="d-inline-flex gap-1">
                                        @if ($liveClass->join_url)
                                            <a href="{{ $liveClass->join_url }}" target="_blank" class="btn btn-sm btn-outline-success" title="Open join link">
                                                <i class="bi bi-box-arrow-up-right"></i>
                                            </a>
                                        @endif
                                        @if ($liveClass->start_url && auth()->user()->user_type !== 3)
                                            <a href="{{ $liveClass->start_url }}" target="_blank" class="btn btn-sm btn-outline-primary" title="Open host link">
                                                <i class="bi bi-person-video3"></i>
                                            </a>
                                        @endif
                                        <x-confirm-modal :action="route('admin.live-classes.destroy', $liveClass)" message="Delete this live class?" method="DELETE">
                                            <button type="button" class="btn btn-sm btn-outline-danger" title="Delete"><i class="bi bi-trash3"></i></button>
                                        </x-confirm-modal>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center py-5 text-muted">No live classes found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="card-footer">{{ $records->links() }}</div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.getElementById('filter-class')?.addEventListener('change', function () {
            const url = new URL(window.location.href);
            url.searchParams.set('class_id', this.value);
            url.searchParams.delete('section_id');
            window.location.href = url.toString();
        });
    </script>
@endpush
