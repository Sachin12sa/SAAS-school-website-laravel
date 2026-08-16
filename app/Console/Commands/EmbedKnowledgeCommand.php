<?php

namespace App\Console\Commands;

use App\Models\AiKnowledgeEntry;
use App\Models\Tenant;
use App\Services\AI\EmbeddingService;
use Illuminate\Console\Command;

/**
 * Backfill Gemini embeddings for AI Knowledge Base entries (semantic search).
 *
 * Entries created/edited from now on are embedded automatically on save; this
 * command embeds entries that pre-date the feature (or that failed at save time).
 *
 *   php artisan ai:embed-knowledge                  # all tenants, missing only
 *   php artisan ai:embed-knowledge --tenant=01J...  # one tenant
 *   php artisan ai:embed-knowledge --force          # re-embed everything
 *   php artisan ai:embed-knowledge --sleep=200      # throttle (ms) for free-tier RPM
 *
 * Safe to re-run: without --force it skips entries that already have a vector.
 */
class EmbedKnowledgeCommand extends Command
{
    protected $signature = 'ai:embed-knowledge
                            {--tenant= : Run only for a specific tenant ID}
                            {--force : Re-embed entries that already have a vector}
                            {--sleep=0 : Milliseconds to pause between API calls (free-tier throttle)}';

    protected $description = 'Generate Gemini embeddings for AI Knowledge Base entries (enables semantic search).';

    public function handle(EmbeddingService $embeddings): int
    {
        if (! $embeddings->enabled()) {
            $this->error('Gemini API key is not configured (services.gemini.key). Nothing to do.');
            return self::FAILURE;
        }

        $tenants = Tenant::query()
            ->where('status', 'active')
            ->when($this->option('tenant'), fn ($q) => $q->where('id', $this->option('tenant')))
            ->get();

        if ($tenants->isEmpty()) {
            $this->info('No active tenants found.');
            return self::SUCCESS;
        }

        $force = (bool) $this->option('force');
        $sleep = max(0, (int) $this->option('sleep')) * 1000; // ms → µs
        $done  = 0;
        $failed = 0;

        foreach ($tenants as $tenant) {
            tenancy()->initialize($tenant);

            try {
                $query = AiKnowledgeEntry::query();
                if (! $force) {
                    $query->whereNull('embedding');
                }
                $entries = $query->get();

                if ($entries->isEmpty()) {
                    $this->line("  [{$tenant->id}] {$tenant->name}: nothing to embed.");
                    continue;
                }

                $ok = 0;
                foreach ($entries as $entry) {
                    if ($embeddings->embedEntry($entry)) {
                        $ok++;
                        $done++;
                    } else {
                        $failed++;
                    }
                    if ($sleep > 0) {
                        usleep($sleep);
                    }
                }

                $this->line("  [{$tenant->id}] {$tenant->name}: embedded {$ok}/{$entries->count()}.");
            } catch (\Throwable $e) {
                $this->error("  [{$tenant->id}] ERROR — {$e->getMessage()}");
            } finally {
                tenancy()->end();
            }
        }

        $this->info("Done. {$done} entr(ies) embedded" . ($failed ? ", {$failed} failed." : '.'));

        return self::SUCCESS;
    }
}
