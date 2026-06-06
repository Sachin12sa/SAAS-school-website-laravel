{{-- Shared filter bar partial. Pass $fields array of input configs. --}}
<div class="card border-0 shadow-sm rounded-3 mb-3">
    <div class="card-body py-2">
        <form class="row g-2 align-items-end">
            @foreach($filterFields ?? [] as $field)
                <div class="col-auto">
                    @if($field['type'] === 'date')
                        <label class="form-label mb-0 small fw-semibold">{{ $field['label'] }}</label>
                        <input type="date" name="{{ $field['name'] }}" class="form-control form-control-sm" value="{{ request($field['name'], $field['default'] ?? '') }}">
                    @elseif($field['type'] === 'select')
                        <label class="form-label mb-0 small fw-semibold">{{ $field['label'] }}</label>
                        <select name="{{ $field['name'] }}" class="form-select form-select-sm">
                            <option value="">{{ $field['placeholder'] ?? '— All —' }}</option>
                            @foreach($field['options'] ?? [] as $v => $l)
                                <option value="{{ $v }}" @selected(request($field['name']) == $v)>{{ $l }}</option>
                            @endforeach
                        </select>
                    @endif
                </div>
            @endforeach
            <div class="col-auto">
                <button class="btn btn-sm btn-primary"><i class="bi bi-funnel me-1"></i>Generate</button>
                <a href="{{ request()->url() }}" class="btn btn-sm btn-outline-secondary ms-1">Reset</a>
                @yield('export_btn')
            </div>
        </form>
    </div>
</div>
