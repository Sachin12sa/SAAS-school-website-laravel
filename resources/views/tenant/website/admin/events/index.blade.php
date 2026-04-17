@extends('tenant.website.admin.layouts.app')
@section('title', 'Events')
@section('heading', 'Events')
@section('subheading', $events->total() . ' total events')

@section('actions')
    <a href="{{ route('admin.events.create') }}"
        class="px-4 py-2 bg-navy text-white text-sm font-medium rounded-lg hover:bg-navy-mid transition-all">
        + Add event
    </a>
@endsection

@section('content')
    <div class="bg-white rounded-xl border border-gray-100 overflow-hidden">
        <table class="w-full text-sm">
            <thead>
                <tr class="bg-gray-50/50 border-b border-gray-100">
                    <th class="text-left px-5 py-3.5 text-xs font-semibold text-gray-500 uppercase tracking-wider">Event</th>
                    <th class="text-left px-5 py-3.5 text-xs font-semibold text-gray-500 uppercase tracking-wider">Date</th>
                    <th class="text-left px-5 py-3.5 text-xs font-semibold text-gray-500 uppercase tracking-wider">Venue</th>
                    <th class="text-left px-5 py-3.5 text-xs font-semibold text-gray-500 uppercase tracking-wider">Status
                    </th>
                    <th class="px-5 py-3.5"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                @forelse($events as $event)
                    <tr class="hover:bg-gray-50/50 transition-colors">
                        <td class="px-5 py-4">
                            <p class="font-medium text-gray-900 line-clamp-1">{{ $event->title }}</p>
                            @if ($event->is_featured)
                                <span
                                    class="text-xs px-2 py-0.5 rounded bg-gold/10 text-gold font-medium mt-1 inline-block">Featured</span>
                            @endif
                        </td>
                        <td class="px-5 py-4">
                            <p class="text-gray-700">{{ $event->start_date->format('M d, Y') }}</p>
                            <p class="text-xs text-gray-400 mt-0.5">{{ $event->start_date->format('g:i A') }}</p>
                        </td>
                        <td class="px-5 py-4 text-gray-500 text-sm">{{ $event->venue ?? '—' }}</td>
                        <td class="px-5 py-4">
                            <span
                                class="text-xs font-semibold px-2.5 py-1 rounded-full uppercase tracking-wider
              {{ match ($event->status) {
                  'upcoming' => 'bg-blue-50 text-blue-700',
                  'ongoing' => 'bg-gold/10 text-gold',
                  'completed' => 'bg-gray-100 text-gray-500',
                  'cancelled' => 'bg-red-50 text-red-600',
                  default => 'bg-gray-100 text-gray-500',
              } }}">
                                {{ ucfirst($event->status) }}
                            </span>
                        </td>
                        <td class="px-5 py-4">
                            <div class="flex items-center justify-end gap-2">
                                <a href="{{ route('admin.events.edit', $event) }}"
                                    class="px-3 py-1.5 text-xs font-medium text-gray-600 bg-gray-100 hover:bg-gray-200 rounded-lg transition-colors">Edit</a>
                                <form method="POST" action="{{ route('admin.events.destroy', $event) }}"
                                    onsubmit="return confirm('Delete this event?')">
                                    @csrf @method('DELETE')
                                    <button
                                        class="px-3 py-1.5 text-xs font-medium text-red-600 bg-red-50 hover:bg-red-100 rounded-lg transition-colors">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-5 py-14 text-center text-gray-400">
                            <p class="text-3xl mb-3">📅</p>
                            <p class="font-medium text-gray-500 mb-1">No events yet</p>
                            <a href="{{ route('admin.events.create') }}" class="text-sm text-gold">Add the first event →</a>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        @if ($events->hasPages())
            <div class="px-5 py-4 border-t border-gray-100">{{ $events->links() }}</div>
        @endif
    </div>
@endsection
