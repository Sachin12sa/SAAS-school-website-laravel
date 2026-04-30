<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class MarksRegisterModel extends Model
{
    protected $table = 'marks_registers'; 
    protected $fillable = [
    'student_id', 'exam_schedule_id', 'exam_id', 'class_id', 
    'class_work', 'home_work', 'test_work', 'exam',
    'theory_obtained', 'practical_obtained', 'is_absent',
    'is_locked', 'locked_by', 'locked_at',
    'full_mark', 'passing_mark', 'created_by'
];

    protected $casts = [
        'is_absent' => 'boolean',
        'is_locked' => 'boolean',
        'locked_at' => 'datetime',
    ];

// app/Models/MarksRegisterModel.php

    static public function getRegisterMarks($class_id, $exam_id)
        {
            return self::where('class_id', $class_id)
                    ->where('exam_id', $exam_id) // Matches the Exam Category (e.g., 5)
                    ->get()
                    ->keyBy(function($item) {
                        // This MUST match the key we use in the Blade file
                        // In your DB, the schedule ID is now stored in 'subject_id'
                        return $item->student_id . '_' . $item->exam_schedule_id;
                    });
        }
    static public function getExam($student_id)
    {
        if (! Schema::hasTable('marks_registers') || ! Schema::hasTable('exams')) {
            return collect();
        }

        return self::select('marks_registers.exam_id', 'marks_registers.student_id', 'exams.name as exam_name')
        ->join('exams','exams.id','=','marks_registers.exam_id')
        ->where('marks_registers.student_id','=',$student_id)
        ->groupBy('marks_registers.exam_id', 'marks_registers.student_id', 'exams.name')
        ->get();

    }
    static public function getExamSubject($exam_id,$student_id)
    {
        if (! Schema::hasTable('marks_registers') || ! Schema::hasTable('exam_schedules') || ! Schema::hasTable('subjects')) {
            return collect();
        }

        return self::select(
            'marks_registers.*',
            'exams.name as exam_name',
            'subjects.name as subject_name',
            'subjects.credit_hour',
            'subjects.theory_credit_hour',
            'subjects.practical_credit_hour',
            'exam_schedules.theory_full_marks',
            'exam_schedules.theory_pass_marks',
            'exam_schedules.practical_full_marks',
            'exam_schedules.practical_pass_marks',
            'exam_schedules.full_mark',
            'exam_schedules.passing_mark'
        )
        ->join('exams','exams.id','=','marks_registers.exam_id')
        ->join('exam_schedules', 'exam_schedules.id', '=', 'marks_registers.exam_schedule_id')
        ->join('subjects', 'subjects.id', '=', 'exam_schedules.subject_id')
        ->where('marks_registers.exam_id','=',$exam_id)
        ->where('marks_registers.student_id','=',$student_id)
        ->get();

    }
}
