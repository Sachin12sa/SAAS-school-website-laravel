{{--
    x-form-page — reusable wrapper for create and edit pages.

    Props:
      title        string   "Add New Admin"
      subtitle     string   "Back to Admin List"
      back-url     string   route() or url()
      action       string   form action URL
      method       string   POST (default) or PUT
      enctype      bool     true = multipart/form-data (for file uploads)
      icon         string   Bootstrap icon class, default bi-person-badge-fill
      icon-color   string   Bootstrap color: primary (default), warning, danger, success
      submit-text  string   "Create admin" (default "Save")
      submit-icon  string   bi-floppy-fill (default)
      submit-color string   btn-primary (default)
--}}
@props([
    'title'       => '',
    'subtitle'    => '',
    'backUrl'     => null,
    'action'      => '',
    'method'      => 'POST',
    'enctype'     => false,
    'icon'        => 'bi-person-badge-fill',
    'iconColor'   => 'primary',
    'submitText'  => 'Save',
    'submitIcon'  => 'bi-floppy-fill',
    'submitColor' => 'btn-primary',
    'record'      => null,   // pass $getRecord for edit pages (shows avatar badge)
    
])

@php
    $isEdit   = strtoupper($method) !== 'POST';
    $formMethod = 'POST'; // HTML forms only support GET/POST
@endphp

<main class="app-main">

    {{-- ── Page Header ────────────────────────────────────────────── --}}
    <div class="app-content-header">
        <div class="container-fluid">
            <div class="row align-items-center mb-4">

                {{-- Left: icon + title --}}
                <div class="{{ $record ? 'col-sm-6' : 'col-12' }}">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-3 bg-{{ $iconColor }} bg-opacity-10 text-{{ $iconColor }} d-flex align-items-center justify-content-center flex-shrink-0"
                             style="width:46px;height:46px;font-size:1.4rem;">
                            <i class="bi {{ $icon }}"></i>
                        </div>
                        <div>
                            <h4 class="mb-0 fw-semibold text-dark">{{ $title }}</h4>
                            @if($backUrl && $subtitle)
                            <span class="text-muted small">
                                <i class="bi bi-arrow-left me-1"></i>
                                <a href="{{ $backUrl }}" class="text-muted text-decoration-none">{{ $subtitle }}</a>
                            </span>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Right: record badge on edit pages --}}
                @if($record)
                <div class="col-sm-6 text-end">
                    <div class="d-inline-flex align-items-center gap-2 bg-light rounded-3 px-3 py-2">
                        <div class="rounded-circle bg-{{ $iconColor }} bg-opacity-10 text-{{ $iconColor }} d-flex align-items-center justify-content-center fw-bold flex-shrink-0"
                             style="width:32px;height:32px;font-size:.8rem;">
                            {{ strtoupper(substr($record->name, 0, 1)) }}
                        </div>
                        <div class="text-start">
                            <div class="fw-semibold small text-dark lh-1">{{ $record->name }} {{ $record->last_name ?? '' }}</div>
                            <div class="text-muted" style="font-size:.72rem;">Editing record</div>
                        </div>
                    </div>
                </div>
                @endif

            </div>
        </div>
    </div>

    {{-- ── Form Content ─────────────────────────────────────────────── --}}
    <div class="app-content">
        <div class="container-fluid">

            <x-alert />

            @if ($errors->any())
                <div class="alert alert-danger border-0 rounded-3 d-flex gap-3 align-items-start mb-3 shadow-sm">
                    <i class="bi bi-exclamation-triangle-fill fs-5 flex-shrink-0 mt-1"></i>
                    <div>
                        <div class="fw-semibold mb-1">Please fix the following before saving:</div>
                        <ul class="mb-0 ps-3">
                            @foreach ($errors->all() as $error)
                                <li class="small">{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif

            <form
                method="{{ $formMethod }}"
                action="{{ $action }}"
                {{ $enctype ? 'enctype=multipart/form-data' : '' }}
                autocomplete="off"
            >
                @csrf
                @if($isEdit)
                    @method($method)
                @endif

                {{-- ── Slots injected here ──────────────────────── --}}
                {{ $slot ?? '' }}

                {{-- ── Footer: Cancel + Submit ─────────────────── --}}
                <div class="d-flex justify-content-between align-items-center mt-4 pt-3 border-top">
                    <span class="text-muted small">
                        <i class="bi bi-info-circle me-1"></i>
                        Fields marked <span class="text-danger fw-semibold">*</span> are required.
                    </span>
                    <div class="d-flex gap-2">
                        @if($backUrl)
                        <a href="{{ $backUrl }}" class="btn btn-outline-secondary px-4">
                            <i class="bi bi-x-circle me-1"></i>Cancel
                        </a>
                        @endif
                        <button type="submit" class="btn {{ $submitColor }} px-4 fw-semibold">
                            <i class="bi {{ $submitIcon }} me-2"></i>{{ $submitText }}
                        </button>
                    </div>
                </div>

            </form>

        </div>
    </div>

</main>
