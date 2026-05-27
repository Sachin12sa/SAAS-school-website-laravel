<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiGeneratedDraft;
use App\Services\AI\AIFeatures;
use App\Services\AI\AIService;
use App\Services\AI\Prompts\SmsPrompt;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * AI SMS Generator controller.
 *
 * Flow:
 *   1. GET  ai-sms/create              → create()   — show form + any pending draft
 *   2. POST ai-sms/generate            → generate() — call AIService, redirect back
 *   3. POST ai-sms/{draft}/approve     → approve()  — mark draft published
 *   4. POST ai-sms/{draft}/reject      → reject()   — expire draft + show clean form
 *
 * Middleware on routes: check_feature:ai_sms, ai.consent
 */
class AiSmsController extends Controller
{
    public function __construct(
        private readonly AIService $aiService,
    ) {}

    // ── 1. Show form + pending draft ──────────────────────────────────────────

    public function create()
    {
        $draft = AiGeneratedDraft::where('tenant_id', tenant('id'))
            ->where('user_id', Auth::id())
            ->where('feature_key', AIFeatures::SMS_GENERATOR)
            ->whereIn('status', ['pending', 'generating'])
            ->latest()
            ->first();

        return view('tenant.sms.admin.communicate.sms.ai-generate', compact('draft'));
    }

    // ── 2. Generate draft ─────────────────────────────────────────────────────

    public function generate(Request $request)
    {
        $request->validate([
            'description' => ['required', 'string', 'min:10', 'max:500'],
            'audience'    => ['nullable', 'array'],
            'audience.*'  => ['string', 'in:Employee,Student,Parent'],
        ]);

        // Expire any existing pending drafts for this user so the page stays clean.
        AiGeneratedDraft::where('tenant_id', tenant('id'))
            ->where('user_id', Auth::id())
            ->where('feature_key', AIFeatures::SMS_GENERATOR)
            ->whereIn('status', ['pending', 'generating'])
            ->update(['status' => 'expired']);

        $audienceLabels = $request->input('audience', ['Employee', 'Student', 'Parent']);

        ['response' => $response] = $this->aiService->generateAndSaveDraft(
            featureKey:    AIFeatures::SMS_GENERATOR,
            prompt:        new SmsPrompt(),
            context:       [
                'description' => $request->description,
                'audience'    => $audienceLabels,
            ],
            draftType:     'sms',
            title:         'AI SMS Draft — ' . now()->format('d M Y'),
            promptContext: [
                'description' => $request->description,
                'audience'    => $audienceLabels,
            ],
            userId: Auth::id(),
        );

        if (! $response->success) {
            return back()
                ->withInput()
                ->with('error', 'AI generation failed: ' . $response->error);
        }

        return redirect()
            ->route('admin.communicate.sms.ai.create')
            ->with('ai_success', 'Draft generated! Review and edit if needed, then approve.');
    }

    // ── 3. Approve — mark draft published ────────────────────────────────────

    public function approve(Request $request, AiGeneratedDraft $draft)
    {
        abort_unless((string) $draft->tenant_id === (string) tenant('id'), 403);
        abort_unless($draft->isPending(), 422, 'This draft is no longer pending.');

        $validated = $request->validate([
            'message' => ['required', 'string', 'min:1', 'max:612'],
        ]);

        $draft->update([
            'generated_content' => $validated['message'],
            'status'            => 'published',
            'approved_by'       => Auth::id(),
            'approved_at'       => now(),
        ]);

        // Redirect to the bulk SMS compose page with the approved message pre-filled.
        return redirect()
            ->route('admin.communicate.send_sms')
            ->with('ai_sms_draft', $validated['message'])
            ->with('success', 'AI draft approved — message loaded below. Select recipients and send.');
    }

    // ── 4. Reject — discard draft ─────────────────────────────────────────────

    public function reject(AiGeneratedDraft $draft)
    {
        abort_unless((string) $draft->tenant_id === (string) tenant('id'), 403);

        $draft->update(['status' => 'rejected']);

        return redirect()
            ->route('admin.communicate.sms.ai.create')
            ->with('info', 'Draft discarded. Generate a new one whenever you are ready.');
    }
}
