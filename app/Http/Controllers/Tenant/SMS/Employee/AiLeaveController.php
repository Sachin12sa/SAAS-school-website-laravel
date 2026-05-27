<?php

namespace App\Http\Controllers\Tenant\SMS\Employee;

use App\Http\Controllers\Controller;
use App\Models\AiGeneratedDraft;
use App\Models\StaffLeaveCategory;
use App\Services\AI\AIFeatures;
use App\Services\AI\AIService;
use App\Services\AI\Prompts\LeaveApplicationPrompt;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * AI Leave Application Draft generator — available to all staff.
 *
 * Flow:
 *   1. GET  employee/leaves/ai-draft              → create()   — form + any pending draft
 *   2. POST employee/leaves/ai-draft              → generate() — call AIService, redirect back
 *   3. POST employee/leaves/ai-draft/{draft}/approve → approve() — pre-fill leave form
 *   4. POST employee/leaves/ai-draft/{draft}/reject  → reject()  — discard draft
 *
 * Middleware on routes: check_feature:ai_leave_application, ai.consent
 */
class AiLeaveController extends Controller
{
    public function __construct(
        private readonly AIService $aiService,
    ) {}

    // ── 1. Show form + pending draft ──────────────────────────────────────────

    public function create()
    {
        $draft = AiGeneratedDraft::where('tenant_id', tenant('id'))
            ->where('user_id', Auth::id())
            ->where('feature_key', AIFeatures::LEAVE_APPLICATION)
            ->whereIn('status', ['pending', 'generating'])
            ->latest()
            ->first();

        // Pass leave categories so the dropdown shows real options
        $categories = StaffLeaveCategory::where('status', true)
            ->orderBy('name')
            ->get(['id', 'name', 'days']);

        return view('tenant.sms.employee.leaves.ai-generate', compact('draft', 'categories'));
    }

    // ── 2. Generate draft ─────────────────────────────────────────────────────

    public function generate(Request $request)
    {
        $request->validate([
            'leave_type'  => ['required', 'string', 'max:100'],
            'days'        => ['required', 'integer', 'min:1', 'max:90'],
            'reason_hint' => ['required', 'string', 'min:5', 'max:300'],
            'tone'        => ['required', 'in:formal,sincere,compassionate'],
        ]);

        // Expire any existing pending drafts for this user
        AiGeneratedDraft::where('tenant_id', tenant('id'))
            ->where('user_id', Auth::id())
            ->where('feature_key', AIFeatures::LEAVE_APPLICATION)
            ->whereIn('status', ['pending', 'generating'])
            ->update(['status' => 'expired']);

        ['response' => $response] = $this->aiService->generateAndSaveDraft(
            featureKey:    AIFeatures::LEAVE_APPLICATION,
            prompt:        new LeaveApplicationPrompt(),
            context:       [
                'leave_type'  => $request->leave_type,
                'days'        => $request->days,
                'reason_hint' => $request->reason_hint,
                'tone'        => $request->tone,
            ],
            draftType:     'leave_application',
            title:         'AI Leave Draft — ' . $request->leave_type . ' — ' . now()->format('d M Y'),
            promptContext: [
                'leave_type'  => $request->leave_type,
                'days'        => $request->days,
                'reason_hint' => $request->reason_hint,
                'tone'        => $request->tone,
            ],
            userId: Auth::id(),
        );

        if (! $response->success) {
            return back()
                ->withInput()
                ->with('error', 'AI generation failed: ' . $response->error);
        }

        return redirect()
            ->route('sms.employee.leaves.ai.create')
            ->with('ai_success', 'Leave reason drafted! Review it below, then approve to load it into your application.');
    }

    // ── 3. Approve — pre-fill the leave form ─────────────────────────────────

    public function approve(Request $request, AiGeneratedDraft $draft)
    {
        abort_unless((string) $draft->tenant_id === (string) tenant('id'), 403);
        abort_unless($draft->user_id === Auth::id(), 403);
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

        return redirect()
            ->route('sms.employee.leaves')
            ->with('ai_leave_reason', $validated['content'])
            ->with('success', 'AI draft approved — reason loaded into your application. Set the dates and submit.');
    }

    // ── 4. Reject — discard draft ─────────────────────────────────────────────

    public function reject(AiGeneratedDraft $draft)
    {
        abort_unless((string) $draft->tenant_id === (string) tenant('id'), 403);
        abort_unless($draft->user_id === Auth::id(), 403);

        $draft->update(['status' => 'rejected']);

        return redirect()
            ->route('sms.employee.leaves.ai.create')
            ->with('info', 'Draft discarded. Generate a new one whenever you are ready.');
    }
}
