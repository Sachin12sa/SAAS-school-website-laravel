<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessStudentImportJob;
use App\Models\ClassModel;
use App\Models\ClassSectionModel;
use App\Models\ImportBatch;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdmissionImportController extends Controller
{
    // ── Index ────────────────────────────────────────────────────────────────────
    public function index()
    {
        return view('tenant.sms.admin.admission.import', [
            'batches' => ImportBatch::latest()->where('user_id', Auth::id())->paginate(20),
            'classes' => ClassModel::getClass(),
        ]);
    }

    // ── Store — detect mode and handle accordingly ───────────────────────────────
    public function store(Request $request)
    {
        $request->validate([
            'mode' => 'required|in:classwise,bulk',
            'csv_file' => 'required|file|max:5120|mimetypes:text/csv,text/plain,application/csv,application/octet-stream',
            'class_id' => 'required_if:mode,classwise|nullable|integer|exists:classes,id',
            'section_id' => 'nullable|integer|exists:class_sections,id',
        ]);

        $file = $request->file('csv_file');
        $tenantId = tenant('id');

        // Count data rows
        $handle = fopen($file->getRealPath(), 'r');
        $totalRows = 0;
        $isHeader = true;
        while (($row = fgetcsv($handle, 2000, ',')) !== false) {
            if ($isHeader) {
                $isHeader = false;

                continue;
            }
            if (array_filter(array_map('trim', $row))) {
                $totalRows++;
            }
        }
        fclose($handle);

        if ($totalRows === 0) {
            return back()->with('warning', 'The CSV file appears empty or has no data rows.');
        }

        $storedPath = $file->store('imports/'.$tenantId, 'local');

        // ── Class-wise mode ──────────────────────────────────────────────────────
        if ($request->mode === 'classwise') {
            $batch = ImportBatch::create([
                'tenant_id' => $tenantId,
                'user_id' => Auth::id(),
                'filename' => $file->getClientOriginalName(),
                'file_path' => $storedPath,
                'status' => 'queued',
                'mode' => 'classwise',
                'mapped_class_id' => $request->class_id,
                'mapped_section_id' => $request->section_id ?: null,
                'total_rows' => $totalRows,
            ]);

            ProcessStudentImportJob::dispatchSync($batch->id, $tenantId);

            return back()->with('success',
                "Class-wise import complete — {$totalRows} student(s) processed."
            );
        }

        // ── Bulk mode — parse CSV for unique class/section pairs ─────────────────
        $handle = fopen($file->getRealPath(), 'r');
        $header = null;
        $pairs = [];

        while (($row = fgetcsv($handle, 2000, ',')) !== false) {
            if ($header === null) {
                $header = array_map('trim', $row);

                continue;
            }
            if (! array_filter(array_map('trim', $row))) {
                continue;
            }

            while (count($row) < count($header)) {
                $row[] = '';
            }
            $data = array_combine($header, array_map('trim', $row));

            $cls = $data['class'] ?? $data['class_id'] ?? '';
            $sec = $data['section'] ?? $data['section_id'] ?? '';

            if ($cls !== '') {
                $key = trim($cls).'|'.trim($sec);
                $pairs[$key] = ['class_raw' => trim($cls), 'section_raw' => trim($sec)];
            }
        }
        fclose($handle);

        $batch = ImportBatch::create([
            'tenant_id' => $tenantId,
            'user_id' => Auth::id(),
            'filename' => $file->getClientOriginalName(),
            'file_path' => $storedPath,
            'status' => 'mapping',   // waiting for admin to map classes
            'mode' => 'bulk',
            'total_rows' => $totalRows,
            'csv_class_pairs' => array_values($pairs),
        ]);

        if (empty($pairs)) {
            // No class column in CSV — go straight to import without mapping
            $batch->update(['status' => 'queued', 'class_mapping' => []]);
            ProcessStudentImportJob::dispatchSync($batch->id, $tenantId);

            return back()->with('success', "Import complete — {$totalRows} student(s) processed (no class column found).");
        }

        return redirect()->route('admin.admission.import.mapping', $batch->id)
            ->with('info', 'Map the class and section names from your CSV to the school\'s classes below.');
    }

    // ── Mapping — show the class/section mapping form ────────────────────────────
    public function mapping(int $id)
    {
        $batch = ImportBatch::where('id', $id)
            ->where('user_id', Auth::id())
            ->where('status', 'mapping')
            ->firstOrFail();

        $classes = ClassModel::getClass();
        $sections = ClassSectionModel::where('is_delete', 0)
            ->get(['id', 'class_id', 'name'])
            ->groupBy('class_id');

        return view('tenant.sms.admin.admission.import_mapping', [
            'batch' => $batch,
            'classes' => $classes,
            'sections' => $sections,
        ]);
    }

    // ── Apply mapping — save mapping JSON and trigger the job ────────────────────
    public function applyMapping(Request $request, int $id)
    {
        $batch = ImportBatch::where('id', $id)
            ->where('user_id', Auth::id())
            ->where('status', 'mapping')
            ->firstOrFail();

        // Build mapping from submitted form: mapping[key][class_id] + mapping[key][section_id]
        $raw = $request->input('mapping', []);
        $mapping = [];

        foreach ($raw as $key => $ids) {
            $mapping[urldecode($key)] = [
                'class_id' => ! empty($ids['class_id']) ? (int) $ids['class_id'] : null,
                'section_id' => ! empty($ids['section_id']) ? (int) $ids['section_id'] : null,
            ];
        }

        $batch->update(['status' => 'queued', 'class_mapping' => $mapping]);

        ProcessStudentImportJob::dispatchSync($batch->id, tenant('id'));

        return redirect()->route('admin.admission.import')
            ->with('success', "Bulk import complete — {$batch->total_rows} student(s) processed.");
    }

    // ── Rollback — delete all students created by this batch ─────────────────────
    public function rollback(int $id)
    {
        $batch = ImportBatch::where('id', $id)
            ->where('user_id', Auth::id())
            ->where('status', 'completed')
            ->firstOrFail();

        $tenantId = tenant('id');

        // Primary: delete by stamped batch ID (imports after the column was added)
        $deleted = User::withoutGlobalScope('tenant')
            ->where('tenant_id', $tenantId)
            ->where('import_batch_id', $id)
            ->where('user_type', 3)
            ->delete();

        // Fallback: time-window delete for batches imported before import_batch_id existed
        if ($deleted === 0 && $batch->completed_at) {
            $deleted = User::withoutGlobalScope('tenant')
                ->where('tenant_id', $tenantId)
                ->where('user_type', 3)
                ->whereBetween('created_at', [
                    $batch->created_at->subSeconds(10),
                    $batch->completed_at->addSeconds(10),
                ])
                ->delete();
        }

        $batch->update([
            'status' => 'cancelled',
            'processed_rows' => 0,
            'completed_at' => now(),
        ]);

        return back()->with('success', "Rolled back import — {$deleted} student(s) removed.");
    }

    // ── Cancel ───────────────────────────────────────────────────────────────────
    public function cancel(int $id)
    {
        $batch = ImportBatch::where('id', $id)->where('user_id', Auth::id())->firstOrFail();

        if (in_array($batch->status, ['queued', 'processing', 'mapping'])) {
            $batch->update(['status' => 'cancelled', 'completed_at' => now()]);
        }

        return back()->with('info', 'Import cancelled.');
    }

    // ── Status JSON (for polling) ────────────────────────────────────────────────
    public function show(int $id)
    {
        $batch = ImportBatch::findOrFail($id);

        return response()->json([
            'status' => $batch->status,
            'total_rows' => $batch->total_rows,
            'processed_rows' => $batch->processed_rows,
            'failed_rows' => $batch->failed_rows,
            'errors' => $batch->errors ?? [],
            'completed_at' => $batch->completed_at?->toDateTimeString(),
        ]);
    }

    // ── Get sections by class (AJAX for mapping dropdowns) ───────────────────────
    public function getSectionsForMapping(Request $request)
    {
        $sections = ClassSectionModel::where('class_id', $request->class_id)
            ->where('is_delete', 0)
            ->get(['id', 'name']);

        return response()->json($sections);
    }

    // ── Download Template ────────────────────────────────────────────────────────
    public function downloadTemplate()
    {
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="students_import_template.csv"',
        ];

        $columns = [
            'admission_number', 'name', 'last_name', 'dob', 'gender',
            'blood_group', 'religion', 'phone_number', 'email',
            'address', 'class', 'section',
            'father_name', 'mother_name', 'parent_email', 'parent_phone',
            'password',
        ];

        $sampleRow = [
            '',           // admission_number
            'Ram',        // name
            'Sharma',     // last_name
            '2010-05-20', // dob
            'Male',       // gender
            'A+',         // blood_group
            'Hindu',      // religion
            '9800000001', // phone_number
            'ram.sharma@example.com',
            'Kathmandu-4',
            'Grade 1',    // class  ← text name or leave blank
            'A',          // section ← text name or leave blank
            'Shyam Sharma',
            'Sita Sharma',
            'parent@example.com',
            '9800000002',
            '',           // password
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
