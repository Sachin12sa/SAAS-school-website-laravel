<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\FinanceApprovalRequest;
use App\Models\HostelViolation;
use App\Models\HostelMaintenance;
use App\Models\InventoryProduct;
use App\Models\InventoryPurchase;
use App\Models\InventoryPurchaseRequest;
use App\Models\OfficeAccount;
use App\Models\OfficeTransaction;
use App\Models\OfficeVoucherHead;
use App\Models\StaffAward;
use App\Models\StaffAdvanceSalary;
use App\Models\StaffLoan;
use App\Models\BookIssue;
use App\Models\BusMaintenance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class FinanceApprovalController extends Controller
{
    public function index(Request $request)
    {
        $this->ensureFinanceEnabled();

        $requests = FinanceApprovalRequest::with(['source', 'requester', 'reviewer', 'officeAccount'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('request_type'), fn ($q) => $q->where('request_type', $request->request_type))
            ->orderByRaw("FIELD(status, 'pending', 'approved', 'rejected')")
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('tenant.sms.admin.finance.approvals', [
            'requests' => $requests,
            'accounts' => OfficeAccount::orderBy('account_name')->get(),
            'summary' => [
                'pending' => FinanceApprovalRequest::where('status', 'pending')->count(),
                'approved' => FinanceApprovalRequest::where('status', 'approved')->count(),
                'rejected' => FinanceApprovalRequest::where('status', 'rejected')->count(),
            ],
        ]);
    }

    public function approve(Request $request, FinanceApprovalRequest $financeApprovalRequest)
    {
        $this->ensureFinanceEnabled();
        abort_unless($financeApprovalRequest->status === 'pending', 422, 'This request has already been processed.');

        $data = $request->validate([
            'office_account_id' => 'nullable|exists:office_accounts,id',
            'notes' => 'nullable|string|max:500',
            'inventory_approved_amount' => 'nullable|numeric|min:0',
            'inventory_payment_method' => 'nullable|string|max:80',
            'maintenance_cost' => 'nullable|numeric|min:0',
            'maintenance_payment_method' => 'nullable|in:cash,bank_transfer,cheque,online',
            'maintenance_invoice_number' => 'nullable|string|max:80',
            'maintenance_done_by' => 'nullable|string|max:100',
            'hostel_maintenance_cost' => 'nullable|numeric|min:0',
            'hostel_maintenance_payment_method' => 'nullable|string|max:80',
            'hostel_maintenance_invoice_number' => 'nullable|string|max:80',
        ]);

        DB::transaction(function () use ($financeApprovalRequest, $data) {
            if (in_array($financeApprovalRequest->request_type, ['inventory_purchase', 'inventory_purchase_request'], true)) {
                abort_if(blank($data['office_account_id'] ?? null), 422, 'Select an office account before approving an inventory purchase.');
                abort_if(blank($data['inventory_payment_method'] ?? null), 422, 'Choose how the inventory purchase will be paid.');
                $financeApprovalRequest->update([
                    'amount' => $data['inventory_approved_amount'] ?? $financeApprovalRequest->amount,
                    'metadata' => array_merge($financeApprovalRequest->metadata ?? [], [
                        'payment_method' => $data['inventory_payment_method'],
                    ]),
                ]);
                $financeApprovalRequest->refresh();
            }
            if ($financeApprovalRequest->request_type === 'transport_maintenance') {
                abort_if(blank($data['maintenance_cost'] ?? null), 422, 'Enter the approved maintenance cost.');
                abort_if(blank($data['maintenance_payment_method'] ?? null), 422, 'Choose the maintenance payment method.');
                $financeApprovalRequest->update([
                    'amount' => $data['maintenance_cost'],
                    'metadata' => array_merge($financeApprovalRequest->metadata ?? [], [
                        'cost' => $data['maintenance_cost'],
                        'payment_method' => $data['maintenance_payment_method'],
                        'invoice_number' => $data['maintenance_invoice_number'] ?? null,
                        'done_by' => $data['maintenance_done_by'] ?? null,
                    ]),
                ]);
            }
            if ($financeApprovalRequest->request_type === 'hostel_maintenance') {
                abort_if(blank($data['hostel_maintenance_cost'] ?? null), 422, 'Enter the approved hostel maintenance cost.');
                abort_if(blank($data['hostel_maintenance_payment_method'] ?? null), 422, 'Choose the hostel maintenance payment method.');
                $financeApprovalRequest->update([
                    'amount' => $data['hostel_maintenance_cost'],
                    'metadata' => array_merge($financeApprovalRequest->metadata ?? [], [
                        'cost' => $data['hostel_maintenance_cost'],
                        'payment_method' => $data['hostel_maintenance_payment_method'],
                        'invoice_number' => $data['hostel_maintenance_invoice_number'] ?? null,
                    ]),
                ]);
                $financeApprovalRequest->refresh();
            }
            $this->finalizeApprovedRequest($financeApprovalRequest, $data['office_account_id'] ?? null);

            $financeApprovalRequest->update([
                'status' => 'approved',
                'reviewed_by' => Auth::id(),
                'reviewed_at' => now(),
                'office_account_id' => $data['office_account_id'] ?? null,
                'notes' => $data['notes'] ?? $financeApprovalRequest->notes,
            ]);
        });

        return back()->with('success', 'Finance request approved.');
    }

    public function reject(Request $request, FinanceApprovalRequest $financeApprovalRequest)
    {
        $this->ensureFinanceEnabled();
        abort_unless($financeApprovalRequest->status === 'pending', 422, 'This request has already been processed.');

        $data = $request->validate([
            'rejection_reason' => 'required|string|max:500',
        ]);

        DB::transaction(function () use ($financeApprovalRequest, $data) {
            $this->finalizeRejectedRequest($financeApprovalRequest, $data['rejection_reason']);

            $financeApprovalRequest->update([
                'status' => 'rejected',
                'reviewed_by' => Auth::id(),
                'reviewed_at' => now(),
                'rejection_reason' => $data['rejection_reason'],
            ]);
        });

        return back()->with('success', 'Finance request rejected.');
    }

    private function finalizeApprovedRequest(FinanceApprovalRequest $approval, ?int $officeAccountId): void
    {
        match ($approval->request_type) {
            'inventory_purchase' => $this->approveInventoryPurchase($approval, $officeAccountId),
            'inventory_purchase_request' => $this->approveInventoryPurchaseRequest($approval),
            'staff_loan' => $this->approveStaffLoan($approval, $officeAccountId),
            'cash_award' => $this->approveCashAward($approval, $officeAccountId),
            'advance_salary' => $this->approveAdvanceSalary($approval, $officeAccountId),
            'library_fine_waiver' => $this->approveLibraryFineWaiver($approval),
            'hostel_fine_waiver' => $this->approveHostelFineWaiver($approval),
            'transport_maintenance' => $this->approveTransportMaintenance($approval, $officeAccountId),
            'hostel_maintenance' => $this->approveHostelMaintenance($approval, $officeAccountId),
            default => null,
        };
    }

    private function finalizeRejectedRequest(FinanceApprovalRequest $approval, string $reason): void
    {
        match ($approval->request_type) {
            'inventory_purchase' => $approval->source instanceof InventoryPurchase
                ? $approval->source->update(['purchase_status' => 'cancelled'])
                : null,
            'inventory_purchase_request' => $approval->source instanceof InventoryPurchaseRequest
                ? $approval->source->update(['status' => 'rejected'])
                : null,
            'transport_maintenance' => $approval->source instanceof BusMaintenance
                ? $approval->source->update([
                    'approval_status' => 'rejected',
                    'rejection_reason' => $reason,
                    'approved_by' => Auth::id(),
                    'approved_at' => now(),
                    'status' => 'cancelled',
                ])
                : null,
            'hostel_maintenance' => $approval->source instanceof HostelMaintenance
                ? $approval->source->update([
                    'approval_status' => 'rejected',
                    'rejection_reason' => $reason,
                    'approved_by' => Auth::id(),
                    'approved_at' => now(),
                    'status' => 'cancelled',
                ])
                : null,
            default => null,
        };
    }

    private function approveInventoryPurchase(FinanceApprovalRequest $approval, ?int $officeAccountId): void
    {
        $purchase = $approval->source;
        if (! $purchase instanceof InventoryPurchase) {
            return;
        }

        $metadata = $approval->metadata ?? [];
        $purchase->update([
            'purchase_status' => $metadata['purchase_status'] ?? 'ordered',
            'office_account_id' => $officeAccountId,
            'payment_status' => 'paid',
            'paid_amount' => $purchase->net_payable,
            'due_amount' => 0,
            'pay_via' => $metadata['payment_method'] ?? $purchase->pay_via ?: 'Cash',
        ]);

        $this->postExpense(
            $officeAccountId,
            (float) $purchase->net_payable,
            'Inventory Purchase',
            $purchase->bill_no,
            $purchase->purchase_date?->toDateString() ?? now()->toDateString(),
            $purchase->pay_via ?: 'Cash',
            $purchase->remarks
        );
    }

    private function approveInventoryPurchaseRequest(FinanceApprovalRequest $approval): void
    {
        $request = $approval->source;
        if (! $request instanceof InventoryPurchaseRequest) {
            return;
        }

        $request->update([
            'status' => 'approved',
            'approved_amount' => $approval->amount,
            'approved_at' => now(),
        ]);
    }

    private function approveStaffLoan(FinanceApprovalRequest $approval, ?int $officeAccountId): void
    {
        abort_if(! $officeAccountId, 422, 'Select an office account before approving a loan disbursement.');
        $loan = StaffLoan::create($approval->metadata ?? []);
        $approval->update(['source_type' => StaffLoan::class, 'source_id' => $loan->id]);

        $this->postExpense(
            $officeAccountId,
            (float) $loan->loan_amount,
            'Staff Loan Disbursement',
            'LOAN-'.$loan->id,
            $loan->disbursed_date?->toDateString() ?? now()->toDateString(),
            'Cash',
            $loan->purpose
        );
    }

    private function approveCashAward(FinanceApprovalRequest $approval, ?int $officeAccountId): void
    {
        abort_if(! $officeAccountId, 422, 'Select an office account before approving a cash award.');
        $award = StaffAward::create($approval->metadata ?? []);
        $approval->update(['source_type' => StaffAward::class, 'source_id' => $award->id]);

        $this->postExpense(
            $officeAccountId,
            (float) $award->cash_price,
            'Staff Cash Award',
            'AWARD-'.$award->id,
            $award->given_date?->toDateString() ?? now()->toDateString(),
            'Cash',
            $award->award_reason
        );
    }

    private function approveAdvanceSalary(FinanceApprovalRequest $approval, ?int $officeAccountId): void
    {
        abort_if(! $officeAccountId, 422, 'Select an office account before approving an advance salary payout.');
        $advance = $approval->source;
        if (! $advance instanceof StaffAdvanceSalary) {
            return;
        }

        $advance->update([
            'status' => 'approved',
            'paid_at' => now(),
            'office_account_id' => $officeAccountId,
        ]);

        $this->postExpense(
            $officeAccountId,
            (float) $advance->amount,
            'Advance Salary',
            'ADV-'.$advance->id,
            now()->toDateString(),
            'Cash',
            $advance->reason
        );
    }

    private function approveLibraryFineWaiver(FinanceApprovalRequest $approval): void
    {
        $issue = $approval->source;
        if (! $issue instanceof BookIssue) {
            return;
        }

        DB::table('book_issues')->where('id', $issue->id)->update([
            'fine_status' => 'waived',
            'fine_note' => $approval->metadata['reason'] ?? null,
            'fine_collected_by' => Auth::id(),
            'updated_at' => now(),
        ]);
    }

    private function approveHostelFineWaiver(FinanceApprovalRequest $approval): void
    {
        $violation = $approval->source;
        if (! $violation instanceof HostelViolation) {
            return;
        }

        $violation->update([
            'fine_status' => 'waived',
            'fine_note' => $approval->metadata['reason'] ?? null,
            'fine_collected_by' => Auth::id(),
        ]);
    }

    private function approveTransportMaintenance(FinanceApprovalRequest $approval, ?int $officeAccountId): void
    {
        $maintenance = $approval->source;
        if (! $maintenance instanceof BusMaintenance) {
            return;
        }

        abort_if(! $officeAccountId, 422, 'Select an office account before approving maintenance.');

        $metadata = $approval->metadata ?? [];
        $maintenance->update([
            'approval_status' => 'approved',
            'approved_by' => Auth::id(),
            'approved_at' => now(),
            'status' => 'completed',
            'cost' => (float) ($metadata['cost'] ?? $approval->amount),
            'payment_method' => $metadata['payment_method'] ?? null,
            'invoice_number' => $metadata['invoice_number'] ?? null,
            'done_by' => $metadata['done_by'] ?? $maintenance->done_by,
        ]);

        $this->postExpense(
            $officeAccountId,
            (float) ($maintenance->cost ?: $approval->amount),
            'Transport Maintenance',
            'MAINT-'.$maintenance->id,
            $maintenance->date?->toDateString() ?? now()->toDateString(),
            'Cash',
            $maintenance->remarks
        );
    }

    private function approveHostelMaintenance(FinanceApprovalRequest $approval, ?int $officeAccountId): void
    {
        $maintenance = $approval->source;
        if (! $maintenance instanceof HostelMaintenance) {
            return;
        }

        abort_if(! $officeAccountId, 422, 'Select an office account before approving hostel maintenance.');
        $metadata = $approval->metadata ?? [];
        $maintenance->update([
            'approval_status' => 'approved',
            'approved_by' => Auth::id(),
            'approved_at' => now(),
            'status' => 'approved',
            'cost' => (float) ($metadata['cost'] ?? $approval->amount),
            'payment_method' => $metadata['payment_method'] ?? null,
            'invoice_number' => $metadata['invoice_number'] ?? null,
        ]);

        $this->postExpense(
            $officeAccountId,
            (float) ($maintenance->cost ?: $approval->amount),
            'Hostel Maintenance',
            'HOSTEL-MAINT-'.$maintenance->id,
            $maintenance->requested_date?->toDateString() ?? now()->toDateString(),
            $maintenance->payment_method ?: 'Cash',
            $maintenance->description
        );
    }

    private function postExpense(?int $officeAccountId, float $amount, string $headName, string $refNo, string $date, string $payVia, ?string $remarks): void
    {
        if (! $officeAccountId || $amount <= 0) {
            return;
        }

        $account = OfficeAccount::lockForUpdate()->findOrFail($officeAccountId);
        $head = OfficeVoucherHead::firstOrCreate(
            ['name' => $headName, 'type' => 'expense'],
            ['status' => true]
        );
        $newBalance = (float) $account->current_balance - $amount;

        OfficeTransaction::create([
            'tenant_id' => tenant('id'),
            'office_account_id' => $account->id,
            'office_voucher_head_id' => $head->id,
            'type' => 'expense',
            'ref_no' => $refNo,
            'description' => trim($headName.' '.$refNo.'. '.$remarks),
            'pay_via' => $payVia,
            'amount' => $amount,
            'debit' => $amount,
            'credit' => 0,
            'balance_after' => $newBalance,
            'transaction_date' => $date,
            'created_by' => Auth::id(),
        ]);

        $account->update(['current_balance' => $newBalance]);
    }

    private function ensureFinanceEnabled(): void
    {
        $tenant = tenant();
        abort_unless(
            ! $tenant || $tenant->hasFeature('fee_management') || $tenant->hasFeature('office_accounting'),
            403
        );
    }
}
