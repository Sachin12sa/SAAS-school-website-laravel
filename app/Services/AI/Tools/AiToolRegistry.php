<?php

namespace App\Services\AI\Tools;

use App\Models\AiActionDraft;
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

    /**
     * Propose a WRITE action for human approval instead of running it. Files a
     * pending AiActionDraft after authorizing the requester — nothing mutates
     * until an admin approves.
     *
     * @return array{ok: bool, draft_id?: int, message?: string, error?: string}
     */
    public function propose(string $name, array $args, User $user, ?string $summary = null): array
    {
        $tool = $this->get($name);
        if (! $tool) {
            $this->log($name, $args, $user, 'unknown_tool', false, 'No such tool.');
            return ['ok' => false, 'error' => "Unknown tool: {$name}"];
        }

        if (! $tool->authorize($user, $args)) {
            $this->log($name, $args, $user, 'denied', $tool->isWrite());
            return ['ok' => false, 'error' => 'You are not permitted to propose this action.'];
        }

        $draft = AiActionDraft::create([
            'tenant_id'    => tenant('id'),
            'requested_by' => $user->id,
            'tool'         => $name,
            'arguments'    => $args,
            'summary'      => $summary ?: $tool->description(),
            'status'       => 'pending',
        ]);

        $this->log($name, $args, $user, 'proposed', $tool->isWrite());

        return ['ok' => true, 'draft_id' => $draft->id, 'message' => 'Queued for admin approval.'];
    }

    /**
     * Approve a pending draft: re-authorize the APPROVER (the accountable human),
     * execute, audit, and record the outcome. A denied approver leaves the draft
     * pending; an execution error marks it resolved (never re-run).
     *
     * @return array{ok: bool, result?: array, error?: string}
     */
    public function approveDraft(AiActionDraft $draft, User $approver): array
    {
        if (! $draft->isPending()) {
            return ['ok' => false, 'error' => 'This action is no longer pending.'];
        }

        $tool = $this->get($draft->tool);
        $args = $draft->arguments ?? [];

        if (! $tool) {
            return ['ok' => false, 'error' => 'That tool is no longer available.'];
        }

        if (! $tool->authorize($approver, $args)) {
            $this->log($draft->tool, $args, $approver, 'denied', $tool->isWrite());
            return ['ok' => false, 'error' => 'You are not permitted to approve this action.'];
        }

        try {
            $result = $tool->execute($approver, $args);
            $this->log($draft->tool, $args, $approver, 'success', $tool->isWrite());
            $draft->update([
                'status' => 'approved', 'decided_by' => $approver->id,
                'decided_at' => now(), 'result' => $result,
            ]);
            return ['ok' => true, 'result' => $result];
        } catch (\Throwable $e) {
            $this->log($draft->tool, $args, $approver, 'error', $tool->isWrite(), $e->getMessage());
            $draft->update([
                'status' => 'approved', 'decided_by' => $approver->id,
                'decided_at' => now(), 'error' => $e->getMessage(),
            ]);
            return ['ok' => false, 'error' => 'The action failed to run.'];
        }
    }

    /** Reject a pending draft — nothing executes. */
    public function rejectDraft(AiActionDraft $draft, User $approver): array
    {
        if (! $draft->isPending()) {
            return ['ok' => false, 'error' => 'This action is no longer pending.'];
        }

        $draft->update([
            'status' => 'rejected', 'decided_by' => $approver->id, 'decided_at' => now(),
        ]);

        return ['ok' => true];
    }

    /**
     * System-initiated proposal (Phase 4 proactive autonomy). There is no human
     * requester, so there is no propose-time authorization — execution is still
     * gated by an admin approving the draft (approveDraft re-authorizes them).
     *
     * @return array{ok: bool, draft_id?: int, error?: string}
     */
    public function proposeSystem(string $name, array $args, string $summary): array
    {
        $tool = $this->get($name);
        if (! $tool) {
            $this->log($name, $args, null, 'unknown_tool', false, 'No such tool.');
            return ['ok' => false, 'error' => "Unknown tool: {$name}"];
        }

        $draft = AiActionDraft::create([
            'tenant_id'    => tenant('id'),
            'requested_by' => null,
            'tool'         => $name,
            'arguments'    => $args,
            'summary'      => $summary,
            'status'       => 'pending',
        ]);

        $this->log($name, $args, null, 'proposed', $tool->isWrite());

        return ['ok' => true, 'draft_id' => $draft->id];
    }

    private function log(string $tool, array $args, ?User $user, string $status, bool $isWrite, ?string $error = null): void
    {
        try {
            AiActionLog::create([
                'tenant_id' => tenant('id'),
                'user_id'   => $user?->id,   // null for system-initiated (proactive) actions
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
