<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class FeeCreditNote extends Model
{
    use HasTenantScope;

    protected $table    = 'fee_credit_notes';
    protected $fillable = [
        'tenant_id', 'credit_note_no', 'student_id', 'original_fee_id',
        'reversal_amount', 'reason', 'type', 'created_by', 'approved_at',
        'approved_by', 'notes',
    ];
    protected $casts = [
        'reversal_amount' => 'float',
        'approved_at'     => 'datetime',
    ];

    public function student()     { return $this->belongsTo(User::class, 'student_id'); }
    public function originalFee() { return $this->belongsTo(StudentFee::class, 'original_fee_id'); }

    public static function generateNumber(): string
    {
        $last = static::max('id') ?? 0;
        return 'CN-' . now()->format('Y') . '-' . str_pad($last + 1, 5, '0', STR_PAD_LEFT);
    }
}
