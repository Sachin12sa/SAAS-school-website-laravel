<?php

namespace App\Models\Finance;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentAllocation extends Model
{
    use HasTenantScope;

    protected $table = 'fee_payment_allocations';

    protected $fillable = [
        'tenant_id', 'fee_payment_id', 'fee_invoice_line_id', 'allocated_amount',
    ];

    protected function casts(): array
    {
        return [
            'allocated_amount' => 'decimal:2',
        ];
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class, 'fee_payment_id');
    }

    public function invoiceLine(): BelongsTo
    {
        return $this->belongsTo(InvoiceLine::class, 'fee_invoice_line_id');
    }
}
