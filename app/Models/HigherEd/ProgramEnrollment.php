<?php

namespace App\Models\HigherEd;

use App\Models\User;
use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class ProgramEnrollment extends Model
{
    use HasTenantScope;

    protected $table = 'program_enrollments';

    protected $fillable = [
        'tenant_id', 'student_id', 'program_id', 'batch_id',
        'enrollment_number', 'enrollment_date', 'status', 'remarks', 'created_by',
        'he_section_id',
    ];

    protected $casts = [
        'enrollment_date' => 'date',
    ];

    public function student()
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function program()
    {
        return $this->belongsTo(Program::class, 'program_id');
    }

    public function batch()
    {
        return $this->belongsTo(Batch::class, 'batch_id');
    }

    public function heSection()
    {
        return $this->belongsTo(HESection::class, 'he_section_id');
    }

    public function levelEnrollments()
    {
        return $this->hasMany(LevelEnrollment::class, 'program_enrollment_id');
    }

    public function currentLevel()
    {
        return $this->levelEnrollments()->where('status', 'enrolled')->latest()->first();
    }

    public static function getRecord()
    {
        return static::with(['student', 'program', 'batch', 'heSection', 'levelEnrollments.level'])
            ->when(request('program_id'), fn ($q) => $q->where('program_id', request('program_id')))
            ->when(request('batch_id'), fn ($q) => $q->where('batch_id', request('batch_id')))
            ->when(request('status'), fn ($q) => $q->where('status', request('status')))
            ->when(request('search'), fn ($q) => $q->whereHas('student', fn ($s) =>
                $s->where('name', 'like', '%' . request('search') . '%')
            ))
            ->when(request('symbol'), fn ($q) => $q->whereHas('levelEnrollments', fn ($le) =>
                $le->where('symbol_number', 'like', '%' . request('symbol') . '%')
            ))
            ->orderByDesc('id')
            ->paginate(20);
    }
}
