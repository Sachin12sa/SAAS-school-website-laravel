<?php

namespace App\Services\AI;

use App\Models\AiKnowledgeEntry;
use Illuminate\Support\Collection;

/**
 * Semantic-lite retrieval over a tenant's AI knowledge base (Phase 6 RAG).
 *
 * Dependency-free and MariaDB/MySQL-safe: it ranks KB entries with a TF-IDF-style
 * score computed in PHP over the (small) per-tenant corpus — so distinctive terms
 * (e.g. "scholarship") outweigh common ones, title hits are boosted, and the
 * entry body counts, not just the title. This replaces the old ≥60% title
 * keyword-overlap match.
 *
 *   - topK()      → the most relevant entries to inject into the bot's context.
 *   - bestMatch() → the single entry confident enough to answer directly (the
 *                   free KB fast-path), gated by query coverage.
 *
 * Corpus + IDF are computed once per instance (resolve via the container per
 * request). All reads are tenant-scoped via AiKnowledgeEntry's HasTenantScope.
 */
class KnowledgeRetriever
{
    private const STOP_WORDS = [
        'what', 'whats', 'is', 'the', 'a', 'an', 'how', 'when', 'where', 'who',
        'why', 'does', 'do', 'are', 'can', 'i', 'my', 'our', 'your', 'in', 'of',
        'for', 'to', 'and', 'or', 'about', 'tell', 'me', 'us', 'please', 'give',
        'show', 'any', 'there', 'their', 'this', 'that', 'it', 'its', 'be', 'was',
        'were', 'will', 'would', 'could', 'should', 'have', 'has', 'had', 'not',
        'from', 'at', 'by', 'with', 'on', 'which', 'all', 'get', 'much',
    ];

    /** @var array<int, array{entry: AiKnowledgeEntry, title: array<string,int>, tokens: array<string,int>}> */
    private array $docs = [];
    /** @var array<string, float> term => idf weight */
    private array $idf = [];
    private bool $loaded = false;

    /** Top-K entries relevant to the query, ranked high → low. */
    public function topK(string $query, int $k = 3): Collection
    {
        $terms = $this->tokenize($query);
        if (empty($terms)) {
            return collect();
        }

        $this->load();

        return collect($this->docs)
            ->map(fn ($doc) => ['entry' => $doc['entry'], 'score' => $this->score($terms, $doc)])
            ->filter(fn ($r) => $r['score'] > 0)
            ->sortByDesc('score')
            ->take(max(1, $k))
            ->map(fn ($r) => $r['entry'])
            ->values();
    }

    /**
     * The single best entry IF it confidently covers the query — used for the
     * free KB fast-path. Coverage = matched idf mass / total query idf mass.
     */
    public function bestMatch(string $query, float $minCoverage = 0.6): ?AiKnowledgeEntry
    {
        $terms = $this->tokenize($query);
        if (empty($terms)) {
            return null;
        }

        $this->load();

        $best = null;
        $bestScore = 0.0;
        foreach ($this->docs as $doc) {
            $s = $this->score($terms, $doc);
            if ($s > $bestScore) {
                $bestScore = $s;
                $best = $doc['entry'];
            }
        }

        if (! $best) {
            return null;
        }

        $mass = 0.0;
        foreach ($terms as $t) {
            $mass += $this->idf[$t] ?? 1.0;
        }

        // Title boost can inflate the score above the plain query mass, so cap at 1.
        $coverage = $mass > 0 ? min(1.0, $bestScore / $mass) : 0.0;

        return $coverage >= $minCoverage ? $best : null;
    }

    // ── Internals ───────────────────────────────────────────────────────────────

    private function load(): void
    {
        if ($this->loaded) {
            return;
        }
        $this->loaded = true;

        try {
            $entries = AiKnowledgeEntry::active()->get(['id', 'title', 'category', 'content']);
        } catch (\Throwable) {
            $entries = collect();
        }

        $df = [];
        foreach ($entries as $entry) {
            $title  = $this->tokenize((string) $entry->title);
            $body   = $this->tokenize((string) $entry->content);
            $tokens = array_values(array_unique([...$title, ...$body]));

            $this->docs[] = [
                'entry'  => $entry,
                'title'  => array_flip($title),
                'tokens' => array_flip($tokens),
            ];

            foreach ($tokens as $t) {
                $df[$t] = ($df[$t] ?? 0) + 1;
            }
        }

        $n = max(1, count($this->docs));
        foreach ($df as $term => $count) {
            $this->idf[$term] = log(($n + 1) / ($count + 1)) + 1; // smoothed idf
        }
    }

    /** idf-weighted score of the query against one document; title hits ×2. */
    private function score(array $terms, array $doc): float
    {
        $score = 0.0;
        foreach ($terms as $t) {
            if (! isset($doc['tokens'][$t])) {
                continue;
            }
            $weight = $this->idf[$t] ?? 1.0;
            if (isset($doc['title'][$t])) {
                $weight *= 2.0;
            }
            $score += $weight;
        }

        return $score;
    }

    /** Lowercase significant words: strip punctuation, drop stop words + short tokens, dedupe. */
    private function tokenize(string $text): array
    {
        $text  = strtolower(preg_replace('/[^a-z0-9\s]/i', ' ', $text));
        $words = preg_split('/\s+/', $text, -1, PREG_SPLIT_NO_EMPTY);

        $words = array_filter(
            $words,
            fn ($w) => strlen($w) > 2 && ! in_array($w, self::STOP_WORDS, true)
        );

        return array_values(array_unique($words));
    }
}
