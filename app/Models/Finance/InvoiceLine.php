<?php

namespace App\Models\Finance;

use App\Models\FeeType;
use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InvoiceLine extends Model
{
    use HasTenantScope;

    protected $table = 'fee_invoice_lines';

    protected $fillable = [
        'tenant_id', 'fee_invoice_id', 'fee_type_id',
        'description', 'quantity', 'unit_amount', 'discount_amount',
        'net_amount', 'sort_order', 'line_type', 'payment_period_id',
    ];

    protected function casts(): array
    {
        return [
            'quantity'        => 'integer',
            'unit_amount'     => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'net_amount'      => 'decimal:2',
            'sort_order'      => 'integer',
        ];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class, 'fee_invoice_id');
    }

    public function feeType(): BelongsTo
    {
        return $this->belongsTo(FeeType::class);
    }

    public function paymentPeriod(): BelongsTo
    {
        return $this->belongsTo(PaymentPeriod::class);
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(PaymentAllocation::class, 'fee_invoice_line_id');
    }

    public function getAllocatedAmountAttribute(): float
    {
        return (float) $this->allocations()->sum('allocated_amount');
    }

    public function getOutstandingAttribute(): float
    {
        return max(0, (float) $this->net_amount - $this->allocated_amount);
    }

    // ── Static builder helpers ──────────────────────────────────────────────

    public static function buildFromFeeType(int $invoiceId, FeeType $feeType, float $amount, float $discountAmount = 0, ?int $periodId = null): static
    {
        return static::create([
            'fee_invoice_id'  => $invoiceId,
            'fee_type_id'     => $feeType->id,
            'description'     => $feeType->name,
            'quantity'        => 1,
            'unit_amount'     => $amount,
            'discount_amount' => $discountAmount,
            'net_amount'      => max(0, round($amount - $discountAmount, 2)),
            'sort_order'      => 0,
            'line_type'       => 'regular',
            'payment_period_id' => $periodId,
        ]);
    }

    public static function buildCustom(int $invoiceId, string $description, float $amount, string $lineType = 'custom'): static
    {
        return static::create([
            'fee_invoice_id' => $invoiceId,
            'fee_type_id'    => null,
            'description'    => $description,
            'quantity'       => 1,
            'unit_amount'    => $amount,
            'discount_amount'=> 0,
            'net_amount'     => $amount,
            'sort_order'     => 99,
            'line_type'      => $lineType,
        ]);
    }
}
