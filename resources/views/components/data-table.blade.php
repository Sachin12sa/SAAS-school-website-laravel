@props([
    'title' => '',
    'rows' => null,
    'columns' => [],
    'exportUrl' => null,
    'searchUrl' => null,
    'createUrl' => null,
    'createText' => 'Add new',
    'createIcon' => 'bi-plus-circle-fill',
    'createColor' => 'primary',
    'emptyMsg' => 'No records found',
    'searchFields' => [],
])

{{-- ── Page Header ─────────────────────────────────────────────────── --}}
<div class="app-content-header">
    <div class="container-fluid">
        <div class="row align-items-center mb-4">

            {{-- Title + count --}}
            <div class="col-sm-6">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-3 bg-{{ $createColor }} bg-opacity-10 text-{{ $createColor }} d-flex align-items-center justify-content-center flex-shrink-0"
                        style="width:46px;height:46px;font-size:1.4rem;">
                        <i class="bi {{ $createIcon }}"></i>
                    </div>
                    <div>
                        <h4 class="mb-0 fw-semibold text-dark">{{ $title }}</h4>
                        @if ($rows && method_exists($rows, 'total'))
                            <span class="text-muted small">
                                <i class="bi bi-list-ul me-1"></i>
                                {{ $rows->total() }} {{ \Illuminate\Support\Str::plural('record', $rows->total()) }}
                                found
                            </span>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Action button --}}
            @if ($createUrl)
                <div class="col-sm-6 text-end">
                    <a href="{{ $createUrl }}" class="btn btn-{{ $createColor }} px-4 shadow-sm">
                        <i class="bi {{ $createIcon }} me-2"></i>{{ $createText }}
                    </a>
                </div>
            @endif

        </div>

        {{-- ── Search / Filter Card ────────────────────────────────────── --}}
        @if ($searchUrl)
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white border-bottom d-flex align-items-center justify-content-between py-3">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-funnel-fill text-{{ $createColor }}"></i>
                        <h6 class="mb-0 fw-semibold">Filter {{ strtolower($title) }}</h6>
                    </div>
                    {{-- Export buttons --}}
                    @if ($exportUrl)
                        <div class="d-flex gap-2">
                            <a href="{{ $exportUrl }}?format=csv{{ request()->getQueryString() ? '&' . request()->getQueryString() : '' }}"
                                class="btn btn-sm btn-outline-success px-3" title="Export CSV">
                                <i class="bi bi-filetype-csv me-1"></i>CSV
                            </a>
                            <a href="{{ $exportUrl }}?format=excel{{ request()->getQueryString() ? '&' . request()->getQueryString() : '' }}"
                                class="btn btn-sm btn-outline-primary px-3" title="Export Excel">
                                <i class="bi bi-file-earmark-spreadsheet me-1"></i>Excel
                            </a>
                            <a href="{{ $exportUrl }}?format=pdf{{ request()->getQueryString() ? '&' . request()->getQueryString() : '' }}"
                                class="btn btn-sm btn-outline-danger px-3" title="Export PDF">
                                <i class="bi bi-file-earmark-pdf me-1"></i>PDF
                            </a>
                            <button onclick="window.print()" class="btn btn-sm btn-outline-secondary px-3"
                                title="Print">
                                <i class="bi bi-printer me-1"></i>Print
                            </button>
                        </div>
                    @endif
                </div>
                <div class="card-body bg-light bg-opacity-50">
                    <form method="GET" action="{{ $searchUrl }}">
                        <div class="row g-3 align-items-end">

                            {{-- Render any extra search fields passed in --}}
                            {{ $search ?? '' }}

                            {{-- Default name + email fields if no custom fields and no slot --}}
                            @if (empty($searchFields) && !isset($search))
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold small text-secondary">
                                        <i class="bi bi-person me-1"></i>Name
                                    </label>
                                    <input type="text" name="name" value="{{ request('name') }}"
                                        placeholder="Search by name…" class="form-control">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold small text-secondary">
                                        <i class="bi bi-envelope me-1"></i>Email
                                    </label>
                                    <input type="text" name="email" value="{{ request('email') }}"
                                        placeholder="Search by email…" class="form-control">
                                </div>
                            @endif

                            {{-- Render configured search fields --}}
                            @foreach ($searchFields as $field)
                                <div class="{{ $field['col'] ?? 'col-md-3' }}">
                                    @if (!empty($field['label']))
                                        <label class="form-label fw-semibold small text-secondary">
                                            <i
                                                class="bi {{ $field['icon'] ?? 'bi-search' }} me-1"></i>{{ $field['label'] }}
                                        </label>
                                    @endif
                                    @if (($field['type'] ?? 'text') === 'select')
                                        <select name="{{ $field['name'] }}" class="form-select">
                                            <option value="">{{ $field['placeholder'] ?? '-- All --' }}</option>
                                            @foreach ($field['options'] ?? [] as $val => $label)
                                                <option value="{{ $val }}"
                                                    {{ request($field['name']) == $val ? 'selected' : '' }}>
                                                    {{ $label }}
                                                </option>
                                            @endforeach
                                        </select>
                                    @elseif(($field['type'] ?? 'text') === 'date')
                                        <input type="date" name="{{ $field['name'] }}"
                                            value="{{ request($field['name']) }}" class="form-control">
                                    @else
                                        <input type="{{ $field['type'] ?? 'text' }}" name="{{ $field['name'] }}"
                                            value="{{ request($field['name']) }}"
                                            placeholder="{{ $field['placeholder'] ?? '' }}" class="form-control">
                                    @endif
                                </div>
                            @endforeach

                            {{-- Search + Reset buttons --}}
                            <div class="col-md-3 d-flex gap-2">
                                <button type="submit" class="btn btn-{{ $createColor }} flex-fill">
                                    <i class="bi bi-search me-1"></i>Search
                                </button>
                                <a href="{{ $searchUrl }}" class="btn btn-outline-secondary flex-fill">
                                    <i class="bi bi-arrow-counterclockwise me-1"></i>Reset
                                </a>
                            </div>

                        </div>
                    </form>
                </div>
            </div>
        @endif

    </div>
</div>

{{-- ── Table ────────────────────────────────────────────────────────── --}}
<div class="app-content">
    <div class="container-fluid">

        {{-- Flash messages --}}
        <x-alert />

        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-bottom d-flex align-items-center justify-content-between py-3">
                <h6 class="mb-0 fw-semibold">
                    <i class="bi bi-table me-2 text-{{ $createColor }}"></i>{{ $title }}
                </h6>
                @if ($rows && method_exists($rows, 'currentPage'))
                    <span class="badge bg-{{ $createColor }} bg-opacity-10 text-{{ $createColor }} small">
                        Page {{ $rows->currentPage() }} of {{ $rows->lastPage() }}
                    </span>
                @endif
            </div>

            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr class="table-light text-uppercase text-secondary"
                                style="font-size:.72rem;letter-spacing:.05em;">
                                @foreach ($columns as $col)
                                    <th
                                        class="{{ $loop->first ? 'ps-4' : '' }} {{ $loop->last ? 'text-center pe-4' : '' }}">
                                        {{ $col }}
                                    </th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            {{-- Rows injected via slot --}}
                            {{ $slot }}

                            {{-- Empty state --}}
                            @if ($rows && (is_countable($rows) ? count($rows) === 0 : false))
                                <tr>
                                    <td colspan="{{ count($columns) }}" class="text-center py-5">
                                        <div class="text-muted">
                                            <i class="bi bi-inbox d-block mb-2"
                                                style="font-size:2.5rem;opacity:.3;"></i>
                                            <div class="fw-semibold small">{{ $emptyMsg }}</div>
                                            <div style="font-size:.78rem;">Try adjusting your search filters.</div>
                                        </div>
                                    </td>
                                </tr>
                            @endif
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Pagination footer --}}
            @if ($rows && method_exists($rows, 'links'))
                <div class="card-footer bg-white d-flex align-items-center justify-content-between py-3">
                    <span class="text-muted small">
                        @if (method_exists($rows, 'firstItem') && $rows->firstItem())
                            Showing {{ $rows->firstItem() }}–{{ $rows->lastItem() }} of {{ $rows->total() }} records
                        @else
                            {{ $rows->total() }} records
                        @endif
                    </span>
                    {{ $rows->appends(request()->query())->links() }}
                </div>
            @endif

        </div>
    </div>
</div>
