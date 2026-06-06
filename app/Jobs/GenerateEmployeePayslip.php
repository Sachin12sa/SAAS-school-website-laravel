<?php

namespace App\Jobs;

use App\Models\Tenant;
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

    /**
     * @param int    $employeeId  The employee user ID
     * @param string $period      e.g. "2026-05"
     * @param string $tenantId    Audit Q1 FIX: tenant ID must be stored in the job payload
     *                            so the queue worker can initialize tenancy before any queries.
     *                            Without this, User::findOrFail() runs without tenant context
     *                            and either returns nothing or queries the wrong school's data.
     */
    public function __construct(
        public readonly int    $employeeId,
        public readonly string $period,
        public readonly string $tenantId = '',
    ) {}

    public function handle(PayrollService $service): void
    {
        // Audit Q1 FIX: initialize tenancy so all Eloquent queries are scoped correctly
        if ($this->tenantId) {
            $tenant = Tenant::find($this->tenantId);
            if (! $tenant) {
                Log::error("GenerateEmployeePayslip: tenant {$this->tenantId} not found. Aborting.");
                return;
            }
            tenancy()->initialize($tenant);
        }

        try {
            $service->generateForEmployee($this->employeeId, $this->period);
        } finally {
            // Always end tenancy so worker is clean for the next job
            if ($this->tenantId) {
                tenancy()->end();
            }
        }
    }

    public function failed(\Throwable $e): void
    {
        Log::error("Payslip generation failed for employee {$this->employeeId} / {$this->period}", [
            'tenant_id' => $this->tenantId,
            'error'     => $e->getMessage(),
        ]);

        if ($this->tenantId) {
            try { tenancy()->end(); } catch (\Throwable) {}
        }
    }
}
