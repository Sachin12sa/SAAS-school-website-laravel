{{-- components/nepal-address.blade.php
     Usage: <x-nepal-address prefix="perm" :saved="['province'=>..., 'district'=>..., 'municipality'=>..., 'address'=>...]" />

     NOTE: @push does NOT work inside anonymous Blade components — the script
     is rendered inline intentionally. DOMContentLoaded + polling ensure
     nepal-address.js is loaded before initNepalDropdowns() is called.
--}}
@props([
    'prefix' => 'perm',
    'saved'  => [],
])

<div class="row g-3">
    <div class="col-md-4">
        <label class="form-label fw-semibold small text-secondary">Province</label>
        <select name="{{ $prefix }}_province" id="{{ $prefix }}_province" class="form-select">
            <option value="">Select Province</option>
        </select>
    </div>
    <div class="col-md-4">
        <label class="form-label fw-semibold small text-secondary">District</label>
        <select name="{{ $prefix }}_district" id="{{ $prefix }}_district" class="form-select">
            <option value="">Select District</option>
        </select>
    </div>
    <div class="col-md-4">
        <label class="form-label fw-semibold small text-secondary">Municipality / VDC</label>
        <select name="{{ $prefix }}_municipality" id="{{ $prefix }}_municipality" class="form-select">
            <option value="">Select Municipality</option>
        </select>
    </div>
    <div class="col-md-12">
        <label class="form-label fw-semibold small text-secondary">Street / Ward Address</label>
        <input type="text" name="{{ $prefix }}_address" id="{{ $prefix }}_address"
            value="{{ $saved['address'] ?? old($prefix . '_address') }}"
            class="form-control" placeholder="Street, Ward No...">
    </div>
</div>

{{-- Inline script — @push does not work inside anonymous components --}}
<script>
(function () {
    var prefix = '{{ $prefix }}';
    var saved  = @json($saved);

    function boot() {
        if (typeof window.initNepalDropdowns === 'function') {
            window.initNepalDropdowns(prefix, saved);
        } else {
            // nepal-address.js not yet loaded — retry after 50ms
            setTimeout(boot, 50);
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
</script>
