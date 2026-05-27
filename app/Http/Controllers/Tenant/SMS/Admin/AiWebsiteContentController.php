<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiGeneratedDraft;
use App\Models\NewsPost;
use App\Services\AI\AIFeatures;
use App\Services\AI\AIService;
use App\Services\AI\Prompts\WebsiteContentPrompt;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;

/**
 * AI Website Content Generator controller.
 *
 * Generates school website content:
 *   - News articles, event descriptions, About Us copy, and general announcements.
 *
 * Flow:
 *   1. GET  ai-website-content                      → create()   — form + pending draft
 *   2. POST ai-website-content                      → generate() — call AIService, redirect
 *   3. POST ai-website-content/{draft}/publish      → publish()  — save as NewsPost (news_post type)
 *   4. POST ai-website-content/{draft}/reject       → reject()   — discard draft
 *
 * Middleware: check_feature:ai_website_content, ai.consent (set on route)
 */
class AiWebsiteContentController extends Controller
{
    public function __construct(
        private readonly AIService $aiService,
    ) {}

    // ── 1. Show form ──────────────────────────────────────────────────────────

    public function create()
    {
        $draft = AiGeneratedDraft::where('tenant_id', tenant('id'))
            ->where('user_id', Auth::id())
            ->where('feature_key', AIFeatures::WEBSITE_CONTENT)
            ->whereIn('status', ['pending', 'generating'])
            ->latest()
            ->first();

        // Parse title / body from draft if present.
        $draftTitle = '';
        $draftBody  = '';
        if ($draft) {
            [$draftTitle, $draftBody] = WebsiteContentPrompt::parseContent(
                $draft->generated_content ?? ''
            );
        }

        $typeLabels = WebsiteContentPrompt::typeLabels();

        return view('tenant.sms.admin.frontend.ai-generate', compact(
            'draft', 'draftTitle', 'draftBody', 'typeLabels'
        ));
    }

    // ── 2. Generate draft ─────────────────────────────────────────────────────

    public function generate(Request $request)
    {
        $validTypes = array_keys(WebsiteContentPrompt::typeLabels());

        $request->validate([
            'content_type' => ['required', 'string', 'in:' . implode(',', $validTypes)],
            'topic'        => ['required', 'string', 'min:10', 'max:500'],
            'key_points'   => ['nullable', 'string', 'max:800'],
        ]);

        // Expire any existing pending drafts for this user.
        AiGeneratedDraft::where('tenant_id', tenant('id'))
            ->where('user_id', Auth::id())
            ->where('feature_key', AIFeatures::WEBSITE_CONTENT)
            ->whereIn('status', ['pending', 'generating'])
            ->update(['status' => 'expired']);

        ['response' => $response] = $this->aiService->generateAndSaveDraft(
            featureKey:    AIFeatures::WEBSITE_CONTENT,
            prompt:        new WebsiteContentPrompt(),
            context:       [
                'content_type' => $request->content_type,
                'topic'        => $request->topic,
                'key_points'   => $request->key_points ?? '',
            ],
            draftType:     'website_content',
            title:         'AI Website Content — ' . now()->format('d M Y'),
            promptContext: [
                'content_type' => $request->content_type,
                'topic'        => $request->topic,
                'key_points'   => $request->key_points ?? '',
            ],
            userId: Auth::id(),
        );

        if (! $response->success) {
            return back()
                ->withInput()
                ->with('error', 'AI generation failed: ' . $response->error);
        }

        return redirect()
            ->route('admin.frontend.ai.website-content.create')
            ->with('ai_success', 'Draft generated! Review and edit before publishing.');
    }

    // ── 3. Publish — save as a NewsPost ───────────────────────────────────────

    public function publish(Request $request, AiGeneratedDraft $draft)
    {
        abort_unless((string) $draft->tenant_id === (string) tenant('id'), 403);
        abort_unless($draft->isPending(), 422, 'This draft is no longer pending.');

        $validated = $request->validate([
            'title'          => ['required', 'string', 'max:255'],
            'body'           => ['required', 'string', 'min:10'],
            'news_date'      => ['required', 'date'],
            'show_on_website'=> ['nullable', 'boolean'],
        ]);

        NewsPost::create([
            'tenant_id'      => tenant('id'),
            'author_id'      => Auth::id(),
            'title'          => $validated['title'],
            'slug'           => Str::slug($validated['title']) . '-' . time(),
            'body'           => $validated['body'],
            'status'         => 'published',
            'published_at'   => $validated['news_date'],
            'news_date'      => $validated['news_date'],
            'show_on_website'=> (bool) ($validated['show_on_website'] ?? true),
        ]);

        $draft->update([
            'status'      => 'published',
            'approved_by' => Auth::id(),
            'approved_at' => now(),
        ]);

        return redirect()
            ->route('admin.frontend.news.index')
            ->with('success', '✓ AI-generated news post published to your website.');
    }

    // ── 4. Reject — discard draft ─────────────────────────────────────────────

    public function reject(AiGeneratedDraft $draft)
    {
        abort_unless((string) $draft->tenant_id === (string) tenant('id'), 403);

        $draft->update(['status' => 'rejected']);

        return redirect()
            ->route('admin.frontend.ai.website-content.create')
            ->with('info', 'Draft discarded. Generate a new one whenever you are ready.');
    }
}
