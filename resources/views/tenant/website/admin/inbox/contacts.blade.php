@extends('tenant.website.admin.layouts.app')
@section('heading', 'Contact messages')
@section('subheading', 'Messages submitted through your contact form')

@section('content')
    <div class="space-y-3">
        @forelse($contacts as $msg)
            <div
                class="bg-white rounded-xl border {{ $msg->is_read ? 'border-gray-100' : 'border-gold/30 bg-gold/[0.02]' }} p-5">
                <div class="flex items-start justify-between gap-4">
                    <div class="flex items-start gap-4">
                        <div
                            class="w-10 h-10 rounded-full bg-navy/8 flex items-center justify-center text-sm font-bold text-navy flex-shrink-0">
                            {{ strtoupper(substr($msg->name, 0, 1)) }}
                        </div>
                        <div>
                            <div class="flex items-center gap-2 mb-0.5">
                                <p class="text-sm font-semibold text-gray-900">{{ $msg->name }}</p>
                                @if (!$msg->is_read)
                                    <span class="w-2 h-2 rounded-full bg-gold flex-shrink-0"></span>
                                @endif
                            </div>
                            <p class="text-xs text-gray-500">{{ $msg->email }} {{ $msg->phone ? '· ' . $msg->phone : '' }}
                            </p>
                            @if ($msg->subject)
                                <p class="text-xs font-medium text-gray-700 mt-1">{{ $msg->subject }}</p>
                            @endif
                            <p class="text-sm text-gray-600 mt-2 leading-relaxed">{{ $msg->message }}</p>
                            <p class="text-[10px] text-gray-400 mt-2">{{ $msg->created_at->diffForHumans() }}</p>
                        </div>
                    </div>
                    <div class="flex gap-2 flex-shrink-0">
                        <a href="mailto:{{ $msg->email }}"
                            class="px-3 py-1.5 text-xs font-medium text-navy bg-navy/5 hover:bg-navy/10 rounded-lg transition-colors">
                            Reply
                        </a>
                        <form method="POST" action="{{ route('admin.contacts.destroy', $msg) }}"
                            onsubmit="return confirm('Delete this message?')">
                            @csrf @method('DELETE')
                            <button
                                class="px-3 py-1.5 text-xs font-medium text-red-600 bg-red-50 hover:bg-red-100 rounded-lg transition-colors">Delete</button>
                        </form>
                    </div>
                </div>
            </div>
        @empty
            <div class="text-center py-20 text-gray-400 bg-white rounded-xl border border-gray-100">
                <p class="text-4xl mb-3">📬</p>
                <p class="text-sm">No messages yet.</p>
            </div>
        @endforelse
        @if ($contacts->hasPages())
            <div>{{ $contacts->links() }}</div>
        @endif
    </div>
@endsection
