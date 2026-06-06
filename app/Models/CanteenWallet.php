<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class CanteenWallet extends Model
{
    use HasTenantScope;

    protected $table    = 'canteen_wallets';
    protected $fillable = ['tenant_id', 'student_id', 'balance', 'total_loaded', 'total_spent'];
    protected $casts    = ['balance' => 'float', 'total_loaded' => 'float', 'total_spent' => 'float'];

    public function student()      { return $this->belongsTo(User::class, 'student_id'); }
    public function transactions() { return $this->hasMany(CanteenTransaction::class, 'wallet_id'); }
}
