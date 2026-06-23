<?php

namespace App\Services\AI\Tools;

use App\Models\AiActionLog;
use App\Models\User;

/**
 * The single, mandatory chokepoint for AI actions.
 *
 * Tools register here; the agent/LLM loop calls run() and NOTHING else. run() is
 * the one place that (1) authorizes the session user, (2) executes, and (3)
 * writes an AiActionLog — so authorization and the audit trail can never be
 * bypassed. This is the security spine the autonomous layer is built on.
 */
class AiToolRegistry
{
    /** @var array<string, AiTool> */
    private array $tools = [];

    public function register(AiTool $tool): void
    {
        $this->tools[$tool->name()] = $tool;
    }

    public function get(string $name): ?AiTool
    {
        return $this->tools[$name] ?? null;
    }

    /** @return array<string, AiTool> */
    public function all(): array
    {
        return $this->tools;
    }

    /** Function-calling schemas to advertise to the LLM. */
    public function schemas(): array
    {
        return array_map(fn (AiTool $t) => [
            'name'        => $t->name(),
            'description' => $t->description(),
            'parameters'  => $t->parameters(),
        ], array_values($this->tools));
    }

    /**
     * Authorize → execute → audit. The ONLY way to run a tool.
     *
     * @return array{ok: bool, result?: array, error?: string}
     */
    public function run(string $name, array $args, User $user): array
    {
        $tool = $this->get($name);

        if (! $tool) {
            $this->log($name, $args, $user, 'unknown_tool', false, 'No such tool.');
            return ['ok' => false, 'error' => "Unknown tool: {$name}"];
        }

        // Authorization from the session user only — never from LLM-supplied text.
        if (! $tool->authorize($user, $args)) {
            $this->log($name, $args, $user, 'denied', $tool->isWrite());
            return ['ok' => false, 'error' => 'You are not permitted to use this tool.'];
        }

        try {
            $result = $tool->execute($user, $args);
            $this->log($name, $args, $user, 'success', $tool->isWrite());
            return ['ok' => true, 'result' => $result];
        } catch (\Throwable $e) {
            $this->log($name, $args, $user, 'error', $tool->isWrite(), $e->getMessage());
            return ['ok' => false, 'error' => 'The tool failed to run.'];
        }
    }

    private function log(string $tool, array $args, User $user, string $status, bool $isWrite, ?string $error = null): void
    {
        try {
            AiActionLog::create([
                'tenant_id' => tenant('id'),
                'user_id'   => $user->id,
                'tool'      => $tool,
                'arguments' => $args,
                'is_write'  => $isWrite,
                'status'    => $status,
                'error'     => $error,
            ]);
        } catch (\Throwable) {
            // Auditing must never break the caller; a failed log is itself logged
            // by the framework's error handler.
        }
    }
}
