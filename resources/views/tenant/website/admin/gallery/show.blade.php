@extends('tenant.website.admin.layouts.app')
@section('title', $gallery->name)
@section('heading', $gallery->name)
@section('subheading', $gallery->images->count() . ' images')

@section('actions')
    <a href="{{ route('admin.galleries.index') }}" class="text-sm text-gray-500 hover:text-gray-700">← Back to galleries</a>
@endsection

@push('styles')
    <style>
        .drop-zone {
            border: 2px dashed #e5e7eb;
            transition: all .2s;
        }

        .drop-zone.drag-over {
            border-color: #c8922a;
            background: #fdf3e0;
        }

        .img-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(160px, 1fr));
            gap: 12px;
        }

        .img-card {
            position: relative;
            border-radius: 8px;
            overflow: hidden;
            background: #f9fafb;
            aspect-ratio: 1;
        }

        .img-card img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        .img-card .overlay {
            position: absolute;
            inset: 0;
            background: rgba(0, 0, 0, 0);
            transition: background .2s;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .img-card:hover .overlay {
            background: rgba(0, 0, 0, .45);
        }

        .img-card .del-btn {
            opacity: 0;
            transition: opacity .2s;
        }

        .img-card:hover .del-btn {
            opacity: 1;
        }

        .upload-progress {
            display: none;
        }

        .upload-progress.active {
            display: block;
        }

        .progress-bar {
            height: 3px;
            background: #c8922a;
            transition: width .3s;
            border-radius: 2px;
        }
    </style>
@endpush

@section('content')
    <div class="space-y-6">

        {{-- Drop zone uploader --}}
        <div class="bg-white rounded-xl border border-gray-100 p-6">
            <h2 class="text-sm font-semibold text-gray-700 mb-4">Upload images</h2>

            <div id="drop-zone" class="drop-zone rounded-xl p-10 text-center cursor-pointer"
                onclick="document.getElementById('file-input').click()">
                <div class="text-4xl mb-3">🖼️</div>
                <p class="text-sm font-medium text-gray-700">Drag and drop images here</p>
                <p class="text-xs text-gray-400 mt-1">or click to browse — JPG, PNG, WebP up to 8MB each</p>
                <input type="file" id="file-input" multiple accept="image/*" class="hidden">
            </div>

            <div id="upload-queue" class="mt-4 space-y-2"></div>
        </div>

        {{-- Image grid --}}
        <div class="bg-white rounded-xl border border-gray-100 p-6">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-sm font-semibold text-gray-700">Images <span id="img-count"
                        class="text-gray-400 font-normal">({{ $gallery->images->count() }})</span></h2>
                <p class="text-xs text-gray-400">Drag to reorder</p>
            </div>

            <div class="img-grid" id="img-grid">
                @foreach ($gallery->images as $image)
                    <div class="img-card" data-id="{{ $image->id }}" draggable="true">
                        <img src="{{ asset('storage/' . $image->image_path) }}" alt="{{ $image->caption }}">
                        <div class="overlay">
                            <button
                                class="del-btn px-3 py-1.5 bg-red-500 hover:bg-red-600 text-white text-xs font-medium rounded-lg transition-colors"
                                onclick="deleteImage({{ $image->id }}, this)">
                                Delete
                            </button>
                        </div>
                        @if ($image->caption)
                            <div
                                class="absolute bottom-0 left-0 right-0 bg-black/50 text-white text-[10px] px-2 py-1 truncate">
                                {{ $image->caption }}</div>
                        @endif
                    </div>
                @endforeach
            </div>

            @if ($gallery->images->isEmpty())
                <div id="empty-state" class="text-center py-12 text-gray-400">
                    <p class="text-3xl mb-2">📷</p>
                    <p class="text-sm">No images yet. Upload some above.</p>
                </div>
            @endif
        </div>

    </div>
@endsection

@push('scripts')
    <script>
        const UPLOAD_URL = "{{ route('admin.galleries.images.upload', $gallery) }}";
        const SORT_URL = "{{ route('admin.galleries.images.sort', $gallery) }}";
        const DELETE_BASE = "{{ url('admin/galleries/' . $gallery->id . '/images') }}";
        const CSRF = document.querySelector('meta[name="csrf-token"]').content;

        // ── Drag & drop zone ──────────────────────────────────────────────
        const zone = document.getElementById('drop-zone');
        const input = document.getElementById('file-input');

        zone.addEventListener('dragover', e => {
            e.preventDefault();
            zone.classList.add('drag-over');
        });
        zone.addEventListener('dragleave', () => zone.classList.remove('drag-over'));
        zone.addEventListener('drop', e => {
            e.preventDefault();
            zone.classList.remove('drag-over');
            uploadFiles(e.dataTransfer.files);
        });
        input.addEventListener('change', () => uploadFiles(input.files));

        function uploadFiles(files) {
            [...files].forEach(file => {
                const id = Date.now() + Math.random();
                const item = addQueueItem(file.name, id);
                const fd = new FormData();
                fd.append('_token', CSRF);
                fd.append('images[]', file);

                const xhr = new XMLHttpRequest();
                xhr.open('POST', UPLOAD_URL);

                xhr.upload.onprogress = e => {
                    const pct = Math.round(e.loaded / e.total * 100);
                    item.querySelector('.progress-bar').style.width = pct + '%';
                    item.querySelector('.pct').textContent = pct + '%';
                };

                xhr.onload = () => {
                    const data = JSON.parse(xhr.responseText);
                    if (data.uploaded) {
                        data.uploaded.forEach(img => addImageToGrid(img));
                        item.remove();
                        updateCount(1);
                    }
                };

                xhr.onerror = () => {
                    item.querySelector('.status').textContent = 'Failed';
                    item.querySelector('.status').classList.add('text-red-500');
                };

                xhr.send(fd);
            });
        }

        function addQueueItem(name, id) {
            const div = document.createElement('div');
            div.id = 'q-' + id;
            div.className = 'bg-gray-50 rounded-lg px-4 py-3';
            div.innerHTML = `
    <div class="flex items-center justify-between mb-1.5">
      <span class="text-xs font-medium text-gray-700 truncate max-w-xs">${name}</span>
      <span class="pct text-xs text-gray-400">0%</span>
    </div>
    <div class="bg-gray-200 rounded-full h-[3px]"><div class="progress-bar" style="width:0%"></div></div>
  `;
            document.getElementById('upload-queue').appendChild(div);
            return div;
        }

        function addImageToGrid(img) {
            document.getElementById('empty-state')?.remove();
            const grid = document.getElementById('img-grid');
            const card = document.createElement('div');
            card.className = 'img-card';
            card.dataset.id = img.id;
            card.draggable = true;
            card.innerHTML = `
    <img src="${img.url}" alt="">
    <div class="overlay">
      <button class="del-btn px-3 py-1.5 bg-red-500 hover:bg-red-600 text-white text-xs font-medium rounded-lg"
              onclick="deleteImage(${img.id}, this)">Delete</button>
    </div>
  `;
            grid.appendChild(card);
            setupDragSort();
        }

        function updateCount(delta) {
            const el = document.getElementById('img-count');
            const cur = parseInt(el.textContent.replace(/\D/g, '')) || 0;
            el.textContent = '(' + (cur + delta) + ')';
        }

        // ── Delete ────────────────────────────────────────────────────────
        function deleteImage(id, btn) {
            if (!confirm('Delete this image?')) return;
            btn.textContent = '...';
            btn.disabled = true;

            fetch(`${DELETE_BASE}/${id}`, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': CSRF,
                        'Accept': 'application/json'
                    }
                })
                .then(r => r.json())
                .then(d => {
                    if (d.ok) {
                        btn.closest('.img-card').remove();
                        updateCount(-1);
                    }
                });
        }

        // ── Drag-to-sort ──────────────────────────────────────────────────
        let dragSrc = null;

        function setupDragSort() {
            document.querySelectorAll('.img-card').forEach(card => {
                card.addEventListener('dragstart', function() {
                    dragSrc = this;
                    setTimeout(() => this.style.opacity = '.4', 0);
                });
                card.addEventListener('dragend', function() {
                    this.style.opacity = '1';
                });
                card.addEventListener('dragover', function(e) {
                    e.preventDefault();
                    if (this !== dragSrc) {
                        const grid = this.parentNode;
                        const cards = [...grid.querySelectorAll('.img-card')];
                        const srcIdx = cards.indexOf(dragSrc);
                        const tgtIdx = cards.indexOf(this);
                        if (srcIdx < tgtIdx) grid.insertBefore(dragSrc, this.nextSibling);
                        else grid.insertBefore(dragSrc, this);
                    }
                });
                card.addEventListener('drop', function(e) {
                    e.preventDefault();
                    saveSortOrder();
                });
            });
        }

        function saveSortOrder() {
            const ids = [...document.querySelectorAll('.img-card')].map(c => c.dataset.id);
            fetch(SORT_URL, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': CSRF
                },
                body: JSON.stringify({
                    ids
                })
            });
        }

        setupDragSort();
    </script>
@endpush
