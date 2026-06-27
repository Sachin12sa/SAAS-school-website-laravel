<?php

namespace App\Models\Quiz;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

/**
 * The OPTIONAL subjects an individual student takes (e.g. Optional Maths vs
 * Economics) — two students in the same class can take different ones, so their
 * quiz only draws from the subjects they actually study.
 */
class StudentQuizSubject extends Model
{
    use HasTenantScope;

    protected $table = 'student_quiz_subjects';

    protected $fillable = ['tenant_id', 'student_id', 'subject_id'];

    protected $casts = [
        'student_id' => 'integer',
        'subject_id' => 'integer',
    ];
}
