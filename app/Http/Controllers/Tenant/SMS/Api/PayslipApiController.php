<?php

namespace App\Http\Controllers\Tenant\SMS\Api;

use App\Http\Controllers\Controller;
use App\Models\StaffPayslip;
use App\Traits\ApiResponse;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PayslipApiController extends Controller
{
    use ApiResponse;

    /**
     * GET /api/v1/payslip
     * List last 12 payslips for the authenticated user.
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $user = $request->user();

            $payslips = StaffPayslip::where('employee_id', $user->id)
                ->orderByDesc('salary_year')
                ->orderByDesc('salary_month')
                ->limit(12)
                ->get();

            $data = $payslips->map(function ($p) {
                return [
                    'id'               => $p->id,
                    'payslip_no'       => $p->payslip_no,
                    'month_label'      => Carbon::createFromDate((int) $p->salary_year, (int) $p->salary_month, 1)->format('F Y'),
                    'net_salary'       => (float) $p->net_salary,
                    'total_earnings'   => (float) $p->total_earnings,
                    'total_deductions' => (float) $p->total_deductions,
                    'status'           => $p->status,
                    'payment_date'     => $p->payment_date?->format('Y-m-d'),
                ];
            });

            return $this->success(['payslips' => $data]);
        } catch (\Throwable $e) {
            return $this->error('Failed to fetch payslips: ' . $e->getMessage(), 500);
        }
    }

    /**
     * GET /api/v1/payslip/{id}
     * Single payslip detail with items (earnings + deductions).
     */
    public function show(Request $request, int $id): JsonResponse
    {
        try {
            $user = $request->user();

            $payslip = StaffPayslip::with('items')
                ->where('employee_id', $user->id)
                ->find($id);

            if (! $payslip) {
                return $this->error('Payslip not found.', 404);
            }

            $items = $payslip->items->map(fn ($item) => [
                'type'   => $item->type,   // earning | deduction
                'label'  => $item->title,
                'amount' => (float) $item->amount,
            ]);

            return $this->success([
                'id'                  => $payslip->id,
                'payslip_no'          => $payslip->payslip_no,
                'month_label'         => Carbon::createFromDate((int) $payslip->salary_year, (int) $payslip->salary_month, 1)->format('F Y'),
                'salary_year'         => $payslip->salary_year,
                'salary_month'        => $payslip->salary_month,
                'salary_from'         => $payslip->salary_from?->format('Y-m-d'),
                'salary_to'           => $payslip->salary_to?->format('Y-m-d'),
                'basic_salary'        => (float) $payslip->basic_salary,
                'overtime_hours'      => (float) ($payslip->overtime_hours ?? 0),
                'overtime_amount'     => (float) ($payslip->overtime_amount ?? 0),
                'total_earnings'      => (float) $payslip->total_earnings,
                'total_deductions'    => (float) $payslip->total_deductions,
                'advance_deduction'   => (float) ($payslip->advance_deduction ?? 0),
                'net_salary'          => (float) $payslip->net_salary,
                'payment_method'      => $payslip->payment_method,
                'transaction_id'      => $payslip->transaction_id,
                'payment_date'        => $payslip->payment_date?->format('Y-m-d'),
                'status'              => $payslip->status,
                'remarks'             => $payslip->remarks,
                'items'               => $items,
            ]);
        } catch (\Throwable $e) {
            return $this->error('Failed to fetch payslip: ' . $e->getMessage(), 500);
        }
    }
}
