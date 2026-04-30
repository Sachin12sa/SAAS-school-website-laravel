<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class MarksGradeModel extends Model
{
    protected $table = 'marks_grades';

    protected $fillable = [
        'name',
        'grade_point',
        'percent_from',
        'percent_to',
        'remarks',
        'created_by',
    ];

    static public function getSingle($id){
        return self::find($id);
    }

    static public function getRecord()
    {
        if (! Schema::hasTable('marks_grades')) {
            return collect();
        }

        return self::select('marks_grades.*','users.name as created_name','users.last_name as created_last_name')
        ->leftJoin('users','users.id','=','marks_grades.created_by')
        ->orderByDesc('marks_grades.percent_from')
        ->get();
    }

    static public function getGrade($percent)
        {
            $return = self::select('marks_grades.*')
                ->where('percent_from', '<=', $percent)
                ->where('percent_to', '>=', $percent)
                ->first();

            return !empty($return->name) ? $return->name : '';
        }
}
