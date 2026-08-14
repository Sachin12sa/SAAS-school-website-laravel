<?php

namespace App\Services\Assessment;

use App\Models\Assessment\Assessment;
use App\Models\Assessment\AssessmentResult;
use App\Models\Assessment\AssessmentSubjectResult;
use App\Models\Assessment\ResultVersion;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Builds marksheet data.
 *
 * The governing rule (V2 spec §10): **reports consume finalized result versions
 * and never calculate academic truth.** Nothing in this class computes a grade,
 * a total or a rank — it reads what was frozen at publication. That is what
 * makes a reprint faithful: if the school revises its grade scale next year,
 * last year's marksheet still prints exactly as it was issued.
 *
 * Before publication there is no version yet, so a preview reads the live
 * tables — and is explicitly flagged as provisional so nobody hands it to a
 * parent believing it is final.
 */
class ReportService
{
    /**
     * Marksheets for everyone in an assessment.
     *
     * @return array{final:bool, version:?int, issued_at:?string, rows:Collection}
     */
    public function classMarksheet(Assessment $assessment): array
    {
        $version = $this->currentVersion($assessment);

        $rows = $version
            ? $this->fromVersion($version)
            : $this->fromLiveTables($assessment);

        $students = $this->students($rows->pluck('student_id')->all());

        return [
            'final'     => $version !== null,
            'version'   => $version?->version,
            'issued_at' => $version?->published_at?->toDateTimeString(),
            'rows'      => $rows->map(function (array $row) use ($students) {
                $row['student'] = $students[$row['student_id']] ?? null;

                return $row;
            })->filter(fn ($row) => $row['student'] !== null)->values(),
        ];
    }

    /**
     * One student's marksheet.
     *
     * @return array{final:bool, version:?int, issued_at:?string, row:?array}
     */
    public function studentMarksheet(Assessment $assessment, int $studentId): array
    {
        $sheet = $this->classMarksheet($assessment);
        $sheet['row'] = $sheet['rows']->firstWhere('student_id', $studentId);
        unset($sheet['rows']);

        return $sheet;
    }

    /**
     * Only a published, current version counts as final. A superseded version
     * is deliberately not offered here — reissuing an old marksheet is a
     * separate, explicit act, not something a report screen does by accident.
     */
    private function currentVersion(Assessment $assessment): ?ResultVersion
    {
        return ResultVersion::where('assessment_id', $assessment->id)
            ->where('status', ResultVersion::STATUS_CURRENT)
            ->orderByDesc('version')
            ->first();
    }

    /** The frozen truth. */
    private function fromVersion(ResultVersion $version): Collection
    {
        return collect($version->payload ?? [])->map(fn (array $row) => [
            'student_id'       => (int) $row['student_id'],
            'total_obtained'   => $row['total_obtained'] ?? null,
            'total_full_marks' => $row['total_full_marks'] ?? null,
            'percentage'       => $row['percentage'] ?? null,
            'grade'            => $row['grade'] ?? null,
            'gpa'              => $row['gpa'] ?? null,
            'is_pass'          => $row['is_pass'] ?? null,
            'rank'             => $row['rank'] ?? null,
            'subjects'         => $row['subjects'] ?? [],
        ]);
    }

    /**
     * Provisional preview from the live tables, used only before publication.
     * Shaped identically to a frozen row so the view has one code path.
     */
    private function fromLiveTables(Assessment $assessment): Collection
    {
        $subjectNames = $assessment->subjects()->with('subject:id,name')->get()
            ->mapWithKeys(fn ($s) => [(int) $s->id => $s->subject->name ?? ('Subject #'.$s->subject_id)]);

        $subjectRows = AssessmentSubjectResult::where('assessment_id', $assessment->id)
            ->get()->groupBy('student_id');

        // Shaped identically to a frozen row, components included — a
        // provisional preview that shows a different marksheet from the one
        // that will be issued is worse than no preview.
        $components = $this->componentDetail($assessment);

        return AssessmentResult::forAssessment($assessment->id)->get()
            ->map(fn (AssessmentResult $r) => [
                'student_id'       => (int) $r->student_id,
                'total_obtained'   => $r->total_obtained,
                'total_full_marks' => $r->total_full_marks,
                'percentage'       => $r->percentage,
                'grade'            => $r->grade,
                'gpa'              => $r->gpa,
                'is_pass'          => $r->is_pass,
                'rank'             => $r->rank,
                'subjects'         => ($subjectRows[$r->student_id] ?? collect())->map(fn ($s) => [
                    'name'        => $subjectNames[(int) $s->assessment_subject_id] ?? 'Subject',
                    'obtained'    => $s->obtained,
                    'full_marks'  => $s->full_marks,
                    'percentage'  => $s->percentage,
                    'grade'       => $s->grade,
                    'grade_point' => $s->grade_point,
                    'is_pass'     => $s->is_pass,
                    'status'      => $s->status,
                    'components'  => $components[$r->student_id][(int) $s->assessment_subject_id] ?? [],
                ])->values()->all(),
            ]);
    }

    /**
     * Per-component marks, indexed [student][subject].
     *
     * Deliberately the same derivation the freeze uses. Two copies of "what
     * does theory/practical look like" is exactly how a provisional marksheet
     * starts disagreeing with the published one.
     *
     * @return array<int,array<int,array<int,array<string,mixed>>>>
     */
    private function componentDetail(Assessment $assessment): array
    {
        return app(ResultGovernanceService::class)->componentDetailFor($assessment);
    }

    /** @param array<int,int> $ids */
    private function students(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        return User::whereIn('id', $ids)
            ->get(['id', 'name', 'last_name', 'roll_number', 'admission_number', 'class_id', 'section_id'])
            ->keyBy('id')
            ->all();
    }
}
