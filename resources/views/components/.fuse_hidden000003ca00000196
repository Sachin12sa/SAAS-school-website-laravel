@props([
    'action',
    'message' => 'Are you sure? This cannot be undone.',
    'method'  => 'DELETE',
])
@php $modalId = 'modal-' . uniqid(); @endphp

{{-- Trigger wrapper — click opens the modal --}}
<span onclick="document.getElementById('{{ $modalId }}').style.display='flex'"
      style="display:inline-block">
    {{ $slot }}
</span>

{{-- Modal overlay — uses fixed positioning correctly (it's a real modal, not a layout element) --}}
<div id="{{ $modalId }}"
     style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:1055;align-items:center;justify-content:center">
    <div class="card border-0 shadow-lg" style="max-width:420px;width:90%;border-radius:12px">
        <div class="card-body p-4">
            <div class="d-flex align-items-start gap-3 mb-3">
                <div class="rounded-circle bg-danger bg-opacity-10 text-danger d-flex align-items-center justify-content-center flex-shrink-0"
                     style="width:42px;height:42px;font-size:1.2rem;">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                </div>
                <div>
                    <h6 class="fw-semibold mb-1">Confirm deletion</h6>
                    <p class="text-muted small mb-0">{{ $message }}</p>
                </div>
            </div>
            <div class="d-flex gap-2 justify-content-end">
                <button type="button"
                        class="btn btn-outline-secondary"
                        onclick="document.getElementById('{{ $modalId }}').style.display='none'">
                    Cancel
                </button>
                <form action="{{ $action }}" method="POST" style="display:inline">
                    @csrf
                    @method($method)
                    <button type="submit" class="btn btn-danger">
                        <i class="bi bi-trash3-fill me-1"></i>Yes, delete
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>