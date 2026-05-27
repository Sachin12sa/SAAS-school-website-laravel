<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClassModel;
use App\Models\ClassSectionModel as ClassSection;
use App\Models\FeeType;
use App\Models\HigherEd\Batch as HEBatch;
use App\Models\HigherEd\Program as HEProgram;
use App\Models\StudentFee;
use App\Models\User;
use App\Services\FeeDefaulterPredictionService;
use App\Services\FeeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FeeController extends Controller
{
    public function __construct(
        private FeeService $service,
        private FeeDefaulterPredictionService $predictor,
    ) {}

    // ── Fee List ───────────────────────────────────────────────────────────

    public function index(Request $request)
    {
        $filters = $request->only(['student_id', 'class_id', 'section_id', 'fee_type_id', 'status', 'program_id', 'batch_id']);

        // Higher Ed: scope student_id filter to students in that program/batch
        if ($request->filled('program_id') && ! $request->filled('student_id')) {
            $heStudentIds = User::where('user_type', 3)
                ->where('is_delete', 0)
                ->whereHas('programEnrollments', fn ($q) => $q
                    ->where('program_id', $request->program_id)
                    ->where('status', 'active')
                    ->when($request->filled('batch_id'), fn ($q2) => $q2->where('batch_id', $request->batch_id))
                )
                ->pluck('id');
            $filters['student_ids'] = $heStudentIds->toArray();
        }

        $getRecord   = StudentFee::getGroupedByStudent($filters);
        $getClasses  = ClassModel::where('is_delete', 0)->orderBy('name')->get();
        $getSections = ClassSection::when($request->filled('class_id'),
            fn ($q) => $q->where('class_id', $request->class_id)
        )->orderBy('name')->get();
        $getStudents = $request->filled('class_id')
            ? $this->service->studentsInClass((int) $request->class_id)
            : collect();
        $getFeeTypes = FeeType::getActive();
        $summary     = StudentFee::getSummary();
        $programs    = HEProgram::getActive();
        $heBatches   = $request->filled('batch_id') ? HEBatch::forProgram((int) $request->program_id) : collect();
        $heEnabled   = tenant()->hasFeature('higher_education');

        // Fee Defaulter Prediction widget — only show when no filters applied
        // (so it always shows the full at-risk picture, not a filtered subset)
        $defaulterProfiles = collect();
        if (! $request->hasAny(['student_id', 'class_id', 'fee_type_id', 'status', 'program_id'])) {
            try {
                $defaulterProfiles = $this->predictor->getRiskProfiles();
            } catch (\Throwable) {
                // Non-critical — silently skip if prediction fails
            }
        }

        return view('tenant.sms.admin.fee.list', compact(
            'getRecord', 'getClasses', 'getSections',
            'getStudents', 'getFeeTypes', 'summary', 'programs', 'heBatches', 'heEnabled',
            'defaulterProfiles'
        ));
    }

    /** AJAX: return individual fee rows for one student (used by expand button in list). */
    public function studentFeesJson(int $studentId)
    {
        return response()->json(StudentFee::getStudentFeesForAjax($studentId));
    }

    // ── Assign Fees ────────────────────────────────────────────────────────

    public function create(Request $request)
    {
        $getClasses  = ClassModel::where('is_delete', 0)->orderBy('name')->get();
        $getStudents = $request->filled('class_id')
            ? $this->service->studentsInClass((int) $request->class_id)
            : collect();
        $getFeeTypes = FeeType::getActive();
        $programs    = HEProgram::getActive();
        $heBatches   = $request->filled('batch_id') ? HEBatch::forProgram((int) $request->program_id) : collect();
        $heEnabled   = tenant()->hasFeature('higher_education');

        // Pre-select student from query string (from ledger "Add Fee" button)
        $preStudent = $request->filled('student')
            ? User::find($request->student)
            : null;

        // All active students for client-side JS filtering (single/class/all modes)
        // Include program enrollment data for Higher Ed filtering
        $studentsJson = User::where('user_type', 3)
            ->where('is_delete', 0)
            ->where('status', 1)
            ->with('programEnrollments:id,student_id,program_id,batch_id')
            ->orderBy('name')
            ->get(['id', 'name', 'last_name', 'admission_number', 'class_id', 'section_id', 'roll_number'])
            ->map(fn ($s) => [
                'id'      => $s->id,
                'name'    => trim($s->name . ' ' . $s->last_name),
                'num'     => $s->admission_number,
                'cls'     => $s->class_id,
                'sec'     => $s->section_id,
                'roll'    => $s->roll_number,
                'prog'    => $s->programEnrollments->first()?->program_id,
                'batch'   => $s->programEnrollments->first()?->batch_id,
            ])
            ->values()
            ->toArray();

        return view('tenant.sms.admin.fee.add', compact(
            'getClasses', 'getStudents', 'getFeeTypes', 'preStudent', 'studentsJson', 'programs', 'heBatches', 'heEnabled'
        ));
    }

    public function store(Request $request)
    {
        $request->validate([
            'class_id'       => 'required|integer',
            'student_ids'    => 'required|array|min:1',
            'student_ids.*'  => 'integer',
            'fee_type_id'    => 'required|integer',
            'amount'         => 'required|numeric|min:0',
            'due_date'       => 'nullable|date',
            'discount_type'  => 'nullable|in:percent,flat',
            'discount_value' => 'nullable|numeric|min:0',
            'discount_reason'=> 'nullable|string|max:255',
            'final_amount'   => 'nullable|numeric|min:0',
            'remarks'        => 'nullable|string',
        ]);

        $count = $this->service->assignFees($request->all());

        return redirect(url('admin/fee/list'))
            ->with('success', "$count fee record(s) assigned successfully.");
    }

    // ── Edit Single Fee ────────────────────────────────────────────────────

    public function edit(int $id)
    {
        $getRecord   = StudentFee::with(['student', 'feeType'])->findOrFail($id);
        $getFeeTypes = FeeType::getActive();
        $getClasses  = ClassModel::where('is_delete', 0)->orderBy('name')->get();
        $getStudents = $getRecord->class_id
            ? $this->service->studentsInClass((int) $getRecord->class_id)
            : collect();

        return view('tenant.sms.admin.fee.edit', compact('getRecord', 'getFeeTypes', 'getClasses', 'getStudents'));
    }

    public function update(Request $request, int $id)
    {
        $request->validate([
            'fee_type_id'    => 'required|integer',
            'amount'         => 'required|numeric|min:0',
            'due_date'       => 'nullable|date',
            'discount_type'  => 'nullable|in:percent,flat',
            'discount_value' => 'nullable|numeric|min:0',
            'discount_reason'=> 'nullable|string|max:255',
            'final_amount'   => 'nullable|numeric|min:0',
            'remarks'        => 'nullable|string',
        ]);

        $sf = StudentFee::findOrFail($id);

        $gross    = (float) $request->amount;
        $discType = $request->discount_type;
        $discVal  = (float) ($request->discount_value ?? 0);
        $final    = $request->final_amount ?? $this->service->calcFinal($gross, $discType, $discVal);

        $sf->update([
            'fee_type_id'     => $request->fee_type_id,
            'amount'          => $gross,
            'discount_type'   => $discType ?: null,
            'discount_value'  => $discVal,
            'discount_reason' => $request->discount_reason,
            'final_amount'    => $final,
            'due_date'        => $request->due_date,
            'remarks'         => $request->remarks,
        ]);

        return redirect(url('admin/fee/list'))
            ->with('success', 'Fee record updated.');
    }

    // ── Soft Delete ────────────────────────────────────────────────────────

    public function destroy(int $id)
    {
        $sf = StudentFee::findOrFail($id);
        // Only allow delete if not yet paid
        if ($sf->status === 'paid') {
            return back()->with('error', 'Cannot delete a paid fee record.');
        }
        $sf->update(['is_delete' => 1]);

        return redirect(url('admin/fee/list'))
            ->with('success', 'Fee record deleted.');
    }

    // ── Collect Payment ────────────────────────────────────────────────────

    public function collectForm(int $studentId)
    {
        $student = User::with(['section'])->findOrFail($studentId);
        $fees    = StudentFee::getStudentFees($studentId)->where('status', '!=', 'paid');

        $cls = $student->class_id ? ClassModel::find($student->class_id) : null;
        $studentClass = $cls?->name ?? '';
        if ($student->section) {
            $studentClass .= ($studentClass ? ' — ' : '') . $student->section->name;
        }

        $prefix = 'admin';

        return view('tenant.sms.admin.fee.collect', compact(
            'student', 'fees', 'studentClass', 'prefix'
        ));
    }

    public function bulkCollect(Request $request, int $studentId)
    {
        $request->validate([
            'payment_method'           => 'required|string',
            'payment_date'             => 'required|date',
            'transaction_id'           => 'nullable|string|max:255',
            'remarks'                  => 'nullable|string',
            'payments'                 => 'required|array|min:1',
            'payments.*.fee_id'        => 'required|integer',
            'payments.*.paid_amount'   => 'required|numeric|min:0',
            'payments.*.discount_type' => 'nullable|in:percent,flat',
            'payments.*.discount_value'=> 'nullable|numeric|min:0',
        ]);

        $updated = $this->service->collectPayments(
            studentId:     $studentId,
            payments:      $request->payments,
            method:        $request->payment_method,
            paymentDate:   $request->payment_date,
            transactionId: $request->transaction_id ?? '',
            remarks:       $request->remarks ?? ''
        );

        if (empty($updated)) {
            return back()->with('error', 'No payments processed. Check amounts.');
        }

        $receiptNo      = $this->service->generateReceiptNo();
        $student        = User::with(['section'])->findOrFail($studentId);
        $fees           = collect($updated);
        $cls            = $student->class_id ? ClassModel::find($student->class_id) : null;
        $studentClass   = $cls?->name ?? '';
        if ($student->section) {
            $studentClass .= ($studentClass ? ' — ' : '') . $student->section->name;
        }
        $prefix         = 'admin';
        $amountPaidNow  = $fees->sum('paid_amount');
        $totalFeeAmount = $fees->sum('final_amount');
        $totalPaid      = $fees->sum('paid_amount');
        $totalBalance   = $fees->sum(fn($f) => $f->final_amount - $f->paid_amount);
        $isSingleFee    = $fees->count() === 1;
        $collectorName  = auth()->user()?->name ?? '';

        return view('tenant.sms.admin.fee.receipt', compact(
            'student', 'fees', 'receiptNo', 'studentClass', 'prefix',
            'amountPaidNow', 'totalFeeAmount', 'totalPaid', 'totalBalance',
            'isSingleFee', 'collectorName'
        ));
    }

    // ── Student Ledger ─────────────────────────────────────────────────────

    public function studentLedger(int $studentId)
    {
        $student      = User::with(['section'])->findOrFail($studentId);
        $fees         = StudentFee::getStudentFees($studentId);
        $totalAmount  = $fees->sum('final_amount');
        $totalPaid    = $fees->sum('paid_amount');
        $totalBalance = $fees->sum(fn($f) => $f->final_amount - $f->paid_amount);
        $paidCount    = $fees->where('status', 'paid')->count();
        $pendingCount = $fees->where('status', 'pending')->count();
        $overdueCount = $fees->filter(fn($f) => $f->status !== 'paid' && $f->due_date && $f->due_date->isPast())->count();

        return view('tenant.sms.admin.fee.student_ledger', compact(
            'student', 'fees', 'totalAmount', 'totalPaid', 'totalBalance',
            'paidCount', 'pendingCount', 'overdueCount'
        ));
    }

    // ── Invoice (printable) ────────────────────────────────────────────────

    public function invoice(int $studentId)
    {
        $student      = User::with(['section'])->findOrFail($studentId);
        $fees         = StudentFee::getStudentFees($studentId);
        $invoiceNo    = $this->service->generateInvoiceNo($studentId);
        $printDate    = now()->toDateString();
        $totalAmount  = $fees->sum('final_amount');
        $totalPaid    = $fees->sum('paid_amount');
        $totalBalance = $fees->sum(fn($f) => $f->final_amount - $f->paid_amount);

        return view('tenant.sms.admin.fee.invoice', compact(
            'student', 'fees', 'invoiceNo', 'printDate',
            'totalAmount', 'totalPaid', 'totalBalance'
        ));
    }

    // ── Fee Payment Report ─────────────────────────────────────────────────

    public function report(Request $request)
    {
        $period   = $request->input('period', 'monthly');
        $method   = $request->input('payment_method', '');
        $dateFrom = $request->input('date_from', '');
        $dateTo   = $request->input('date_to', '');
        $prefix   = 'admin';

        // ── Resolve date range from period ─────────────────────────
        $now = now();
        switch ($period) {
            case 'daily':
                $dateFrom = $now->toDateString();
                $dateTo   = $now->toDateString();
                break;
            case 'weekly':
                $dateFrom = $now->startOfWeek()->toDateString();
                $dateTo   = $now->endOfWeek()->toDateString();
                break;
            case 'monthly':
                $dateFrom = $now->startOfMonth()->toDateString();
                $dateTo   = $now->endOfMonth()->toDateString();
                break;
            case 'quarterly':
                $dateFrom = $now->firstOfQuarter()->toDateString();
                $dateTo   = $now->lastOfQuarter()->toDateString();
                break;
            case 'yearly':
                $dateFrom = $now->startOfYear()->toDateString();
                $dateTo   = $now->endOfYear()->toDateString();
                break;
            // 'custom' uses request values already set above
        }
        $trendFrom = $dateFrom ?: $now->startOfMonth()->toDateString();
        $trendTo   = $dateTo   ?: $now->endOfMonth()->toDateString();

        // ── Base query (paid records only for the report) ──────────
        $base = StudentFee::where('student_fees.is_delete', 0)
            ->where('student_fees.status', 'paid')
            ->join('users as s',       's.id',  '=', 'student_fees.student_id')
            ->join('classes as c',     'c.id',  '=', 'student_fees.class_id')
            ->join('fee_types as ft',  'ft.id', '=', 'student_fees.fee_type_id')
            ->leftJoin('class_sections as cs', 'cs.id', '=', 's.section_id');

        if ($dateFrom) $base->where('student_fees.payment_date', '>=', $dateFrom);
        if ($dateTo)   $base->where('student_fees.payment_date', '<=', $dateTo);
        if ($method)   $base->where('student_fees.payment_method', $method);

        // ── Summary stats ──────────────────────────────────────────
        $allRows = (clone $base)->select('student_fees.paid_amount', 'student_fees.payment_method')->get();
        $summary = [
            'total'  => $allRows->sum('paid_amount'),
            'count'  => $allRows->count(),
            'cash'   => $allRows->where('payment_method', 'cash')->sum('paid_amount'),
            'bank'   => $allRows->where('payment_method', 'bank')->sum('paid_amount'),
            'online' => $allRows->where('payment_method', 'online')->sum('paid_amount'),
        ];

        // ── By method ─────────────────────────────────────────────
        $byMethod = DB::table('student_fees')
            ->join('users as s', 's.id', '=', 'student_fees.student_id')
            ->where('student_fees.is_delete', 0)
            ->where('student_fees.status', 'paid')
            ->where('s.tenant_id', tenant('id'))
            ->when($dateFrom, fn($q) => $q->where('student_fees.payment_date', '>=', $dateFrom))
            ->when($dateTo,   fn($q) => $q->where('student_fees.payment_date', '<=', $dateTo))
            ->when($method,   fn($q) => $q->where('student_fees.payment_method', $method))
            ->selectRaw('payment_method, COUNT(*) as count, SUM(paid_amount) as total')
            ->groupBy('payment_method')
            ->get();

        // ── By fee type ────────────────────────────────────────────
        $byFeeType = DB::table('student_fees')
            ->join('fee_types as ft', 'ft.id', '=', 'student_fees.fee_type_id')
            ->join('users as s',       's.id', '=', 'student_fees.student_id')
            ->where('student_fees.is_delete', 0)
            ->where('student_fees.status', 'paid')
            ->where('s.tenant_id', tenant('id'))
            ->when($dateFrom, fn($q) => $q->where('student_fees.payment_date', '>=', $dateFrom))
            ->when($dateTo,   fn($q) => $q->where('student_fees.payment_date', '<=', $dateTo))
            ->when($method,   fn($q) => $q->where('student_fees.payment_method', $method))
            ->selectRaw('ft.name as fee_type_name, COUNT(*) as count, SUM(student_fees.paid_amount) as total')
            ->groupBy('ft.name')
            ->orderByDesc('total')
            ->get();

        // ── Daily trend (keyed by date) ───────────────────────────
        $trendRows = DB::table('student_fees')
            ->join('users as s', 's.id', '=', 'student_fees.student_id')
            ->where('student_fees.is_delete', 0)
            ->where('student_fees.status', 'paid')
            ->where('s.tenant_id', tenant('id'))
            ->when($trendFrom, fn($q) => $q->where('student_fees.payment_date', '>=', $trendFrom))
            ->when($trendTo,   fn($q) => $q->where('student_fees.payment_date', '<=', $trendTo))
            ->when($method,    fn($q) => $q->where('student_fees.payment_method', $method))
            ->selectRaw('DATE(student_fees.payment_date) as day, COUNT(*) as count, SUM(paid_amount) as total')
            ->groupBy('day')
            ->get();

        $dailyTrend = $trendRows->keyBy('day');

        // ── Paginated transactions ─────────────────────────────────
        $transactions = (clone $base)
            ->select(
                'student_fees.*',
                's.name as student_name', 's.last_name as student_last_name',
                's.admission_number',
                'ft.name as fee_type_name',
                'c.name as class_name',
                'cs.name as section_name'
            )
            ->orderByDesc('student_fees.payment_date')
            ->paginate(25);

        return view('tenant.sms.admin.fee.fee_payment_report', compact(
            'transactions', 'summary', 'byMethod', 'byFeeType', 'dailyTrend',
            'period', 'method', 'dateFrom', 'dateTo', 'trendFrom', 'trendTo', 'prefix'
        ));
    }

    // ── Report Invoice (printable) ────────────────────────────────────────────

    public function reportInvoice(Request $request)
    {
        $period   = $request->input('period', 'monthly');
        $method   = $request->input('payment_method', '');
        $dateFrom = $request->input('date_from', '');
        $dateTo   = $request->input('date_to', '');

        $now = now();
        switch ($period) {
            case 'daily':     $dateFrom = $now->toDateString(); $dateTo = $now->toDateString(); break;
            case 'weekly':    $dateFrom = $now->startOfWeek()->toDateString(); $dateTo = $now->endOfWeek()->toDateString(); break;
            case 'monthly':   $dateFrom = $now->startOfMonth()->toDateString(); $dateTo = $now->endOfMonth()->toDateString(); break;
            case 'quarterly': $dateFrom = $now->firstOfQuarter()->toDateString(); $dateTo = $now->lastOfQuarter()->toDateString(); break;
            case 'yearly':    $dateFrom = $now->startOfYear()->toDateString(); $dateTo = $now->endOfYear()->toDateString(); break;
        }

        $periodLabel = match($period) {
            'daily'     => 'Today',
            'weekly'    => 'This Week',
            'monthly'   => 'This Month',
            'quarterly' => 'This Quarter',
            'yearly'    => 'This Year',
            default     => 'Custom Period',
        };

        $base = DB::table('student_fees')
            ->join('users as s',      's.id',  '=', 'student_fees.student_id')
            ->join('fee_types as ft', 'ft.id', '=', 'student_fees.fee_type_id')
            ->where('student_fees.is_delete', 0)
            ->where('student_fees.status', 'paid')
            ->where('s.tenant_id', tenant('id'))
            ->when($dateFrom, fn($q) => $q->where('student_fees.payment_date', '>=', $dateFrom))
            ->when($dateTo,   fn($q) => $q->where('student_fees.payment_date', '<=', $dateTo))
            ->when($method,   fn($q) => $q->where('student_fees.payment_method', $method));

        $allTransactions = (clone $base)
            ->select('student_fees.*', 's.name as student_name', 's.last_name as student_last_name',
                's.admission_number', 'ft.name as fee_type_name')
            ->orderBy('student_fees.payment_date')
            ->get();

        $summary = [
            'total'  => $allTransactions->sum('paid_amount'),
            'count'  => $allTransactions->count(),
            'cash'   => $allTransactions->where('payment_method', 'cash')->sum('paid_amount'),
            'bank'   => $allTransactions->where('payment_method', 'bank')->sum('paid_amount'),
            'online' => $allTransactions->where('payment_method', 'online')->sum('paid_amount'),
        ];

        $byMethod = (clone $base)
            ->selectRaw('payment_method, COUNT(*) as count, SUM(paid_amount) as total')
            ->groupBy('payment_method')
            ->get();

        $byFeeType = (clone $base)
            ->selectRaw('ft.name as fee_type_name, COUNT(*) as count, SUM(student_fees.paid_amount) as total')
            ->groupBy('ft.name')
            ->orderByDesc('total')
            ->get();

        $reportNo     = 'RPT-' . strtoupper(substr(md5(uniqid()), 0, 8));
        $generatedBy  = auth()->user()?->name ?? 'Admin';
        $generatedDate = now()->toDateString();

        return view('tenant.sms.admin.fee.report_invoice', compact(
            'allTransactions', 'summary', 'byMethod', 'byFeeType',
            'period', 'periodLabel', 'method', 'dateFrom', 'dateTo',
            'reportNo', 'generatedBy', 'generatedDate'
        ));
    }

        // ── AJAX: students by class ────────────────────────────────────────────

    public function studentsByClass(Request $request)
    {
        $students = $this->service->studentsInClass((int) $request->class_id);
        return response()->json($students->map(fn($s) => [
            'id'               => $s->id,
            'name'             => $s->name . ' ' . $s->last_name,
            'admission_number' => $s->admission_number,
        ]));
    }

    // ── AJAX: sections by class ────────────────────────────────────────────

    public function sectionsByClass(Request $request)
    {
        $sections = ClassSection::where('class_id', $request->class_id)->orderBy('name')->get(['id', 'name']);
        return response()->json($sections);
    }
}
