<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PeopleRemark extends Model
{
    use HasTenantScope;

    protected $table = 'people_remarks';

    protected $fillable = [
        'tenant_id',
        'user_id',
        'category',
        'remark',
        'created_by',
    ];

    /** The person (student / parent / staff) this remark is about. */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** Who wrote the remark. */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
