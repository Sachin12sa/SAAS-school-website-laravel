@props([
    'name' => '',
    'label' => '',
    'value' => null,
    'required' => false,
    'readonly' => false,
    'minDate' => '',
    'maxDate' => '',
    'helpText' => '',
    'container' => '',
    'icon' => 'bi-calendar-event',
    'iconColor' => 'text-primary',
    // Grid mode: no label, no bottom margin, no A.D. echo line. Same
    // conversion and the same submit guard — only the chrome is dropped.
    'compact' => false,
])

@php
    $uid = 'bsdp_' . preg_replace('/[^a-zA-Z0-9]/', '_', $name) . '_' . substr(md5(uniqid()), 0, 6);
    $hiddenId = 'ad_' . $uid;
    $bsDisplay = '';
    $adValue = '';

    if ($value && trim((string) $value) !== '' && $value !== '0000-00-00') {
        $adClean = substr((string) $value, 0, 10);
        $adValue = $adClean;
        // Ensure this Helper exists in your project
        $bs = \App\Helpers\NepaliCalendar::adToBs($adClean);
        $bsDisplay = sprintf('%d-%02d-%02d', $bs['year'], $bs['month'], $bs['day']);
    }
@endphp

<div class="{{ $compact ? '' : 'mb-3' }}">
    @if ($label)
        <label for="{{ $uid }}" class="form-label fw-semibold small text-secondary mb-1">
            {{ $label }}
            @if ($required)
                <span class="text-danger">*</span>
            @endif
            <small class="text-muted fw-normal ms-1">(B.S.)</small>
        </label>
    @endif

    <div class="input-group shadow-sm rounded">
        <span class="input-group-text bg-white border-end-0 text-primary">
            <i class="bi bi-calendar-event"></i>
        </span>
        <input type="text" id="{{ $uid }}"
            class="form-control border-start-0 ps-0 @error($name) is-invalid @enderror" placeholder="YYYY-MM-DD"
            value="{{ $bsDisplay }}" autocomplete="off" {{ $readonly ? 'readonly' : '' }}
            data-ad-target="{{ $hiddenId }}" data-required="{{ $required ? 'true' : 'false' }}">
    </div>

    {{-- Hidden AD field submitted to controller --}}
    <input type="hidden" id="{{ $hiddenId }}" name="{{ $name }}" value="{{ $adValue }}">

    {{-- Hidden BS string field --}}
    <input type="hidden" id="{{ $hiddenId }}_bs" name="{{ $name }}_bs_raw" value="{{ $bsDisplay }}">

    {{-- Feedback / Validation Area --}}
    <div id="{{ $uid }}_info" class="{{ $compact ? '' : 'mt-1' }}"
         style="min-height: {{ $compact ? '0' : '1.2rem' }};">
        @if ($adValue && ! $compact)
            <small class="text-success fw-medium">
                <i class="bi bi-check-circle-fill me-1"></i>A.D. Date: {{ $adValue }}
            </small>
        @endif
    </div>

    @error($name)
        <div class="invalid-feedback d-block fw-medium small mt-1">
            <i class="bi bi-exclamation-circle me-1"></i>{{ $message }}
        </div>
    @enderror

    @if ($helpText)
        <div class="form-text small text-muted">{{ $helpText }}</div>
    @endif
</div>

<script>
    (function() {
        var UID = '{{ $uid }}';
        var HIDDEN_ID = '{{ $hiddenId }}';
        var REQUIRED = {{ $required ? 'true' : 'false' }};

        // ── Core conversion ────────────────────────────────────────────
        // Correct API (from official docs):
        //   NepaliFunctions.BS2AD("2082-01-15", "YYYY-MM-DD") → "2025-04-28"
        //   NepaliFunctions.BS.ValidateDate("2082-01-15", "YYYY-MM-DD") → true/false
        function convertAndStore(bsStr) {
            var el = document.getElementById(UID);
            var hidden = document.getElementById(HIDDEN_ID);
            var info = document.getElementById(UID + '_info');

            bsStr = (bsStr || '').trim();

            if (!bsStr) {
                hidden.value = '';
                var bsClear = document.getElementById(HIDDEN_ID + '_bs');
                if (bsClear) bsClear.value = '';
                el.classList.remove('is-valid', 'is-invalid');
                if (info) info.innerHTML = '';
                return;
            }

            // Normalise separators
            bsStr = bsStr.replace(/\//g, '-');

            if (!/^\d{4}-\d{2}-\d{2}$/.test(bsStr)) {
                hidden.value = '';
                el.classList.add('is-invalid');
                el.classList.remove('is-valid');
                if (info) info.innerHTML =
                    '<span class="text-danger"><i class="bi bi-x-circle me-1"></i>Format: YYYY-MM-DD (e.g. 2082-01-15)</span>';
                return;
            }

            // Use library's own validator — eliminates the need for a manual range check
            if (!NepaliFunctions.BS.ValidateDate(bsStr, 'YYYY-MM-DD')) {
                hidden.value = '';
                el.classList.add('is-invalid');
                el.classList.remove('is-valid');
                if (info) info.innerHTML =
                    '<span class="text-danger"><i class="bi bi-x-circle me-1"></i>Invalid B.S. date</span>';
                return;
            }

            try {
                // Correct API: pass string + format → returns AD string in same format
                var adStr = NepaliFunctions.BS2AD(bsStr, 'YYYY-MM-DD');

                if (!adStr || typeof adStr !== 'string') throw new Error('No result');

                hidden.value = adStr.substring(0, 10);

                // Also store the original BS string so PHP display matches exactly
                var bsHidden = document.getElementById(HIDDEN_ID + '_bs');
                if (bsHidden) bsHidden.value = bsStr;

                el.classList.add('is-valid');
                el.classList.remove('is-invalid');
                if (info) info.innerHTML =
                    '<span class="text-success"><i class="bi bi-check-circle me-1"></i>AD: ' + hidden.value +
                    '</span>';
            } catch (e) {
                hidden.value = '';
                el.classList.add('is-invalid');
                el.classList.remove('is-valid');
                if (info) info.innerHTML =
                    '<span class="text-danger"><i class="bi bi-x-circle me-1"></i>Could not convert — check date</span>';
            }
        }

        // ── Pre-submit guard ───────────────────────────────────────────
        // If the hidden field is empty when the form submits, block it.
        function attachSubmitGuard(el) {
            var form = el.closest('form');
            if (!form || form._bsDateGuarded) return;
            form._bsDateGuarded = true;

            form.addEventListener('submit', function(e) {
                var allHidden = form.querySelectorAll('input[type="hidden"][id^="ad_bsdp_"]');
                var hasError = false;

                allHidden.forEach(function(h) {
                    var visId  = h.id.replace(/^ad_/, '');
                    var visEl  = document.getElementById(visId);
                    var isReq  = visEl && visEl.getAttribute('data-required') === 'true';

                    if (!isReq) return; // optional field — never block

                    // Hidden field already has a value (set by PHP or a prior successful conversion)
                    if (h.value) return;

                    // Hidden is empty — try once to convert the visible value
                    if (visEl && visEl.value && visEl.value.trim()) {
                        convertAndStore(visEl.value.trim());
                    }

                    // After attempted conversion, check again
                    if (!h.value) {
                        hasError = true;
                        if (visEl) visEl.classList.add('is-invalid');
                        var info = document.getElementById(visId + '_info');
                        if (info) info.innerHTML =
                            '<span class="text-danger"><i class="bi bi-exclamation-triangle me-1"></i>Please enter a valid B.S. date (YYYY-MM-DD)</span>';
                    }
                });

                if (hasError) {
                    e.preventDefault();
                    e.stopPropagation();
                    var first = form.querySelector('[id^="bsdp_"].is-invalid');
                    if (first) first.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            });
        }

        // ── Initialise ─────────────────────────────────────────────────
        function initPicker() {
            var el = document.getElementById(UID);
            if (!el) return;

            var opts = {
                // Fires when user picks from the calendar popup
                onChange: function(bsDateStr) {
                    convertAndStore(bsDateStr);
                },
            };

            @if ($minDate)
                opts.minDate = '{{ $minDate }}';
            @endif
            @if ($maxDate)
                opts.maxDate = '{{ $maxDate }}';
            @endif
            @if ($container)
                opts.container = '{{ $container }}';
            @endif

            el.NepaliDatePicker(opts);

            // Also handle manual typing — convert on blur (when user leaves the field)
            el.addEventListener('blur', function() {
                convertAndStore(this.value);
            });

            // Real-time format hint while typing (no conversion until blur)
            el.addEventListener('input', function() {
                var v = this.value.trim();
                var info = document.getElementById(UID + '_info');
                if (!v) {
                    document.getElementById(HIDDEN_ID).value = '';
                    this.classList.remove('is-valid', 'is-invalid');
                    if (info) info.innerHTML = '';
                } else if (v.length === 10 && /^\d{4}-\d{2}-\d{2}$/.test(v)) {
                    // Full date typed — convert immediately
                    convertAndStore(v);
                }
            });

            // Pre-fill: only convert if the hidden AD field is not already set by PHP.
            // Do NOT overwrite a valid server-side value — that is the root cause of the
            // "update does nothing" bug (JS clears hidden field → submit guard blocks form).
            @if ($bsDisplay)
                var existingHidden = document.getElementById(HIDDEN_ID);
                if (!existingHidden || !existingHidden.value) {
                    convertAndStore(el.value);
                }
            @endif

            // Attach submit guard to the parent form
            attachSubmitGuard(el);
        }

        if (typeof NepaliFunctions !== 'undefined') {
            initPicker();
        } else {
            window.addEventListener('load', initPicker);
        }
    })();
</script>
