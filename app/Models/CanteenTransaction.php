<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class CanteenTransaction extends Model
{
    use HasTenantScope;

    protected $table    = 'canteen_transactions';
    protected $fillable = [
        'tenant_id', 'student_id', 'wallet_id', 'type',
        'amount', 'balance_after', 'description', 'payment_method',
        'transaction_date', 'created_by',
    ];
    protected $casts = ['amount' => 'float', 'balance_after' => 'float', 'transaction_date' => 'date'];

    public function student() { return $this->belongsTo(User::class, 'student_id'); }
    public function wallet()  { return $this->belongsTo(CanteenWallet::class, 'wallet_id'); }
}
