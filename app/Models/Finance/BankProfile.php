<?php

namespace App\Models\Finance;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class BankProfile extends Model
{
    use HasTenantScope;

    protected $fillable = [
        'tenant_id', 'bank_name', 'account_name', 'account_number', 'office_account_id',
        'branch', 'swift_code', 'chart_account_id', 'qr_code_path',
        'qr_type', 'is_primary', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_primary' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function chartAccount(): BelongsTo
    {
        return $this->belongsTo(ChartOfAccount::class, 'chart_account_id');
    }

    /**
     * The real cash/bank account (registry) this fee-collection profile points to.
     * Fees collected here land in this account's ledger — one source of truth.
     */
    public function officeAccount(): BelongsTo
    {
        return $this->belongsTo(\App\Models\OfficeAccount::class, 'office_account_id');
    }

    /**
     * The GL account fees collected here should post to:
     * the linked office account's dedicated GL account, falling back to
     * this profile's own chart_account_id.
     */
    public function resolveChartAccountId(): ?int
    {
        return $this->officeAccount?->chart_account_id ?? $this->chart_account_id;
    }

    public function getQrCodeUrlAttribute(): ?string
    {
        return $this->qr_code_path ? Storage::disk('public')->url($this->qr_code_path) : null;
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopePrimary(Builder $query): Builder
    {
        return $query->where('is_primary', true);
    }
}
