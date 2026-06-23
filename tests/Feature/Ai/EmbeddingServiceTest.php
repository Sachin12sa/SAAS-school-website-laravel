<?php

namespace Tests\Feature\Ai;

use App\Models\AiKnowledgeEntry;
use App\Models\Tenant;
use App\Services\AI\EmbeddingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * EmbeddingService: the Gemini embeddings client behind semantic KB search.
 *
 * Contract under test: it returns a vector on success, and null on EVERY failure
 * path (disabled / HTTP error) — never throwing — so callers fall back cleanly.
 */
class EmbeddingServiceTest extends TestCase
{
    use RefreshDatabase;
    use CreatesTenants;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = $this->createTenant('alpha');
        tenancy()->initialize($this->tenant);
    }

    protected function tearDown(): void
    {
        $this->tearDownTenancy();
        parent::tearDown();
    }

    private function service(): EmbeddingService
    {
        return app(EmbeddingService::class);
    }

    private function fakeEmbedding(array $values): void
    {
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response(['embedding' => ['values' => $values]], 200),
        ]);
    }

    public function test_embed_returns_a_vector_on_success(): void
    {
        config(['services.gemini.key' => 'test-key']);
        $this->fakeEmbedding([0.1, -0.2, 0.3]);

        $vector = $this->service()->embed('How much are the school fees?');

        $this->assertSame([0.1, -0.2, 0.3], $vector);

        // Outbound call hit the native embedContent endpoint with the text + key.
        Http::assertSent(function ($request) {
            return str_contains($request->url(), ':embedContent')
                && str_contains($request->url(), 'key=test-key')
                && ($request->data()['content']['parts'][0]['text'] ?? null) === 'How much are the school fees?';
        });
    }

    public function test_embed_returns_null_and_makes_no_call_when_disabled(): void
    {
        config(['services.gemini.key' => null]);
        Http::fake();

        $this->assertNull($this->service()->embed('anything'));
        Http::assertNothingSent();
    }

    public function test_embed_returns_null_on_http_error(): void
    {
        config(['services.gemini.key' => 'test-key']);
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response(['error' => ['message' => 'quota']], 429)]);

        $this->assertNull($this->service()->embed('anything'));
    }

    public function test_embed_returns_null_for_blank_text(): void
    {
        config(['services.gemini.key' => 'test-key']);
        Http::fake();

        $this->assertNull($this->service()->embed('   '));
        Http::assertNothingSent();
    }

    public function test_embed_entry_persists_the_vector(): void
    {
        config(['services.gemini.key' => 'test-key', 'services.gemini.embedding_model' => 'text-embedding-004']);
        $this->fakeEmbedding([0.5, 0.5]);

        $entry = AiKnowledgeEntry::create([
            'title'     => 'Fee Policy',
            'content'   => 'Fees are due monthly.',
            'category'  => 'fees',
            'is_active' => true,
        ]);

        $this->assertTrue($this->service()->embedEntry($entry));

        $fresh = $entry->fresh();
        $this->assertSame([0.5, 0.5], $fresh->embedding);
        $this->assertSame('text-embedding-004', $fresh->embedding_model);
        $this->assertNotNull($fresh->embedded_at);
        $this->assertTrue($fresh->hasEmbedding());
    }

    public function test_cosine_similarity(): void
    {
        // identical direction → 1, orthogonal → 0, opposite → -1
        $this->assertEqualsWithDelta(1.0, EmbeddingService::cosine([1, 2, 3], [1, 2, 3]), 1e-9);
        $this->assertEqualsWithDelta(0.0, EmbeddingService::cosine([1, 0], [0, 1]), 1e-9);
        $this->assertEqualsWithDelta(-1.0, EmbeddingService::cosine([1, 1], [-1, -1]), 1e-9);
        // empty / zero vectors are safe (no divide-by-zero)
        $this->assertSame(0.0, EmbeddingService::cosine([], [1, 2]));
        $this->assertSame(0.0, EmbeddingService::cosine([0, 0], [1, 2]));
    }
}
