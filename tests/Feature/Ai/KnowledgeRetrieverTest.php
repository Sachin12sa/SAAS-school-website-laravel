<?php

namespace Tests\Feature\Ai;

use App\Models\AiKnowledgeEntry;
use App\Models\Tenant;
use App\Services\AI\KnowledgeRetriever;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * (c) Semantic-lite RAG: KnowledgeRetriever ranks KB entries by relevance
 * (TF-IDF-style) instead of the old ≥60% title keyword overlap.
 */
class KnowledgeRetrieverTest extends TestCase
{
    use RefreshDatabase;
    use CreatesTenants;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = $this->createTenant('alpha');
        tenancy()->initialize($this->tenant);

        $this->kb('Scholarship Applications', 'Students may apply for merit scholarships before the deadline each term.');
        $this->kb('Fee Payment Policy', 'School fees are due on the seventh of every month and may be paid online.');
        $this->kb('Library Rules', 'Borrowed books must be returned within fourteen days to avoid a fine.');
    }

    protected function tearDown(): void
    {
        $this->tearDownTenancy();
        parent::tearDown();
    }

    private function kb(string $title, string $content): void
    {
        AiKnowledgeEntry::create([
            'title'     => $title,
            'content'   => $content,
            'category'  => 'general',
            'is_active' => true,
        ]);
    }

    private function retriever(): KnowledgeRetriever
    {
        return new KnowledgeRetriever();
    }

    public function test_best_match_returns_the_relevant_entry(): void
    {
        $entry = $this->retriever()->bestMatch('How do I apply for a scholarship?');

        $this->assertNotNull($entry);
        $this->assertSame('Scholarship Applications', $entry->title);
    }

    public function test_best_match_returns_null_for_an_unrelated_query(): void
    {
        $this->assertNull($this->retriever()->bestMatch('quantum teleportation flux capacitor'));
    }

    public function test_top_k_ranks_the_relevant_entry_first_and_respects_the_limit(): void
    {
        $top = $this->retriever()->topK('when must library books be returned', 2);

        $this->assertLessThanOrEqual(2, $top->count());
        $this->assertSame('Library Rules', $top->first()->title);
    }

    public function test_top_k_is_empty_when_nothing_matches(): void
    {
        $this->assertTrue($this->retriever()->topK('zzz nonexistent term')->isEmpty());
    }
}
