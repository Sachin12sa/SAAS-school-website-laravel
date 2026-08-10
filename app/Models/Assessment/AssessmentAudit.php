<?php

namespace App\Models\Assessment;

use App\Models\User;
use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An immutable record of one governance action.
 *
 * Append-only by design: audit rows are never updated or deleted, because the
 * value of an audit trail is precisely that it cannot be tidied up afterwards.
 */
class AssessmentAudit extends Model
{
    use HasTenantScope;

    protected $table = 'assessment_audits';

    protected $fillable = [
        'tenant_id', 'assessment_id', 'action', 'entity_type', 'entity_id',
        'before', 'after', 'reason', 'actor_id', 'actor_name', 'ip',
    ];

    protected $casts = [
        'before' => 'array',
        'after'  => 'array',
    ];

    public function assessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class, 'assessment_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    protected static function booted(): void
    {
        // The trail is append-only. Blocking this at the model means a future
        // controller, importer or console command cannot quietly rewrite history.
        static::updating(fn () => throw new \RuntimeException('Audit records cannot be modified.'));
        static::deleting(fn () => throw new \RuntimeException('Audit records cannot be deleted.'));
    }
}
