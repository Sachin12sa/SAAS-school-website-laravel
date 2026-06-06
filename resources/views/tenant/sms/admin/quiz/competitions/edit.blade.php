@extends('tenant.sms.layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="mb-4">
        <h4 class="mb-1 fw-semibold text-dark">Edit School Competition</h4>
        <div class="text-muted small">Update schedule and status without changing the fixed question set.</div>
    </div>

    @if($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ route('admin.quiz.competitions.update', $competition) }}">
                @csrf @method('PUT')
                <div class="mb-3">
                    <label class="form-label">Title</label>
                    <input name="title" value="{{ old('title', $competition->title) }}" class="form-control" required>
                </div>
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Starts</label>
                        <input type="datetime-local" name="starts_at" value="{{ old('starts_at', $competition->starts_at?->format('Y-m-d\\TH:i')) }}" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Ends</label>
                        <input type="datetime-local" name="ends_at" value="{{ old('ends_at', $competition->ends_at?->format('Y-m-d\\TH:i')) }}" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select">
                            @foreach(['draft','published','archived'] as $status)
                                <option value="{{ $status }}" @selected(old('status', $competition->status) === $status)>{{ ucfirst($status) }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="text-muted small mt-3">
                    Grade {{ $competition->class_id }} · {{ app(\App\Services\Quiz\QuizSubjectCatalogService::class)->label((int) $competition->subject_id) }} · {{ $competition->questions()->count() }} fixed questions
                </div>
                <div class="mt-4">
                    <button class="btn btn-success">Save Changes</button>
                    <a href="{{ route('admin.quiz.competitions.show', $competition) }}" class="btn btn-link">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
