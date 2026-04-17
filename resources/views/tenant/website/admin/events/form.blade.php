@extends('tenant.website.admin.layouts.app')
@section('title', isset($event) ? 'Edit event' : 'Add event')
@section('heading', isset($event) ? 'Edit: ' . Str::limit($event->title, 40) : 'Add event')

@section('content')
    <form method="POST" action="{{ isset($event) ? route('admin.events.update', $event) : route('admin.events.store') }}"
        enctype="multipart/form-data" class="grid grid-cols-3 gap-5">
        @csrf
        @if (isset($event))
            @method('PUT')
        @endif

        {{-- Main --}}
        <div class="col-span-2 space-y-5">
            <div class="bg-white rounded-xl border border-gray-100 p-6 space-y-4">
                <x-admin.field label="Event title *" name="title" :value="old('title', $event->title ?? '')" />
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1.5">Description</label>
                    <textarea name="description" rows="6"
                        class="w-full px-3 py-2.5 rounded-lg border border-gray-200 text-sm focus:outline-none focus:border-navy resize-y">{{ old('description', $event->description ?? '') }}</textarea>
                </div>
                <x-admin.field label="Venue" name="venue" :value="old('venue', $event->venue ?? '')" />
            </div>
        </div>

        {{-- Sidebar --}}
        <div class="space-y-5">
            <div class="bg-white rounded-xl border border-gray-100 p-5 space-y-4">
                <h3 class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Schedule</h3>
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1.5">Start date & time *</label>
                    <input type="datetime-local" name="start_date"
                        value="{{ old('start_date', isset($event) ? $event->start_date->format('Y-m-d\TH:i') : '') }}"
                        class="w-full px-3 py-2.5 rounded-lg border border-gray-200 text-sm focus:outline-none focus:border-navy">
                    @error('start_date')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1.5">End date & time</label>
                    <input type="datetime-local" name="end_date"
                        value="{{ old('end_date', isset($event) && $event->end_date ? $event->end_date->format('Y-m-d\TH:i') : '') }}"
                        class="w-full px-3 py-2.5 rounded-lg border border-gray-200 text-sm focus:outline-none focus:border-navy">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1.5">Status</label>
                    <select name="status"
                        class="w-full px-3 py-2.5 rounded-lg border border-gray-200 text-sm focus:outline-none focus:border-navy">
                        @foreach (['upcoming', 'ongoing', 'completed', 'cancelled'] as $s)
                            <option value="{{ $s }}"
                                {{ old('status', $event->status ?? 'upcoming') === $s ? 'selected' : '' }}>
                                {{ ucfirst($s) }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="is_featured" value="1"
                        {{ old('is_featured', $event->is_featured ?? false) ? 'checked' : '' }}
                        class="w-4 h-4 rounded border-gray-300">
                    <span class="text-sm text-gray-700">Feature on homepage</span>
                </label>
            </div>

            <div class="bg-white rounded-xl border border-gray-100 p-5">
                <h3 class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-3">Featured image</h3>
                @if (isset($event) && $event->featured_image)
                    <img src="{{ asset('storage/' . $event->featured_image) }}"
                        class="w-full rounded-lg mb-3 aspect-video object-cover">
                @endif
                <input type="file" name="featured_image" accept="image/*"
                    class="block w-full text-sm text-gray-500 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-medium file:bg-navy/5 file:text-navy hover:file:bg-navy/10">
            </div>

            <button type="submit"
                class="w-full py-3 bg-navy text-white text-sm font-semibold rounded-lg hover:bg-navy-mid transition-all hover:-translate-y-0.5">
                {{ isset($event) ? 'Update event' : 'Create event' }}
            </button>
            <a href="{{ route('admin.events.index') }}"
                class="block text-center text-sm text-gray-400 hover:text-gray-600">Cancel</a>
        </div>
    </form>
@endsection
