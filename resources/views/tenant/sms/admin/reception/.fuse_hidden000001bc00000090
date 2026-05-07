<div class="reception-actions">
    <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal"
        data-bs-target="#{{ $editModalId }}" title="Edit">
        <i class="bi bi-pencil"></i>
    </button>
    <form action="{{ $deleteUrl }}" method="POST" onsubmit="return confirm('Delete this record?')">
        @csrf
        @method('DELETE')
        <button type="submit" class="btn btn-outline-danger" title="Delete">
            <i class="bi bi-trash"></i>
        </button>
    </form>
</div>
