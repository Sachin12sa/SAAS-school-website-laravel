@extends('tenant.sms.layouts.app')
@section('content')
@php
    $categoryOptions = $getCategories->mapWithKeys(fn($c) => [$c => $c])->toArray();
    $canManageLibrary = auth()->user()?->canAccess('library_manage') ?? false;
    $columns = ['#','Cover','Title / Author','ISBN','Accession No.','Category','Rack','Copies','Avail.','Status'];
    if ($canManageLibrary) {
        $columns[] = 'Actions';
    }
@endphp

<div class="app-content-header">
    <div class="container-fluid">
        <div class="row g-3 mb-2">
            <div class="col-6 col-md-3">
                <div class="card border-0 shadow-sm rounded-3 text-center p-3">
                    <div class="fw-bold fs-3 text-primary">{{ $summary['total_books'] }}</div>
                    <div class="text-muted small">Total Titles</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card border-0 shadow-sm rounded-3 text-center p-3">
                    <div class="fw-bold fs-3 text-success">{{ $summary['available_copies'] }}</div>
                    <div class="text-muted small">Available Copies</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card border-0 shadow-sm rounded-3 text-center p-3">
                    <div class="fw-bold fs-3 text-warning">{{ $summary['total_issued'] }}</div>
                    <div class="text-muted small">Currently Issued</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card border-0 shadow-sm rounded-3 text-center p-3">
                    <div class="fw-bold fs-3 text-danger">{{ $summary['overdue'] }}</div>
                    <div class="text-muted small">Overdue</div>
                </div>
            </div>
        </div>
    </div>
</div>

<x-data-table
    title="Books"
    :rows="$getRecord"
    :create-url="$canManageLibrary ? url('admin/library/book/add') : null"
    createText="Add Book"
    createIcon="bi-book-fill"
    createColor="primary"
    searchUrl="{{ url('admin/library/book/list') }}"
    emptyMsg="No books found."
    :columns="$columns"
    :searchFields="[
        ['name'=>'title',  'label'=>'Title',  'icon'=>'bi-book',   'placeholder'=>'Search title…'],
        ['name'=>'author', 'label'=>'Author', 'icon'=>'bi-person', 'placeholder'=>'Search author…'],
        ['name'=>'category','label'=>'Category','icon'=>'bi-tag','type'=>'select',
            'options'=>$categoryOptions,'placeholder'=>'All Categories'],
        ['name'=>'status','label'=>'Status','icon'=>'bi-toggles','type'=>'select',
            'options'=>['1'=>'Active','0'=>'Inactive'],'placeholder'=>'All Status'],
    ]"
>
    @forelse ($getRecord as $i => $book)
    <tr>
        <td class="ps-4 text-muted small">{{ $getRecord->firstItem() + $i }}</td>
        <td>
            @if ($book->cover_image)
                <img src="{{ url(Storage::url($book->cover_image)) }}" class="rounded" style="width:36px;height:48px;object-fit:cover;">
            @else
                <div class="rounded bg-primary bg-opacity-10 d-flex align-items-center justify-content-center" style="width:36px;height:48px;">
                    <i class="bi bi-book text-primary" style="font-size:.9rem"></i>
                </div>
            @endif
        </td>
        <td>
            <div class="fw-semibold small">{{ $book->title }}</div>
            <div class="text-muted" style="font-size:.72rem">{{ $book->author }}</div>
        </td>
        <td class="small text-muted">{{ $book->isbn ?? '—' }}</td>
        <td class="small text-muted">{{ $book->accession_number ?? '—' }}</td>
        <td>
            @if($book->category)
                <span class="badge bg-primary bg-opacity-10 text-primary fw-semibold" style="font-size:.72rem">{{ $book->category }}</span>
            @else <span class="text-muted">—</span>
            @endif
        </td>
        <td class="small text-muted">{{ $book->rack_number ?? '—' }}</td>
        <td class="small text-center fw-semibold">{{ $book->quantity }}</td>
        <td class="small text-center">
            <span class="fw-bold {{ $book->available == 0 ? 'text-danger' : 'text-success' }}">{{ $book->available }}</span>
        </td>
        <td>{!! $book->status_badge !!}</td>
        @if($canManageLibrary)
            <td class="text-center pe-4">
                <div class="d-flex gap-1 justify-content-center">
                    <a href="{{ url('admin/library/book/edit/'.$book->id) }}" class="btn btn-sm btn-outline-primary rounded-2" title="Edit"><i class="bi bi-pencil-fill"></i></a>
                    <a href="{{ url('admin/library/book/delete/'.$book->id) }}" class="btn btn-sm btn-outline-danger rounded-2" title="Delete" onclick="return confirm('Delete this book?')"><i class="bi bi-trash3-fill"></i></a>
                </div>
            </td>
        @endif
    </tr>
    @empty
    <tr>
        <td colspan="{{ count($columns) }}" class="text-center py-5">
            <i class="bi bi-book d-block mb-2" style="font-size:2.5rem;opacity:.3"></i>
            <div class="fw-semibold small text-muted">No books found.</div>
            @if($canManageLibrary)
                <a href="{{ url('admin/library/book/add') }}" class="btn btn-sm btn-primary mt-3"><i class="bi bi-plus-circle me-1"></i>Add First Book</a>
            @endif
        </td>
    </tr>
    @endforelse
</x-data-table>
@endsection
