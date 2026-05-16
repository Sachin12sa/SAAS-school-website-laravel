<?php

namespace App\Models\HigherEd;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class Program extends Model
{
    use HasTenantScope;

    protected $table = 'programs';

    protected $fillable = [
        'tenant_id', 'faculty_id', 'name', 'code', 'degree_level',
        'duration_years', 'affiliation', 'academic_system', 'total_levels',
        'grading_system', 'description', 'status', 'is_delete', 'created_by',
    ];

    public function faculty()
    {
        return $this->belongsTo(Faculty::class, 'faculty_id');
    }

    public function levels()
    {
        return $this->hasMany(ProgramLevel::class, 'program_id')
                    ->where('status', 1)
                    ->orderBy('level_number');
    }

    public function batches()
    {
        return $this->hasMany(Batch::class, 'program_id')->orderByDesc('start_year');
    }

    public static function getActive()
    {
        return static::where('is_delete', 0)->where('status', 1)->orderBy('name')->get();
    }

    public static function getRecord()
    {
        return static::with('faculty')
            ->where('is_delete', 0)
            ->when(request('name'), fn ($q) => $q->where('name', 'like', '%' . request('name') . '%'))
            ->when(request('degree_level'), fn ($q) => $q->where('degree_level', request('degree_level')))
            ->orderByDesc('id')
            ->paginate(15);
    }

    public function isSemesterBased(): bool
    {
        return $this->academic_system === 'semester';
    }
}
