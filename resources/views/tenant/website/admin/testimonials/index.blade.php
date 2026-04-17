@extends('tenant.website.admin.layouts.app')
@section('title', 'Testimonials')
@section('heading', 'Testimonials')
@section('subheading', $testimonials->total() . ' total')

@section('content')
    <div class="grid grid-cols-3 gap-6">

        {{-- List --}}
        <div class="col-span-2 space-y-3">
            @forelse($testimonials as $t)
                <div class="bg-white rounded-xl border border-gray-100 p-5">
                    <div class="flex items-start justify-between gap-4">
                        <div class="flex items-start gap-3">
                            <div
                                class="w-10 h-10 rounded-full bg-navy/8 flex items-center justify-center font-bold text-navy text-sm flex-shrink-0">
                                {{ strtoupper(substr($t->author_name, 0, 1)) }}
                            </div>
                            <div>
                                <div class="flex items-center gap-2 mb-1">
                                    <p class="font-medium text-gray-900 text-sm">{{ $t->author_name }}</p>
                                    @if ($t->author_title)
                                        <span class="text-xs text-gray-400">· {{ $t->author_title }}</span>
                                    @endif
                                    <span class="text-gold text-xs">{{ str_repeat('★', $t->rating) }}</span>
                                </div>
                                <p class="text-sm text-gray-600 italic">"{{ Str::limit($t->content, 120) }}"</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-2 flex-shrink-0">
                            @if ($t->is_featured)
                                <span class="text-xs px-2 py-0.5 rounded bg-gold/10 text-gold font-medium">Featured</span>
                            @endif
                            <button onclick="toggleTestiEdit({{ $t->id }})"
                                class="px-3 py-1.5 text-xs font-medium text-gray-600 bg-gray-100 hover:bg-gray-200 rounded-lg transition-colors">Edit</button>
                            <form method="POST" action="{{ route('admin.testimonials.destroy', $t) }}"
                                onsubmit="return confirm('Delete this testimonial?')">
                                @csrf @method('DELETE')
                                <button
                                    class="px-3 py-1.5 text-xs font-medium text-red-600 bg-red-50 hover:bg-red-100 rounded-lg">Delete</button>
                            </form>
                        </div>
                    </div>

                    <div id="testi-edit-{{ $t->id }}" class="hidden mt-4 pt-4 border-t border-gray-100">
                        <form method="POST" action="{{ route('admin.testimonials.update', $t) }}" class="space-y-3">
                            @csrf @method('PUT')
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-medium text-gray-600 mb-1">Author name</label>
                                    <input name="author_name" type="text" value="{{ $t->author_name }}"
                                        class="w-full px-3 py-2 rounded-lg border border-gray-200 text-sm focus:outline-none focus:border-navy">
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-gray-600 mb-1">Author title</label>
                                    <input name="author_title" type="text" value="{{ $t->author_title }}"
                                        class="w-full px-3 py-2 rounded-lg border border-gray-200 text-sm focus:outline-none focus:border-navy">
                                </div>
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-600 mb-1">Content</label>
                                <textarea name="content" rows="3"
                                    class="w-full px-3 py-2 rounded-lg border border-gray-200 text-sm focus:outline-none focus:border-navy resize-none">{{ $t->content }}</textarea>
                            </div>
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-4">
                                    <div>
                                        <label class="block text-xs font-medium text-gray-600 mb-1">Rating</label>
                                        <select name="rating"
                                            class="px-3 py-2 rounded-lg border border-gray-200 text-sm focus:outline-none focus:border-navy">
                                            @for ($i = 5; $i >= 1; $i--)
                                                <option value="{{ $i }}"
                                                    {{ $t->rating == $i ? 'selected' : '' }}>{{ $i }} stars
                                                </option>
                                            @endfor
                                        </select>
                                    </div>
                                    <label class="flex items-center gap-2 cursor-pointer mt-4">
                                        <input type="checkbox" name="is_featured" {{ $t->is_featured ? 'checked' : '' }}
                                            class="w-4 h-4 rounded border-gray-300">
                                        <span class="text-sm text-gray-700">Featured</span>
                                    </label>
                                </div>
                                <button type="submit"
                                    class="px-4 py-2 bg-navy text-white text-xs font-semibold rounded-lg hover:bg-navy-mid transition-all">Save</button>
                            </div>
                        </form>
                    </div>
                </div>
            @empty
                <div class="bg-white rounded-xl border border-gray-100 p-12 text-center text-gray-400">
                    <p class="text-3xl mb-3">💬</p>
                    <p class="font-medium text-gray-500">No testimonials yet. Add one on the right.</p>
                </div>
            @endforelse
            @if ($testimonials->hasPages())
                <div>{{ $testimonials->links() }}</div>
            @endif
        </div>

        {{-- Add --}}
        <div class="bg-white rounded-xl border border-gray-100 p-5">
            <h2 class="text-sm font-semibold text-gray-700 mb-4 pb-3 border-b border-gray-100">Add testimonial</h2>
            <form method="POST" action="{{ route('admin.testimonials.store') }}" class="space-y-4">
                @csrf
                <x-admin.field label="Author name *" name="author_name" value="" />
                <x-admin.field label="Author title" name="author_title" value="" />
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1.5">Content *</label>
                    <textarea name="content" rows="4"
                        class="w-full px-3 py-2.5 rounded-lg border border-gray-200 text-sm focus:outline-none focus:border-navy resize-none"
                        placeholder="What they said..."></textarea>
                    @error('content')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1.5">Rating</label>
                    <select name="rating"
                        class="w-full px-3 py-2.5 rounded-lg border border-gray-200 text-sm focus:outline-none focus:border-navy">
                        @for ($i = 5; $i >= 1; $i--)
                            <option value="{{ $i }}">{{ $i }} stars
                                {{ $i === 5 ? '(recommended)' : '' }}</option>
                        @endfor
                    </select>
                </div>
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="is_featured" checked class="w-4 h-4 rounded border-gray-300">
                    <span class="text-sm text-gray-700">Feature on homepage</span>
                </label>
                <button type="submit"
                    class="w-full py-3 bg-navy text-white text-sm font-semibold rounded-lg hover:bg-navy-mid transition-all">
                    Add testimonial
                </button>
            </form>
        </div>
    </div>

    @push('scripts')
        <script>
            function toggleTestiEdit(id) {
                document.getElementById('testi-edit-' + id).classList.toggle('hidden');
            }
        </script>
    @endpush
@endsection
