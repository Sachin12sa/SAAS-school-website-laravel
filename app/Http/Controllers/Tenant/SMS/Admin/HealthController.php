<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClassModel;
use App\Models\ClinicVisit;
use App\Models\HigherEd\Batch;
use App\Models\HigherEd\Program;
use App\Models\StaffHealthRecord;
use App\Models\StudentHealthRecord;
use App\Models\User;
use App\Models\VaccinationRecord;
use App\Services\HealthService;
use Illuminate\Http\Request;

class HealthController extends Controller
{
    public function __construct(private HealthService $service) {}

    // ══════════════════════════════════════════════════════════════════
    // DASHBOARD
    // ══════════════════════════════════════════════════════════════════

    public function dashboard()
    {
        $stats           = $this->service->getDashboardStats();
        $recentVisits    = ClinicVisit::with('person')->latest()->limit(10)->get();
        $overdueVaccines = VaccinationRecord::overdue()->with('person')->limit(10)->get();

        // Audit H8: surface follow-up visits due today
        $followUpsDue = ClinicVisit::whereDate('follow_up_date', today())
            ->where('status', '!=', 'discharged')
            ->with('person')->get();

        // Critical vital alerts from last 24 hours
        $vitalAlerts = ClinicVisit::where('vital_alert', true)
            ->where('created_at', '>=', now()->subHours(24))
            ->with('person')->latest()->get();

        return view('tenant.sms.admin.health.dashboard', compact(
            'stats', 'recentVisits', 'overdueVaccines', 'followUpsDue', 'vitalAlerts'
        ));
    }

    // ══════════════════════════════════════════════════════════════════
    // STUDENT HEALTH RECORDS
    // ══════════════════════════════════════════════════════════════════

    public function studentRecords(Request $request)
    {
        $query = User::where('user_type', 3)
            ->with('studentHealthRecord')
            ->orderBy('name');

        if ($request->input('he_mode') === 'higher_ed' && $request->filled('program_id')) {
            // ── Higher Education filter ──────────────────────────────
            $query->whereHas('programEnrollments', function ($q) use ($request) {
                $q->where('program_id', $request->program_id)->where('status', 'active');
                if ($request->filled('batch_id')) {
                    $q->where('batch_id', $request->batch_id);
                }
            });
        } elseif ($request->filled('class_id')) {
            // ── K-12 filter ──────────────────────────────────────────
            $query->where('class_id', $request->class_id);
        }

        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        $students = $query->paginate(25)->withQueryString();

        $getClass  = ClassModel::getClass();
        $programs  = Program::getActive();
        $heBatches = collect();
        $heEnabled = tenant()->hasFeature('higher_education');

        return view('tenant.sms.admin.health.students', compact('students', 'getClass', 'programs', 'heBatches', 'heEnabled'));
    }

    public function editStudentRecord(int $studentId)
    {
        $student = User::where('user_type', 3)->findOrFail($studentId);
        $record  = StudentHealthRecord::firstOrNew(['student_id' => $studentId]);

        return view('tenant.sms.admin.health.student_form', compact('student', 'record'));
    }

    public function saveStudentRecord(Request $request, int $studentId)
    {
        $data = $request->validate([
            'blood_group'               => 'nullable|string|max:10',
            'height'                    => 'nullable|numeric|min:0|max:300',
            'weight'                    => 'nullable|numeric|min:0|max:500',
            'vision_left'               => 'nullable|string|max:20',
            'vision_right'              => 'nullable|string|max:20',
            'allergies'                 => 'nullable|string',
            'chronic_conditions'        => 'nullable|string',
            'physical_disability'       => 'nullable|string',
            'emergency_contact_name'    => 'nullable|string|max:100',
            'emergency_contact_phone'   => 'nullable|string|max:20',
            'emergency_contact_relation'=> 'nullable|string|max:50',
            'notes'                     => 'nullable|string',
            'examined_by'               => 'nullable|integer|exists:users,id',
            'examined_date'             => 'nullable|date',
        ]);

        $this->service->saveStudentRecord($studentId, $data);

        return back()->with('success', 'Student health record saved.');
    }

    // ══════════════════════════════════════════════════════════════════
    // STAFF HEALTH RECORDS
    // ══════════════════════════════════════════════════════════════════

    public function staffRecords(Request $request)
    {
        $query = User::whereIn('user_type', [2, 5, 6])
            ->with('staffHealthRecord')
            ->orderBy('name');

        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        $staff = $query->paginate(25)->withQueryString();

        return view('tenant.sms.admin.health.staff', compact('staff'));
    }

    public function editStaffRecord(int $staffId)
    {
        $staff  = User::whereIn('user_type', [2, 5, 6])->findOrFail($staffId);
        $record = StaffHealthRecord::firstOrNew(['staff_id' => $staffId]);

        return view('tenant.sms.admin.health.staff_form', compact('staff', 'record'));
    }

    public function saveStaffRecord(Request $request, int $staffId)
    {
        $data = $request->validate([
            'blood_group'               => 'nullable|string|max:10',
            'height'                    => 'nullable|numeric|min:0|max:300',
            'weight'                    => 'nullable|numeric|min:0|max:500',
            'vision_left'               => 'nullable|string|max:20',
            'vision_right'              => 'nullable|string|max:20',
            'allergies'                 => 'nullable|string',
            'chronic_conditions'        => 'nullable|string',
            'physical_disability'       => 'nullable|string',
            'emergency_contact_name'    => 'nullable|string|max:100',
            'emergency_contact_phone'   => 'nullable|string|max:20',
            'emergency_contact_relation'=> 'nullable|string|max:50',
            'notes'                     => 'nullable|string',
            'examined_by'               => 'nullable|integer|exists:users,id',
            'examined_date'             => 'nullable|date',
        ]);

        $this->service->saveStaffRecord($staffId, $data);

        return back()->with('success', 'Staff health record saved.');
    }

    // ══════════════════════════════════════════════════════════════════
    // CLINIC VISITS
    // ══════════════════════════════════════════════════════════════════

    public function clinic(Request $request)
    {
        $query = ClinicVisit::with('person')->latest('visit_date');

        if ($request->filled('date')) {
            $query->whereDate('visit_date', $request->date);
        } else {
            $query->whereDate('visit_date', today());
        }

        if ($request->filled('person_type')) {
            $query->where('person_type', $request->person_type);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $visits = $query->paginate(25)->withQueryString();

        // Audit H5: select only needed columns for dropdowns — not full user objects
        $students = User::where('user_type', 3)->where('is_delete', 0)
            ->orderBy('name')->get(['id', 'name', 'last_name']);
        $staff = User::whereIn('user_type', [2, 5, 6])->where('is_delete', 0)
            ->orderBy('name')->get(['id', 'name', 'last_name']);

        // Today's follow-up visits due (Audit H8)
        $followUpsDue = ClinicVisit::whereDate('follow_up_date', today())
            ->where('status', '!=', 'discharged')
            ->with('person')->get();

        return view('tenant.sms.admin.health.clinic', compact('visits', 'students', 'staff', 'followUpsDue'));
    }

    public function storeClinicVisit(Request $request)
    {
        $data = $request->validate([
            'person_id'       => 'required|integer|exists:users,id',
            'person_type'     => 'required|in:student,staff',
            'visit_date'      => 'nullable|date',
            'visit_time'      => 'nullable|date_format:H:i',
            'complaint'       => 'nullable|string',
            'temperature'     => 'nullable|numeric|min:30|max:45',
            'pulse'           => 'nullable|integer|min:0|max:250',
            'blood_pressure'  => 'nullable|string|max:20',
            'treatment_given' => 'nullable|string',
            'medicines_given' => 'nullable|string',
            'rest_given'      => 'nullable|boolean',
            'referred'        => 'nullable|boolean',
            'referred_to'     => 'nullable|string|max:200',
            'follow_up_date'  => 'nullable|date',
            'follow_up_notes' => 'nullable|string',
            'status'          => 'nullable|in:treated,under_observation,discharged,referred',
            'examined_by'     => 'nullable|integer|exists:users,id',
        ]);

        // Audit H2: verify person_type matches the actual user type in DB
        $person = User::findOrFail($data['person_id']);
        $isStudent = $person->user_type == 3;
        $isStaff   = in_array($person->user_type, [2, 5, 6]);

        if ($data['person_type'] === 'student' && ! $isStudent) {
            return back()->withErrors(['person_id' => 'Selected person is not a student.'])->withInput();
        }
        if ($data['person_type'] === 'staff' && ! $isStaff) {
            return back()->withErrors(['person_id' => 'Selected person is not a staff member.'])->withInput();
        }

        // Audit H3: detect critical vitals
        $vitalAlert     = false;
        $vitalAlertNote = null;
        $alerts         = [];

        if (! empty($data['temperature'])) {
            $temp = (float) $data['temperature'];
            if ($temp >= 39.5)  $alerts[] = "High fever ({$temp}°C)";
            elseif ($temp < 35) $alerts[] = "Hypothermia ({$temp}°C)";
        }
        if (! empty($data['pulse'])) {
            $pulse = (int) $data['pulse'];
            if ($pulse > 150)  $alerts[] = "Tachycardia (pulse {$pulse} bpm)";
            elseif ($pulse < 50) $alerts[] = "Bradycardia (pulse {$pulse} bpm)";
        }
        if (! empty($alerts)) {
            $vitalAlert     = true;
            $vitalAlertNote = implode('; ', $alerts);
            $data['vital_alert']      = true;
            $data['vital_alert_note'] = $vitalAlertNote;
        }

        $this->service->createClinicVisit($data);

        $msg = 'Clinic visit recorded.';
        if ($vitalAlert) {
            $msg .= " ⚠ CRITICAL VITALS: {$vitalAlertNote} — please take immediate action.";
        }

        return back()->with($vitalAlert ? 'warning' : 'success', $msg);
    }

    public function updateClinicVisit(Request $request, ClinicVisit $visit)
    {
        $data = $request->validate([
            'complaint'       => 'nullable|string',
            'temperature'     => 'nullable|numeric|min:30|max:45',
            'pulse'           => 'nullable|integer|min:0|max:250',
            'blood_pressure'  => 'nullable|string|max:20',
            'treatment_given' => 'nullable|string',
            'medicines_given' => 'nullable|string',
            'rest_given'      => 'nullable|boolean',
            'referred'        => 'nullable|boolean',
            'referred_to'     => 'nullable|string|max:200',
            'follow_up_date'  => 'nullable|date',
            'follow_up_notes' => 'nullable|string',
            'status'          => 'nullable|in:treated,under_observation,discharged,referred',
            'examined_by'     => 'nullable|integer|exists:users,id',
        ]);

        $this->service->updateClinicVisit($visit, $data);

        return back()->with('success', 'Visit updated.');
    }

    public function dischargeVisit(Request $request, ClinicVisit $visit)
    {
        // Audit H1: guard against double-discharge
        if ($visit->status === 'discharged') {
            return back()->with('error', 'Patient has already been discharged.');
        }

        $this->service->dischargeVisit($visit, $request->input('follow_up_notes'));

        return back()->with('success', 'Patient discharged.');
    }

    // ══════════════════════════════════════════════════════════════════
    // VACCINATION RECORDS
    // ══════════════════════════════════════════════════════════════════

    public function vaccinations(Request $request)
    {
        $query = VaccinationRecord::with('person')->latest('administered_date');

        if ($request->filled('person_type')) {
            $query->where('person_type', $request->person_type);
        }

        if ($request->filled('status')) {
            if ($request->status === 'overdue') {
                $query->overdue();
            } elseif ($request->status === 'due_soon') {
                $query->dueSoon(30);
            } else {
                $query->where('status', $request->status);
            }
        }

        if ($request->filled('vaccine_name')) {
            $query->where('vaccine_name', 'like', '%' . $request->vaccine_name . '%');
        }

        $records  = $query->paginate(25)->withQueryString();
        // Audit H6: select only needed columns
        $students = User::where('user_type', 3)->where('is_delete', 0)
            ->orderBy('name')->get(['id', 'name', 'last_name']);
        $staff = User::whereIn('user_type', [2, 5, 6])->where('is_delete', 0)
            ->orderBy('name')->get(['id', 'name', 'last_name']);

        return view('tenant.sms.admin.health.vaccinations', compact('records', 'students', 'staff'));
    }

    public function storeVaccination(Request $request)
    {
        $data = $request->validate([
            'person_id'         => 'required|integer|exists:users,id',
            'person_type'       => 'required|in:student,staff',
            'vaccine_name'      => 'required|string|max:150',
            'dose_number'       => 'nullable|integer|min:1',
            'dose_label'        => 'nullable|string|max:50',
            'administered_date' => 'nullable|date',
            'administered_by'   => 'nullable|string|max:100',
            'batch_no'          => 'nullable|string|max:100',
            'next_due_date'     => 'nullable|date|after:administered_date',
            'notes'             => 'nullable|string',
        ]);

        $this->service->createVaccinationRecord($data);

        return back()->with('success', 'Vaccination record added.');
    }

    public function markVaccineGiven(Request $request, VaccinationRecord $record)
    {
        $data = $request->validate([
            'administered_date' => 'required|date',
            'administered_by'   => 'nullable|string|max:100',
            'batch_no'          => 'nullable|string|max:100',
            'next_due_date'     => 'nullable|date|after:administered_date',
            'notes'             => 'nullable|string',
        ]);

        $this->service->markVaccineGiven($record, $data);

        return back()->with('success', 'Vaccine marked as given.');
    }

    public function skipVaccine(Request $request, VaccinationRecord $record)
    {
        $this->service->skipVaccine($record, $request->input('notes'));

        return back()->with('success', 'Vaccine marked as skipped.');
    }
}
