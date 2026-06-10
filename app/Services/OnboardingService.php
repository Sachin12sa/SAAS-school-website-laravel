<?php

namespace App\Services;

use App\Models\AcademicSessionModel;
use App\Models\ClassModel;
use App\Models\ClassSectionModel;
use App\Models\FeeType;
use App\Models\SiteSetting;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * First-login guided setup for a newly provisioned school.
 *
 * A school is "onboarded" when it has a current academic session and at
 * least one class. The wizard walks the school admin through:
 *   1. academic session  →  2. classes + sections  →  3. fee types (optional)
 *
 * Progress is derived from real data (resumable after logout), with two
 * SiteSetting flags: onboarding_completed / onboarding_skipped.
 */
class OnboardingService
{
    /** Nepali school preset: Nursery → Class 10, one section each. */
    public const NEPALI_CLASS_PRESET = [
        'Nursery', 'LKG', 'UKG',
        'Class 1', 'Class 2', 'Class 3', 'Class 4', 'Class 5',
        'Class 6', 'Class 7', 'Class 8', 'Class 9', 'Class 10',
    ];

    public const FEE_FREQUENCIES = ['monthly', 'quarterly', 'yearly', 'one_time'];

    // ── Progress ───────────────────────────────────────────────────────────

    /** @return array{session: bool, classes: bool, fees: bool, completed: bool, skipped: bool} */
    public function status(): array
    {
        return [
            'session'   => AcademicSessionModel::getCurrent() !== null,
            'classes'   => ClassModel::where('is_delete', 0)->exists(),
            'fees'      => FeeType::where('is_delete', 0)->exists(),
            'completed' => (bool) SiteSetting::get('onboarding_completed', false),
            'skipped'   => (bool) SiteSetting::get('onboarding_skipped', false),
        ];
    }

    /** The dashboard middleware redirects while this is true. */
    public function needsOnboarding(): bool
    {
        $status = $this->status();

        if ($status['completed'] || $status['skipped']) {
            return false;
        }

        return ! ($status['session'] && $status['classes']);
    }

    /** First incomplete step (1-based); fees never blocks → step 3 only shown before finish. */
    public function currentStep(): int
    {
        $status = $this->status();

        if (! $status['session']) {
            return 1;
        }

        if (! $status['classes']) {
            return 2;
        }

        return 3;
    }

    // ── Step 1: academic session ───────────────────────────────────────────

    public function createSession(array $data): AcademicSessionModel
    {
        return DB::transaction(function () use ($data) {
            // The wizard creates the school's FIRST session — make it current.
            // (Guard anyway: demote any existing current session.)
            AcademicSessionModel::where('is_current', 1)->update(['is_current' => 0]);

            return AcademicSessionModel::create([
                'name'       => trim($data['name']),
                'label'      => isset($data['label']) ? trim($data['label']) : null,
                'start_date' => $data['start_date'] ?? null,
                'end_date'   => $data['end_date'] ?? null,
                'is_current' => 1,
                'status'     => 0,
                'created_by' => Auth::id(),
            ]);
        });
    }

    // ── Step 2: classes + sections ─────────────────────────────────────────

    /**
     * @param  array<int, array{name: string, sections?: string}>  $classes
     *         sections is a comma-separated list, e.g. "A, B".
     * @return int  number of classes created
     */
    public function createClasses(array $classes): int
    {
        return DB::transaction(function () use ($classes) {
            $created = 0;

            foreach ($classes as $row) {
                $name = trim($row['name'] ?? '');

                if ($name === '') {
                    continue;
                }

                // Re-running the wizard must not duplicate existing classes.
                $exists = ClassModel::where('is_delete', 0)
                    ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
                    ->exists();

                if ($exists) {
                    continue;
                }

                $class = ClassModel::create([
                    'name'       => $name,
                    'status'     => 0,
                    'is_delete'  => 0,
                    'created_by' => Auth::id(),
                ]);

                foreach ($this->parseSections($row['sections'] ?? '') as $section) {
                    ClassSectionModel::create([
                        'class_id'   => $class->id,
                        'name'       => $section,
                        'capacity'   => null,
                        'status'     => 0,
                        'is_delete'  => 0,
                        'created_by' => Auth::id(),
                    ]);
                }

                $created++;
            }

            return $created;
        });
    }

    /** @return list<string> unique trimmed section names from "A, B ,a" → ['A', 'B'] */
    private function parseSections(string $raw): array
    {
        $names = [];

        foreach (explode(',', $raw) as $piece) {
            $piece = trim($piece);

            if ($piece === '') {
                continue;
            }

            $key = mb_strtolower($piece);
            $names[$key] = $names[$key] ?? $piece;
        }

        return array_values($names);
    }

    // ── Step 3: fee types (optional) ───────────────────────────────────────

    /**
     * @param  array<int, array{name: string, amount: numeric, frequency: string}>  $fees
     * @return int  number of fee types created
     */
    public function createFeeTypes(array $fees): int
    {
        return DB::transaction(function () use ($fees) {
            $created = 0;

            foreach ($fees as $row) {
                $name = trim($row['name'] ?? '');

                if ($name === '' || ! isset($row['amount'])) {
                    continue;
                }

                $exists = FeeType::where('is_delete', 0)
                    ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
                    ->exists();

                if ($exists) {
                    continue;
                }

                FeeType::create([
                    'name'       => $name,
                    'amount'     => $row['amount'],
                    'frequency'  => $row['frequency'],
                    'status'     => 1,
                    'is_delete'  => 0,
                    'created_by' => Auth::id(),
                ]);

                $created++;
            }

            return $created;
        });
    }

    // ── Flags ──────────────────────────────────────────────────────────────

    public function markCompleted(): void
    {
        SiteSetting::set('onboarding_completed', 1);
    }

    public function markSkipped(): void
    {
        SiteSetting::set('onboarding_skipped', 1);
    }
}
