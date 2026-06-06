<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class FeePayment extends Model
{
    use HasTenantScope;

    protected $table = 'fee_payments';

    protected $fillable = [
        'tenant_id', 'student_fee_id', 'amount',
        'payment_method', 'payment_date', 'transaction_id',
        'receipt_no', 'remarks', 'collected_by',
    ];

    protected function casts(): array
    {
        return ['payment_date' => 'date'];
    }

    public function studentFee()
    {
        return $this->belongsTo(StudentFee::class, 'student_fee_id');
    }

    public function collector()
    {
        return $this->belongsTo(User::class, 'collected_by');
    }
}
