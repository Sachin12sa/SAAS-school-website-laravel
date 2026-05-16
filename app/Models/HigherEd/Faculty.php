<?php

namespace App\Models\HigherEd;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class Faculty extends Model
{
    use HasTenantScope;

    protected $table = 'faculties';

    protected $fillable = ['tenant_id', 'name', 'description', 'status', 'is_delete', 'created_by'];

    public function programs()
    {
        return $this->hasMany(Program::class, 'faculty_id')->where('is_delete', 0);
    }

    public static function getActive()
    {
        return static::where('is_delete', 0)->where('status', 1)->orderBy('name')->get();
    }

    public static function getRecord()
    {
        return static::where('is_delete', 0)
            ->when(request('name'), fn ($q) => $q->where('name', 'like', '%' . request('name') . '%'))
            ->orderByDesc('id')
            ->paginate(15);
    }
}
