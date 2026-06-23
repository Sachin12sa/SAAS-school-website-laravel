<?php

namespace App\Services\AI;

use App\Models\AiKnowledgeEntry;
use Illuminate\Support\Collection;

/**
 * Retrieval over a tenant's AI knowledge base (RAG).
 *
 * Two ranking strategies, chosen automatically per query:
 *
 *   1. SEMANTIC (preferred) — when the corpus has Gemini embeddings and the query
 *      can be embedded, entries are ranked by cosine similarity, so meaning
 *      matches even when wording differs ("how much is tuition" ↔ "fee policy").
 *   2. TF-IDF (fallback) — dependency-free, MariaDB/MySQL-safe scoring in PHP:
 *      distinctive terms outweigh common ones, title hits ×2, body counts too.
 *      Used whenever embeddings are unavailable (no key, not backfilled, API
 *      down) so search/KB answers never break.
 *
 *   - topK()      → the most relevant entries to inject into the bot's context.
 *   - bestMatch() → the single entry confident enough to answer directly (the
 *                   free KB fast-path), gated by coverage (TF-IDF) or a cosine
 *                   threshold (semantic).
 *
 * Corpus + IDF are computed once per instance, and a query embedding is computed
 * at most once per query (memoized) — so bestMatch()+topK() in the same request
 * share it. Resolve via the container (bound `scoped`) to share across callers in
 * a request. All reads are tenant-scoped via AiKnowledgeEntry's HasTenantScope.
 */
class KnowledgeRetriever
{
    private EmbeddingService $embeddings;

    /** @var array<string, ?array> query => embedding vector (memoized per instance) */
    private array $queryVectors = [];

    /** Whether any loaded entry carries an embedding (gates the semantic path). */
    private bool $corpusHasEmbeddings = false;

    public function __construct(?EmbeddingService $embeddings = null)
    {
        $this->embeddings = $embeddings ?? app(EmbeddingService::class);
    }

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
        $query = trim($query);
        if ($query === '') {
            return collect();
        }

        $this->load();

        // Preferred: semantic ranking by cosine similarity.
        $semantic = $this->semanticRank($query);
        if ($semantic !== null) {
            return collect($semantic)
                ->take(max(1, $k))
                ->map(fn ($r) => $r['entry'])
                ->values();
        }

        // Fallback: TF-IDF.
        $terms = $this->tokenize($query);
        if (empty($terms)) {
            return collect();
        }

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
        $query = trim($query);
        if ($query === '') {
            return null;
        }

        $this->load();

        // Preferred: semantic — accept the top entry only if cosine clears the bar.
        $semantic = $this->semanticRank($query);
        if ($semantic !== null) {
            $top = $semantic[0] ?? null;
            $threshold = (float) config('services.gemini.embedding_match_threshold', 0.75);

            return ($top && $top['sim'] >= $threshold) ? $top['entry'] : null;
        }

        // Fallback: TF-IDF coverage gate.
        $terms = $this->tokenize($query);
        if (empty($terms)) {
            return null;
        }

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
            $entries = AiKnowledgeEntry::active()->get(['id', 'title', 'category', 'content', 'embedding']);
        } catch (\Throwable) {
            $entries = collect();
        }

        $df = [];
        foreach ($entries as $entry) {
            $title  = $this->tokenize((string) $entry->title);
            $body   = $this->tokenize((string) $entry->content);
            $tokens = array_values(array_unique([...$title, ...$body]));

            $embedding = $entry->hasEmbedding() ? $entry->embedding : null;
            if ($embedding !== null) {
                $this->corpusHasEmbeddings = true;
            }

            $this->docs[] = [
                'entry'     => $entry,
                'title'     => array_flip($title),
                'tokens'    => array_flip($tokens),
                'embedding' => $embedding,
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

    /**
     * Rank entries that have embeddings by cosine similarity to the query, high → low.
     * Returns null (→ caller uses TF-IDF) when the semantic path is unavailable:
     * no embeddings in the corpus, embeddings disabled, or the query can't be embedded.
     *
     * @return array<int, array{entry: AiKnowledgeEntry, sim: float}>|null
     */
    private function semanticRank(string $query): ?array
    {
        if (! $this->corpusHasEmbeddings || ! $this->embeddings->enabled()) {
            return null;
        }

        $queryVector = $this->embedQuery($query);
        if ($queryVector === null) {
            return null;
        }

        $ranked = [];
        foreach ($this->docs as $doc) {
            if (! is_array($doc['embedding'])) {
                continue; // entry not yet backfilled — excluded from semantic ranking
            }
            $ranked[] = [
                'entry' => $doc['entry'],
                'sim'   => EmbeddingService::cosine($queryVector, $doc['embedding']),
            ];
        }

        usort($ranked, fn ($a, $b) => $b['sim'] <=> $a['sim']);

        return $ranked;
    }

    /** Embed the query at most once per instance (shared by topK + bestMatch). */
    private function embedQuery(string $query): ?array
    {
        if (! array_key_exists($query, $this->queryVectors)) {
            $this->queryVectors[$query] = $this->embeddings->embed($query);
        }

        return $this->queryVectors[$query];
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
