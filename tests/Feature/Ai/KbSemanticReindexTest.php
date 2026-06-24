<?php

namespace Tests\Feature\Ai;

use App\Models\AiKnowledgeEntry;
use App\Models\SiteSetting;
use App\Models\Tenant;
use App\Models\TenantFeature;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * The KB admin "Index for semantic search" button: a non-technical school admin
 * can backfill embeddings for entries that pre-date the feature, with one click —
 * no `php artisan ai:embed-knowledge` required.
 */
class KbSemanticReindexTest extends TestCase
{
    use RefreshDatabase;
    use CreatesTenants;

    private Tenant $tenant;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = $this->createTenant('alpha');
        tenancy()->initialize($this->tenant);
        $this->admin = $this->createTenantUser($this->tenant, ['user_type' => 1]);

        // Pass the route gates: consent + the ai_knowledge_base feature.
        SiteSetting::set('ai_consent_given', 'true');
        TenantFeature::create([
            'tenant_id'  => $this->tenant->id,
            'feature'    => 'ai_knowledge_base',
            'expires_at' => null,
        ]);
        config(['services.gemini.key' => 'test-key']);
    }

    protected function tearDown(): void
    {
        $this->tearDownTenancy();
        parent::tearDown();
    }

    private function kb(string $title, ?array $embedding = null): AiKnowledgeEntry
    {
        return AiKnowledgeEntry::create([
            'title'     => $title,
            'content'   => "Body for {$title}.",
            'category'  => 'general',
            'is_active' => true,
            'embedding' => $embedding,
        ]);
    }

    public function test_reindex_backfills_only_entries_missing_an_embedding(): void
    {
        $this->kb('Old Policy');                 // no embedding → should be indexed
        $this->kb('Another Old One');            // no embedding → should be indexed
        $this->kb('Already Indexed', [0.1, 0.2]); // already has one → left as-is

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response(['embedding' => ['values' => [0.9, 0.9]]], 200),
        ]);

        tenancy()->end(); // let the HTTP request set up its own tenant context

        $this->actingAs($this->admin)
            ->post($this->tenantUrl($this->tenant, '/admin/ai/knowledge-base/reindex'))
            ->assertRedirect();

        // All three now have an embedding…
        $this->assertSame(3, DB::table('ai_knowledge_entries')
            ->where('tenant_id', $this->tenant->id)->whereNotNull('embedding')->count());

        // …but only the two missing ones were (re)embedded with the new vector.
        $this->assertSame(2, Http::recorded()->count());
    }

    public function test_reindex_is_a_noop_without_an_api_key(): void
    {
        config(['services.gemini.key' => null]);
        $this->kb('Unindexed');
        Http::fake();

        tenancy()->end();

        $this->actingAs($this->admin)
            ->post($this->tenantUrl($this->tenant, '/admin/ai/knowledge-base/reindex'))
            ->assertRedirect();

        $this->assertSame(0, DB::table('ai_knowledge_entries')
            ->where('tenant_id', $this->tenant->id)->whereNotNull('embedding')->count());
        Http::assertNothingSent();
    }
}
