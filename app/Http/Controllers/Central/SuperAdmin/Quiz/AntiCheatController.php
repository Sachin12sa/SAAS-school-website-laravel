<?php

namespace App\Http\Controllers\Central\SuperAdmin\Quiz;

use App\Http\Controllers\Controller;
use App\Models\Quiz\QuizAttempt;
use App\Models\Quiz\QuizEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class AntiCheatController extends Controller
{
    public function index(Request $request)
    {
        $attempts = QuizAttempt::withoutGlobalScope('tenant')
            ->with(['masterSet', 'events' => fn ($q) => $q->limit(20)])
            ->when($request->filled('flagged'), fn ($q) => $q->where('is_flagged', $request->boolean('flagged')))
            ->when(! $request->filled('flagged'), fn ($q) => $q->where('is_flagged', true))
            ->when($request->filled('quiz_mode'), fn ($q) => $q->where('quiz_mode', $request->string('quiz_mode')))
            ->when($request->filled('student_id'), fn ($q) => $q->where('student_id', $request->integer('student_id')))
            ->when($request->filled('tenant_id'), fn ($q) => $q->where('tenant_id', $request->string('tenant_id')))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('central.superadmin.quiz.anti-cheat.index', compact('attempts'));
    }

    public function review(Request $request, QuizAttempt $attempt)
    {
        $data = $request->validate([
            'action' => ['required', Rule::in(['clear_flag', 'keep_flagged'])],
            'review_note' => ['nullable', 'string', 'max:1000'],
        ]);

        if ($data['action'] === 'clear_flag') {
            $attempt->update(['is_flagged' => false]);
        }

        QuizEvent::withoutGlobalScope('tenant')->create([
            'tenant_id' => $attempt->tenant_id,
            'attempt_id' => $attempt->id,
            'student_id' => $attempt->student_id,
            'event_type' => 'anti_cheat.reviewed',
            'payload_json' => [
                'action' => $data['action'],
                'review_note' => $data['review_note'] ?? null,
                'reviewed_by' => Auth::id(),
                'reviewed_by_name' => Auth::user()?->name,
            ],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return back()->with('success', 'Anti-cheat review saved.');
    }
}
