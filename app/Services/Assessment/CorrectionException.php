<?php

namespace App\Services\Assessment;

/**
 * A refused correction request — no reason given, a duplicate already waiting,
 * or one already reviewed. All expected outcomes a user can act on, not 500s.
 */
class CorrectionException extends \RuntimeException
{
}
