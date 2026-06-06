<?php

namespace App\Models;

use App\Models\ClassSubjectTimetableModel;
use App\Models\WeekModel;
use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ClassSubjectModel extends Model
{
    use HasTenantScope;

    protected $table = 'class_subjects';

    protected $fillable = [
        'tenant_id',
        'class_id',
        'section_id',
        'subject_id',
        'status',
        'is_delete',
        'created_by',
    ];

    // ── Relations ───────────────────────────────────────────────────────────
    public function classModel()
    {
        return $this->belongsTo(ClassModel::class, 'class_id');
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class, 'subject_id');
    }

    public function section()
    {
        return $this->belongsTo(ClassSectionModel::class, 'section_id');
    }

    static public function getAssignSubjectID($class_id){
        return self::where('class_id','=',$class_id)->where('is_delete','=',0)->get();
    }

    public static function getRecord()
    {
        $return = self::select(
                'class_subjects.*',
                'classes.name as class_name',
                'subjects.name as subject_name',
                'users.name as created_by_name',
                'class_sections.name as section_name',
                'subjects.type as subject_type'

            )
            ->join('subjects', 'subjects.id', '=', 'class_subjects.subject_id')
            ->leftJoin('class_sections', 'class_sections.id', '=', 'class_subjects.section_id')
            ->join('classes', 'classes.id', '=', 'class_subjects.class_id')
            ->leftJoin('users', 'users.id', '=', 'class_subjects.created_by')
            ->where('class_subjects.is_delete','=',0);
            if (request('class_name')) {
                $return->where('classes.name', 'like', '%' . request('class_name') . '%');
            }
            if (request('Subject_name')) {
                $return->where('subjects.name', 'like', '%' . request('Subject_name') . '%');
            }
             if (request('date')) {
                $return->whereDate('classes.created_at', request('date'));
            }

            $return=$return->orderBy('class_subjects.id', 'desc')
            ->paginate(10);
            return $return;
    }
    // getting subject for the student
    public static function mySubject($class_id, $section_id = null, bool $onlyCalculateMarks = false)
{
    $sectionId = (!empty($section_id) && $section_id != '0') ? (int) $section_id : null;
    $hasSubjectMarksType = Schema::hasColumn('class_subjects', 'subject_marks_type');

    $marksColumns = $hasSubjectMarksType
        ? [
            DB::raw('MAX(JSON_UNQUOTE(JSON_EXTRACT(class_subjects.subject_marks_type, "$.theory_full_marks"))) as theory_full_marks'),
            DB::raw('MAX(JSON_UNQUOTE(JSON_EXTRACT(class_subjects.subject_marks_type, "$.practical_full_marks"))) as practical_full_marks'),
            DB::raw('MAX(JSON_UNQUOTE(JSON_EXTRACT(class_subjects.subject_marks_type, "$.theory_pass_marks"))) as theory_pass_marks'),
            DB::raw('MAX(JSON_UNQUOTE(JSON_EXTRACT(class_subjects.subject_marks_type, "$.practical_pass_marks"))) as practical_pass_marks'),
            DB::raw('MAX(JSON_UNQUOTE(JSON_EXTRACT(class_subjects.subject_marks_type, "$.theory_credit_hour"))) as theory_credit_hour'),
            DB::raw('MAX(JSON_UNQUOTE(JSON_EXTRACT(class_subjects.subject_marks_type, "$.practical_credit_hour"))) as practical_credit_hour'),
        ]
        : [
            'subjects.theory_full_marks',
            'subjects.practical_full_marks',
            'subjects.theory_pass_marks',
            'subjects.practical_pass_marks',
            'subjects.theory_credit_hour',
            'subjects.practical_credit_hour',
        ];

    return self::select(array_merge([
            'class_subjects.subject_id',
            'class_subjects.class_id',
            DB::raw('MIN(class_subjects.id) as id'),
            'subjects.name as subject_name',
            'subjects.type as subject_type',
            'subjects.credit_hour',
            'subjects.calculate_marks',
            DB::raw('MAX(class_sections.name) as section_name'),
        ], $marksColumns))
        ->join('subjects', 'subjects.id', '=', 'class_subjects.subject_id')
        ->leftJoin('class_sections', 'class_sections.id', '=', 'class_subjects.section_id')
        ->where('class_subjects.class_id', $class_id)
        ->when(
            $sectionId,
            fn ($q) => $q->where(fn ($inner) => $inner
                ->where('class_subjects.section_id', $sectionId)
                ->orWhereNull('class_subjects.section_id')),
            fn ($q) => $q->whereNull('class_subjects.section_id')
        )
        ->where('class_subjects.is_delete', 0)
        ->where('class_subjects.status', 0)
        ->where('subjects.is_delete', 0)
        ->where('subjects.status', 0)
        ->when($onlyCalculateMarks, fn ($q) => $q->where('subjects.calculate_marks', 1))
        ->groupBy(
            'class_subjects.subject_id',
            'class_subjects.class_id',
            'subjects.name',
            'subjects.type',
            'subjects.credit_hour',
            'subjects.calculate_marks',
            'subjects.theory_full_marks',
            'subjects.practical_full_marks',
            'subjects.theory_pass_marks',
            'subjects.practical_pass_marks',
            'subjects.theory_credit_hour',
            'subjects.practical_credit_hour'
        )
        ->orderBy('subjects.name')

        ->get();
}
    
     static public function getSingle($id){
        return ClassSubjectModel::find($id);
    }
    static public function deleteSubject($class_id){
        return self::where('class_id','=',$class_id)->delete();
    }
        static public function getMyTimeTable($class_id, $section_id, $subject_id)
        {

            $todayName = date('l');
            $getWeek = WeekModel::getWeekUsingName($todayName);

            if (!empty($getWeek)) {

                return ClassSubjectTimetableModel::getRecordClassSubject(
                    $class_id,
                    $section_id,
                    $subject_id,
                    $getWeek->id 
                );
            }

            return null;
        }
        // get getSubjectPerClass
    static public function getSubjectPerClass($class_id){
        return self::select(
                'class_subjects.*',
                'subjects.name as subject_name',
                'subjects.type as subject_type',
                'classes.name as class_name'
            )
            ->join('subjects', 'subjects.id', '=', 'class_subjects.subject_id')
            ->join('classes', 'classes.id', '=', 'class_subjects.class_id')
            ->leftJoin('users', 'users.id', '=', 'class_subjects.created_by')
            ->where('class_subjects.class_id','=',$class_id)
            ->where('class_subjects.is_delete','=',0)
            ->where('class_subjects.status','=',0)
            ->orderBy('class_subjects.id', 'desc')
            ->paginate(10);
                       
    }
    
        
}
