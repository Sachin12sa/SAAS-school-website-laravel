<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class FeeGroupItem extends Model
{
    use HasTenantScope;

    protected $table = 'fee_group_items';

    protected $fillable = [
        'tenant_id', 'fee_group_id', 'fee_type_id', 'due_date', 'amount',
    ];

    protected function casts(): array
    {
        return ['due_date' => 'date'];
    }

    public function feeType()
    {
        return $this->belongsTo(FeeType::class, 'fee_type_id');
    }

    public function group()
    {
        return $this->belongsTo(FeeGroup::class, 'fee_group_id');
    }
}
