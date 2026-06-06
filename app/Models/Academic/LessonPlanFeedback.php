<?php

namespace App\Models\Academic;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class LessonPlanFeedback extends Model
{
    use HasTenantScope;

    protected $table = 'lesson_plan_feedbacks';

    protected $fillable = [
        'tenant_id', 'feedbackable_type', 'feedbackable_id',
        'from_user_id', 'feedback_type', 'message', 'read_at',
    ];

    protected function casts(): array
    {
        return ['read_at' => 'datetime'];
    }

    public function feedbackable(): MorphTo
    {
        return $this->morphTo();
    }

    public function from(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'from_user_id');
    }

    public function markRead(): void
    {
        if (! $this->read_at) {
            $this->update(['read_at' => now()]);
        }
    }
}
