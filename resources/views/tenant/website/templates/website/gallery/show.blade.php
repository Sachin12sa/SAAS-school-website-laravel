@extends('tenant.website.templates.website.layouts.app')
@section('title', $gallery->title . ' — Gallery')

@push('styles')
<style>
.lightbox-overlay {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,0.93);
    z-index: 9999;
    align-items: center;
    justify-content: center;
}
.lightbox-overlay.open { display: flex; }
.lightbox-overlay img { max-height: 90vh; max-width: 90vw; object-fit: contain; border-radius: 4px; }
</style>
@endpush

@section('content')
    @php $photos = $gallery->images->where('media_type', 'image')->filter(fn ($image) => !empty($image->image_path))->values(); @endphp

    <div class="bg-navy py-14 px-6">
        <div class="max-w-7xl mx-auto">
            <a href="{{ route('gallery.index') }}" class="text-gold/70 hover:text-gold text-sm mb-3 inline-block transition-colors">← Back to gallery</a>
            <h1 class="font-display text-4xl md:text-5xl font-bold text-white">{{ $gallery->title }}</h1>
            @if ($gallery->description)
                <p class="text-white/60 mt-3 max-w-2xl">{{ $gallery->description }}</p>
            @endif
            <p class="text-white/40 text-sm mt-2">{{ $photos->count() }} photos</p>
        </div>
    </div>

    <div class="max-w-7xl mx-auto px-6 py-14">
        @if ($photos->count())
            <div class="columns-2 sm:columns-3 lg:columns-4 gap-3 space-y-3">
                @foreach ($photos as $i => $image)
                    <div class="break-inside-avoid">
                        <button onclick="openLightbox({{ $i }})" class="block w-full group">
                            <img src="{{ url(Storage::url($image->image_path)) }}"
                                 alt="{{ $image->caption ?? $gallery->title }}"
                                 loading="lazy"
                                 class="w-full rounded-lg object-cover group-hover:opacity-90 transition-opacity duration-200 group-hover:ring-2 ring-gold">
                        </button>
                    </div>
                @endforeach
            </div>
        @else
            <div class="text-center py-20 text-gray-400">
                <p class="text-5xl mb-4">📷</p>
                <p class="font-display text-xl text-gray-600">No photos in this gallery yet.</p>
            </div>
        @endif
    </div>

    {{-- Lightbox --}}
    <div class="lightbox-overlay" id="lightbox" onclick="closeLightbox(event)">
        <button onclick="prevImg()" class="absolute left-4 text-white/60 hover:text-white p-2 text-3xl z-10">‹</button>
        <img id="lb-img" src="" alt="">
        <button onclick="nextImg()" class="absolute right-4 text-white/60 hover:text-white p-2 text-3xl z-10">›</button>
        <button onclick="document.getElementById('lightbox').classList.remove('open')"
                class="absolute top-4 right-4 text-white/60 hover:text-white text-2xl z-10 leading-none">✕</button>
    </div>

@endsection

@push('scripts')
<script>
const imgs = @json($photos->pluck('image_path'));
let cur = 0;
function openLightbox(i) {
    cur = i;
    document.getElementById('lb-img').src = '/storage/' + imgs[cur];
    document.getElementById('lightbox').classList.add('open');
}
function closeLightbox(e) {
    if (e.target === document.getElementById('lightbox')) document.getElementById('lightbox').classList.remove('open');
}
function prevImg() { cur = (cur - 1 + imgs.length) % imgs.length; document.getElementById('lb-img').src = '/storage/' + imgs[cur]; }
function nextImg() { cur = (cur + 1) % imgs.length; document.getElementById('lb-img').src = '/storage/' + imgs[cur]; }
document.addEventListener('keydown', e => {
    if (!document.getElementById('lightbox').classList.contains('open')) return;
    if (e.key === 'ArrowLeft') prevImg();
    if (e.key === 'ArrowRight') nextImg();
    if (e.key === 'Escape') document.getElementById('lightbox').classList.remove('open');
});
</script>
@endpush
