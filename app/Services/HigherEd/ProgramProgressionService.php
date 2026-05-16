<?php

namespace App\Services\HigherEd;

use App\Models\HigherEd\LevelEnrollment;
use App\Models\HigherEd\ProgramEnrollment;
use App\Models\HigherEd\ProgramLevel;
use App\Models\HigherEd\SubjectEnrollment;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ProgramProgressionService
{
    /**
     * Mark a level as passed and auto-enroll the student in the next level.
     * Returns the new LevelEnrollment or null if the program is complete.
     */
    public function promoteToNextLevel(LevelEnrollment $current, array $results): ?LevelEnrollment
    {
        return DB::transaction(function () use ($current, $results) {
            $current->update([
                'status'      => 'passed',
                'gpa'         => $results['gpa'] ?? null,
                'cgpa'        => $results['cgpa'] ?? null,
                'percentage'  => $results['percentage'] ?? null,
                'result_date' => now()->toDateString(),
            ]);

            $program      = $current->programEnrollment->program;
            $currentLevel = $current->level;

            $nextLevel = ProgramLevel::where('program_id', $program->id)
                ->where('level_number', $currentLevel->level_number + 1)
                ->first();

            if (! $nextLevel) {
                // No next level — mark the entire enrollment as completed
                $current->programEnrollment->update(['status' => 'completed']);
                return null;
            }

            return LevelEnrollment::create([
                'program_enrollment_id' => $current->program_enrollment_id,
                'program_level_id'      => $nextLevel->id,
                'status'                => 'enrolled',
                'created_by'            => Auth::id(),
            ]);
        });
    }

    /**
     * Mark a level as back (student re-sits the exam without moving up).
     * Creates back-exam SubjectEnrollments for failed subjects only.
     */
    public function markAsBack(LevelEnrollment $levelEnrollment, array $failedSubjectIds): LevelEnrollment
    {
        return DB::transaction(function () use ($levelEnrollment, $failedSubjectIds) {
            $levelEnrollment->update(['status' => 'back']);

            foreach ($failedSubjectIds as $subjectId) {
                // Only create if not already a back enrollment
                $alreadyExists = SubjectEnrollment::where('level_enrollment_id', $levelEnrollment->id)
                    ->where('subject_id', $subjectId)
                    ->where('enrollment_type', 'back')
                    ->exists();

                if (! $alreadyExists) {
                    SubjectEnrollment::create([
                        'level_enrollment_id' => $levelEnrollment->id,
                        'subject_id'          => $subjectId,
                        'enrollment_type'     => 'back',
                        'status'              => 'enrolled',
                        'created_by'          => Auth::id(),
                    ]);
                }
            }

            return $levelEnrollment->fresh();
        });
    }

    /**
     * Resolve a back exam — if all back subjects are now passed, promote the student.
     */
    public function resolveBack(LevelEnrollment $levelEnrollment, GpaCalculationService $gpa): ?LevelEnrollment
    {
        $pendingBack = $levelEnrollment->subjectEnrollments()
            ->where('enrollment_type', 'back')
            ->where('status', 'enrolled')
            ->count();

        if ($pendingBack > 0) {
            return null; // Still has pending back subjects
        }

        $results = $gpa->calculateForLevel($levelEnrollment);

        return $this->promoteToNextLevel($levelEnrollment, $results);
    }

    /**
     * Mark a level as failed (student drops / repeats the year).
     */
    public function markAsFailed(LevelEnrollment $levelEnrollment): LevelEnrollment
    {
        $levelEnrollment->update(['status' => 'failed']);
        return $levelEnrollment;
    }
}
