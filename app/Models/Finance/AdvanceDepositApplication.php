<?php

namespace App\Models\Finance;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdvanceDepositApplication extends Model
{
    use HasTenantScope;

    protected $table = 'advance_deposit_applications';

    protected $fillable = [
        'tenant_id', 'advance_deposit_id', 'fee_invoice_id',
        'applied_amount', 'journal_entry_id', 'applied_at',
    ];

    protected function casts(): array
    {
        return [
            'applied_amount' => 'decimal:2',
            'applied_at'     => 'datetime',
        ];
    }

    public function deposit(): BelongsTo  { return $this->belongsTo(AdvanceDeposit::class, 'advance_deposit_id'); }
    public function invoice(): BelongsTo  { return $this->belongsTo(Invoice::class, 'fee_invoice_id'); }
    public function journalEntry(): BelongsTo { return $this->belongsTo(JournalEntry::class); }
}
