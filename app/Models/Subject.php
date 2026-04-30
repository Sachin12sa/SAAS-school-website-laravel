<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class Subject extends Model
{
    use HasTenantScope;

    protected $table = 'subjects';

    protected $fillable = [
        'tenant_id',
        'name',
        'code',
        'author',
        'type',
        'credit_hour',
        'theory_full_marks',
        'theory_pass_marks',
        'practical_full_marks',
        'practical_pass_marks',
        'theory_credit_hour',
        'practical_credit_hour',
        'calculate_marks',
        'status',
        'is_delete',
        'created_by',
    ];

    static public function getRecord(){
        $return = Subject::select('subjects.*','users.name as created_by_name')
        ->leftJoin('users','users.id','=','subjects.created_by');
        if (request('name')) {
                $return->where('subjects.name', 'like', '%' . request('name') . '%');
            }
            if (request('code')) {
                $return->where('subjects.code', 'like', '%' . request('code') . '%');
            }
            if (request()->filled('type')) {
                $return->where('subjects.type', 'like', '%' . request('type') . '%');
            }
        if(request('date')){
            $return->whereDate('subjects.created_at',request('date'));
        }
        $return= $return->where('subjects.is_delete','=',0)
        ->orderBy('subjects.id','desc')
        ->paginate(10);
        return $return;
    }
    static public function getSingle($id){
        return Subject::find($id);
    }
    static public function  getSubject(){
        $return = Subject::select('subjects.*')
        ->leftJoin('users','users.id','=','subjects.created_by')
        ->where('subjects.is_delete','=',0)
        ->where('subjects.status','=',0)
        ->orderBy('subjects.name','asc')
        ->get();
        return $return;
    }

}
