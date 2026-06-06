<?php

namespace App\Models\Quiz;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class QuizMasterSet extends Model
{
    use HasTenantScope;

    protected $fillable = [
        'tenant_id', 'template_id', 'mode', 'title', 'class_id', 'subject_id',
        'scope', 'scope_id', 'starts_at', 'ends_at', 'status', 'created_by',
    ];

    protected $casts = [
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
    ];

    public function questions()
    {
        return $this->belongsToMany(QuizQuestion::class, 'quiz_master_set_questions', 'master_set_id', 'question_id')
            ->withoutGlobalScope('tenant')
            ->withPivot('position')
            ->orderBy('quiz_master_set_questions.position');
    }

    public function template()
    {
        return $this->belongsTo(QuizTemplate::class, 'template_id')->withoutGlobalScope('tenant');
    }
}
