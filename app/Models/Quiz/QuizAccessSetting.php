<?php

namespace App\Models\Quiz;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class QuizAccessSetting extends Model
{
    use HasTenantScope;

    public const SCOPE_GRADE = 'grade';
    public const SCOPE_CLASS = 'class';

    protected $fillable = [
        'tenant_id', 'scope', 'scope_id', 'is_enabled',
    ];

    protected $casts = [
        'is_enabled' => 'boolean',
    ];
}
