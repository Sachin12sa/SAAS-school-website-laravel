<?php

namespace App\Services\Assessment;

/**
 * A refused import — a bad file, an expired preview, a token from another
 * assessment. Every one is an expected outcome the user can act on, not a 500.
 */
class ImportException extends \RuntimeException
{
}
