<?php

namespace App\Jobs;

use App\Services\PayrollService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class GenerateEmployeePayslip implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries   = 3;
    public int $timeout = 60;

    public function __construct(
        public readonly int $employeeId,
        public readonly string $period
    ) {}

    public function handle(PayrollService $service): void
    {
        $service->generateForEmployee($this->employeeId, $this->period);
    }

    public function failed(\Throwable $e): void
    {
        Log::error("Payslip generation failed for employee {$this->employeeId} / {$this->period}: {$e->getMessage()}");
    }
}
