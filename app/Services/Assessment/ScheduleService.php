<?php

namespace App\Services\Assessment;

use App\Models\Assessment\Assessment;
use App\Models\Assessment\ExamSession;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Exam sessions with conflict detection (V2 spec §16).
 *
 * Three kinds of overlap are refused before a session row ever exists:
 *
 *   student      the same cohort cannot sit two papers at once — including two
 *                subjects of the SAME assessment, which is the mistake schools
 *                actually make
 *   room         a hall cannot host two sittings at once
 *   invigilator  a teacher cannot supervise two rooms at once
 *
 * The rule mirrors the Smart Timetable convention: "not set = free". A session
 * without a hall raises no room conflicts; without an invigilator, none there
 * either. Overlap is strict (each starts before the other ends) — back-to-back
 * sessions sharing a boundary minute do not conflict.
 */
class ScheduleService
{
    /**
     * Create a session, or throw ScheduleConflictException listing every
     * conflict found — all of them, not just the first, so the coordinator
     * fixes the timetable in one pass.
     *
     * @param  array{assessment_subject_id:int, session_date:string, starts_at:string,
     *               ends_at:string, exam_hall_id?:?int, invigilator_id?:?int,
     *               notes?:?string}  $data
     */
    public function schedule(Assessment $assessment, array $data, ?User $actor = null): ExamSession
    {
        if ($data['ends_at'] <= $data['starts_at']) {
            throw new ScheduleConflictException(['The session must end after it starts.']);
        }

        $conflicts = $this->conflictsFor(
            $assessment,
            $data['session_date'],
            $data['starts_at'],
            $data['ends_at'],
            $data['exam_hall_id'] ?? null,
            $data['invigilator_id'] ?? null,
        );

        if ($conflicts !== []) {
            throw new ScheduleConflictException($conflicts);
        }

        $data['starts_at'] = self::normaliseTime($data['starts_at']);
        $data['ends_at']   = self::normaliseTime($data['ends_at']);

        return ExamSession::create($data + [
            'assessment_id' => $assessment->id,
            'created_by'    => $actor?->id,
        ]);
    }

    /**
     * Move an existing sitting.
     *
     * The session being moved is excluded from its own conflict check —
     * otherwise a paper would always clash with itself and could never be
     * rescheduled by a minute.
     *
     * @param  array{session_date:string, starts_at:string, ends_at:string,
     *               exam_hall_id?:?int, invigilator_id?:?int}  $data
     */
    public function reschedule(ExamSession $session, array $data, ?User $actor = null): ExamSession
    {
        if ($data['ends_at'] <= $data['starts_at']) {
            throw new ScheduleConflictException(['The session must end after it starts.']);
        }

        $conflicts = $this->conflictsFor(
            $session->assessment,
            $data['session_date'],
            $data['starts_at'],
            $data['ends_at'],
            $data['exam_hall_id'] ?? null,
            $data['invigilator_id'] ?? null,
            ignoreSessionId: $session->id,
        );

        if ($conflicts !== []) {
            throw new ScheduleConflictException($conflicts);
        }

        $session->forceFill([
            'session_date'   => $data['session_date'],
            'starts_at'      => self::normaliseTime($data['starts_at']),
            'ends_at'        => self::normaliseTime($data['ends_at']),
            'exam_hall_id'   => $data['exam_hall_id'] ?? null,
            'invigilator_id' => $data['invigilator_id'] ?? null,
        ])->save();

        return $session;
    }

    /**
     * Every conflict a proposed sitting would cause.
     *
     * @return array<int,string>
     */
    public function conflictsFor(
        Assessment $assessment,
        string $date,
        string $startsAt,
        string $endsAt,
        ?int $hallId = null,
        ?int $invigilatorId = null,
        ?int $ignoreSessionId = null,
    ): array {
        // The DB hands back H:i:s while forms post H:i. String comparison then
        // makes '10:00' < '10:00:00' TRUE, so back-to-back sessions would
        // falsely overlap on their shared boundary minute. Normalise first.
        $startsAt = self::normaliseTime($startsAt);
        $endsAt   = self::normaliseTime($endsAt);

        $candidates = ExamSession::with(['assessment.scopes', 'assessmentSubject.subject:id,name', 'hall'])
            ->whereDate('session_date', $date)
            ->when($ignoreSessionId, fn ($q) => $q->where('id', '!=', $ignoreSessionId))
            ->get()
            ->filter(fn (ExamSession $s) => $s->overlaps($startsAt, $endsAt));

        $conflicts = [];

        // Room: one hall, one sitting at a time — across ALL assessments.
        if ($hallId) {
            foreach ($candidates->where('exam_hall_id', $hallId) as $clash) {
                $conflicts[] = sprintf(
                    'Hall %s is already booked %s–%s for "%s".',
                    $clash->hall->hall_no ?? '#'.$hallId,
                    substr($clash->starts_at, 0, 5), substr($clash->ends_at, 0, 5),
                    $this->describe($clash),
                );
            }
        }

        // Invigilator: one person, one room at a time.
        if ($invigilatorId) {
            foreach ($candidates->where('invigilator_id', $invigilatorId) as $clash) {
                $conflicts[] = sprintf(
                    'The invigilator is already supervising "%s" %s–%s.',
                    $this->describe($clash),
                    substr($clash->starts_at, 0, 5), substr($clash->ends_at, 0, 5),
                );
            }
        }

        // Students: any session whose cohort intersects this assessment's.
        $ownScopes = $this->scopeKeys($assessment);
        foreach ($candidates as $clash) {
            if ($this->scopesIntersect($ownScopes, $this->scopeKeys($clash->assessment))) {
                $conflicts[] = sprintf(
                    'Students would sit two papers at once: "%s" runs %s–%s for the same class.',
                    $this->describe($clash),
                    substr($clash->starts_at, 0, 5), substr($clash->ends_at, 0, 5),
                );
            }
        }

        return array_values(array_unique($conflicts));
    }

    // ── Internals ────────────────────────────────────────────────────────────

    /** @return Collection<int,array{class:int|null, section:int|null}> */
    private function scopeKeys(?Assessment $assessment): Collection
    {
        if (! $assessment) {
            return collect();
        }

        $scopes = $assessment->relationLoaded('scopes') ? $assessment->scopes : $assessment->scopes()->get();

        return $scopes->map(fn ($s) => [
            'class'   => $s->class_id !== null ? (int) $s->class_id : null,
            'section' => $s->section_id !== null ? (int) $s->section_id : null,
        ]);
    }

    /**
     * Two cohorts intersect when they share a class and either side covers the
     * whole class (null section) or both name the same section.
     */
    private function scopesIntersect(Collection $a, Collection $b): bool
    {
        foreach ($a as $x) {
            foreach ($b as $y) {
                if ($x['class'] !== null && $x['class'] === $y['class']
                    && ($x['section'] === null || $y['section'] === null || $x['section'] === $y['section'])) {
                    return true;
                }
            }
        }

        return false;
    }

    /** H:i → H:i:s so string comparison against DB values is exact. */
    public static function normaliseTime(string $time): string
    {
        return strlen($time) === 5 ? $time.':00' : $time;
    }

    private function describe(ExamSession $session): string
    {
        $subject = $session->assessmentSubject?->subject?->name
            ?? 'Subject #'.($session->assessmentSubject?->subject_id ?? '?');

        return ($session->assessment?->name ?? 'Assessment').' — '.$subject;
    }
}
