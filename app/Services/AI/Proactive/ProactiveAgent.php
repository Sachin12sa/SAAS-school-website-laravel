<?php

namespace App\Services\AI\Proactive;

use App\Models\AiActionDraft;
use App\Services\AI\Tools\AiToolRegistry;

/**
 * Phase 4 proactive autonomy. Runs a set of ProactiveRules against the current
 * tenant and files any proposals as AiActionDrafts (system-initiated) for admin
 * approval. De-duplicates so a daily scan never piles up the same proposal.
 *
 * Must be called inside an initialized tenant context.
 */
class ProactiveAgent
{
    public function __construct(private readonly AiToolRegistry $registry) {}

    /**
     * @param  ProactiveRule[]  $rules
     * @return int  number of drafts filed
     */
    public function scan(array $rules): int
    {
        $filed = 0;

        foreach ($rules as $rule) {
            try {
                if ($this->alreadyPending($rule)) {
                    continue;
                }

                $proposal = $rule->evaluate();
                if ($proposal === null) {
                    continue;
                }

                // Tag the action with its rule key so we can de-dupe future scans.
                $args = array_merge($proposal['args'], ['_rule' => $rule->key()]);

                $out = $this->registry->proposeSystem($proposal['tool'], $args, $proposal['summary']);
                if ($out['ok'] ?? false) {
                    $filed++;
                }
            } catch (\Throwable $e) {
                report($e); // one bad rule must not abort the whole scan
            }
        }

        return $filed;
    }

    /** True if a pending draft from this rule is already awaiting approval. */
    private function alreadyPending(ProactiveRule $rule): bool
    {
        // Few pending drafts at a time → filter in PHP rather than a JSON SQL
        // path (keeps it MariaDB 10.4-safe).
        return AiActionDraft::where('status', 'pending')
            ->get(['arguments'])
            ->contains(fn ($draft) => ($draft->arguments['_rule'] ?? null) === $rule->key());
    }
}
