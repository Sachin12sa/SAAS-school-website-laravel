@extends('tenant.website.admin.layouts.app')
@section('title', 'FAQs')
@section('heading', 'FAQs')
@section('subheading', $faqs->count() . ' questions')

@section('content')
    <div class="grid grid-cols-3 gap-6">

        {{-- FAQ list --}}
        <div class="col-span-2 space-y-3" id="faq-list">
            @forelse($faqs as $faq)
                <div class="bg-white rounded-xl border border-gray-100 p-5" data-id="{{ $faq->id }}">
                    <div class="flex items-start justify-between gap-4">
                        <div class="flex items-start gap-3">
                            <span class="text-gray-300 text-lg select-none cursor-grab mt-0.5">⠿</span>
                            <div>
                                <p class="font-medium text-gray-900">{{ $faq->question }}</p>
                                <p class="text-sm text-gray-500 mt-1 line-clamp-2">{{ $faq->answer }}</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-2 flex-shrink-0">
                            @if (!$faq->is_visible)
                                <span class="text-xs px-2 py-0.5 rounded bg-gray-100 text-gray-500">Hidden</span>
                            @endif
                            <button onclick="toggleFaqEdit({{ $faq->id }})"
                                class="px-3 py-1.5 text-xs font-medium text-gray-600 bg-gray-100 hover:bg-gray-200 rounded-lg transition-colors">Edit</button>
                            <form method="POST" action="{{ route('admin.faqs.destroy', $faq) }}"
                                onsubmit="return confirm('Delete this FAQ?')">
                                @csrf @method('DELETE')
                                <button
                                    class="px-3 py-1.5 text-xs font-medium text-red-600 bg-red-50 hover:bg-red-100 rounded-lg transition-colors">Delete</button>
                            </form>
                        </div>
                    </div>

                    {{-- Inline edit --}}
                    <div id="faq-edit-{{ $faq->id }}" class="hidden mt-4 pt-4 border-t border-gray-100">
                        <form method="POST" action="{{ route('admin.faqs.update', $faq) }}" class="space-y-3">
                            @csrf @method('PUT')
                            <div>
                                <label class="block text-xs font-medium text-gray-600 mb-1">Question</label>
                                <input name="question" type="text" value="{{ $faq->question }}"
                                    class="w-full px-3 py-2.5 rounded-lg border border-gray-200 text-sm focus:outline-none focus:border-navy">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-600 mb-1">Answer</label>
                                <textarea name="answer" rows="3"
                                    class="w-full px-3 py-2.5 rounded-lg border border-gray-200 text-sm focus:outline-none focus:border-navy resize-none">{{ $faq->answer }}</textarea>
                            </div>
                            <div class="flex items-center justify-between">
                                <label class="flex items-center gap-2 cursor-pointer">
                                    <input type="checkbox" name="is_visible" {{ $faq->is_visible ? 'checked' : '' }}
                                        class="w-4 h-4 rounded border-gray-300">
                                    <span class="text-sm text-gray-700">Visible</span>
                                </label>
                                <button type="submit"
                                    class="px-4 py-2 bg-navy text-white text-xs font-semibold rounded-lg hover:bg-navy-mid transition-all">Save</button>
                            </div>
                        </form>
                    </div>
                </div>
            @empty
                <div class="bg-white rounded-xl border border-gray-100 p-12 text-center text-gray-400">
                    <p class="text-3xl mb-3">❓</p>
                    <p class="font-medium text-gray-500">No FAQs yet. Add one on the right.</p>
                </div>
            @endforelse
        </div>

        {{-- Add FAQ --}}
        <div class="bg-white rounded-xl border border-gray-100 p-5">
            <h2 class="text-sm font-semibold text-gray-700 mb-4 pb-3 border-b border-gray-100">Add new FAQ</h2>
            <form method="POST" action="{{ route('admin.faqs.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1.5">Question *</label>
                    <input name="question" type="text"
                        class="w-full px-3 py-2.5 rounded-lg border border-gray-200 text-sm focus:outline-none focus:border-navy"
                        placeholder="What is the admission process?">
                    @error('question')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1.5">Answer *</label>
                    <textarea name="answer" rows="5"
                        class="w-full px-3 py-2.5 rounded-lg border border-gray-200 text-sm focus:outline-none focus:border-navy resize-none"
                        placeholder="Type the answer here..."></textarea>
                    @error('answer')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="is_visible" checked class="w-4 h-4 rounded border-gray-300">
                    <span class="text-sm text-gray-700">Visible on website</span>
                </label>
                <button type="submit"
                    class="w-full py-3 bg-navy text-white text-sm font-semibold rounded-lg hover:bg-navy-mid transition-all">
                    Add FAQ
                </button>
            </form>
        </div>
    </div>

    @push('scripts')
        <script>
            function toggleFaqEdit(id) {
                document.getElementById('faq-edit-' + id).classList.toggle('hidden');
            }
        </script>
    @endpush
@endsection
