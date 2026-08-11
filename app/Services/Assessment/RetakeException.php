<?php

namespace App\Services\Assessment;

use RuntimeException;

/**
 * A retake could not be created or reconciled — the parent is not published,
 * the assessment is not a retake, or a retake was itself being retaken.
 * Expected, user-facing conditions rather than faults.
 */
class RetakeException extends RuntimeException
{
}
