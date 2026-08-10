<?php

namespace App\Services\Assessment;

use RuntimeException;

/**
 * A governance action was refused: the transition is not legal from the current
 * state, the actor is not authorised for it, or a required reason was missing.
 *
 * These are expected outcomes rather than faults — the UI shows the message and
 * the assessment stays exactly as it was.
 */
class GovernanceException extends RuntimeException
{
}
