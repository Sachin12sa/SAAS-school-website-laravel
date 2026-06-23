<?php

namespace App\Services\AI\Tools;

use App\Models\User;

/**
 * Contract every AI-callable tool implements (Phase 1 of the autonomous action
 * layer). Tools are the ONLY way the AI is ever allowed to touch the system, and
 * they are always invoked through AiToolRegistry — never directly — so that
 * authorization and auditing cannot be bypassed.
 *
 * Security rules for implementers:
 *   - authorize() decides access from the SESSION user (tenant + role + ownership),
 *     NEVER from anything the LLM produced. Treat all $args as untrusted input.
 *   - execute() must additionally rely on tenant-scoped models, so even an
 *     authorize() gap cannot cross a tenant boundary (defense in depth).
 */
interface AiTool
{
    /** Stable machine name the LLM calls, e.g. 'get_student_attendance_summary'. */
    public function name(): string;

    /** One-line description used in the LLM function-calling schema. */
    public function description(): string;

    /** JSON-schema parameter spec (function-calling format). */
    public function parameters(): array;

    /** Whether this tool mutates data — write tools warrant approval/higher trust. */
    public function isWrite(): bool;

    /** Authorize the SESSION user for this call. Must not trust $args blindly. */
    public function authorize(User $user, array $args): bool;

    /** Run the tool with the given args. Returns a JSON-serializable result. */
    public function execute(User $user, array $args): array;
}
