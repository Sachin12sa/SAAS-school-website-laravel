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
    /**
     * Finished and filed away. Its results stand and remain readable; it just
     * stops appearing in the queues a school works from.
     *
     * Deliberately NOT the same as cancelled: a cancelled exam did not count,
     * an archived one counted and is over. Conflating them would erase three
     * years of legitimate results from a school's own history.
     */
    case Archived   = 'archived';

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
            self::Published  => [self::Withheld, self::Superseded, self::Archived],
            self::Withheld   => [self::Published, self::Superseded, self::Cancelled],
            self::Superseded => [self::Archived],
            self::Cancelled  => [self::Archived],
            // Reversible: filing something away by mistake must not be final.
            self::Archived   => [self::Published],
        };
    }

    public function canTransitionTo(self $target): bool
    {
        return in_array($target, $this->allowedNext(), true);
    }

    /**
     * Results are readable by students/guardians in these states.
     *
     * Archiving files an exam away from the school's working lists; it does
     * not withdraw a result a family has already been given. Taking last
     * year's marksheet away from a student because the office tidied up would
     * be indefensible.
     */
    public function isVisibleToFamilies(): bool
    {
        return in_array($this, [self::Published, self::Archived], true);
    }

    /** Filed away — hidden from the queues, still fully readable. */
    public function isArchived(): bool
    {
        return $this === self::Archived;
    }

    /**
     * Where an assessment sits in the ENTRY cycle, as opposed to the result
     * cycle the enum itself tracks.
     *
     * Derived, never stored. "Ready", "entry open" and "locked" are all facts
     * about data that already exists — whether there are subjects, whether the
     * lock is set — and storing a second copy of a derivable fact is how the
     * copy and the truth drift apart.
     */
    public function entryPhase(bool $hasSubjects, bool $entryLocked): string
    {
        return match (true) {
            $this->isLockedForEntry() => 'Locked',
            $entryLocked              => 'Locked',
            ! $hasSubjects            => 'Being set up',
            default                   => 'Open for entry',
        };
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
            self::Withheld, self::Superseded, self::Cancelled, self::Archived,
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
