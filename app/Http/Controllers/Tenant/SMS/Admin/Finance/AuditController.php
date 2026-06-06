<?php

namespace App\Http\Controllers\Tenant\SMS\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\Finance\FinanceAuditLog;
use App\Models\User;
use App\Services\Finance\AuditService;
use Illuminate\Http\Request;

class AuditController extends Controller
{
    public function index()
    {
        $logs = FinanceAuditLog::when(request('action'),     fn ($q) => $q->forAction(request('action')))
            ->when(request('entity_type'), fn ($q) => $q->forEntity(request('entity_type')))
            ->when(request('actor_id'),    fn ($q) => $q->forActor(request('actor_id')))
            ->when(request('student_id'),  fn ($q) => $q->forStudent(request('student_id')))
            ->when(request('date_from') && request('date_to'),
                fn ($q) => $q->inRange(request('date_from'), request('date_to')))
            ->when(request('search'), fn ($q) => $q->where(function ($q2) {
                $q2->where('entity_ref_no', 'like', '%' . request('search') . '%')
                    ->orWhere('description', 'like', '%' . request('search') . '%')
                    ->orWhere('actor_name', 'like', '%' . request('search') . '%')
                    ->orWhere('student_name', 'like', '%' . request('search') . '%');
            }))
            ->orderByDesc('id')
            ->paginate(50)
            ->withQueryString();

        // Build filter options
        $actionTypes = [
            AuditService::ACTION_INVOICE_PUBLISHED  => 'Invoice Published',
            AuditService::ACTION_INVOICE_CANCELLED  => 'Invoice Cancelled',
            AuditService::ACTION_PAYMENT_COLLECTED  => 'Payment Collected',
            AuditService::ACTION_CREDIT_NOTE_APPROVED => 'Credit Note Approved',
            AuditService::ACTION_DEBIT_NOTE_APPROVED  => 'Debit Note Approved',
            AuditService::ACTION_ADVANCE_RECORDED     => 'Advance Deposit Recorded',
            AuditService::ACTION_BAD_DEBT_WRITEOFF    => 'Bad Debt Write-off',
            AuditService::ACTION_BAD_DEBT_RECOVERY    => 'Bad Debt Recovery',
            AuditService::ACTION_OPENING_BALANCE_SET  => 'Opening Balance Set',
        ];

        $entityTypes = ['invoice','payment','credit_note','debit_note','advance_deposit','bad_debt','opening_balance','journal_entry'];

        $staffUsers = User::whereIn('user_type', [1, 2, 5])
            ->where('is_delete', 0)
            ->select('id', 'name')->orderBy('name')->get();

        return view('tenant.sms.admin.finance.audit.index',
            compact('logs', 'actionTypes', 'entityTypes', 'staffUsers')
        );
    }
}
