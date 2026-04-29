<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Request;
class HomeworkModel extends Model
{
     protected $table = 'homeworks';
     protected $fillable = [
        'tenant_id',
        'task_type',
        'title',
        'class_id',
        'section_id',
        'subject_id',
        'homework_date',
        'submission_date',
        'max_marks',
        'weightage',
        'grading_mode',
        'description',
        'document_file',
        'created_by',
        'is_delete',
     ];

     static public function getSingle($id) {
            return self::find($id);
        }
static public function getRecord()
{
    $return = self::select('homeworks.*', 'classes.name as class_name', 'class_sections.name as class_section_name', 'subjects.name as subject_name', 'users.name as created_by_name','users.last_name as created_by_last_name')
        ->join('users', 'users.id', '=', 'homeworks.created_by')
        ->join('classes', 'classes.id', '=', 'homeworks.class_id')
        ->leftjoin('class_sections', 'class_sections.id', '=', 'homeworks.section_id')
        ->join('subjects', 'subjects.id', '=', 'homeworks.subject_id')
        ->where('homeworks.is_delete', '=', 0)
        ->where('homeworks.task_type', '=', 'homework');

    // Search by Class Name
    if (!empty(Request::get('class_name'))) {
        $return = $return->where('classes.name', 'like', '%' . Request::get('class_name') . '%');
    }

    // Search by Subject Name
    if (!empty(Request::get('subject_name'))) {
        $return = $return->where('subjects.name', 'like', '%' . Request::get('subject_name') . '%');
    }

    // Search by Homework Date
    if (!empty(Request::get('homework_date'))) {
        $return = $return->whereDate('homeworks.homework_date', '=', Request::get('homework_date'));
    }

    // Search by Submission Date
    if (!empty(Request::get('submission_date'))) {
        $return = $return->whereDate('homeworks.submission_date', '=', Request::get('submission_date'));
    }

    $return = $return->orderBy('homeworks.id', 'desc')
                     ->paginate(10);

    return $return;
}
static public function getRecordTeacher($class_ids, $filters = [])
{
    $return = self::select('homeworks.*', 'classes.name as class_name', 'class_sections.name as class_section_name', 'subjects.name as subject_name', 'users.name as created_by_name')
        ->join('users', 'users.id', '=', 'homeworks.created_by')
        ->leftJoin('class_sections', 'class_sections.id', '=', 'homeworks.section_id')
        ->join('classes', 'classes.id', '=', 'homeworks.class_id')
        ->join('subjects', 'subjects.id', '=', 'homeworks.subject_id')
        ->whereIn('homeworks.class_id', $class_ids)
        ->where('homeworks.is_delete', 0)
        ->where('homeworks.task_type', 'homework');

    if (!empty($filters['class_name'])) {
        $return->where('classes.name', 'like', '%' . $filters['class_name'] . '%');
    }
    if (!empty($filters['subject_name'])) {
        $return->where('subjects.name', 'like', '%' . $filters['subject_name'] . '%');
    }
    if (!empty($filters['homework_date'])) {
        $return->whereDate('homeworks.homework_date', $filters['homework_date']);
    }
    if (!empty($filters['submission_date'])) {
        $return->whereDate('homeworks.submission_date', $filters['submission_date']);
    }

    return $return->orderByDesc('homeworks.id')->paginate(20);
}
   static public function getRecordStudent($class_id,$student_id)
{
    $return = self::select('homeworks.*', 'classes.name as class_name', 'subjects.name as subject_name', 'users.name as created_by_name')
        ->join('users', 'users.id', '=', 'homeworks.created_by')
        ->join('classes', 'classes.id', '=', 'homeworks.class_id')
        ->join('subjects', 'subjects.id', '=', 'homeworks.subject_id')
        // Change whereIn to where if $class_id is just one number
        ->where('homeworks.class_id', '=', $class_id) 
         ->whereNotIn('homeworks.id', function ($query) use($student_id) {
        $query->select('homework_submits.homework_id')->from('homework_submits')
            ->where('homework_submits.student_id','=',$student_id);})
        ->where('homeworks.is_delete', '=', 0)
        ->where('homeworks.task_type', '=', 'homework');

    // Search by Subject Name
    if (!empty(Request::get('subject_name'))) {
        $return = $return->where('subjects.name', 'like', '%' . Request::get('subject_name') . '%');
    }

    // Search by Homework Date
    if (!empty(Request::get('homework_date'))) {
        $return = $return->whereDate('homeworks.homework_date', '=', Request::get('homework_date'));
    }

    // Search by Submission Date
    if (!empty(Request::get('submission_date'))) {
        $return = $return->whereDate('homeworks.submission_date', '=', Request::get('submission_date'));
    }

    $return = $return->orderBy('homeworks.id', 'desc')->paginate(20);
    return $return;
}
public function getHomework()
    {
        return $this->belongsTo(HomeworkSubmitModel::class,'homework_id');
    }

    // get total home work for dashboard
    static public function getTotalHomework()
        {
            return self::select('homeworks.id') 
                ->where('homeworks.is_delete','=',0)
                ->where('homeworks.task_type', '=', 'homework')
                ->where('homeworks.submission_date', '>=', date('Y-m-d')) 
                ->count();
        }
        static public function getRecordDashboard()
        {
            return self::select('homeworks.*', 'classes.name as class_name', 'subjects.name as subject_name', 'users.name as created_by_name','users.last_name as created_by_last_name')
                ->join('users', 'users.id', '=', 'homeworks.created_by')
                ->join('classes', 'classes.id', '=', 'homeworks.class_id')
                ->join('subjects', 'subjects.id', '=', 'homeworks.subject_id')
                ->where('homeworks.submission_date', '>=', date('Y-m-d'))
                ->where('homeworks.is_delete', '=', 0)
                ->where('homeworks.task_type', '=', 'homework')
                ->orderBy('homeworks.id', 'desc')
                ->get();
        }
}
