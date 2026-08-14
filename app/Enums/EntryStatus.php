<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * The state of a single mark entry (V2 spec §13).
 *
 * The distinction that matters most — and that V1 collapses — is between these
 * four situations:
 *
 *   0            a real score of zero. The student sat the paper and scored nothing.
 *   NotEntered   nobody has typed anything yet. Drives "incomplete" warnings.
 *   Absent       the student did not sit it. NEVER stored as zero: a zero drags
 *                the class average down and ranks the student last, which is
 *                factually wrong.
 *   Exempt / NA  the assessment does not apply to this student at all.
 *
 * Only `Entered` carries a number. Everything else has a null value, so the
 * calculation layer can tell "scored nothing" from "has no score".
 */
enum EntryStatus: string
{
    case NotEntered    = 'not_entered';
    case Entered       = 'entered';
    case Absent        = 'absent';
    case Exempt        = 'exempt';
    case NotApplicable = 'na';
    case Incomplete    = 'incomplete';
    /**
     * This ONE student's mark is held back — unpaid fees, a malpractice
     * enquiry, a disciplinary matter — while the rest of the class publishes
     * normally. Distinct from the assessment-level Withheld status, which
     * holds back everybody.
     *
     * It is not an absence: the student sat the paper and there IS a mark. It
     * is simply not being released yet, so it contributes nothing and prints
     * as WITHHELD rather than as a number or a dash.
     */
    case Withheld      = 'withheld';

    public function label(): string
    {
        return match ($this) {
            self::NotEntered    => 'Not entered',
            self::Entered       => 'Entered',
            self::Absent        => 'Absent',
            self::Exempt        => 'Exempt',
            self::NotApplicable => 'N/A',
            self::Incomplete    => 'Incomplete',
            self::Withheld      => 'Withheld',
        };
    }

    /** Only an entered row may carry a numeric value. */
    public function expectsValue(): bool
    {
        return $this === self::Entered;
    }

    /** Counts toward "how much of this class is done?". */
    public function isComplete(): bool
    {
        // Withheld counts as done: the mark exists and was entered. Only its
        // RELEASE is being held, and a progress bar that says a class is
        // unfinished because one result is under enquiry is telling a lie.
        return in_array($this, [
            self::Entered, self::Absent, self::Exempt, self::NotApplicable, self::Withheld,
        ], true);
    }

    /**
     * Whether this row contributes marks to a total. Absent and exempt rows do
     * not — how they affect pass/rank is a Pass/Ranking Rule decision, not an
     * entry-level one.
     */
    public function contributesToTotal(): bool
    {
        return $this === self::Entered;
    }

    /** Excluded from averages and (by default) from ranking. */
    public function isAbsentLike(): bool
    {
        // Withheld sits here NOT because the student was away, but because the
        // arithmetic must treat it the same way: excluded rather than counted
        // as zero. Counting a held-back mark as nothing would fail a student
        // over an unpaid fee.
        return in_array($this, [self::Absent, self::Exempt, self::NotApplicable, self::Withheld], true);
    }

    /**
     * A mark exists but is deliberately not being shown.
     *
     * Separate from isAbsentLike() because reports must SAY so: "WITHHELD"
     * tells a family to come and speak to the school, where a dash tells them
     * nothing and an absence mark tells them something untrue.
     */
    public function isWithheld(): bool
    {
        return $this === self::Withheld;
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
