<?php

namespace App\Services\Assessment;

use RuntimeException;

/**
 * A proposed exam session collides with existing sittings. Carries EVERY
 * conflict found, so the coordinator fixes the timetable in one pass rather
 * than replaying whack-a-mole one clash at a time.
 */
class ScheduleConflictException extends RuntimeException
{
    /** @param array<int,string> $conflicts */
    public function __construct(public readonly array $conflicts)
    {
        parent::__construct(implode(' ', $conflicts));
    }
}
