@props(['label', 'name', 'value' => '', 'type' => 'text'])
<div>
    <label class="block text-xs font-medium text-gray-600 mb-1.5">{{ $label }}</label>
    <input type="{{ $type }}" name="{{ $name }}" value="{{ old($name, $value) }}"
        class="w-full px-3 py-2.5 rounded-lg border border-gray-200 text-sm
                focus:outline-none focus:border-navy focus:ring-2 focus:ring-navy/10 transition-all">
    @error($name)
        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
    @enderror
</div>
