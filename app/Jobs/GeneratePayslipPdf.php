<?php

namespace App\Jobs;

use App\Models\StaffPayslip;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class GeneratePayslipPdf implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries   = 2;
    public int $timeout = 90;

    public function __construct(public readonly int $payslipId) {}

    public function handle(): void
    {
        $payslip = StaffPayslip::with(['employee', 'earnings', 'deductions'])->findOrFail($this->payslipId);

        $pdf  = Pdf::loadView('tenant.sms.admin.payroll.payslip_pdf', compact('payslip'));
        $path = 'payslips/' . tenant('id') . '/' . $payslip->payslip_no . '.pdf';

        Storage::disk('public')->put($path, $pdf->output());

        $payslip->update(['pdf_path' => $path]);
    }

    public function failed(\Throwable $e): void
    {
        Log::error("PDF generation failed for payslip {$this->payslipId}: {$e->getMessage()}");
    }
}
