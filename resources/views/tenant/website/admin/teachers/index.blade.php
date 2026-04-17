@extends('tenant.website.admin.layouts.app')
@section('title', 'Teachers')
@section('heading', 'Teachers')
@section('subheading', $teachers->total() . ' faculty members')

@section('actions')
    <a href="{{ route('admin.teachers.create') }}"
        class="px-4 py-2 bg-navy text-white text-sm font-medium rounded-lg hover:bg-navy-mid transition-all">
        + Add teacher
    </a>
@endsection

@section('content')
    <div class="bg-white rounded-xl border border-gray-100 overflow-hidden">
        <table class="w-full text-sm">
            <thead>
                <tr class="bg-gray-50/50 border-b border-gray-100">
                    <th class="text-left px-5 py-3.5 text-xs font-semibold text-gray-500 uppercase tracking-wider">Teacher
                    </th>
                    <th class="text-left px-5 py-3.5 text-xs font-semibold text-gray-500 uppercase tracking-wider">
                        Designation</th>
                    <th class="text-left px-5 py-3.5 text-xs font-semibold text-gray-500 uppercase tracking-wider">Department
                    </th>
                    <th class="text-left px-5 py-3.5 text-xs font-semibold text-gray-500 uppercase tracking-wider">Featured
                    </th>
                    <th class="text-left px-5 py-3.5 text-xs font-semibold text-gray-500 uppercase tracking-wider">Order</th>
                    <th class="px-5 py-3.5"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                @forelse($teachers as $teacher)
                    <tr class="hover:bg-gray-50/50 transition-colors">
                        <td class="px-5 py-4">
                            <div class="flex items-center gap-3">
                                <div
                                    class="w-9 h-9 rounded-full bg-navy/8 flex items-center justify-center text-navy font-semibold text-xs flex-shrink-0">
                                    @if ($teacher->photo)
                                        <img src="{{ asset('storage/' . $teacher->photo) }}"
                                            class="w-9 h-9 rounded-full object-cover">
                                    @else
                                        {{ strtoupper(substr($teacher->name, 0, 2)) }}
                                    @endif
                                </div>
                                <div>
                                    <p class="font-medium text-gray-900">{{ $teacher->name }}</p>
                                    @if ($teacher->email)
                                        <p class="text-xs text-gray-400 mt-0.5">{{ $teacher->email }}</p>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td class="px-5 py-4 text-gray-700">{{ $teacher->designation }}</td>
                        <td class="px-5 py-4 text-gray-500 text-xs">{{ $teacher->department ?? '—' }}</td>
                        <td class="px-5 py-4">
                            @if ($teacher->is_featured)
                                <span
                                    class="text-xs font-semibold px-2 py-1 rounded-full bg-gold/10 text-gold">Featured</span>
                            @else
                                <span class="text-xs text-gray-400">—</span>
                            @endif
                        </td>
                        <td class="px-5 py-4 text-gray-400 text-xs">{{ $teacher->sort_order }}</td>
                        <td class="px-5 py-4">
                            <div class="flex items-center justify-end gap-2">
                                <a href="{{ route('admin.teachers.edit', $teacher) }}"
                                    class="px-3 py-1.5 text-xs font-medium text-gray-600 bg-gray-100 hover:bg-gray-200 rounded-lg transition-colors">Edit</a>
                                <form method="POST" action="{{ route('admin.teachers.destroy', $teacher) }}"
                                    onsubmit="return confirm('Remove this teacher?')">
                                    @csrf @method('DELETE')
                                    <button
                                        class="px-3 py-1.5 text-xs font-medium text-red-600 bg-red-50 hover:bg-red-100 rounded-lg transition-colors">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-5 py-14 text-center text-gray-400">
                            <p class="text-3xl mb-3">👩‍🏫</p>
                            <p class="font-medium text-gray-500 mb-1">No teachers yet</p>
                            <a href="{{ route('admin.teachers.create') }}"
                                class="text-sm text-gold hover:text-gold-light">Add the first teacher →</a>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        @if ($teachers->hasPages())
            <div class="px-5 py-4 border-t border-gray-100">{{ $teachers->links() }}</div>
        @endif
    </div>
@endsection
