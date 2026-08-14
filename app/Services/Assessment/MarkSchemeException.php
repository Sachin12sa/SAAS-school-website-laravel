<?php

namespace App\Services\Assessment;

/**
 * A refused mark-scheme change — nothing chosen, or marks already entered.
 * Both are expected outcomes a user can act on, not 500s.
 */
class MarkSchemeException extends \RuntimeException
{
}
