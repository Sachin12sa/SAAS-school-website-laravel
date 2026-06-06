@extends('tenant.sms.layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1 fw-semibold text-dark">School Competitions</h4>
            <div class="text-muted small">Fixed master quiz sets for fair school ranking.</div>
        </div>
        <a href="{{ route('admin.quiz.competitions.create') }}" class="btn btn-primary">
            <i class="bi bi-plus-circle me-1"></i>Create Competition
        </a>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <div class="card">
        <div class="card-body table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Grade</th>
                        <th>Subject</th>
                        <th>Window</th>
                        <th>Questions</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($competitions as $competition)
                        <tr>
                            <td class="fw-semibold">{{ $competition->title }}</td>
                            <td>{{ $competition->class_id }}</td>
                            <td>{{ app(\App\Services\Quiz\QuizSubjectCatalogService::class)->label((int) $competition->subject_id) }}</td>
                            <td class="small">
                                {{ $competition->starts_at?->format('d M Y H:i') ?? 'Anytime' }}<br>
                                {{ $competition->ends_at?->format('d M Y H:i') ?? 'No end' }}
                            </td>
                            <td>{{ $competition->questions()->count() }}</td>
                            <td class="text-end">
                                <form method="POST" action="{{ route('admin.quiz.competitions.status', $competition) }}">
                                    @csrf @method('PATCH')
                                    <select name="status" onchange="this.form.submit()" class="form-select form-select-sm d-inline-block w-auto">
                                        @foreach(['draft','published','archived'] as $status)
                                            <option value="{{ $status }}" @selected($competition->status === $status)>{{ ucfirst($status) }}</option>
                                        @endforeach
                                    </select>
                                </form>
                                <div class="mt-2 d-flex justify-content-end gap-2">
                                    <a href="{{ route('admin.quiz.competitions.show', $competition) }}" class="btn btn-sm btn-outline-primary">View</a>
                                    <a href="{{ route('admin.quiz.competitions.edit', $competition) }}" class="btn btn-sm btn-outline-success">Edit</a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">No competitions yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
            {{ $competitions->links() }}
        </div>
    </div>
</div>
@endsection
