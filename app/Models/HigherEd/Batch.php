<?php

namespace App\Models\HigherEd;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class Batch extends Model
{
    use HasTenantScope;

    protected $table = 'batches';

    protected $fillable = [
        'tenant_id', 'program_id', 'name', 'start_year', 'end_year', 'status', 'created_by',
    ];

    public function program()
    {
        return $this->belongsTo(Program::class, 'program_id');
    }

    public function enrollments()
    {
        return $this->hasMany(ProgramEnrollment::class, 'batch_id');
    }

    public static function forProgram(int $programId)
    {
        return static::where('program_id', $programId)->orderByDesc('start_year')->get();
    }

    public static function getActive()
    {
        return static::where('status', 'active')->orderByDesc('start_year')->get();
    }
}
