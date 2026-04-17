@extends('tenant.website.admin.layouts.app')

@section('title', 'Dashboard')
@section('heading', 'Dashboard')
@section('subheading', 'Welcome back, ' . auth()->user()?->name)

@section('content')

    {{-- Stats cards --}}
    <div class="grid grid-cols-2 md:grid-cols-5 gap-4 mb-8">
        @foreach ([['News posts', $stats['news'], 'admin.news.index', '#378ADD', 'M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2'], ['Upcoming events', $stats['events'], 'admin.events.index', '#1D9E75', 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z'], ['Teachers', $stats['teachers'], 'admin.teachers.index', '#7F77DD', 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0'], ['Pending admission', $stats['admissions'], 'admin.admissions.index', '#c8922a', 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2'], ['Unread messages', $stats['messages'], 'admin.contacts.index', '#D85A30', 'M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z']] as [$label, $count, $route, $color, $icon])
            <a href="{{ route($route) }}"
                class="bg-white rounded-xl border border-gray-100 p-5 hover:shadow-md hover:-translate-y-0.5 transition-all">
                <div class="flex items-center justify-between mb-3">
                    <div class="w-9 h-9 rounded-lg flex items-center justify-center" style="background:{{ $color }}18">
                        <svg class="w-4 h-4" style="color:{{ $color }}" fill="none" stroke="currentColor"
                            viewBox="0 0 24 24" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}" />
                        </svg>
                    </div>
                    <svg class="w-3.5 h-3.5 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                    </svg>
                </div>
                <p class="text-2xl font-bold text-gray-900 leading-none">{{ $count }}</p>
                <p class="text-xs text-gray-500 mt-1.5">{{ $label }}</p>
            </a>
        @endforeach
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        {{-- Recent admissions --}}
        <div class="lg:col-span-2 bg-white rounded-xl border border-gray-100">
            <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100">
                <h2 class="text-sm font-semibold text-gray-800">Recent admissions</h2>
                <a href="{{ route('admin.admissions.index') }}"
                    class="text-xs font-medium text-gold hover:text-gold-light">View all →</a>
            </div>
            <div class="divide-y divide-gray-50">
                @forelse($recentAdmissions as $admission)
                    <div class="px-6 py-4 flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-gray-900">{{ $admission->student_name }}</p>
                            <p class="text-xs text-gray-400 mt-0.5">{{ $admission->applying_for_class }} ·
                                {{ $admission->parent_email }}</p>
                        </div>
                        <span
                            class="text-[10px] font-bold px-2.5 py-1 rounded-full uppercase tracking-wider
              {{ match ($admission->status) {
                  'pending' => 'bg-amber-50 text-amber-700',
                  'accepted' => 'bg-green-50 text-green-700',
                  'rejected' => 'bg-red-50 text-red-600',
                  default => 'bg-gray-100 text-gray-500',
              } }}">
                            {{ $admission->status }}
                        </span>
                    </div>
                @empty
                    <p class="px-6 py-8 text-sm text-gray-400 text-center">No admissions yet.</p>
                @endforelse
            </div>
        </div>

        {{-- Unread messages --}}
        <div class="bg-white rounded-xl border border-gray-100">
            <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100">
                <h2 class="text-sm font-semibold text-gray-800">Unread messages</h2>
                <a href="{{ route('admin.contacts.index') }}"
                    class="text-xs font-medium text-gold hover:text-gold-light">View all →</a>
            </div>
            <div class="divide-y divide-gray-50">
                @forelse($recentMessages as $msg)
                    <div class="px-5 py-3.5">
                        <p class="text-sm font-medium text-gray-900 truncate">{{ $msg->name }}</p>
                        <p class="text-xs text-gray-400 truncate mt-0.5">{{ $msg->subject ?? $msg->message }}</p>
                        <p class="text-[10px] text-gray-300 mt-1">{{ $msg->created_at->diffForHumans() }}</p>
                    </div>
                @empty
                    <p class="px-5 py-8 text-sm text-gray-400 text-center">All caught up!</p>
                @endforelse
            </div>
        </div>

    </div>
@endsection
