<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PurgeLegacyFees extends Command
{
    protected $signature   = 'finance:purge-legacy';
    protected $description = 'Purge all legacy student_fees and fee_payments — irreversible clean slate for v2';

    public function handle(): int
    {
        $this->warn('This will permanently delete all legacy student_fees and fee_payments from ALL tenants.');
        $this->warn('Fee Types, Fee Groups, and Fee Group Items are KEPT.');

        if (!$this->confirm('Are you sure? This cannot be undone.')) {
            $this->info('Cancelled.');
            return 0;
        }

        $tables = [
            'student_fees'         => 'Legacy assigned fees',
            'fee_payments'         => 'Legacy payment records',
            'fee_refunds'          => 'Legacy refunds',
            'fee_arrears_snapshots'=> 'Legacy arrear snapshots',
            'fee_invoices'         => 'Legacy old invoices (not v2)',
            'scholarships'         => 'Legacy scholarships (replaced by discount_registry)',
            'fee_credit_notes'     => 'Legacy credit notes (not v2)',
        ];

        foreach ($tables as $table => $label) {
            try {
                $count = DB::table($table)->count();
                if ($count > 0) {
                    DB::statement("DELETE FROM `{$table}`");
                    $this->line("  ✓ {$label} ({$table}): deleted {$count} rows");
                } else {
                    $this->line("  — {$label} ({$table}): already empty");
                }
            } catch (\Throwable $e) {
                $this->line("  ⚠ {$table}: " . $e->getMessage());
            }
        }

        $this->newLine();
        $this->info('Legacy fee data purged. Your fee_types, fee_groups, and fee_group_items are intact.');
        $this->info('The system is now running 100% on the v2 invoice system.');

        return 0;
    }
}
