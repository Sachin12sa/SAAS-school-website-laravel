<?php

namespace App\Http\Controllers\Tenant\SMS\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\Finance\BadDebtRecord;
use App\Models\Finance\Invoice;
use App\Models\Finance\PaymentMethodMapping;
use App\Services\Finance\BadDebtService;
use Illuminate\Http\Request;

class BadDebtController extends Controller
{
    public function __construct(private BadDebtService $service) {}

    public function index()
    {
        $records = BadDebtRecord::with(['student:id,name,admission_number', 'invoice'])
            ->when(request('status'), fn ($q) => $q->where('status', request('status')))
            ->orderByDesc('write_off_date')->paginate(25)->withQueryString();

        $totalWrittenOff  = BadDebtRecord::sum('written_off_amount');
        $totalRecovered   = BadDebtRecord::sum('recovered_amount');

        return view('tenant.sms.admin.finance.bad_debt.index', compact('records', 'totalWrittenOff', 'totalRecovered'));
    }

    public function writeOff(Request $request)
    {
        $data = $request->validate([
            'fee_invoice_id' => 'required|exists:fee_invoices_v2,id',
            'amount'         => 'required|numeric|min:0.01',
            'reason'         => 'required|string|max:500',
        ]);

        try {
            $record = $this->service->writeOff($data['fee_invoice_id'], $data['amount'], $data['reason']);
            return redirect()->route('admin.finance.bad-debt.index')
                ->with('success', "Rs. " . number_format($data['amount'], 2) . " written off as bad debt.");
        } catch (\Exception $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function recover(Request $request, BadDebtRecord $badDebtRecord)
    {
        $data = $request->validate([
            'amount'             => 'required|numeric|min:0.01',
            'payment_method_key' => 'required|string|max:30',
        ]);

        try {
            $this->service->recordRecovery($badDebtRecord->id, $data['amount'], $data['payment_method_key']);
            return back()->with('success', "Recovery of Rs. " . number_format($data['amount'], 2) . " recorded.");
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function writeOffForm()
    {
        $overdueInvoices = Invoice::overdue()
            ->with('student:id,name,admission_number')
            ->orderBy('due_date')
            ->get();

        return view('tenant.sms.admin.finance.bad_debt.write_off_form', compact('overdueInvoices'));
    }
}
