<?php

namespace App\Models\Finance;

use App\Models\AcademicSessionModel;
use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentPeriod extends Model
{
    use HasTenantScope;

    protected $fillable = [
        'tenant_id', 'academic_session_id', 'name', 'period_type',
        'month_number', 'start_date', 'end_date', 'due_date', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'due_date' => 'date',
            'month_number' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    public function academicSession(): BelongsTo
    {
        return $this->belongsTo(AcademicSessionModel::class, 'academic_session_id');
    }

    public function scopeMonthly(Builder $query): Builder
    {
        return $query->where('period_type', 'monthly');
    }

    public function scopeTerms(Builder $query): Builder
    {
        return $query->where('period_type', 'term');
    }

    public function scopeCustom(Builder $query): Builder
    {
        return $query->where('period_type', 'custom');
    }

    public function scopeForSession(Builder $query, int $sessionId): Builder
    {
        return $query->where('academic_session_id', $sessionId);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order');
    }
}
