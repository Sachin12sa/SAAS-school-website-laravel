<?php

namespace App\Http\Controllers\Tenant\SMS\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\AcademicSessionModel;
use App\Models\ClassModel;
use App\Models\Finance\OpeningBalance;
use App\Models\User;
use App\Services\Finance\OpeningBalanceService;
use Illuminate\Http\Request;

class OpeningBalanceController extends Controller
{
    public function __construct(private OpeningBalanceService $service) {}

    /**
     * Ledger sheet: list all students for a session with debit/credit columns.
     */
    public function index()
    {
        $currentSession = AcademicSessionModel::getCurrent();
        $sessionId = (int) request('session_id', $currentSession?->id);
        $classId   = request('class_id');

        $sessions = AcademicSessionModel::orderByDesc('start_date')->get();
        $classes  = ClassModel::getClass();
        $balances = $sessionId
            ? $this->service->getLedgerForSession($sessionId, $classId ?: null)
            : collect();

        $totals = [
            'total_debit'  => $balances->sum('opening_debit'),
            'total_credit' => $balances->sum('opening_credit'),
            'net'          => $balances->sum('net_balance'),
        ];

        return view('tenant.sms.admin.finance.opening_balances.index',
            compact('sessions', 'classes', 'sessionId', 'classId', 'balances', 'totals')
        );
    }

    /**
     * Save/update a single student's opening balance via inline form.
     */
    public function upsert(Request $request)
    {
        $data = $request->validate([
            'student_id'          => 'required|exists:users,id',
            'academic_session_id' => 'required|exists:academic_sessions,id',
            'opening_debit'       => 'nullable|numeric|min:0',
            'opening_credit'      => 'nullable|numeric|min:0',
            'source_description'  => 'nullable|string|max:255',
        ]);

        try {
            $this->service->importForStudent(
                (int) $data['student_id'],
                (int) $data['academic_session_id'],
                (float) ($data['opening_debit']  ?? 0),
                (float) ($data['opening_credit'] ?? 0),
                $data['source_description'] ?? null,
            );

            return redirect()->route('admin.finance.opening-balances.index', [
                'session_id' => $data['academic_session_id'],
            ])->with('success', 'Opening balance saved.');
        } catch (\Exception $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    /**
     * CSV bulk import form.
     */
    public function importForm()
    {
        $sessions = AcademicSessionModel::orderByDesc('start_date')->get();
        return view('tenant.sms.admin.finance.opening_balances.import', compact('sessions'));
    }

    /**
     * Process CSV upload.
     */
    public function importCsv(Request $request)
    {
        $data = $request->validate([
            'academic_session_id' => 'required|exists:academic_sessions,id',
            'csv_file'            => 'required|file|mimes:csv,txt|max:2048',
        ]);

        $results = $this->service->importFromCsv(
            $request->file('csv_file'),
            (int) $data['academic_session_id'],
        );

        $msg = "Import complete: {$results['success']} saved, {$results['skipped']} skipped.";
        if (!empty($results['errors'])) {
            $msg .= ' Errors: ' . implode('; ', array_slice($results['errors'], 0, 3));
        }

        return redirect()->route('admin.finance.opening-balances.index', [
            'session_id' => $data['academic_session_id'],
        ])->with($results['skipped'] > 0 ? 'error' : 'success', $msg);
    }

    /**
     * Auto-generate from the previous session's unpaid invoices.
     */
    public function autoGenerate(Request $request)
    {
        $data = $request->validate([
            'from_session_id' => 'required|exists:academic_sessions,id',
            'to_session_id'   => 'required|exists:academic_sessions,id|different:from_session_id',
        ]);

        $count = $this->service->generateFromPreviousSession(
            (int) $data['from_session_id'],
            (int) $data['to_session_id'],
        );

        return redirect()->route('admin.finance.opening-balances.index', [
            'session_id' => $data['to_session_id'],
        ])->with('success', "Generated opening balances for {$count} student(s) from previous session.");
    }

    /**
     * Verify (tick off) a set of balances.
     */
    public function verify(Request $request)
    {
        $data = $request->validate([
            'ids'        => 'required|array',
            'ids.*'      => 'exists:opening_balances,id',
            'session_id' => 'nullable|integer',
        ]);

        $count = $this->service->verify($data['ids']);
        return back()->with('success', "{$count} balance(s) marked as verified.");
    }

    /**
     * AJAX: get students for a class (for the inline entry row).
     */
    public function studentsByClass(Request $request)
    {
        $students = User::where('user_type', 3)
            ->where('class_id', $request->input('class_id'))
            ->where('is_delete', 0)
            ->select('id', 'name', 'admission_number')
            ->orderBy('name')
            ->get();

        return response()->json($students);
    }
}
