@extends('tenant.sms.layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="mb-4">
        <h4 class="mb-1 fw-semibold text-dark">Create School Competition</h4>
        <div class="text-muted small">The system will generate one fixed 50-question master set.</div>
    </div>

    @if($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ route('admin.quiz.competitions.store') }}">
                @csrf
                <div class="mb-3">
                    <label class="form-label">Title</label>
                    <input name="title" value="{{ old('title') }}" class="form-control" required>
                </div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Grade</label>
                        <select name="class_id" class="form-select" required>
                            <option value="">Choose grade</option>
                            @foreach($classes as $class)
                                <option value="{{ $class['id'] }}" @selected((string) old('class_id') === (string) $class['id'])>{{ $class['label'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Subject</label>
                        <select name="subject_id" class="form-select" required>
                            <option value="">Choose subject</option>
                            @foreach($subjects as $subject)
                                <option value="{{ $subject->id }}" @selected((string) old('subject_id') === (string) $subject->id)>{{ $subject->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Starts</label>
                        <input type="datetime-local" name="starts_at" value="{{ old('starts_at') }}" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Ends</label>
                        <input type="datetime-local" name="ends_at" value="{{ old('ends_at') }}" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select">
                            <option value="draft">Draft</option>
                            <option value="published">Published</option>
                        </select>
                    </div>
                </div>
                <div class="mt-4">
                    <button class="btn btn-success">Generate Master Set</button>
                    <a href="{{ route('admin.quiz.competitions.index') }}" class="btn btn-link">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
