<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Result lifecycle (V2 spec §9).
 *
 * The governing rule: **Calculated does not mean Published.** Marks may be
 * entered and results computed long before anyone outside the school is
 * allowed to see them. Every transition is authorised and audited.
 *
 *   Draft ─▶ Calculated ─▶ Verified ─▶ Approved ─▶ Published
 *              ▲              │
 *              └── Returned ◀─┘        (sent back with a reason)
 *
 * Withheld / Superseded / Cancelled are terminal-ish states reachable by
 * explicit action rather than by the normal forward path.
 */
enum AssessmentStatus: string
{
    case Draft      = 'draft';       // still being set up / entered
    case Calculated = 'calculated';  // engine has produced results
    case Verified   = 'verified';    // a reviewer checked them
    case Approved   = 'approved';    // authority approved release
    case Published  = 'published';   // visible to students/guardians
    case Withheld   = 'withheld';    // hidden pending resolution
    case Superseded = 'superseded';  // replaced by a newer result version
    case Cancelled  = 'cancelled';   // invalidated by authorised process

    public function label(): string
    {
        return ucfirst($this->value);
    }

    /**
     * Legal forward/backward transitions. Anything not listed is rejected by
     * ResultGovernanceService — the state machine is the single gatekeeper, so
     * no controller can invent a shortcut.
     *
     * @return array<int,self>
     */
    public function allowedNext(): array
    {
        return match ($this) {
            self::Draft      => [self::Calculated, self::Cancelled],
            // Re-calculation is allowed while nobody has verified yet.
            self::Calculated => [self::Verified, self::Draft, self::Calculated, self::Cancelled],
            // "Return" sends it back to Calculated (or Draft) with a reason.
            self::Verified   => [self::Approved, self::Calculated, self::Cancelled],
            self::Approved   => [self::Published, self::Verified, self::Cancelled],
            // A published assessment only moves via correction (-> Superseded)
            // or by withholding it. It is never silently edited.
            self::Published  => [self::Withheld, self::Superseded],
            self::Withheld   => [self::Published, self::Superseded, self::Cancelled],
            self::Superseded => [],
            self::Cancelled  => [],
        };
    }

    public function canTransitionTo(self $target): bool
    {
        return in_array($target, $this->allowedNext(), true);
    }

    /** Results are readable by students/guardians only in this state. */
    public function isVisibleToFamilies(): bool
    {
        return $this === self::Published;
    }

    /**
     * Once published, entries must not change through normal paths — the only
     * mutation route is an authorised correction that creates a new version
     * (V2 spec §17).
     */
    public function isLockedForEntry(): bool
    {
        return in_array($this, [
            self::Verified, self::Approved, self::Published,
            self::Withheld, self::Superseded, self::Cancelled,
        ], true);
    }

    /** @return array<string,string> */
    public static function options(): array
    {
        return array_reduce(
            self::cases(),
            fn (array $carry, self $c) => $carry + [$c->value => $c->label()],
            []
        );
    }
}
