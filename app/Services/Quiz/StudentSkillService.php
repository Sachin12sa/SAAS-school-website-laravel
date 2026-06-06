<?php

namespace App\Services\Quiz;

use App\Models\Quiz\StudentQuizProfile;
use App\Models\User;

class StudentSkillService
{
    public function profile(User $student, ?int $subjectId): StudentQuizProfile
    {
        return StudentQuizProfile::firstOrCreate(
            [
                'tenant_id' => tenant('id'),
                'student_id' => $student->id,
                'subject_id' => $subjectId,
            ],
            ['skill_rating' => 1200]
        );
    }

    public function updateAfterAttempt(User $student, ?int $subjectId, float $accuracy, float $averageDifficulty): void
    {
        $profile = $this->profile($student, $subjectId);
        $rating = (int) $profile->skill_rating;

        $expected = min(92, max(35, 80 - (($averageDifficulty - 4) * 6)));
        $delta = (int) round(($accuracy - $expected) * 1.8);

        $profile->skill_rating = max(700, min(2600, $rating + $delta));
        $profile->last_practice_at = now();
        $profile->save();
    }
}
