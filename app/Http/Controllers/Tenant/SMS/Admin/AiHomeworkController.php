<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiGeneratedDraft;
use App\Services\AI\AIFeatures;
use App\Services\AI\AIService;
use App\Services\AI\Prompts\HomeworkPrompt;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * AI Homework Generator controller.
 *
 * Flow:
 *   1. GET  ai-homework/create              → create()   — show form + any pending draft
 *   2. POST ai-homework/generate            → generate() — call AIService, redirect back
 *   3. POST ai-homework/{draft}/approve     → approve()  — mark draft published
 *   4. POST ai-homework/{draft}/reject      → reject()   — expire draft + show clean form
 *
 * Middleware on routes: check_feature:ai_homework, ai.consent
 */
class AiHomeworkController extends Controller
{
    public function __construct(
        private readonly AIService $aiService,
    ) {}

    // ── 1. Show form + pending draft ──────────────────────────────────────────

    public function create()
    {
        $draft = AiGeneratedDraft::where('tenant_id', tenant('id'))
            ->where('user_id', Auth::id())
            ->where('feature_key', AIFeatures::HOMEWORK_GENERATOR)
            ->whereIn('status', ['pending', 'generating'])
            ->latest()
            ->first();

        return view('tenant.sms.admin.academics.homework.ai-generate', compact('draft'));
    }

    // ── 2. Generate draft ─────────────────────────────────────────────────────

    public function generate(Request $request)
    {
        $request->validate([
            'subject' => ['required', 'string', 'max:100'],
            'grade'   => ['required', 'string', 'max:50'],
            'topic'   => ['required', 'string', 'min:10', 'max:300'],
            'days'    => ['required', 'integer', 'min:1', 'max:30'],
        ]);

        // Expire any existing pending drafts for this user so the page stays clean.
        AiGeneratedDraft::where('tenant_id', tenant('id'))
            ->where('user_id', Auth::id())
            ->where('feature_key', AIFeatures::HOMEWORK_GENERATOR)
            ->whereIn('status', ['pending', 'generating'])
            ->update(['status' => 'expired']);

        ['response' => $response] = $this->aiService->generateAndSaveDraft(
            featureKey:    AIFeatures::HOMEWORK_GENERATOR,
            prompt:        new HomeworkPrompt(),
            context:       [
                'subject' => $request->subject,
                'grade'   => $request->grade,
                'topic'   => $request->topic,
                'days'    => $request->days,
            ],
            draftType:     'homework',
            title:         'AI Homework Draft — ' . $request->subject . ' — ' . now()->format('d M Y'),
            promptContext: [
                'subject' => $request->subject,
                'grade'   => $request->grade,
                'topic'   => $request->topic,
                'days'    => $request->days,
            ],
            userId: Auth::id(),
        );

        if (! $response->success) {
            return back()
                ->withInput()
                ->with('error', 'AI generation failed: ' . $response->error);
        }

        return redirect()
            ->route('admin.homework.ai.create')
            ->with('ai_success', 'Homework draft generated! Review and edit if needed, then approve.');
    }

    // ── 3. Approve — mark draft published ────────────────────────────────────

    public function approve(Request $request, AiGeneratedDraft $draft)
    {
        abort_unless((string) $draft->tenant_id === (string) tenant('id'), 403);
        abort_unless($draft->isPending(), 422, 'This draft is no longer pending.');

        $validated = $request->validate([
            'content' => ['required', 'string', 'min:10'],
        ]);

        $draft->update([
            'generated_content' => $validated['content'],
            'status'            => 'published',
            'approved_by'       => Auth::id(),
            'approved_at'       => now(),
        ]);

        // Redirect to the homework add page with the AI content pre-filled.
        return redirect()
            ->to(url('admin/homework/homework/add'))
            ->with('ai_homework_content', $validated['content'])
            ->with('success', 'AI draft approved — content loaded into the form. Fill in the class, subject, and dates, then save.');
    }

    // ── 4. Reject — discard draft ─────────────────────────────────────────────

    public function reject(AiGeneratedDraft $draft)
    {
        abort_unless((string) $draft->tenant_id === (string) tenant('id'), 403);

        $draft->update(['status' => 'rejected']);

        return redirect()
            ->route('admin.homework.ai.create')
            ->with('info', 'Draft discarded. Generate a new one whenever you are ready.');
    }
}
