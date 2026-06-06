<?php

namespace App\Models\Finance;

use App\Models\User;
use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentDiscount extends Model
{
    use HasTenantScope;

    protected $fillable = [
        'tenant_id', 'student_id', 'discount_registry_id',
        'assigned_by', 'assigned_at', 'revoked_at', 'revoked_by', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'assigned_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function discountRegistry(): BelongsTo
    {
        return $this->belongsTo(DiscountRegistry::class);
    }

    public function assignedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public function scopeActiveAssignments(Builder $query): Builder
    {
        return $query->whereNull('revoked_at');
    }

    public function scopeForStudent(Builder $query, int $studentId): Builder
    {
        return $query->where('student_id', $studentId);
    }

    public function getIsRevokedAttribute(): bool
    {
        return $this->revoked_at !== null;
    }
}
