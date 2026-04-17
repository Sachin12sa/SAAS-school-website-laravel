@extends('tenant.website.admin.layouts.app')
@section('heading', 'Admissions')
@section('subheading', 'Manage student admission applications')

@section('content')
    <div class="bg-white rounded-xl border border-gray-100 overflow-hidden">
        <table class="w-full text-sm">
            <thead>
                <tr class="bg-gray-50/50 border-b border-gray-100">
                    <th class="text-left px-5 py-3.5 text-xs font-semibold text-gray-500 uppercase tracking-wider">Student
                    </th>
                    <th class="text-left px-5 py-3.5 text-xs font-semibold text-gray-500 uppercase tracking-wider">Class</th>
                    <th class="text-left px-5 py-3.5 text-xs font-semibold text-gray-500 uppercase tracking-wider">Parent
                    </th>
                    <th class="text-left px-5 py-3.5 text-xs font-semibold text-gray-500 uppercase tracking-wider">Date</th>
                    <th class="text-left px-5 py-3.5 text-xs font-semibold text-gray-500 uppercase tracking-wider">Status
                    </th>
                    <th class="px-5 py-3.5"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                @forelse($admissions as $a)
                    <tr class="hover:bg-gray-50/50 transition-colors">
                        <td class="px-5 py-4">
                            <p class="font-medium text-gray-900">{{ $a->student_name }}</p>
                            <p class="text-xs text-gray-400">{{ $a->gender }}</p>
                        </td>
                        <td class="px-5 py-4 text-gray-700">{{ $a->applying_for_class }}</td>
                        <td class="px-5 py-4">
                            <p class="text-gray-700">{{ $a->parent_name }}</p>
                            <p class="text-xs text-gray-400">{{ $a->parent_email }}</p>
                        </td>
                        <td class="px-5 py-4 text-xs text-gray-400">{{ $a->created_at->format('M d, Y') }}</td>
                        <td class="px-5 py-4">
                            <form method="POST" action="{{ route('admin.admissions.status', $a) }}">
                                @csrf
                                <select name="status" onchange="this.form.submit()"
                                    class="text-xs font-semibold px-2.5 py-1.5 rounded-lg border-0 cursor-pointer outline-none
                        {{ match ($a->status) {
                            'pending' => 'bg-amber-50 text-amber-700',
                            'reviewing' => 'bg-blue-50 text-blue-700',
                            'accepted' => 'bg-green-50 text-green-700',
                            'rejected' => 'bg-red-50 text-red-600',
                            default => 'bg-gray-100 text-gray-600',
                        } }}">
                                    @foreach (['pending', 'reviewing', 'accepted', 'rejected'] as $status)
                                        <option value="{{ $status }}" {{ $a->status === $status ? 'selected' : '' }}>
                                            {{ ucfirst($status) }}
                                        </option>
                                    @endforeach
                                </select>
                            </form>
                        </td>
                        <td class="px-5 py-4 text-right">
                            @if ($a->message)
                                <button
                                    onclick="document.getElementById('msg-{{ $a->id }}').classList.toggle('hidden')"
                                    class="text-xs text-gold hover:text-gold-light font-medium">View note</button>
                                <div id="msg-{{ $a->id }}"
                                    class="hidden absolute right-0 mt-2 w-64 bg-white border border-gray-200 rounded-xl shadow-xl p-4 text-xs text-gray-700 z-10">
                                    {{ $a->message }}
                                </div>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-5 py-12 text-center text-gray-400">No applications yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        @if ($admissions->hasPages())
            <div class="px-5 py-4 border-t border-gray-100">{{ $admissions->links() }}</div>
        @endif
    </div>
@endsection
