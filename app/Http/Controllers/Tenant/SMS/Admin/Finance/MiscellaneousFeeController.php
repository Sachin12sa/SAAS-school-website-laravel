<?php

namespace App\Http\Controllers\Tenant\SMS\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\AcademicSessionModel;
use App\Models\ClassModel;
use App\Models\FeeType;
use App\Models\Finance\Invoice;
use App\Models\Finance\InvoiceLine;
use App\Models\User;
use App\Services\Finance\InvoiceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Miscellaneous Fee — add a one-off fee to multiple students filtered by grade/section/date range.
 */
class MiscellaneousFeeController extends Controller
{
    public function __construct(private InvoiceService $invoiceService) {}

    public function index()
    {
        $sessions = AcademicSessionModel::orderByDesc('start_date')->get();
        $classes  = ClassModel::where('is_delete', 0)->where('status', 0)->orderBy('id')->get();
        $feeTypes = FeeType::where('is_delete', 0)->where('status', 1)->orderBy('name')->get();

        return view('tenant.sms.admin.finance.invoices.miscellaneous', compact('sessions', 'classes', 'feeTypes'));
    }

    /**
     * Add a miscellaneous fee to all students in selected grades.
     * Creates a draft invoice for each (or adds a line to their existing draft).
     */
    public function create(Request $request)
    {
        $data = $request->validate([
            'session_id'    => 'nullable|exists:academic_sessions,id',
            'class_ids'     => 'required|array|min:1',
            'class_ids.*'   => 'exists:classes,id',
            'description'   => 'required|string|max:255',
            'amount'        => 'required|numeric|min:0.01',
            'fee_type_id'   => 'nullable|exists:fee_types,id',
            'due_date'      => 'nullable|date',
        ]);

        $sessionId = $data['session_id'] ?? AcademicSessionModel::getCurrent()?->id;

        // Get all students in selected classes
        $students = User::where('user_type', 3)
            ->where('is_delete', 0)
            ->whereIn('class_id', $data['class_ids'])
            ->get();

        if ($students->isEmpty()) {
            return back()->withInput()->with('error', 'No students found in the selected classes.');
        }

        $created = 0;
        $added   = 0;
        $errors  = [];

        DB::transaction(function () use ($students, $data, $sessionId, &$created, &$added, &$errors) {
            foreach ($students as $student) {
                try {
                    // Find or create a draft invoice for this student/session
                    $invoice = Invoice::forStudent($student->id)
                        ->where('status', 'draft')
                        ->when($sessionId, fn ($q) => $q->forSession($sessionId))
                        ->first();

                    if (!$invoice) {
                        $invoice = $this->invoiceService->createDraft($student->id, $sessionId);
                        $created++;
                    }

                    InvoiceLine::create([
                        'fee_invoice_id'  => $invoice->id,
                        'fee_type_id'     => $data['fee_type_id'] ?? null,
                        'description'     => $data['description'],
                        'quantity'        => 1,
                        'unit_amount'     => (float) $data['amount'],
                        'discount_amount' => 0,
                        'net_amount'      => (float) $data['amount'],
                        'sort_order'      => 99,
                        'line_type'       => 'additional',
                    ]);

                    $invoice->recalculate();
                    $added++;
                } catch (\Throwable $e) {
                    $errors[] = "{$student->name}: " . $e->getMessage();
                }
            }
        });

        $msg = "Miscellaneous fee added to {$added} student(s). {$created} new draft invoice(s) created.";
        if (!empty($errors)) {
            $msg .= ' Errors: ' . implode('; ', array_slice($errors, 0, 3));
        }

        return redirect()->route('admin.finance.invoices.miscellaneous')
            ->with(empty($errors) ? 'success' : 'error', $msg);
    }
}
