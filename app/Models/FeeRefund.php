<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class FeeRefund extends Model
{
    use HasTenantScope;

    protected $table    = 'fee_refunds';
    protected $fillable = [
        'tenant_id', 'student_id', 'fee_payment_id',
        'refund_amount', 'refund_method', 'refunded_at',
        'reason', 'reference_no', 'notes', 'processed_by',
    ];

    protected $casts = [
        'refund_amount' => 'float',
        'refunded_at'   => 'datetime',
    ];

    public function student()    { return $this->belongsTo(User::class, 'student_id'); }
    public function payment()    { return $this->belongsTo(FeePayment::class, 'fee_payment_id'); }
    public function processedBy(){ return $this->belongsTo(User::class, 'processed_by'); }
}
