<form method="GET" class="d-flex gap-2 mb-3">
    <input type="search" name="search" value="{{ request('search') }}" class="form-control"
        placeholder="{{ $placeholder ?? 'Search records...' }}">
    <button class="btn btn-dark fw-semibold" type="submit">
        <i class="bi bi-search me-1"></i>Search
    </button>
    @if (request('search'))
        <a href="{{ url()->current() }}" class="btn btn-outline-secondary fw-semibold">Clear</a>
    @endif
</form>
