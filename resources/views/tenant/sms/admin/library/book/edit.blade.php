@extends('tenant.sms.layouts.app')
@section('content')

<div class="app-content-header">
    <div class="container-fluid">
        <x-page-header title="Edit Book"
            :breadcrumbs="[['label'=>'Books','url'=>url('admin/library/book/list')],['label'=>'Edit #'.$getRecord->id,'url'=>'#']]"/>
    </div>
</div>

<div class="app-content">
    <div class="container-fluid">
        <x-alert />
        <form action="{{ url('admin/library/book/edit/'.$getRecord->id) }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="row g-3">
                <div class="col-lg-8">
                    <div class="card border-0 shadow-sm rounded-3 mb-3">
                        <div class="card-header py-3 border-bottom">
                            <h6 class="mb-0 fw-semibold"><i class="bi bi-info-circle me-2 text-primary"></i>Book Information</h6>
                        </div>
                        <div class="card-body">
                            <div class="row g-3">
                                <div class="col-12">
                                    <label class="form-label fw-semibold small text-secondary">Title <span class="text-danger">*</span></label>
                                    <input type="text" name="title" class="form-control @error('title') is-invalid @enderror" value="{{ old('title',$getRecord->title) }}" required>
                                    @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small text-secondary">Author <span class="text-danger">*</span></label>
                                    <input type="text" name="author" class="form-control @error('author') is-invalid @enderror" value="{{ old('author',$getRecord->author) }}" required>
                                    @error('author')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label fw-semibold small text-secondary">ISBN</label>
                                    <input type="text" name="isbn" class="form-control" value="{{ old('isbn',$getRecord->isbn) }}">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label fw-semibold small text-secondary">Accession No.</label>
                                    <input type="text" name="accession_number" class="form-control" value="{{ old('accession_number',$getRecord->accession_number) }}">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small text-secondary">Publisher</label>
                                    <input type="text" name="publisher" class="form-control" value="{{ old('publisher',$getRecord->publisher) }}">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small text-secondary">Published Location</label>
                                    <input type="text" name="published_location" class="form-control" value="{{ old('published_location',$getRecord->published_location) }}">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label fw-semibold small text-secondary">Edition</label>
                                    <input type="text" name="edition" class="form-control" value="{{ old('edition',$getRecord->edition) }}">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label fw-semibold small text-secondary">Publish Year</label>
                                    <input type="number" name="publish_year" class="form-control" value="{{ old('publish_year',$getRecord->publish_year) }}" min="1800" max="{{ date('Y') }}">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label fw-semibold small text-secondary">Price (Rs.)</label>
                                    <input type="number" step="0.01" name="price" class="form-control" value="{{ old('price',$getRecord->price) }}">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label fw-semibold small text-secondary">Pages</label>
                                    <input type="number" name="pages" class="form-control" value="{{ old('pages',$getRecord->pages) }}">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card border-0 shadow-sm rounded-3 mb-3">
                        <div class="card-header py-3 border-bottom">
                            <h6 class="mb-0 fw-semibold"><i class="bi bi-tags me-2 text-primary"></i>Classification & Location</h6>
                        </div>
                        <div class="card-body">
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold small text-secondary">Category / Subject</label>
                                    <input type="text" name="category" class="form-control" value="{{ old('category',$getRecord->category) }}" list="catList">
                                    <datalist id="catList">@foreach($getCategories as $c)<option value="{{ $c }}">@endforeach</datalist>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold small text-secondary">Language</label>
                                    <input type="text" name="language" class="form-control" value="{{ old('language',$getRecord->language) }}">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold small text-secondary">Country</label>
                                    <input type="text" name="country" class="form-control" value="{{ old('country',$getRecord->country) }}">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small text-secondary">Series</label>
                                    <input type="text" name="series" class="form-control" value="{{ old('series',$getRecord->series) }}">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small text-secondary">Room / Rack Number</label>
                                    <input type="text" name="rack_number" class="form-control" value="{{ old('rack_number',$getRecord->rack_number) }}">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold small text-secondary">Book Condition</label>
                                    <select name="book_condition" class="form-select">
                                        @foreach(['new'=>'New','good'=>'Good','fair'=>'Fair','poor'=>'Poor'] as $val=>$label)
                                        <option value="{{ $val }}" {{ old('book_condition',$getRecord->book_condition)==$val?'selected':'' }}>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold small text-secondary">No. of Copies <span class="text-danger">*</span></label>
                                    <input type="number" name="quantity" class="form-control @error('quantity') is-invalid @enderror" value="{{ old('quantity',$getRecord->quantity) }}" min="1" required>
                                    @error('quantity')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold small text-secondary"><i class="bi bi-cash me-1 text-danger"></i>Fine Per Day (Rs.)</label>
                                    <input type="number" name="fine_per_day" class="form-control" value="{{ old('fine_per_day',$getRecord->fine_per_day) }}" min="0">
                                </div>
                                <div class="col-12">
                                    <label class="form-label fw-semibold small text-secondary">Description</label>
                                    <textarea name="description" class="form-control" rows="3">{{ old('description',$getRecord->description) }}</textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="card border-0 shadow-sm rounded-3 mb-3">
                        <div class="card-header py-3 border-bottom">
                            <h6 class="mb-0 fw-semibold"><i class="bi bi-image me-2 text-primary"></i>Cover Image</h6>
                        </div>
                        <div class="card-body text-center">
                            <img id="coverPreview"
                                 src="{{ $getRecord->cover_image ? url(Storage::url($getRecord->cover_image)) : 'https://placehold.co/120x160?text=Book' }}"
                                 class="rounded mb-3 border" style="width:120px;height:160px;object-fit:cover;">
                            <input type="file" name="cover_image" class="form-control form-control-sm" accept="image/*" onchange="previewCover(this)">
                            <div class="form-text">Leave blank to keep current cover.</div>
                        </div>
                    </div>
                    <div class="card border-0 shadow-sm rounded-3 mb-3">
                        <div class="card-header py-3 border-bottom">
                            <h6 class="mb-0 fw-semibold"><i class="bi bi-gear me-2 text-primary"></i>Settings</h6>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <label class="form-label fw-semibold small text-secondary">Status</label>
                                <select name="status" class="form-select" required>
                                    <option value="1" {{ old('status',$getRecord->status)==1?'selected':'' }}>Active</option>
                                    <option value="0" {{ old('status',$getRecord->status)==0?'selected':'' }}>Inactive</option>
                                </select>
                            </div>
                            <div>
                                <label class="form-label fw-semibold small text-secondary">Can Issue?</label>
                                <div class="d-flex gap-3 mt-1">
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="can_issue" value="1" id="ciY" {{ old('can_issue',$getRecord->can_issue)==1?'checked':'' }}>
                                        <label class="form-check-label" for="ciY">Yes</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="can_issue" value="0" id="ciN" {{ old('can_issue',$getRecord->can_issue)==0?'checked':'' }}>
                                        <label class="form-check-label" for="ciN">No</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="mb-3 p-3 rounded-3 border">
                        <div class="small text-muted fw-semibold mb-1">Stock Info</div>
                        <div class="d-flex justify-content-between small">
                            <span>Total Copies</span><span class="fw-bold">{{ $getRecord->quantity }}</span>
                        </div>
                        <div class="d-flex justify-content-between small">
                            <span>Available</span><span class="fw-bold text-success">{{ $getRecord->available }}</span>
                        </div>
                        <div class="d-flex justify-content-between small">
                            <span>Issued</span><span class="fw-bold text-warning">{{ $getRecord->quantity - $getRecord->available }}</span>
                        </div>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="{{ url('admin/library/book/list') }}" class="btn btn-outline-secondary flex-grow-1">Cancel</a>
                        <button type="submit" class="btn btn-primary flex-grow-1 fw-semibold"><i class="bi bi-save me-1"></i>Update Book</button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>
<script>
function previewCover(i){if(i.files&&i.files[0]){const r=new FileReader();r.onload=e=>document.getElementById('coverPreview').src=e.target.result;r.readAsDataURL(i.files[0]);}}
</script>
@endsection
