@extends('tenant.website.admin.layouts.app')
@section('title', 'Edit: ' . $page->title)
@section('heading', 'Edit page: ' . $page->title)

@push('styles')
    <style>
        .block-card {
            cursor: grab;
            transition: box-shadow .2s, opacity .2s;
        }

        .block-card.dragging {
            opacity: .4;
            cursor: grabbing;
        }

        .block-card.drag-over {
            box-shadow: 0 0 0 2px #c8922a;
        }
    </style>
@endpush

@section('content')
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        {{-- Page settings --}}
        <div class="lg:col-span-1 space-y-5">
            <div class="bg-white rounded-xl border border-gray-100 p-5">
                <h2 class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-4">Page settings</h2>
                <form method="POST" action="{{ route('admin.pages.update', $page) }}" class="space-y-4">
                    @csrf @method('PUT')
                    <x-admin.field label="Title" name="title" :value="$page->title" />
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1.5">Slug</label>
                        <div
                            class="flex items-center gap-2 px-3 py-2.5 rounded-lg border border-gray-200 bg-gray-50 text-sm text-gray-500">
                            <span>/</span><span>{{ $page->slug }}</span>
                        </div>
                        <p class="text-[10px] text-gray-400 mt-1">Slug cannot be changed after creation.</p>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1.5">Page content (simple HTML)</label>
                        <textarea name="content" rows="6"
                            class="w-full px-3 py-2.5 rounded-lg border border-gray-200 text-sm focus:outline-none focus:border-navy resize-y font-mono">{{ old('content', $page->content) }}</textarea>
                    </div>
                    <x-admin.field label="Meta title" name="meta_title" :value="$page->meta_title ?? ''" />
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1.5">Meta description</label>
                        <textarea name="meta_description" rows="2"
                            class="w-full px-3 py-2.5 rounded-lg border border-gray-200 text-sm focus:outline-none focus:border-navy resize-none">{{ $page->meta_description }}</textarea>
                    </div>
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="is_visible" {{ $page->is_visible ? 'checked' : '' }}
                            class="w-4 h-4 rounded border-gray-300">
                        <span class="text-sm text-gray-700">Page is visible</span>
                    </label>
                    <button type="submit"
                        class="w-full py-2.5 bg-navy text-white text-sm font-semibold rounded-lg hover:bg-navy-mid transition-all">Save
                        page</button>
                </form>
            </div>

            {{-- Add block --}}
            <div class="bg-white rounded-xl border border-gray-100 p-5">
                <h2 class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-4">Add section block</h2>
                <form method="POST" action="{{ route('admin.pages.blocks.add', $page) }}" class="space-y-3">
                    @csrf
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1.5">Block type</label>
                        <select name="type"
                            class="w-full px-3 py-2.5 rounded-lg border border-gray-200 text-sm focus:outline-none focus:border-navy">
                            @foreach (['hero' => 'Hero banner', 'text' => 'Text section', 'feature' => 'Features grid', 'cta' => 'Call to action', 'stats' => 'Stats bar', 'testimonials' => 'Testimonials', 'gallery' => 'Gallery', 'map' => 'Map'] as $val => $label)
                                <option value="{{ $val }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <x-admin.field label="Block title" name="title" value="" />
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1.5">Content</label>
                        <textarea name="content" rows="3"
                            class="w-full px-3 py-2.5 rounded-lg border border-gray-200 text-sm focus:outline-none focus:border-navy resize-none"></textarea>
                    </div>
                    <label class="flex items-center gap-2">
                        <input type="checkbox" name="is_visible" checked class="w-4 h-4 rounded border-gray-300">
                        <span class="text-sm text-gray-700">Visible</span>
                    </label>
                    <button type="submit"
                        class="w-full py-2.5 bg-gold text-navy text-sm font-semibold rounded-lg hover:bg-gold-light transition-all">+
                        Add block</button>
                </form>
            </div>
        </div>

        {{-- Block list --}}
        <div class="lg:col-span-2">
            <div class="bg-white rounded-xl border border-gray-100 p-5">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-xs font-semibold text-gray-500 uppercase tracking-wider">
                        Page blocks <span class="text-gray-400 font-normal normal-case">(drag to reorder)</span>
                    </h2>
                    <span class="text-xs text-gray-400">{{ $page->blocks->count() }} blocks</span>
                </div>

                @if ($page->blocks->isEmpty())
                    <div class="text-center py-12 text-gray-400 border-2 border-dashed border-gray-200 rounded-xl">
                        <p class="text-2xl mb-2">🧩</p>
                        <p class="text-sm">No blocks yet. Add one from the left panel.</p>
                    </div>
                @else
                    <div id="blocks-list" class="space-y-3">
                        @foreach ($page->blocks->sortBy('sort_order') as $block)
                            <div class="block-card bg-gray-50 border border-gray-200 rounded-xl p-4"
                                data-id="{{ $block->id }}">
                                <div class="flex items-start justify-between gap-4">
                                    <div class="flex items-center gap-3">
                                        <div class="text-gray-300 text-lg select-none">⠿</div>
                                        <div>
                                            <div class="flex items-center gap-2 mb-0.5">
                                                <span
                                                    class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded bg-navy/8 text-navy">{{ $block->type }}</span>
                                                @if (!$block->is_visible)
                                                    <span
                                                        class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded bg-gray-200 text-gray-500">Hidden</span>
                                                @endif
                                            </div>
                                            <p class="text-sm font-medium text-gray-800">
                                                {{ $block->title ?: '(no title)' }}</p>
                                            @if ($block->content)
                                                <p class="text-xs text-gray-400 mt-0.5 line-clamp-1">
                                                    {{ strip_tags($block->content) }}</p>
                                            @endif
                                        </div>
                                    </div>

                                    <div class="flex items-center gap-2 flex-shrink-0">
                                        <button onclick="toggleEdit({{ $block->id }})"
                                            class="px-3 py-1.5 text-xs font-medium text-gray-600 bg-white border border-gray-200 hover:border-gray-300 rounded-lg transition-colors">
                                            Edit
                                        </button>
                                        <form method="POST"
                                            action="{{ route('admin.pages.blocks.delete', [$page, $block]) }}"
                                            onsubmit="return confirm('Remove this block?')">
                                            @csrf @method('DELETE')
                                            <button
                                                class="px-3 py-1.5 text-xs font-medium text-red-600 bg-red-50 hover:bg-red-100 rounded-lg transition-colors">Remove</button>
                                        </form>
                                    </div>
                                </div>

                                {{-- Inline edit form (hidden by default) --}}
                                <div id="edit-{{ $block->id }}" class="hidden mt-4 pt-4 border-t border-gray-200">
                                    <form method="POST" action="{{ route('admin.pages.blocks.update', [$page, $block]) }}"
                                        class="space-y-3">
                                        @csrf @method('PUT')
                                        <x-admin.field label="Title" name="title" :value="$block->title ?? ''" />
                                        <div>
                                            <label class="block text-xs font-medium text-gray-600 mb-1.5">Content</label>
                                            <textarea name="content" rows="4"
                                                class="w-full px-3 py-2.5 rounded-lg border border-gray-200 text-sm focus:outline-none focus:border-navy resize-none font-mono">{{ $block->content }}</textarea>
                                        </div>
                                        <div class="flex items-center justify-between">
                                            <label class="flex items-center gap-2">
                                                <input type="checkbox" name="is_visible"
                                                    {{ $block->is_visible ? 'checked' : '' }}
                                                    class="w-4 h-4 rounded border-gray-300">
                                                <span class="text-sm text-gray-700">Visible</span>
                                            </label>
                                            <button type="submit"
                                                class="px-4 py-2 bg-navy text-white text-xs font-semibold rounded-lg hover:bg-navy-mid transition-all">Save
                                                block</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        function toggleEdit(id) {
            document.getElementById('edit-' + id).classList.toggle('hidden');
        }

        // ── Drag-to-sort blocks ───────────────────────────────────────────
        const SORT_URL = "{{ route('admin.pages.blocks.sort', $page) }}";
        const CSRF = document.querySelector('meta[name="csrf-token"]').content;
        let dragSrc = null;

        document.querySelectorAll('.block-card').forEach(card => {
            card.addEventListener('dragstart', function(e) {
                dragSrc = this;
                setTimeout(() => this.classList.add('dragging'), 0);
            });
            card.addEventListener('dragend', function() {
                this.classList.remove('dragging');
                document.querySelectorAll('.block-card').forEach(c => c.classList.remove('drag-over'));
                saveSortOrder();
            });
            card.addEventListener('dragover', function(e) {
                e.preventDefault();
                document.querySelectorAll('.block-card').forEach(c => c.classList.remove('drag-over'));
                if (this !== dragSrc) {
                    this.classList.add('drag-over');
                    const list = this.parentNode;
                    const cards = [...list.querySelectorAll('.block-card')];
                    if (cards.indexOf(dragSrc) < cards.indexOf(this)) list.insertBefore(dragSrc, this
                        .nextSibling);
                    else list.insertBefore(dragSrc, this);
                }
            });
        });

        function saveSortOrder() {
            const ids = [...document.querySelectorAll('.block-card')].map(c => c.dataset.id);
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
    </script>
@endpush
