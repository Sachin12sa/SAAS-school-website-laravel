<?php

namespace App\Models\Quiz;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class SchoolQuizSubject extends Model
{
    use HasTenantScope;

    protected $table = 'school_quiz_subjects';

    protected $fillable = ['tenant_id', 'grade', 'subject_id'];

    protected $casts = [
        'grade'      => 'integer',
        'subject_id' => 'integer',
    ];
}
