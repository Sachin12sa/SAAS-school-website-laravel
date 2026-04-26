<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicSessionModel;
use App\Models\ClassModel;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

/**
 * AdmissionImportController
 *
 * Handles bulk student import via CSV file.
 * Expected CSV columns: name, last_name, email, password, gender,
 *   date_of_birth, admission_date, roll_number, mobile_number, blood_group
 *
 * Rule 3: Thin controller — validate, parse, create, return counts.
 */
class AdmissionImportController extends Controller
{
    public function index()
    {
        $classes = ClassModel::getClass();
        return view('tenant.sms.admin.admission.import', compact('classes'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'class_id'   => 'required|integer|exists:classes,id',
            'section_id' => 'required|integer|exists:class_sections,id',
            'csv_file'   => 'required|file|mimes:csv,txt|max:2048',
        ]);

        $tenantId  = tenant('id');
        $sessionId = AcademicSessionModel::getCurrent()?->id;
        $classId   = $request->class_id;
        $sectionId = $request->section_id;

        $handle   = fopen($request->file('csv_file')->getRealPath(), 'r');
        $header   = null;
        $success  = 0;
        $errors   = 0;
        $errorMsg = [];

        while (($row = fgetcsv($handle, 1000, ',')) !== false) {
            // Skip header row
            if ($header === null) {
                $header = $row;
                continue;
            }

            // Map row to columns
            $data = array_combine($header, $row);

            $name  = trim($data['name'] ?? '');
            $email = trim($data['email'] ?? '');

            if (empty($name) || empty($email)) {
                $errors++;
                continue;
            }

            // Skip if email already exists for this tenant
            if (User::where('email', $email)->where('tenant_id', $tenantId)->exists()) {
                $errors++;
                $errorMsg[] = "Duplicate email: {$email}";
                continue;
            }

            try {
                User::create([
                    'tenant_id'      => $tenantId,
                    'user_type'      => 3,
                    'name'           => $name,
                    'last_name'      => trim($data['last_name'] ?? ''),
                    'email'          => $email,
                    'password'       => Hash::make(trim($data['password'] ?? 'password123')),
                    'gender'         => trim($data['gender'] ?? ''),
                    'date_of_birth'  => !empty($data['date_of_birth']) ? $data['date_of_birth'] : null,
                    'admission_date' => !empty($data['admission_date']) ? $data['admission_date'] : null,
                    'roll_number'    => trim($data['roll_number'] ?? ''),
                    'mobile_number'  => trim($data['mobile_number'] ?? ''),
                    'blood_group'    => trim($data['blood_group'] ?? ''),
                    'class_id'       => $classId,
                    'section_id'     => $sectionId,
                    'session_id'     => $sessionId,
                    'status'         => 1,
                    'is_delete'      => 0,
                ]);
                $success++;
            } catch (\Exception $e) {
                $errors++;
                $errorMsg[] = "Row failed: {$name} — " . $e->getMessage();
            }
        }

        fclose($handle);

        $message = "Import complete: {$success} imported, {$errors} skipped.";
        if (!empty($errorMsg)) {
            $message .= ' Errors: ' . implode('; ', array_slice($errorMsg, 0, 3));
        }

        $sessionKey = $errors > 0 ? 'warning' : 'success';
        return back()->with($sessionKey, $message);
    }

    public function sampleCsv()
    {
        $headers = [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => 'attachment; filename="students_import_sample.csv"',
        ];

        $columns = [
            'name', 'last_name', 'email', 'password', 'gender',
            'date_of_birth', 'admission_date', 'roll_number',
            'mobile_number', 'blood_group',
        ];

        $sampleRow = [
            'John', 'Doe', 'john.doe@example.com', 'password123', 'Male',
            '2010-01-15', '2026-04-01', '01',
            '9800000000', 'A+',
        ];

        $callback = function () use ($columns, $sampleRow) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, $columns);
            fputcsv($handle, $sampleRow);
            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }
}
