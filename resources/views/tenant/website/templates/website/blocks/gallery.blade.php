{{--
    Gallery Block
    Expects: $galleries — CmsGallery collection with('images') where show_on_website=true
--}}
@php
    $galleries = $galleries ?? collect([]);
    // Flatten all images across galleries for the lightbox
    $allImages = [];
    foreach ($galleries as $g) {
        foreach ($g->images->where('media_type', 'image')->filter(fn ($img) => !empty($img->image_path)) as $img) {
            $allImages[] = [
                'src'     => url('storage/' . $img->image_path),
                'caption' => $g->title,
            ];
        }
        // If gallery has a thumb but no child images, still show the thumb
        if ($g->images->isEmpty() && !empty($g->thumb_image)) {
            $allImages[] = [
                'src'     => url('storage/' . $g->thumb_image),
                'caption' => $g->title,
            ];
        }
    }
@endphp
@if (empty($allImages)) @php return; @endphp @endif

<section class="py-24 px-6 bg-gray-50">
    <div class="max-w-7xl mx-auto">

        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between mb-12 gap-5" data-animate>
            <div>
                <p class="section-tag text-gold text-xs font-semibold uppercase tracking-widest mb-3">Gallery</p>
                <h2 class="font-display text-4xl lg:text-5xl font-bold text-navy">
                    School <em class="italic text-gold">Moments</em>
                </h2>
            </div>
            @if ($galleries->count() > 1)
                <div class="flex gap-2 flex-wrap" id="gallery-filters">
                    <button class="gallery-filter-btn active px-4 py-2 rounded-lg text-xs font-semibold
                                   bg-navy text-white transition-all duration-150" data-filter="all">
                        All
                    </button>
                    @foreach ($galleries as $g)
                        @if (!$g->images->isEmpty() || !empty($g->thumb_image))
                            <button class="gallery-filter-btn px-4 py-2 rounded-lg text-xs font-semibold
                                           border border-gray-200 text-gray-500 hover:border-navy/30 hover:text-navy
                                           transition-all duration-150"
                                    data-filter="{{ $g->id }}">
                                {{ $g->title }}
                            </button>
                        @endif
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Masonry-style grid --}}
        <div class="columns-2 sm:columns-3 lg:columns-4 gap-4 space-y-4" id="gallery-grid">
            @php $lbIdx = 0; @endphp
            @foreach ($galleries as $g)
                @php
                    $imageItems = $g->images->where('media_type', 'image')->filter(fn ($img) => !empty($img->image_path))->values();
                    $imgs = $imageItems->count()
                        ? $imageItems
                        : (!empty($g->thumb_image) ? collect([(object)['image_path' => $g->thumb_image]]) : collect([]));
                @endphp
                @foreach ($imgs as $img)
                    @php $src = url('storage/' . $img->image_path); @endphp
                    <div class="gallery-item break-inside-avoid cursor-pointer group relative overflow-hidden rounded-xl
                                shadow-sm hover:shadow-xl transition-all duration-300"
                         data-gallery="{{ $g->id }}"
                         data-lb="{{ $lbIdx }}"
                         onclick="openLightbox({{ $lbIdx }})">
                        <img src="{{ $src }}" alt="{{ $g->title }}"
                             loading="lazy"
                             class="w-full h-auto object-cover group-hover:scale-105 transition-transform duration-500">
                        {{-- Overlay --}}
                        <div class="absolute inset-0 bg-navy/0 group-hover:bg-navy/35
                                    flex items-end p-4
                                    transition-all duration-300 opacity-0 group-hover:opacity-100">
                            <span class="text-white text-xs font-semibold leading-tight drop-shadow">
                                {{ $g->title }}
                            </span>
                        </div>
                        {{-- Zoom icon --}}
                        <div class="absolute top-3 right-3 w-8 h-8 rounded-full bg-white/90
                                    flex items-center justify-center opacity-0 group-hover:opacity-100
                                    scale-75 group-hover:scale-100 transition-all duration-200">
                            <svg width="14" height="14" fill="none" stroke="#0d2545" stroke-width="2.5" viewBox="0 0 24 24">
                                <path d="M15 3h6m0 0v6m0-6L14 10M9 21H3m0 0v-6m0 6l7-7"/>
                            </svg>
                        </div>
                    </div>
                    @php $lbIdx++; @endphp
                @endforeach
            @endforeach
        </div>

    </div>
</section>

{{-- Lightbox --}}
<div id="gallery-lightbox"
     style="display:none;position:fixed;inset:0;z-index:9999;background:rgba(0,0,0,0.92);
            align-items:center;justify-content:center;"
     onclick="closeLightbox()">

    {{-- Close --}}
    <button onclick="closeLightbox()" style="position:absolute;top:18px;right:20px;
            background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.2);
            border-radius:10px;color:#fff;font-size:22px;cursor:pointer;line-height:1;
            width:42px;height:42px;display:flex;align-items:center;justify-content:center;">
        ×
    </button>

    {{-- Prev --}}
    <button id="lb-prev" onclick="event.stopPropagation();lbGo(lbCurrent-1)"
            style="position:absolute;left:14px;top:50%;transform:translateY(-50%);
                   background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.2);
                   border-radius:10px;width:46px;height:46px;color:#fff;cursor:pointer;
                   display:flex;align-items:center;justify-content:center;">
        <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
            <path d="M15 18l-6-6 6-6"/>
        </svg>
    </button>

    {{-- Image --}}
    <div style="max-width:90vw;max-height:85vh;display:flex;flex-direction:column;align-items:center;gap:12px;"
         onclick="event.stopPropagation()">
        <img id="lb-img" src="" alt=""
             style="max-width:90vw;max-height:78vh;object-fit:contain;border-radius:10px;
                    box-shadow:0 24px 60px rgba(0,0,0,.5);">
        <p id="lb-caption" style="color:rgba(255,255,255,.55);font-size:13px;font-weight:600;letter-spacing:.05em;"></p>
    </div>

    {{-- Next --}}
    <button id="lb-next" onclick="event.stopPropagation();lbGo(lbCurrent+1)"
            style="position:absolute;right:14px;top:50%;transform:translateY(-50%);
                   background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.2);
                   border-radius:10px;width:46px;height:46px;color:#fff;cursor:pointer;
                   display:flex;align-items:center;justify-content:center;">
        <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
            <path d="M9 18l6-6-6-6"/>
        </svg>
    </button>

    {{-- Counter --}}
    <div style="position:absolute;bottom:18px;left:0;right:0;text-align:center;
                color:rgba(255,255,255,.4);font-size:12px;font-weight:600;" id="lb-counter"></div>
</div>

@push('scripts')
<script>
(function () {
    var images = @json(array_values($allImages));
    var total  = images.length;
    window.lbCurrent = 0;

    window.openLightbox = function (idx) {
        lbCurrent = ((idx % total) + total) % total;
        renderLb();
        document.getElementById('gallery-lightbox').style.display = 'flex';
        document.body.style.overflow = 'hidden';
    };

    window.closeLightbox = function () {
        document.getElementById('gallery-lightbox').style.display = 'none';
        document.body.style.overflow = '';
    };

    window.lbGo = function (idx) {
        lbCurrent = ((idx % total) + total) % total;
        renderLb();
    };

    function renderLb() {
        var item = images[lbCurrent];
        document.getElementById('lb-img').src          = item.src;
        document.getElementById('lb-img').alt          = item.caption || '';
        document.getElementById('lb-caption').textContent = item.caption || '';
        document.getElementById('lb-counter').textContent = (lbCurrent + 1) + ' / ' + total;
        document.getElementById('lb-prev').style.display = total > 1 ? 'flex' : 'none';
        document.getElementById('lb-next').style.display = total > 1 ? 'flex' : 'none';
    }

    // Keyboard navigation
    document.addEventListener('keydown', function (e) {
        if (document.getElementById('gallery-lightbox').style.display !== 'flex') return;
        if (e.key === 'ArrowRight') lbGo(lbCurrent + 1);
        if (e.key === 'ArrowLeft')  lbGo(lbCurrent - 1);
        if (e.key === 'Escape')     closeLightbox();
    });

    // Gallery filter buttons
    var filterBtns = document.querySelectorAll('.gallery-filter-btn');
    var items      = document.querySelectorAll('.gallery-item');

    filterBtns.forEach(function (btn) {
        btn.addEventListener('click', function () {
            var filter = btn.dataset.filter;

            filterBtns.forEach(function (b) {
                b.classList.remove('active', 'bg-navy', 'text-white');
                b.classList.add('border', 'border-gray-200', 'text-gray-500');
            });
            btn.classList.add('active', 'bg-navy', 'text-white');
            btn.classList.remove('border', 'border-gray-200', 'text-gray-500');

            items.forEach(function (item) {
                if (filter === 'all' || item.dataset.gallery === filter) {
                    item.style.display = '';
                } else {
                    item.style.display = 'none';
                }
            });
        });
    });
})();
</script>
@endpush
