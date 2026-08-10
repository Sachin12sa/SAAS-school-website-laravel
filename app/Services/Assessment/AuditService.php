<?php

namespace App\Services\Assessment;

use App\Models\Assessment\Assessment;
use App\Models\Assessment\AssessmentAudit;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

/**
 * Writes the audit trail.
 *
 * Every governance action goes through here. The actor's name is copied onto
 * the row rather than only referenced, so the trail still reads correctly after
 * a member of staff is removed from the school.
 */
class AuditService
{
    public function record(
        string $action,
        ?Assessment $assessment = null,
        ?User $actor = null,
        array $before = [],
        array $after = [],
        ?string $reason = null,
        ?string $entityType = null,
        ?int $entityId = null,
    ): AssessmentAudit {
        $actor ??= Auth::user();

        return AssessmentAudit::create([
            'assessment_id' => $assessment?->id,
            'action'        => $action,
            'entity_type'   => $entityType,
            'entity_id'     => $entityId,
            'before'        => $before ?: null,
            'after'         => $after ?: null,
            'reason'        => $reason,
            'actor_id'      => $actor?->id,
            'actor_name'    => $actor ? trim($actor->name.' '.($actor->last_name ?? '')) : null,
            'ip'            => $this->ip(),
        ]);
    }

    /** Convenience for a status change, which is most of the trail. */
    public function recordTransition(
        Assessment $assessment,
        string $action,
        string $from,
        string $to,
        ?User $actor = null,
        ?string $reason = null,
    ): AssessmentAudit {
        return $this->record(
            action: $action,
            assessment: $assessment,
            actor: $actor,
            before: ['status' => $from],
            after: ['status' => $to],
            reason: $reason,
        );
    }

    /** Null in console/queue context rather than a fabricated address. */
    private function ip(): ?string
    {
        try {
            return Request::ip();
        } catch (\Throwable) {
            return null;
        }
    }
}
