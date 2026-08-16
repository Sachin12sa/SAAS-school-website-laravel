@extends('tenant.sms.layouts.app')

{{--
    Assessment types, as this school words them.

    Renaming, hiding and reordering are decisions a school is qualified to make.
    How a type BEHAVES is not — so every row shows the engine it runs on, and
    that is the one thing this screen will not let anybody change.
--}}

@section('style')
<style>
    .ty-row     { border-bottom:1px solid var(--as-border-soft); }
    .ty-meta    { font-size:.72rem; color:var(--as-muted); }
    .ty-engine  { font-size:.68rem; padding:.1rem .4rem; border-radius:5px;
                  background:var(--as-info-bg); color:var(--as-info); font-weight:700; }
    .ty-off     { opacity:.55; }
    .ty-sys     { font-size:.66rem; color:var(--as-muted); }
</style>
@endsection

@section('content')
<div class="container-fluid">

    <div class="d-flex flex-wrap justify-content-between align-items-start mb-3 gap-2">
        <div>
            <h5 class="mb-0 fw-bold">Assessment Types</h5>
            <div class="ty-meta">The kinds of assessment this school runs, in its own words</div>
        </div>
        <a href="{{ route('admin.assessment.setup') }}" class="btn btn-sm btn-outline-secondary">Back to setup</a>
    </div>

    @if (session('success')) <div class="alert alert-success py-2">{{ session('success') }}</div> @endif
    @if (session('error'))   <div class="alert alert-danger py-2">{{ session('error') }}</div>   @endif

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-body p-0">
                    @foreach ($types as $type)
                        <form method="POST" action="{{ route('admin.assessment.types.update', $type->id) }}"
                              class="ty-row p-3 {{ $type->is_active ? '' : 'ty-off' }}">
                            @csrf @method('PUT')

                            <div class="row g-2 align-items-center">
                                <div class="col-md-4">
                                    <input type="text" name="label" value="{{ $type->label }}"
                                           class="form-control form-control-sm fw-semibold" required maxlength="80">
                                </div>

                                <div class="col-md-3">
                                    {{-- Shown, never editable. Changing which engine an
                                         existing type runs on would silently change how
                                         every assessment already created under it is
                                         calculated. --}}
                                    <span class="ty-engine">behaves like {{ $engines[$type->handler] ?? $type->handler }}</span>
                                    @if ($type->is_system)
                                        <div class="ty-sys">built in</div>
                                    @endif
                                </div>

                                <div class="col-md-2">
                                    <input type="number" name="sort_order" value="{{ $type->sort_order }}"
                                           class="form-control form-control-sm" min="0" max="9999"
                                           title="Order in the dropdown">
                                </div>

                                <div class="col-md-2">
                                    <div class="form-check form-switch">
                                        <input type="hidden" name="is_active" value="0">
                                        <input class="form-check-input" type="checkbox" name="is_active" value="1"
                                               id="ty{{ $type->id }}" @checked($type->is_active)>
                                        <label class="form-check-label small" for="ty{{ $type->id }}">Offered</label>
                                    </div>
                                </div>

                                <div class="col-md-1 d-flex gap-1 justify-content-end">
                                    <button class="btn btn-sm btn-outline-primary py-0" title="Save">
                                        <i class="bi bi-check2"></i>
                                    </button>
                                </div>

                                <div class="col-12">
                                    <input type="text" name="description" value="{{ $type->description }}"
                                           class="form-control form-control-sm" maxlength="255"
                                           placeholder="What this type is for (optional)">
                                    @if (in_array($type->id, $inUse, true))
                                        <div class="ty-meta mt-1">
                                            <i class="bi bi-info-circle me-1"></i>In use by an assessment —
                                            switching it off hides it from new ones, and existing ones keep their label.
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </form>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card">
                <div class="card-header py-2 fw-semibold small">Add a type</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.assessment.types.store') }}" class="row g-2">
                        @csrf
                        <div class="col-12">
                            <label class="form-label small mb-1">Name</label>
                            <input type="text" name="label" class="form-control form-control-sm"
                                   placeholder="e.g. Monthly Test" required maxlength="80">
                        </div>
                        <div class="col-12">
                            <label class="form-label small mb-1">Behaves like <span class="text-danger">*</span></label>
                            <select name="handler" class="form-select form-select-sm" required>
                                <option value="">— choose —</option>
                                @foreach ($engines as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            <div class="ty-meta mt-1">
                                A new type gets its name from you and its behaviour from one of these.
                                Whether it captures marks or ratings, folds other assessments, or carries
                                credit hours is decided by real code, so it has to pick one.
                            </div>
                        </div>
                        <div class="col-12">
                            <label class="form-label small mb-1">Description</label>
                            <input type="text" name="description" class="form-control form-control-sm" maxlength="255">
                        </div>
                        <div class="col-12">
                            <button class="btn btn-sm btn-outline-primary w-100">Add type</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
