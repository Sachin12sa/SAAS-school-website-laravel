<?php

namespace App\Services\Assessment;

use RuntimeException;

/**
 * A mark could not be recorded because it would break an academic invariant —
 * the value exceeds the maximum without an authorised override, the assessment
 * is no longer open for entry, or the row is locked.
 *
 * These are expected, user-facing conditions: the entry screen shows the message
 * beside the offending cell rather than treating it as a server error.
 */
class EntryException extends RuntimeException
{
}
