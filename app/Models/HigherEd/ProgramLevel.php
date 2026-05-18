<?php

namespace App\Models\HigherEd;

use App\Models\Subject;
use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class ProgramLevel extends Model
{
    use HasTenantScope;

    protected $table = 'program_levels';

    protected $fillable = [
        'tenant_id', 'program_id', 'level_number', 'label', 'level_type', 'status',
    ];

    public function program()
    {
        return $this->belongsTo(Program::class, 'program_id');
    }

    public function levelEnrollments()
    {
        return $this->hasMany(LevelEnrollment::class, 'program_level_id');
    }

    /** Subjects assigned to this level/semester. */
    public function subjects()
    {
        return $this->hasMany(Subject::class, 'program_level_id')
                    ->where('is_delete', 0)
                    ->orderBy('name');
    }

    public static function forProgram(int $programId)
    {
        return static::where('program_id', $programId)
                     ->where('status', 1)
                     ->orderBy('level_number')
                     ->get();
    }

    /**
     * Auto-generate levels for a newly created program.
     */
    public static function generateForProgram(Program $program): void
    {
        $isSemester = $program->isSemesterBased();
        $isPlusTwo  = $program->degree_level === 'plus_two';
        $total = $program->total_levels;

        for ($i = 1; $i <= $total; $i++) {
            if ($isPlusTwo) {
                $label = 'Grade ' . (10 + $i); // Grade 11, Grade 12
            } elseif ($isSemester) {
                $label = "Semester {$i}";
            } else {
                $label = static::ordinalYear($i);
            }

            static::create([
                'program_id'   => $program->id,
                'level_number' => $i,
                'label'        => $label,
                'level_type'   => $isSemester ? 'semester' : 'annual_year',
                'status'       => 1,
            ]);
        }
    }

    private static function ordinalYear(int $n): string
    {
        $suffixes = ['', 'First', 'Second', 'Third', 'Fourth', 'Fifth'];
        return ($n <= 5 ? $suffixes[$n] : "{$n}th") . ' Year';
    }
}
