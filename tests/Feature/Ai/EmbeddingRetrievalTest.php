<?php

namespace Tests\Feature\Ai;

use App\Models\AiKnowledgeEntry;
use App\Models\Tenant;
use App\Services\AI\KnowledgeRetriever;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * KnowledgeRetriever semantic path: when entries carry embeddings, ranking is by
 * cosine similarity to the query embedding (meaning, not keywords). Falls back to
 * TF-IDF — without even calling the embeddings API — when the corpus has no vectors.
 */
class EmbeddingRetrievalTest extends TestCase
{
    use RefreshDatabase;
    use CreatesTenants;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = $this->createTenant('alpha');
        tenancy()->initialize($this->tenant);
        config(['services.gemini.key' => 'test-key']);
    }

    protected function tearDown(): void
    {
        $this->tearDownTenancy();
        parent::tearDown();
    }

    private function kb(string $title, string $content, ?array $embedding = null): void
    {
        AiKnowledgeEntry::create([
            'title'     => $title,
            'content'   => $content,
            'category'  => 'general',
            'is_active' => true,
            'embedding' => $embedding,
        ]);
    }

    /** Fake the query embedding Gemini returns (entries are seeded with fixed vectors). */
    private function fakeQueryVector(array $values): void
    {
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response(['embedding' => ['values' => $values]], 200),
        ]);
    }

    public function test_ranks_by_cosine_similarity_not_keywords(): void
    {
        // Orthogonal unit vectors → similarity is decided purely by the query vector.
        $this->kb('Fee Policy', 'tuition charges', [1, 0, 0]);
        $this->kb('Library Rules', 'book returns', [0, 1, 0]);
        $this->kb('Sports Day', 'annual athletics', [0, 0, 1]);

        // Query vector nearest to the Fee Policy axis — even with no shared keywords.
        $this->fakeQueryVector([0.9, 0.1, 0.0]);

        $top = (new KnowledgeRetriever())->topK('what does it cost to enrol', 2);

        $this->assertSame('Fee Policy', $top->first()->title);
        $this->assertLessThanOrEqual(2, $top->count());
    }

    public function test_best_match_returns_entry_above_threshold(): void
    {
        $this->kb('Fee Policy', 'tuition charges', [1, 0, 0]);
        $this->kb('Library Rules', 'book returns', [0, 1, 0]);

        $this->fakeQueryVector([0.95, 0.05, 0.0]); // cosine to Fee Policy ≈ 0.998 ≥ 0.75

        $match = (new KnowledgeRetriever())->bestMatch('cost question');

        $this->assertNotNull($match);
        $this->assertSame('Fee Policy', $match->title);
    }

    public function test_best_match_is_null_when_top_similarity_is_below_threshold(): void
    {
        $this->kb('Fee Policy', 'tuition charges', [1, 0, 0]);
        $this->kb('Library Rules', 'book returns', [0, 1, 0]);

        // Equidistant-ish query: cosine to each axis ≈ 0.57 — below the 0.75 bar.
        $this->fakeQueryVector([0.4, 0.4, 0.4]);

        $this->assertNull((new KnowledgeRetriever())->bestMatch('something vague'));
    }

    public function test_falls_back_to_tfidf_without_calling_the_api_when_no_embeddings(): void
    {
        // No embeddings on any entry → semantic path is skipped before any HTTP call.
        $this->kb('Scholarship Applications', 'Students may apply for merit scholarships before the deadline.');
        $this->kb('Fee Payment Policy', 'School fees are due on the seventh of every month.');
        Http::fake(); // would record a call if one were made

        $match = (new KnowledgeRetriever())->bestMatch('How do I apply for a scholarship?');

        $this->assertNotNull($match);
        $this->assertSame('Scholarship Applications', $match->title);
        Http::assertNothingSent();
    }
}
