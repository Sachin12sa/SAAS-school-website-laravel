@props([
    'icon'       => 'bi-circle',
    'value'      => '0',
    'label'      => '',
    'color'      => 'primary',
    'href'       => null,
    'linkLabel'  => 'View all',
])
<div class="card border-0 shadow-sm h-100" style="border-radius:.85rem;transition:transform .15s,box-shadow .15s;"
     onmouseover="this.style.transform='translateY(-3px)';this.style.boxShadow='0 .5rem 1.5rem rgba(0,0,0,.12)'"
     onmouseout="this.style.transform='';this.style.boxShadow=''">
    <div class="card-body d-flex align-items-center gap-3 p-3">
        <div class="rounded-3 bg-{{ $color }} bg-opacity-10 text-{{ $color }} d-flex align-items-center justify-content-center flex-shrink-0"
             style="width:52px;height:52px;font-size:1.4rem;">
            <i class="bi {{ $icon }}"></i>
        </div>
        <div class="flex-fill">
            <div class="fw-bold fs-3 text-dark lh-1">{{ $value }}</div>
            <div class="text-muted small mt-1">{{ $label }}</div>
        </div>
    </div>
    @if($href)
        <div class="card-footer bg-transparent border-top py-2 px-3">
            <a href="{{ $href }}" class="text-{{ $color }} text-decoration-none small fw-semibold">
                {{ $linkLabel }} <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>
    @endif
</div>
