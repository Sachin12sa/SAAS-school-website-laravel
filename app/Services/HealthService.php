<?php

namespace App\Services;

use App\Models\ClinicVisit;
use App\Models\StaffHealthRecord;
use App\Models\StudentHealthRecord;
use App\Models\User;
use App\Models\VaccinationRecord;

class HealthService
{
    // ══════════════════════════════════════════════════════════════════
    // STUDENT HEALTH RECORDS
    // ══════════════════════════════════════════════════════════════════

    public function saveStudentRecord(int $studentId, array $data): StudentHealthRecord
    {
        $record = StudentHealthRecord::updateOrCreate(
            ['student_id' => $studentId],
            [
                'blood_group'              => $data['blood_group'] ?? null,
                'height'                   => $data['height'] ?? null,
                'weight'                   => $data['weight'] ?? null,
                'bmi'                      => $this->calcBmi($data['height'] ?? null, $data['weight'] ?? null),
                'vision_left'              => $data['vision_left'] ?? null,
                'vision_right'             => $data['vision_right'] ?? null,
                'allergies'                => $data['allergies'] ?? null,
                'chronic_conditions'       => $data['chronic_conditions'] ?? null,
                'physical_disability'      => $data['physical_disability'] ?? null,
                'emergency_contact_name'   => $data['emergency_contact_name'] ?? null,
                'emergency_contact_phone'  => $data['emergency_contact_phone'] ?? null,
                'emergency_contact_relation' => $data['emergency_contact_relation'] ?? null,
                'notes'                    => $data['notes'] ?? null,
                'examined_by'              => $data['examined_by'] ?? auth()->id(),
                'examined_date'            => $data['examined_date'] ?? now()->toDateString(),
                'created_by'               => auth()->id(),
            ]
        );

        return $record;
    }

    // ══════════════════════════════════════════════════════════════════
    // STAFF HEALTH RECORDS
    // ══════════════════════════════════════════════════════════════════

    public function saveStaffRecord(int $staffId, array $data): StaffHealthRecord
    {
        return StaffHealthRecord::updateOrCreate(
            ['staff_id' => $staffId],
            [
                'blood_group'              => $data['blood_group'] ?? null,
                'height'                   => $data['height'] ?? null,
                'weight'                   => $data['weight'] ?? null,
                'bmi'                      => $this->calcBmi($data['height'] ?? null, $data['weight'] ?? null),
                'vision_left'              => $data['vision_left'] ?? null,
                'vision_right'             => $data['vision_right'] ?? null,
                'allergies'                => $data['allergies'] ?? null,
                'chronic_conditions'       => $data['chronic_conditions'] ?? null,
                'physical_disability'      => $data['physical_disability'] ?? null,
                'emergency_contact_name'   => $data['emergency_contact_name'] ?? null,
                'emergency_contact_phone'  => $data['emergency_contact_phone'] ?? null,
                'emergency_contact_relation' => $data['emergency_contact_relation'] ?? null,
                'notes'                    => $data['notes'] ?? null,
                'examined_by'              => $data['examined_by'] ?? auth()->id(),
                'examined_date'            => $data['examined_date'] ?? now()->toDateString(),
                'created_by'               => auth()->id(),
            ]
        );
    }

    // ══════════════════════════════════════════════════════════════════
    // CLINIC VISITS
    // ══════════════════════════════════════════════════════════════════

    public function createClinicVisit(array $data): ClinicVisit
    {
        return ClinicVisit::create([
            'person_id'        => $data['person_id'],
            'person_type'      => $data['person_type'],
            'visit_date'       => $data['visit_date'] ?? now()->toDateString(),
            'visit_time'       => $data['visit_time'] ?? now()->format('H:i:s'),
            'complaint'        => $data['complaint'] ?? null,
            'temperature'      => $data['temperature'] ?? null,
            'pulse'            => $data['pulse'] ?? null,
            'blood_pressure'   => $data['blood_pressure'] ?? null,
            // Audit H3: store vital alert result
            'vital_alert'      => $data['vital_alert'] ?? false,
            'vital_alert_note' => $data['vital_alert_note'] ?? null,
            'treatment_given'  => $data['treatment_given'] ?? null,
            'medicines_given'  => $data['medicines_given'] ?? null,
            'rest_given'       => $data['rest_given'] ?? false,
            'referred'         => $data['referred'] ?? false,
            'referred_to'      => $data['referred_to'] ?? null,
            'follow_up_date'   => $data['follow_up_date'] ?? null,
            'follow_up_notes'  => $data['follow_up_notes'] ?? null,
            'status'           => $data['status'] ?? 'treated',
            'examined_by'      => $data['examined_by'] ?? auth()->id(),
            'created_by'       => auth()->id(),
        ]);
    }

    public function updateClinicVisit(ClinicVisit $visit, array $data): ClinicVisit
    {
        // Audit H7: use array_key_exists so explicit nulls DO clear fields
        // Previously: `$data['field'] ?? $visit->field` silently kept old value when null sent
        $fillable = [
            'complaint', 'temperature', 'pulse', 'blood_pressure',
            'treatment_given', 'medicines_given', 'rest_given', 'referred',
            'referred_to', 'follow_up_date', 'follow_up_notes', 'status', 'examined_by',
        ];

        $updates = [];
        foreach ($fillable as $field) {
            if (array_key_exists($field, $data)) {
                $updates[$field] = $data[$field]; // null explicitly clears the field
            }
        }

        $visit->update($updates);
        return $visit;
    }

    public function dischargeVisit(ClinicVisit $visit, ?string $notes = null): ClinicVisit
    {
        $visit->update([
            'status'          => 'discharged',
            'follow_up_notes' => $notes ?? $visit->follow_up_notes,
        ]);

        return $visit;
    }

    // ══════════════════════════════════════════════════════════════════
    // VACCINATION RECORDS
    // ══════════════════════════════════════════════════════════════════

    public function createVaccinationRecord(array $data): VaccinationRecord
    {
        return VaccinationRecord::create([
            'person_id'         => $data['person_id'],
            'person_type'       => $data['person_type'],
            'vaccine_name'      => $data['vaccine_name'],
            'dose_number'       => $data['dose_number'] ?? 1,
            'dose_label'        => $data['dose_label'] ?? null,
            'administered_date' => $data['administered_date'] ?? null,
            'administered_by'   => $data['administered_by'] ?? null,
            'batch_no'          => $data['batch_no'] ?? null,
            'next_due_date'     => $data['next_due_date'] ?? null,
            'notes'             => $data['notes'] ?? null,
            'status'            => isset($data['administered_date']) ? 'given' : 'pending',
            'created_by'        => auth()->id(),
        ]);
    }

    public function markVaccineGiven(VaccinationRecord $record, array $data): VaccinationRecord
    {
        $record->update([
            'administered_date' => $data['administered_date'] ?? now()->toDateString(),
            'administered_by'   => $data['administered_by'] ?? null,
            'batch_no'          => $data['batch_no'] ?? $record->batch_no,
            'next_due_date'     => $data['next_due_date'] ?? $record->next_due_date,
            'notes'             => $data['notes'] ?? $record->notes,
            'status'            => 'given',
        ]);

        // Audit H4: auto-create next dose record if next_due_date is set
        // Only create if a next dose doesn't already exist for this person + vaccine + dose+1
        $nextDoseDate = $data['next_due_date'] ?? $record->next_due_date;
        if ($nextDoseDate) {
            $nextDoseNo = ($record->dose_number ?? 1) + 1;
            $exists = VaccinationRecord::where('person_id', $record->person_id)
                ->where('person_type', $record->person_type)
                ->where('vaccine_name', $record->vaccine_name)
                ->where('dose_number', $nextDoseNo)
                ->exists();

            if (! $exists) {
                VaccinationRecord::create([
                    'person_id'         => $record->person_id,
                    'person_type'       => $record->person_type,
                    'vaccine_name'      => $record->vaccine_name,
                    'dose_number'       => $nextDoseNo,
                    'dose_label'        => "Dose {$nextDoseNo}",
                    'administered_date' => null,
                    'next_due_date'     => $nextDoseDate,
                    'status'            => 'pending',
                    'notes'             => "Auto-scheduled from Dose {$record->dose_number} given on {$record->administered_date}",
                    'created_by'        => auth()->id(),
                ]);
            }
        }

        return $record;
    }

    public function skipVaccine(VaccinationRecord $record, ?string $notes = null): VaccinationRecord
    {
        $record->update([
            'status' => 'skipped',
            'notes'  => $notes ?? $record->notes,
        ]);

        return $record;
    }

    // ══════════════════════════════════════════════════════════════════
    // DASHBOARD STATS
    // ══════════════════════════════════════════════════════════════════

    public function getDashboardStats(): array
    {
        return [
            'today_visits'          => ClinicVisit::today()->count(),
            'today_student_visits'  => ClinicVisit::today()->students()->count(),
            'today_staff_visits'    => ClinicVisit::today()->staff()->count(),
            'active_clinic'         => ClinicVisit::where('status', 'under_observation')->count(),
            'referred_this_month'   => ClinicVisit::where('referred', true)
                                            ->whereMonth('visit_date', now()->month)->count(),
            'overdue_vaccinations'  => VaccinationRecord::overdue()->count(),
            'due_soon_vaccinations' => VaccinationRecord::dueSoon(30)->count(),
            'students_with_record'  => StudentHealthRecord::count(),
            'staff_with_record'     => StaffHealthRecord::count(),
            // Audit H3: surface critical vital alerts from last 24h
            'vital_alerts_24h'      => ClinicVisit::where('vital_alert', true)
                                            ->where('created_at', '>=', now()->subHours(24))->count(),
            // Audit H8: follow-ups due today
            'follow_ups_today'      => ClinicVisit::whereDate('follow_up_date', today())
                                            ->where('status', '!=', 'discharged')->count(),
        ];
    }

    // ══════════════════════════════════════════════════════════════════
    // HELPERS
    // ══════════════════════════════════════════════════════════════════

    private function calcBmi(?float $heightCm, ?float $weightKg): ?float
    {
        if (! $heightCm || ! $weightKg || $heightCm <= 0) {
            return null;
        }

        $heightM = $heightCm / 100;

        return round($weightKg / ($heightM * $heightM), 2);
    }
}
