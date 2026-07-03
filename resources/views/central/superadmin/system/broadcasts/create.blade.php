@extends('central.superadmin.layouts.app')
@section('title', 'New Broadcast')
@section('heading', 'New Global Broadcast')
@section('subheading', 'This notice will appear as a banner inside every school\'s SMS admin panel')

@section('actions')
    <a href="{{ route('superadmin.broadcasts.index') }}"
        class="px-4 py-2 rounded-lg font-mono text-[10px] transition-all"
        style="border:1px solid rgba(255,255,255,.07);color:#6b6b80"
        onmouseover="this.style.color='#e8e8f0'" onmouseout="this.style.color='#6b6b80'">
        ← Back
    </a>
@endsection

@section('content')
<div class="max-w-2xl">
    <form method="POST" action="{{ route('superadmin.broadcasts.store') }}">
        @csrf

        <div class="rounded-xl p-6 mb-5" style="background:#111118;border:1px solid rgba(255,255,255,.07)">
            <h2 class="font-head text-sm font-semibold mb-5 pb-4"
                style="color:#e8e8f0;border-bottom:1px solid rgba(255,255,255,.07)">
                Broadcast Content
            </h2>

            {{-- Title --}}
            <div class="mb-5">
                <label class="block font-mono text-[10px] uppercase tracking-widest mb-2" style="color:#6b6b80">
                    Title <span style="color:#ff4d4d">*</span>
                </label>
                <input type="text" name="title" value="{{ old('title') }}" required
                    placeholder="e.g. Scheduled Maintenance on April 20"
                    class="w-full px-4 py-2.5 rounded-xl text-sm outline-none transition-all"
                    style="background:#0a0a0f;border:1px solid rgba(255,255,255,.1);color:#e8e8f0"
                    onfocus="this.style.borderColor='rgba(52,200,142,.4)'"
                    onblur="this.style.borderColor='rgba(255,255,255,.1)'">
                @error('title')
                    <p class="mt-1 font-mono text-[10px]" style="color:#ff4d4d">{{ $message }}</p>
                @enderror
            </div>

            {{-- Message --}}
            <div class="mb-5">
                <label class="block font-mono text-[10px] uppercase tracking-widest mb-2" style="color:#6b6b80">
                    Message <span style="color:#ff4d4d">*</span>
                </label>
                <textarea name="message" required rows="4"
                    placeholder="e.g. The platform will be down for maintenance on April 20 from 2:00 AM – 4:00 AM NPT. Please save your work beforehand."
                    class="w-full px-4 py-2.5 rounded-xl text-sm outline-none transition-all resize-none"
                    style="background:#0a0a0f;border:1px solid rgba(255,255,255,.1);color:#e8e8f0"
                    onfocus="this.style.borderColor='rgba(52,200,142,.4)'"
                    onblur="this.style.borderColor='rgba(255,255,255,.1)'">{{ old('message') }}</textarea>
                @error('message')
                    <p class="mt-1 font-mono text-[10px]" style="color:#ff4d4d">{{ $message }}</p>
                @enderror
            </div>

            {{-- Severity + Expiry --}}
            <div class="grid grid-cols-2 gap-5">
                <div>
                    <label class="block font-mono text-[10px] uppercase tracking-widest mb-2" style="color:#6b6b80">
                        Severity <span style="color:#ff4d4d">*</span>
                    </label>
                    <div class="grid grid-cols-3 gap-2">
                        @foreach([
                            ['info',    '#34c88e', 'rgba(52,200,142,.12)',  'rgba(52,200,142,.3)',  'Info'],
                            ['warning', '#f5a623', 'rgba(245,166,35,.12)', 'rgba(245,166,35,.3)', 'Warning'],
                            ['danger',  '#ff4d4d', 'rgba(255,77,77,.12)',  'rgba(255,77,77,.3)',  'Danger'],
                        ] as [$val, $color, $bg, $border, $label])
                            <label class="flex flex-col items-center gap-2 p-3 rounded-xl cursor-pointer transition-all severity-option"
                                data-value="{{ $val }}"
                                data-color="{{ $color }}"
                                data-bg="{{ $bg }}"
                                data-border="{{ $border }}"
                                style="border:1px solid {{ old('severity') === $val ? $border : 'rgba(255,255,255,.07)' }};background:{{ old('severity') === $val ? $bg : 'transparent' }}">
                                <input type="radio" name="severity" value="{{ $val }}" class="sr-only"
                                    {{ old('severity', 'info') === $val ? 'checked' : '' }}>
                                <span class="w-2.5 h-2.5 rounded-full" style="background:{{ $color }}"></span>
                                <span class="font-mono text-[10px]" style="color:#e8e8f0">{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('severity')
                        <p class="mt-1 font-mono text-[10px]" style="color:#ff4d4d">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block font-mono text-[10px] uppercase tracking-widest mb-2" style="color:#6b6b80">
                        Expires At
                        <span class="font-mono text-[9px] ml-1" style="color:#6b6b80">(optional — blank = never)</span>
                    </label>
                    <input type="datetime-local" name="expires_at" value="{{ old('expires_at') }}"
                        min="{{ now()->format('Y-m-d\TH:i') }}"
                        class="w-full px-4 py-2.5 rounded-xl text-sm outline-none transition-all"
                        style="background:#0a0a0f;border:1px solid rgba(255,255,255,.1);color:#e8e8f0"
                        onfocus="this.style.borderColor='rgba(52,200,142,.4)'"
                        onblur="this.style.borderColor='rgba(255,255,255,.1)'">
                    @error('expires_at')
                        <p class="mt-1 font-mono text-[10px]" style="color:#ff4d4d">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </div>

        {{-- Live preview --}}
        <div class="rounded-xl p-5 mb-6" style="background:#111118;border:1px solid rgba(255,255,255,.07)">
            <h3 class="font-mono text-[10px] uppercase tracking-widest mb-3" style="color:#6b6b80">Banner Preview</h3>
            <div id="preview-banner" class="px-4 py-3 rounded-lg flex items-start gap-3"
                style="background:rgba(52,200,142,.1);border:1px solid rgba(52,200,142,.25)">
                <svg class="w-4 h-4 flex-shrink-0 mt-0.5" fill="none" stroke="#34c88e" viewBox="0 0 24 24" stroke-width="2" id="preview-icon">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <div>
                    <p class="text-xs font-semibold mb-0.5" style="color:#34c88e" id="preview-title">Your title here</p>
                    <p class="font-mono text-[10px]" style="color:#34c88e;opacity:.8" id="preview-message">Your message here</p>
                </div>
            </div>
        </div>

        {{-- Submit --}}
        <div class="flex items-center justify-end gap-3">
            <a href="{{ route('superadmin.broadcasts.index') }}"
                class="px-5 py-2.5 rounded-xl text-xs font-medium transition-all"
                style="color:#6b6b80"
                onmouseover="this.style.color='#e8e8f0'" onmouseout="this.style.color='#6b6b80'">
                Cancel
            </a>
            <button type="submit"
                class="px-6 py-2.5 rounded-xl text-xs font-semibold transition-all flex items-center gap-2"
                style="background:#34c88e;color:#0a0a0f"
                onmouseover="this.style.opacity='.9'" onmouseout="this.style.opacity='1'">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"/>
                </svg>
                Publish broadcast
            </button>
        </div>
    </form>
</div>

@push('scripts')
<script>
const severityConfig = {
    info:    { bg: 'rgba(52,200,142,.1)',  border: 'rgba(52,200,142,.25)',  text: '#34c88e',  icon: 'M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z' },
    warning: { bg: 'rgba(245,166,35,.1)', border: 'rgba(245,166,35,.25)', text: '#f5a623',  icon: 'M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z' },
    danger:  { bg: 'rgba(255,77,77,.1)',  border: 'rgba(255,77,77,.25)',  text: '#ff4d4d',  icon: 'M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z' },
};

function updatePreview() {
    const title   = document.querySelector('[name="title"]').value   || 'Your title here';
    const message = document.querySelector('[name="message"]').value || 'Your message here';
    const checked = document.querySelector('[name="severity"]:checked');
    const sev     = checked ? checked.value : 'info';
    const cfg     = severityConfig[sev];

    const banner = document.getElementById('preview-banner');
    banner.style.background  = cfg.bg;
    banner.style.borderColor = cfg.border;

    document.getElementById('preview-title').textContent   = title;
    document.getElementById('preview-title').style.color   = cfg.text;
    document.getElementById('preview-message').textContent = message;
    document.getElementById('preview-message').style.color = cfg.text;
    document.getElementById('preview-icon').querySelector('path').setAttribute('d', cfg.icon);
    document.getElementById('preview-icon').setAttribute('stroke', cfg.text);
}

// Severity card click
document.querySelectorAll('.severity-option').forEach(card => {
    card.addEventListener('click', () => {
        const radio = card.querySelector('input[type="radio"]');
        radio.checked = true;

        const cfg = severityConfig[radio.value];
        document.querySelectorAll('.severity-option').forEach(c => {
            c.style.border     = '1px solid rgba(255,255,255,.07)';
            c.style.background = 'transparent';
        });
        card.style.border     = `1px solid ${card.dataset.border}`;
        card.style.background = card.dataset.bg;

        updatePreview();
    });
});

// Live preview on typing
document.querySelector('[name="title"]').addEventListener('input', updatePreview);
document.querySelector('[name="message"]').addEventListener('input', updatePreview);

// Init
updatePreview();
</script>
@endpush
@endsection
