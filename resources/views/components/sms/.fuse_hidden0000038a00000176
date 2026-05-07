@props([
    'accentColor' => 'primary',
    'editUrl'     => null,
    'roleLabel'   => null,
    'roleIcon'    => 'bi-person-fill',
])
<div class="card border-0 shadow-sm h-100">
    <div class="card-header border-bottom py-3 d-flex align-items-center gap-2">
        <i class="bi {{ $roleIcon }} text-{{ $accentColor }}"></i>
        <h6 class="mb-0 fw-semibold">My Profile</h6>
        @if($editUrl)
            <a href="{{ $editUrl }}"
               class="btn btn-sm ms-auto px-2 fw-semibold text-{{ $accentColor }}"
               style="background:rgba(var(--bs-{{ $accentColor }}-rgb),.1);border:1px solid rgba(var(--bs-{{ $accentColor }}-rgb),.3);font-size:.7rem;">
                <i class="bi bi-pencil-fill me-1"></i>Edit
            </a>
        @endif
    </div>
    <div class="card-body d-flex flex-column align-items-center text-center py-4 gap-3 px-3">

        {{-- Avatar --}}
        @if(!empty(Auth::user()->getProfile()))
            <img src="{{ Auth::user()->getProfile() }}"
                 class="rounded-circle shadow"
                 style="width:90px;height:90px;object-fit:cover;border:3px solid rgba(var(--bs-{{ $accentColor }}-rgb),.3);">
        @else
            <div class="rounded-circle d-flex align-items-center justify-content-center fw-bold shadow bg-{{ $accentColor }} bg-opacity-15 text-{{ $accentColor }}"
                 style="width:90px;height:90px;font-size:2rem;">
                {{ strtoupper(substr(Auth::user()->name,0,1)) }}{{ strtoupper(substr(Auth::user()->last_name??'',0,1)) }}
            </div>
        @endif

        <div>
            <div class="fw-bold text-dark">{{ Auth::user()->name }} {{ Auth::user()->last_name }}</div>
            <div class="text-muted small mb-1">{{ Auth::user()->email ?? Auth::user()->username }}</div>
            @if($roleLabel)
                <span class="badge bg-{{ $accentColor }} bg-opacity-10 text-{{ $accentColor }}">{{ $roleLabel }}</span>
            @endif
        </div>

        {{-- Slot: extra info rows --}}
        <div class="w-100 text-start">{{ $slot }}</div>

    </div>
</div>
