<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiGeneratedDraft;
use App\Services\AI\AIFeatures;
use App\Services\AI\AIService;
use App\Services\AI\Prompts\ReportRemarkPrompt;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * AI Report Remarks Generator controller.
 *
 * Flow:
 *   1. GET  ai-report-remarks/create              → create()   — show form + any pending draft
 *   2. POST ai-report-remarks/generate            → generate() — call AIService, redirect back
 *   3. POST ai-report-remarks/{draft}/approve     → approve()  — mark draft published
 *   4. POST ai-report-remarks/{draft}/reject      → reject()   — expire draft + show clean form
 *
 * Middleware on routes: check_feature:ai_report_remarks, ai.consent
 */
class AiReportRemarkController extends Controller
{
    public function __construct(
        private readonly AIService $aiService,
    ) {}

    // ── 1. Show form + pending draft ──────────────────────────────────────────

    public function create()
    {
        $draft = AiGeneratedDraft::where('tenant_id', tenant('id'))
            ->where('user_id', Auth::id())
            ->where('feature_key', AIFeatures::REPORT_REMARKS)
            ->whereIn('status', ['pending', 'generating'])
            ->latest()
            ->first();

        return view('tenant.sms.admin.academics.report-remarks.ai-generate', compact('draft'));
    }

    // ── 2. Generate draft ─────────────────────────────────────────────────────

    public function generate(Request $request)
    {
        $request->validate([
            'grade'       => ['required', 'string', 'max:50'],
            'subject'     => ['required', 'string', 'max:100'],
            'performance' => ['required', 'string', 'in:excellent,good,average,poor'],
            'attendance'  => ['required', 'integer', 'min:0', 'max:100'],
            'notes'       => ['nullable', 'string', 'max:300'],
        ]);

        // Expire any existing pending drafts for this user so the page stays clean.
        AiGeneratedDraft::where('tenant_id', tenant('id'))
            ->where('user_id', Auth::id())
            ->where('feature_key', AIFeatures::REPORT_REMARKS)
            ->whereIn('status', ['pending', 'generating'])
            ->update(['status' => 'expired']);

        ['response' => $response] = $this->aiService->generateAndSaveDraft(
            featureKey:    AIFeatures::REPORT_REMARKS,
            prompt:        new ReportRemarkPrompt(),
            context:       [
                'grade'       => $request->grade,
                'subject'     => $request->subject,
                'performance' => $request->performance,
                'attendance'  => $request->attendance,
                'notes'       => $request->notes ?? 'None',
            ],
            draftType:     'report_remark',
            title:         'AI Report Remark — ' . $request->subject . ' Grade ' . $request->grade . ' — ' . now()->format('d M Y'),
            promptContext: [
                'grade'       => $request->grade,
                'subject'     => $request->subject,
                'performance' => $request->performance,
                'attendance'  => $request->attendance,
                'notes'       => $request->notes,
            ],
            userId: Auth::id(),
        );

        if (! $response->success) {
            return back()
                ->withInput()
                ->with('error', 'AI generation failed: ' . $response->error);
        }

        return redirect()
            ->route('admin.report_remarks.ai.create')
            ->with('ai_success', 'Remark generated! Review and edit if needed, then approve.');
    }

    // ── 3. Approve — mark draft published ────────────────────────────────────

    public function approve(Request $request, AiGeneratedDraft $draft)
    {
        abort_unless((string) $draft->tenant_id === (string) tenant('id'), 403);
        abort_unless($draft->isPending(), 422, 'This draft is no longer pending.');

        $validated = $request->validate([
            'remark' => ['required', 'string', 'min:10'],
        ]);

        $draft->update([
            'generated_content' => $validated['remark'],
            'status'            => 'published',
            'approved_by'       => Auth::id(),
            'approved_at'       => now(),
        ]);

        return redirect()
            ->route('admin.report_remarks.ai.create')
            ->with('success', 'Report remark approved and saved. Generate another or copy it to your report card.');
    }

    // ── 4. Reject — discard draft ─────────────────────────────────────────────

    public function reject(AiGeneratedDraft $draft)
    {
        abort_unless((string) $draft->tenant_id === (string) tenant('id'), 403);

        $draft->update(['status' => 'rejected']);

        return redirect()
            ->route('admin.report_remarks.ai.create')
            ->with('info', 'Draft discarded. Generate a new one whenever you are ready.');
    }
}
