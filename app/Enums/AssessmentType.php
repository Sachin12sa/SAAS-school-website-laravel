<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * The kind of assessment being conducted.
 *
 * Type is a *driver*, not a label: it decides which entry model applies and
 * which configuration is eligible. Everything then flows through ONE result
 * pipeline (V2 spec §3) — we deliberately do not build a separate result
 * architecture per type.
 *
 * Adding a new type must never require a new module or a new nav item.
 */
enum AssessmentType: string
{
    case Examination        = 'examination';        // terminal, unit, annual, semester
    case Cas                = 'cas';                // continuous assessment (ratings/levels)
    case Evaluation         = 'evaluation';         // indicator/level based achievement
    case InternalCurriculum = 'internal_curriculum';// curriculum-based evaluation
    case Practical          = 'practical';
    case Project            = 'project';
    case Viva               = 'viva';
    case Assignment         = 'assignment';
    case Entrance           = 'entrance';           // selection test
    case Combined           = 'combined';           // composed from other assessments
    case Semester           = 'semester';           // credit-based period result
    case Custom             = 'custom';

    public function label(): string
    {
        return match ($this) {
            self::Examination        => 'Examination',
            self::Cas                => 'Continuous Assessment (CAS)',
            self::Evaluation         => 'Evaluation',
            self::InternalCurriculum => 'Internal Curriculum',
            self::Practical          => 'Practical',
            self::Project            => 'Project',
            self::Viva               => 'Viva',
            self::Assignment         => 'Assignment',
            self::Entrance           => 'Entrance Test',
            self::Combined           => 'Combined Assessment',
            self::Semester           => 'Semester / Credit',
            self::Custom             => 'Custom',
        };
    }

    /**
     * Indicator/level-based types capture achievement against learning outcomes
     * rather than numeric marks. The entry screen renders a rating grid for
     * these and a marks grid for everything else — same screen, different body
     * (V2 spec §14: "do not fake evaluation as a marks table").
     */
    public function usesIndicatorEntry(): bool
    {
        return in_array($this, [self::Cas, self::Evaluation, self::InternalCurriculum], true);
    }

    /** Composed from other assessments rather than from its own entries. */
    public function usesSourceAssessments(): bool
    {
        return $this === self::Combined;
    }

    /** Credit hours are meaningful (higher education). */
    public function usesCredits(): bool
    {
        return $this === self::Semester;
    }

    /** @return array<string,string> value => label, for select inputs. */
    public static function options(): array
    {
        return array_reduce(
            self::cases(),
            fn (array $carry, self $c) => $carry + [$c->value => $c->label()],
            []
        );
    }
}
