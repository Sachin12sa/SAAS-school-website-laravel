{{--
    Higher Education + K-12 unified filter partial.

    Variables consumed (pass via @include(..., [...])):
      $hePrograms   — Collection of Program models (from Program::getActive())
      $heBatches    — Collection of Batch models pre-loaded for old('batch_id') restore (optional, default collect())
      $heClasses    — Collection of ClassModel for K-12 (required)
      $heSections   — Collection or null for the selected class's sections (optional)
      $heMode       — Current mode: 'k12' or 'higher_ed' (default: request('he_mode', 'k12'))

    CSS classes used by the shared JS:
      .he-k12-field     → shown when K-12 mode active, hidden when Higher Ed
      .he-higher-field  → shown when Higher Ed mode active, hidden when K-12
--}}

@php
    $heMode      = old('he_mode', request('he_mode', 'k12'));
    $isHE        = ($heMode === 'higher_ed');
    $hePrograms  = $hePrograms ?? collect();
    $heBatches   = $heBatches  ?? collect();
    $heClasses   = $heClasses  ?? collect();
@endphp

@if($hePrograms->isNotEmpty())
{{-- ── Mode toggle (only rendered when Higher Ed programs exist) ────── --}}
<div class="d-flex align-items-center gap-3 mb-3 flex-wrap">
    <div class="d-flex gap-1 p-1 rounded-3 border bg-light he-mode-toggle-wrap">
        <label class="mb-0">
            <input type="radio" name="he_mode" value="k12" class="d-none he-mode-radio"
                   {{ !$isHE ? 'checked' : '' }}>
            <span id="he-label-k12"
                  class="btn btn-sm px-3 py-1 {{ !$isHE ? 'btn-warning text-white' : 'btn-light text-muted' }}"
                  style="cursor:pointer;font-size:.8rem;border-radius:6px">
                <i class="bi bi-building me-1"></i>K-12
            </span>
        </label>
        <label class="mb-0">
            <input type="radio" name="he_mode" value="higher_ed" class="d-none he-mode-radio"
                   {{ $isHE ? 'checked' : '' }}>
            <span id="he-label-higher"
                  class="btn btn-sm px-3 py-1 {{ $isHE ? 'btn-warning text-white' : 'btn-light text-muted' }}"
                  style="cursor:pointer;font-size:.8rem;border-radius:6px">
                <i class="bi bi-mortarboard-fill me-1"></i>Higher Education
            </span>
        </label>
    </div>
    <span class="text-muted small">Filter by class <em>or</em> program</span>
</div>
@endif

{{-- ── K-12: Class select ───────────────────────────────────────────── --}}
<div class="he-k12-field {{ ($hePrograms->isNotEmpty() && $isHE) ? 'd-none' : '' }}">
    <select name="class_id" id="he_class_id"
            class="form-select @error('class_id') is-invalid @enderror"
            onchange="heOnClassChange(this.value)">
        <option value="">— All Classes —</option>
        @foreach($heClasses as $cls)
            <option value="{{ $cls->id }}"
                {{ (old('class_id', request('class_id')) == $cls->id) ? 'selected' : '' }}>
                {{ $cls->name }}
            </option>
        @endforeach
    </select>
    @error('class_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>

@if($hePrograms->isNotEmpty())
{{-- ── Higher Ed: Program + Batch selects ─────────────────────────── --}}
<div class="he-higher-field {{ !$isHE ? 'd-none' : '' }}">
    <div class="row g-2">
        <div class="col">
            <select name="program_id" id="he_program_id" class="form-select"
                    onchange="heLoadBatches(this.value)">
                <option value="">— All Programs —</option>
                @foreach($hePrograms as $prog)
                    <option value="{{ $prog->id }}"
                        {{ (old('program_id', request('program_id')) == $prog->id) ? 'selected' : '' }}>
                        {{ $prog->name }} ({{ $prog->affiliation }})
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col">
            <select name="batch_id" id="he_batch_id" class="form-select">
                <option value="">— All Batches —</option>
                @foreach($heBatches as $batch)
                    <option value="{{ $batch->id }}"
                        {{ (old('batch_id', request('batch_id')) == $batch->id) ? 'selected' : '' }}>
                        {{ $batch->name }}
                    </option>
                @endforeach
            </select>
        </div>
    </div>
</div>

<script>
(function() {
    // Sync toggle visual state
    function heApplyMode(mode) {
        const isHE = mode === 'higher_ed';
        document.querySelectorAll('.he-k12-field').forEach(el => el.classList.toggle('d-none', isHE));
        document.querySelectorAll('.he-higher-field').forEach(el => el.classList.toggle('d-none', !isHE));
        const lk = document.getElementById('he-label-k12');
        const lh = document.getElementById('he-label-higher');
        if (lk) { lk.className = `btn btn-sm px-3 py-1 ${!isHE ? 'btn-warning text-white' : 'btn-light text-muted'}`; lk.style.cssText = 'cursor:pointer;font-size:.8rem;border-radius:6px'; }
        if (lh) { lh.className = `btn btn-sm px-3 py-1 ${isHE ? 'btn-warning text-white' : 'btn-light text-muted'}`; lh.style.cssText = 'cursor:pointer;font-size:.8rem;border-radius:6px'; }
    }

    // Radio change
    document.querySelectorAll('.he-mode-radio').forEach(r => {
        r.addEventListener('change', () => heApplyMode(r.value));
    });
    document.querySelectorAll('.he-mode-toggle-wrap label').forEach(lbl => {
        lbl.addEventListener('click', () => {
            const r = lbl.querySelector('input[type=radio]');
            if (r) { r.checked = true; heApplyMode(r.value); }
        });
    });

    // Restore mode on page load (from GET param)
    const checked = document.querySelector('.he-mode-radio:checked');
    if (checked) heApplyMode(checked.value);
})();

// Load batches for selected program (Higher Ed filter)
function heLoadBatches(programId) {
    const sel = document.getElementById('he_batch_id');
    if (!sel) return;
    sel.innerHTML = '<option value="">Loading…</option>';
    if (!programId) { sel.innerHTML = '<option value="">— All Batches —</option>'; return; }
    fetch(`{{ route('admin.higher-ed.api.batches', ':p') }}`.replace(':p', programId))
        .then(r => r.json())
        .then(data => {
            sel.innerHTML = '<option value="">— All Batches —</option>';
            (Array.isArray(data) ? data : (data.batches || [])).forEach(b => {
                sel.innerHTML += `<option value="${b.id}">${b.name}</option>`;
            });
            @if(old('batch_id') || request('batch_id'))
            sel.value = '{{ old('batch_id', request('batch_id')) }}';
            @endif
        })
        .catch(() => { sel.innerHTML = '<option value="">Error loading</option>'; });
}

// Called by class select onchange — override in host view if you need custom behaviour
function heOnClassChange(classId) { /* host view overrides this */ }
</script>

@if(old('program_id') || request('program_id'))
<script>
document.addEventListener('DOMContentLoaded', function() {
    heLoadBatches('{{ old('program_id', request('program_id')) }}');
});
</script>
@endif

@endif
