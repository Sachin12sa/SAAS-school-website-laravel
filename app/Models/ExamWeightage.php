<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExamWeightage extends Model
{
    use HasTenantScope;

    protected $table = 'exam_weightages';

    protected $fillable = [
        'tenant_id',
        'exam_id',
        'component_exam_id',
        'weightage',
    ];

    protected $casts = [
        'weightage' => 'float',
    ];

    public function exam(): BelongsTo
    {
        return $this->belongsTo(ExamModel::class, 'exam_id');
    }

    public function componentExam(): BelongsTo
    {
        return $this->belongsTo(ExamModel::class, 'component_exam_id');
    }
}
