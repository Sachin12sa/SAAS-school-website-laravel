<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class ExamScheduleModel extends Model
{
    protected $table = 'exam_schedules';
    protected $fillable = [
        'exam_id',
        'class_id',
        'section_id',
        'exam_schedule_id',
        'subject_id',
        'exam_date',
        'start_time',
        'end_time',
        'room_number',
        'full_mark',
        'passing_mark',
        'theory_full_marks',
        'theory_pass_marks',
        'practical_full_marks',
        'practical_pass_marks',
        'created_by',
    ];
      static public function getSingle($id){
        return self::find($id);
    }
      static public function getSingleExamScheduleId($exam_schedule_id){
        return self::find($exam_schedule_id);
    }
    
    
    static public function getRecordingSingle($exam_id,$class_id,$subject_id)

    {
        return self::where('exam_id', $exam_id)
           ->where('class_id', $class_id)
           ->where('subject_id', $subject_id)
           ->first();

    }

    static public function getExam($class_id)

    {
        if (! Schema::hasTable('exam_schedules') || ! Schema::hasTable('exams')) {
            return collect();
        }

        return self::selectRaw('MIN(exam_schedules.id) as id, exam_schedules.exam_id, exam_schedules.class_id, exams.name as exam_name')
        ->join('exams','exams.id','=','exam_schedules.exam_id')
        ->where('exam_schedules.class_id','=',$class_id)
        ->groupBy('exam_schedules.exam_id', 'exam_schedules.class_id', 'exams.name')
        ->orderByDesc('id')
        ->get();
    }
      // teacher for marks register
    static public function getExamTeacher($teacher_id)

    {
        return self::select('exam_schedules.*','exams.name as exam_name')
        ->join('exams','exams.id','=','exam_schedules.exam_id')
        ->join('assign_class_teachers', 'assign_class_teachers.class_id', '=', 'exam_schedules.class_id')
        ->where('assign_class_teachers.teacher_id','=',$teacher_id)
        ->groupBy('exam_schedules.exam_id')
        ->orderBy('exam_schedules.id','desc')
        ->get();
    }
  

    // student 
    static public function getExamTimetable($exam_id,$class_id)
    {
        if (! Schema::hasTable('exam_schedules') || ! Schema::hasTable('subjects')) {
            return collect();
        }

        return self::select(
            'exam_schedules.*',
            'subjects.name as subject_name',
            'subjects.type as subject_type',
            'subjects.credit_hour',
            'subjects.theory_credit_hour',
            'subjects.practical_credit_hour',
            'subjects.theory_full_marks as subject_theory_full_marks',
            'subjects.theory_pass_marks as subject_theory_pass_marks',
            'subjects.practical_full_marks as subject_practical_full_marks',
            'subjects.practical_pass_marks as subject_practical_pass_marks'
        )
        ->join('subjects','subjects.id','=','exam_schedules.subject_id')
        ->where('exam_schedules.exam_id','=',$exam_id)
        ->where('exam_schedules.class_id','=',$class_id)
        ->get();
    }
    // for dashboard
   static public function getExamTimetableDashboard($class_id)
{
    if (! Schema::hasTable('exam_schedules') || ! Schema::hasTable('subjects') || ! Schema::hasTable('exams')) {
        return collect();
    }

        return self::select(
            'exam_schedules.*', 
            'subjects.name as subject_name', 
            'subjects.type as subject_type',
            'subjects.credit_hour',
            'subjects.theory_credit_hour',
            'subjects.practical_credit_hour',
            'exams.name as exam_name' // Join exam name for clarity
        )
        ->join('subjects', 'subjects.id', '=', 'exam_schedules.subject_id')
        ->join('exams', 'exams.id', '=', 'exam_schedules.exam_id')
        ->where('exam_schedules.class_id', '=', $class_id)
        // Only show exams from today onwards
        ->where('exam_schedules.exam_date', '>=', date('Y-m-d')) 
        // Order by date so the closest exam is first
        ->orderBy('exam_schedules.exam_date', 'asc')
        ->limit(5) // Keep the dashboard clean by showing top 5
        ->get();
}

    // teacher 
    static public function getExamTimetableTeacher($teacher_id)
    {
        return self::select('exam_schedules.*','classes.name as class_name','subjects.name as subject_name','exams.name as exam_name')
        ->join('assign_class_teachers','assign_class_teachers.class_id','=','exam_schedules.class_id')
        ->join('classes','classes.id','=','exam_schedules.class_id')
        ->join('subjects','subjects.id','=','exam_schedules.subject_id')
        ->join('exams','exams.id','=','exam_schedules.exam_id')
        ->where('assign_class_teachers.teacher_id','=',$teacher_id)

        ->get();
    }
    // marks to get subject getSubject
    static public function getSubject($exam_id,$class_id)
    {
        return self::select(
            'exam_schedules.*',
            'subjects.name as subject_name',
            'subjects.type as subject_type',
            'subjects.credit_hour',
            'subjects.theory_credit_hour',
            'subjects.practical_credit_hour',
            'subjects.theory_full_marks as subject_theory_full_marks',
            'subjects.theory_pass_marks as subject_theory_pass_marks',
            'subjects.practical_full_marks as subject_practical_full_marks',
            'subjects.practical_pass_marks as subject_practical_pass_marks'
        )
        ->join('subjects','subjects.id','=','exam_schedules.subject_id')
        ->where('exam_schedules.exam_id','=',$exam_id)
        ->where('exam_schedules.class_id','=',$class_id)
        ->get();
    }

}
