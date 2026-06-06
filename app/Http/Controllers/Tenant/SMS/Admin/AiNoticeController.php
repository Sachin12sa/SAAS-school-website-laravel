<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiGeneratedDraft;
use App\Models\NoticeBoardMessageModel;
use App\Models\NoticeBoardModel;
use App\Services\AI\AIFeatures;
use App\Services\AI\AIService;
use App\Services\AI\Prompts\NoticePrompt;
use App\Services\NoticeBoardNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * AI Notice Generator controller.
 *
 * Flow:
 *   1. GET  ai-generate         → create()   — show form + any pending draft
 *   2. POST ai-generate         → generate() — call AIService, redirect back
 *   3. POST ai-generate/{draft}/approve → approve() — create notice + mark draft published
 *   4. POST ai-generate/{draft}/reject  → reject()  — expire draft + show clean form
 *
 * Middleware on routes: check_feature:ai_notice_generator, ai.consent
 */
class AiNoticeController extends Controller
{
    public function __construct(
        private readonly AIService $aiService,
        private readonly NoticeBoardNotificationService $notifService,
    ) {}

    // ── 1. Show form + pending draft ──────────────────────────────────────────

    public function create()
    {
        // Show the most recent pending draft for this user (if any).
        $draft = AiGeneratedDraft::where('tenant_id', tenant('id'))
            ->where('user_id', Auth::id())
            ->where('feature_key', AIFeatures::NOTICE_GENERATOR)
            ->whereIn('status', ['pending', 'generating'])
            ->latest()
            ->first();

        return view('tenant.sms.admin.communicate.noticeboard.ai-generate', compact('draft'));
    }

    // ── 2. Generate draft ─────────────────────────────────────────────────────

    public function generate(Request $request)
    {
        $request->validate([
            'description' => ['required', 'string', 'min:10', 'max:600'],
            'audience'    => ['nullable', 'array'],
            'audience.*'  => ['integer', 'in:1,2,3,4'],
        ]);

        // Expire any existing pending drafts for this user so the page stays clean.
        AiGeneratedDraft::where('tenant_id', tenant('id'))
            ->where('user_id', Auth::id())
            ->where('feature_key', AIFeatures::NOTICE_GENERATOR)
            ->whereIn('status', ['pending', 'generating'])
            ->update(['status' => 'expired']);

        $audienceMap    = [1 => 'Admin', 2 => 'Employee', 3 => 'Student', 4 => 'Parent'];
        $audienceIds    = $request->input('audience', []);
        $audienceLabels = array_map(fn ($id) => $audienceMap[$id] ?? $id, $audienceIds);

        ['response' => $response] = $this->aiService->generateAndSaveDraft(
            featureKey:    AIFeatures::NOTICE_GENERATOR,
            prompt:        new NoticePrompt(),
            context:       [
                'description' => $request->description,
                'audience'    => $audienceLabels,
            ],
            draftType:     'notice',
            title:         'AI Notice Draft — ' . now()->format('d M Y'),
            promptContext: [
                'description' => $request->description,
                'audience'    => $audienceIds,
            ],
            userId: Auth::id(),
        );

        if (! $response->success) {
            return back()
                ->withInput()
                ->with('error', 'AI generation failed: ' . $response->error);
        }

        return redirect()
            ->route('admin.communicate.notice_board.ai.create')
            ->with('ai_success', 'Draft generated! Review, edit if needed, then publish.');
    }

    // ── 3. Approve — create real notice ───────────────────────────────────────

    public function approve(Request $request, AiGeneratedDraft $draft)
    {
        // Ownership + state guards.
        abort_unless((string) $draft->tenant_id === (string) tenant('id'), 403);
        abort_unless($draft->isPending(), 422, 'This draft is no longer pending.');

        $validated = $request->validate([
            'title'        => ['required', 'string', 'max:200'],
            'notice_date'  => ['required', 'date'],
            'publish_date' => ['required', 'date'],
            'message'      => ['required', 'string', 'min:10'],
            'message_to'   => ['nullable', 'array'],
            'message_to.*' => ['integer', 'in:1,2,3,4'],
        ]);

        // Create the notice.
        $notice = NoticeBoardModel::create([
            'tenant_id'    => tenant('id'),
            'title'        => $validated['title'],
            'notice_date'  => $validated['notice_date'],
            'publish_date' => $validated['publish_date'],
            'message'      => $validated['message'],
            'created_by'   => Auth::id(),
        ]);

        // Assign recipients.
        $messageToInts = [];
        foreach ($validated['message_to'] ?? [] as $messageTo) {
            NoticeBoardMessageModel::create([
                'notice_board_id' => $notice->id,
                'message_to'      => (int) $messageTo,
            ]);
            $messageToInts[] = (int) $messageTo;
        }

        // ── Dispatch bell notification to admin + staff ───────────────────────
        $this->notifService->dispatch($notice, $messageToInts);

        // Mark draft published — no event needed; creation was synchronous.
        $draft->update([
            'status'      => 'published',
            'approved_by' => Auth::id(),
            'approved_at' => now(),
        ]);

        return redirect()
            ->route('admin.communicate.notice_board')
            ->with('success', '✓ AI-generated notice published successfully.');
    }

    // ── 4. Reject — discard draft ─────────────────────────────────────────────

    public function reject(AiGeneratedDraft $draft)
    {
        abort_unless((string) $draft->tenant_id === (string) tenant('id'), 403);

        $draft->update(['status' => 'rejected']);

        return redirect()
            ->route('admin.communicate.notice_board.ai.create')
            ->with('info', 'Draft discarded. Generate a new one whenever you are ready.');
    }
}
