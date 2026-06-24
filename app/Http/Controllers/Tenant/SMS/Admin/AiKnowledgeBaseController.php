<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiKnowledgeEntry;
use App\Models\SiteSetting;
use App\Services\AI\AIFeatures;
use App\Services\AI\AIService;
use App\Services\AI\EmbeddingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * AI Knowledge Base controller (Max plan).
 *
 * Schools populate their knowledge base with policies, rules, FAQs, and
 * procedures. The Q&A endpoint reads all active entries and answers admin
 * questions — no vector search needed at this scale.
 *
 * Routes:
 *   GET  admin/ai/knowledge-base            → index()  — list + add form
 *   POST admin/ai/knowledge-base            → store()  — create entry
 *   GET  admin/ai/knowledge-base/{id}/edit  → edit()   — edit form
 *   PUT  admin/ai/knowledge-base/{id}       → update() — save edits
 *   DEL  admin/ai/knowledge-base/{id}       → destroy() — delete
 *   POST admin/ai/knowledge-base/ask        → ask()    — Q&A endpoint (JSON)
 */
class AiKnowledgeBaseController extends Controller
{
    public function __construct(
        private readonly AIService $aiService,
        private readonly EmbeddingService $embeddings,
    ) {}

    // ── List + add form ───────────────────────────────────────────────────────

    public function index()
    {
        $entries    = AiKnowledgeEntry::where('tenant_id', tenant('id'))
            ->orderBy('category')
            ->orderBy('title')
            ->get();

        $categories = AiKnowledgeEntry::CATEGORIES;

        // Semantic-search status: is it available, and how many entries are indexed?
        $semanticEnabled = $this->embeddings->enabled();
        $embeddedCount   = $entries->filter->hasEmbedding()->count();

        return view('tenant.sms.admin.ai.knowledge-base', compact(
            'entries', 'categories', 'semanticEnabled', 'embeddedCount'
        ));
    }

    // ── Backfill embeddings (semantic search) ─────────────────────────────────

    /**
     * Index entries that have no embedding yet, so the AI can match questions by
     * meaning. New/edited entries are embedded automatically on save — this is the
     * one-click backfill for entries that pre-date the feature (no CLI needed).
     */
    public function reindex()
    {
        if (! $this->embeddings->enabled()) {
            return back()->with('error', 'Semantic search is unavailable — the AI embedding key is not configured.');
        }

        $entries = AiKnowledgeEntry::where('tenant_id', tenant('id'))
            ->whereNull('embedding')
            ->get();

        $done = 0;
        foreach ($entries as $entry) {
            if ($this->embeddings->embedEntry($entry)) {
                $done++;
            }
        }

        return back()->with(
            $done > 0 ? 'success' : 'info',
            $done > 0
                ? "Indexed {$done} " . \Illuminate\Support\Str::plural('entry', $done) . ' for semantic search.'
                : 'All entries are already indexed.'
        );
    }

    // ── Store new entry ───────────────────────────────────────────────────────

    public function store(Request $request)
    {
        $data = $request->validate([
            'title'    => ['required', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:100'],
            'content'  => ['required', 'string', 'max:5000'],
        ]);

        $entry = AiKnowledgeEntry::create([
            'tenant_id'  => tenant('id'),
            'title'      => $data['title'],
            'category'   => $data['category'] ?: null,
            'content'    => $data['content'],
            'is_active'  => true,
            'created_by' => Auth::id(),
        ]);

        // Best-effort: embed for semantic search (no-op if Gemini key is unset).
        $this->embeddings->embedEntry($entry);

        return redirect()
            ->route('admin.ai.knowledge-base')
            ->with('success', 'Knowledge entry added.');
    }

    // ── Edit form ─────────────────────────────────────────────────────────────

    public function edit(AiKnowledgeEntry $entry)
    {
        abort_unless($entry->tenant_id === tenant('id'), 404);

        $categories = AiKnowledgeEntry::CATEGORIES;

        return view('tenant.sms.admin.ai.knowledge-base-edit', compact('entry', 'categories'));
    }

    // ── Update entry ──────────────────────────────────────────────────────────

    public function update(Request $request, AiKnowledgeEntry $entry)
    {
        abort_unless($entry->tenant_id === tenant('id'), 404);

        $data = $request->validate([
            'title'     => ['required', 'string', 'max:255'],
            'category'  => ['nullable', 'string', 'max:100'],
            'content'   => ['required', 'string', 'max:5000'],
            'is_active' => ['boolean'],
        ]);

        // Re-embed when the text changed, or to backfill an entry that never got one.
        $needsEmbed = ! $entry->hasEmbedding()
            || $entry->title !== $data['title']
            || $entry->content !== $data['content'];

        $entry->update([
            'title'     => $data['title'],
            'category'  => $data['category'] ?: null,
            'content'   => $data['content'],
            'is_active' => (bool) ($data['is_active'] ?? true),
        ]);

        if ($needsEmbed) {
            $this->embeddings->embedEntry($entry);
        }

        return redirect()
            ->route('admin.ai.knowledge-base')
            ->with('success', 'Entry updated.');
    }

    // ── Delete entry ──────────────────────────────────────────────────────────

    public function destroy(AiKnowledgeEntry $entry)
    {
        abort_unless($entry->tenant_id === tenant('id'), 404);

        $entry->delete();

        return redirect()
            ->route('admin.ai.knowledge-base')
            ->with('success', 'Entry deleted.');
    }

    // ── Q&A endpoint (AJAX JSON) ──────────────────────────────────────────────

    public function ask(Request $request)
    {
        $request->validate([
            'question' => ['required', 'string', 'min:5', 'max:800'],
        ]);

        $question = trim($request->input('question'));

        // Load all active knowledge entries for this tenant.
        $entries = AiKnowledgeEntry::where('tenant_id', tenant('id'))
            ->where('is_active', true)
            ->orderBy('category')
            ->get();

        if ($entries->isEmpty()) {
            return response()->json([
                'success' => false,
                'error'   => 'No knowledge entries found. Add some policies or FAQs to the knowledge base first.',
            ], 422);
        }

        // Build context text from all active entries.
        $schoolName  = SiteSetting::get('school_name', 'the school');
        $knowledgeText = '';

        foreach ($entries as $entry) {
            $cat = $entry->category ? "[{$entry->category}] " : '';
            $knowledgeText .= "## {$cat}{$entry->title}\n{$entry->content}\n\n";
        }

        $messages = [
            [
                'role'    => 'system',
                'content' => <<<SYSTEM
                You are the AI Knowledge Base assistant for {$schoolName}.
                Answer questions strictly based on the school's knowledge base entries below.
                Be concise, direct, and cite which policy/rule applies.
                If the answer is not in the knowledge base, say: "I don't have that information in the knowledge base."
                Do not make up policies or rules not listed below.
                Plain text only — no markdown bold.

                KNOWLEDGE BASE:
                {$knowledgeText}
                SYSTEM,
            ],
            [
                'role'    => 'user',
                'content' => $question,
            ],
        ];

        $response = $this->aiService->chat(
            featureKey:  AIFeatures::KNOWLEDGE_BASE,
            messages:    $messages,
            maxTokens:   500,
            temperature: 0.3,  // low temp — factual answers only
            userId:      Auth::id(),
        );

        if (! $response->success) {
            return response()->json([
                'success' => false,
                'error'   => 'AI error: ' . $response->error,
            ], 500);
        }

        return response()->json([
            'success' => true,
            'answer'  => $response->content,
        ]);
    }
}
