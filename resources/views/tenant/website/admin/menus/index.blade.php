@extends('tenant.website.admin.layouts.app')
@section('title', 'Menus')
@section('heading', 'Navigation menus')
@section('subheading', 'Manage header, footer and sidebar navigation')

@section('content')
    <div class="grid grid-cols-3 gap-6">

        {{-- Menu list --}}
        <div class="col-span-2 space-y-5">
            @forelse($menus as $menu)
                <div class="bg-white rounded-xl border border-gray-100 overflow-hidden">
                    <div class="flex items-center justify-between px-5 py-4 border-b border-gray-100">
                        <div>
                            <h3 class="font-semibold text-navy text-sm">{{ $menu->name }}</h3>
                            <p class="text-xs text-gray-400 mt-0.5">Location: {{ ucfirst($menu->location) }} ·
                                {{ $menu->allItems->count() }} items</p>
                        </div>
                        <div class="flex items-center gap-2">
                            @if (!$menu->is_active)
                                <span class="text-xs px-2 py-0.5 rounded bg-gray-100 text-gray-500">Inactive</span>
                            @endif
                            <form method="POST" action="{{ route('admin.menus.destroy', $menu) }}"
                                onsubmit="return confirm('Delete this menu and all its items?')">
                                @csrf @method('DELETE')
                                <button
                                    class="px-3 py-1.5 text-xs font-medium text-red-600 bg-red-50 hover:bg-red-100 rounded-lg transition-colors">Delete
                                    menu</button>
                            </form>
                        </div>
                    </div>

                    {{-- Items --}}
                    <div class="divide-y divide-gray-50" id="items-{{ $menu->id }}">
                        @forelse($menu->allItems->sortBy('sort_order') as $item)
                            <div class="px-5 py-3 flex items-center gap-3">
                                @if ($item->parent_id)
                                    <span class="w-4 text-gray-300 text-xs">└</span>
                                @endif
                                <div class="flex-1">
                                    <span class="text-sm font-medium text-gray-800">{{ $item->title }}</span>
                                    <span class="text-xs text-gray-400 ml-2">→ {{ $item->url }}</span>
                                    @if ($item->target === '_blank')
                                        <span class="text-xs ml-1 text-blue-500">(new tab)</span>
                                    @endif
                                </div>
                                <form method="POST"
                                    action="{{ route('admin.menus.destroy', $menu->id) . '/items/' . $item->id }}"
                                    onsubmit="return confirm('Remove this item?')">
                                    @csrf @method('DELETE')
                                    <button
                                        class="text-xs text-red-400 hover:text-red-600 transition-colors px-2 py-1">Remove</button>
                                </form>
                            </div>
                        @empty
                            <p class="px-5 py-4 text-sm text-gray-400 italic">No items yet. Add one below.</p>
                        @endforelse
                    </div>

                    {{-- Add item --}}
                    <div class="bg-gray-50/50 px-5 py-4 border-t border-gray-100">
                        <form method="POST" action="{{ route('admin.menus.add-item', $menu) }}"
                            class="flex items-end gap-3">
                            @csrf
                            <div class="flex-1">
                                <label class="block text-xs font-medium text-gray-500 mb-1">Label</label>
                                <input name="title" type="text" placeholder="About Us"
                                    class="w-full px-3 py-2 rounded-lg border border-gray-200 text-sm focus:outline-none focus:border-navy">
                            </div>
                            <div class="flex-1">
                                <label class="block text-xs font-medium text-gray-500 mb-1">URL</label>
                                <input name="url" type="text" placeholder="/about"
                                    class="w-full px-3 py-2 rounded-lg border border-gray-200 text-sm focus:outline-none focus:border-navy">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-500 mb-1">Target</label>
                                <select name="target"
                                    class="px-3 py-2 rounded-lg border border-gray-200 text-sm focus:outline-none focus:border-navy">
                                    <option value="_self">Same tab</option>
                                    <option value="_blank">New tab</option>
                                </select>
                            </div>
                            <button type="submit"
                                class="px-4 py-2 bg-navy text-white text-xs font-semibold rounded-lg hover:bg-navy-mid transition-all whitespace-nowrap">
                                + Add item
                            </button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="bg-white rounded-xl border border-gray-100 p-12 text-center text-gray-400">
                    <p class="text-3xl mb-3">🗂️</p>
                    <p class="font-medium text-gray-500">No menus yet. Create one on the right.</p>
                </div>
            @endforelse
        </div>

        {{-- Create menu --}}
        <div class="bg-white rounded-xl border border-gray-100 p-5">
            <h2 class="text-sm font-semibold text-gray-700 mb-4 pb-3 border-b border-gray-100">Create menu</h2>
            <form method="POST" action="{{ route('admin.menus.store') }}" class="space-y-4">
                @csrf
                <x-admin.field label="Menu name *" name="name" value="" />
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1.5">Location</label>
                    <select name="location"
                        class="w-full px-3 py-2.5 rounded-lg border border-gray-200 text-sm focus:outline-none focus:border-navy">
                        <option value="header">Header (main navigation)</option>
                        <option value="footer">Footer</option>
                        <option value="sidebar">Sidebar</option>
                    </select>
                </div>
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="is_active" checked class="w-4 h-4 rounded border-gray-300">
                    <span class="text-sm text-gray-700">Active</span>
                </label>
                <button type="submit"
                    class="w-full py-3 bg-navy text-white text-sm font-semibold rounded-lg hover:bg-navy-mid transition-all">
                    Create menu
                </button>
            </form>

            <div class="mt-6 pt-5 border-t border-gray-100">
                <h3 class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-3">Quick tip</h3>
                <p class="text-xs text-gray-400 leading-relaxed">
                    The <strong class="text-gray-600">Header</strong> menu appears in the school website navigation bar.
                    The <strong class="text-gray-600">Footer</strong> menu appears at the bottom.
                    Only one menu per location is active at a time.
                </p>
            </div>
        </div>
    </div>
@endsection
