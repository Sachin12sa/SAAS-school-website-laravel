<?php

namespace App\Services\Finance;

use App\Models\Finance\ChartOfAccount;
use App\Models\Finance\FiscalYear;
use App\Models\Finance\JournalEntry;
use App\Models\Finance\JournalEntryLine;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AccountingService
{
    /**
     * Create a balanced journal entry with lines.
     *
     * @param Carbon|string $date       Entry date (AD)
     * @param string        $description
     * @param array         $lines      Each: ['account_id' => int, 'debit' => float, 'credit' => float, 'description' => ?string]
     * @param object|null   $source     Eloquent model (morph source) or null
     * @param int|null      $academicSessionId
     */
    public function createEntry(
        Carbon|string $date,
        string $description,
        array $lines,
        ?object $source = null,
        ?int $academicSessionId = null,
    ): JournalEntry {
        $date = $date instanceof Carbon ? $date : Carbon::parse($date);

        $this->validateBalanced($lines);
        $this->validateAccountsExist($lines);

        return DB::transaction(function () use ($date, $description, $lines, $source, $academicSessionId) {
            $fiscalYear = FiscalYear::current()->first();

            $entry = JournalEntry::create([
                'entry_no' => $this->generateEntryNo(),
                'entry_date' => $date,
                'description' => $description,
                'source_type' => $source ? get_class($source) : null,
                'source_id' => $source?->id,
                'fiscal_year_id' => $fiscalYear?->id,
                'academic_session_id' => $academicSessionId,
                'created_by' => auth()->id(),
            ]);

            foreach ($lines as $line) {
                JournalEntryLine::create([
                    'tenant_id' => $entry->tenant_id,
                    'journal_entry_id' => $entry->id,
                    'chart_account_id' => $line['account_id'],
                    'debit' => $line['debit'] ?? 0,
                    'credit' => $line['credit'] ?? 0,
                    'description' => $line['description'] ?? null,
                ]);
            }

            return $entry->load('lines.account');
        });
    }

    /**
     * Validate that total debits equal total credits.
     */
    public function validateBalanced(array $lines): void
    {
        $totalDebit = 0;
        $totalCredit = 0;

        foreach ($lines as $line) {
            $totalDebit = bcadd((string) $totalDebit, (string) ($line['debit'] ?? 0), 2);
            $totalCredit = bcadd((string) $totalCredit, (string) ($line['credit'] ?? 0), 2);
        }

        if (bccomp($totalDebit, $totalCredit, 2) !== 0) {
            throw new \InvalidArgumentException(
                "Journal entry is not balanced. Debit: {$totalDebit}, Credit: {$totalCredit}"
            );
        }

        if (bccomp($totalDebit, '0', 2) === 0) {
            throw new \InvalidArgumentException('Journal entry cannot have zero totals.');
        }
    }

    /**
     * Create a reversing entry for an existing journal entry.
     */
    public function reverseEntry(int $entryId, ?string $reason = null): JournalEntry
    {
        $original = JournalEntry::with('lines')->findOrFail($entryId);

        if ($original->is_reversed) {
            throw new \RuntimeException("Journal entry {$original->entry_no} is already reversed.");
        }

        $reversedLines = $original->lines->map(fn ($line) => [
            'account_id' => $line->chart_account_id,
            'debit' => $line->credit,
            'credit' => $line->debit,
            'description' => $line->description,
        ])->toArray();

        $description = 'Reversal of ' . $original->entry_no;
        if ($reason) {
            $description .= ': ' . $reason;
        }

        return DB::transaction(function () use ($original, $description, $reversedLines) {
            $reversal = $this->createEntry(
                now(),
                $description,
                $reversedLines,
                $original->source,
                $original->academic_session_id,
            );

            $original->update([
                'is_reversed' => true,
                'reversed_by_id' => $reversal->id,
            ]);

            return $reversal;
        });
    }

    /**
     * Get the running balance for a specific account within a date range.
     * Returns: ['debit' => total, 'credit' => total, 'balance' => net]
     */
    public function getAccountBalance(
        int $accountId,
        ?Carbon $from = null,
        ?Carbon $to = null,
    ): array {
        $query = JournalEntryLine::where('chart_account_id', $accountId)
            ->whereHas('journalEntry', function ($q) use ($from, $to) {
                $q->where('is_reversed', false);
                if ($from) {
                    $q->where('entry_date', '>=', $from);
                }
                if ($to) {
                    $q->where('entry_date', '<=', $to);
                }
            });

        $totals = $query->selectRaw('COALESCE(SUM(debit), 0) as total_debit, COALESCE(SUM(credit), 0) as total_credit')
            ->first();

        $account = ChartOfAccount::find($accountId);
        $debit = (float) $totals->total_debit;
        $credit = (float) $totals->total_credit;

        // Asset & Expense accounts: normal balance is debit (debit - credit)
        // Liability, Equity & Revenue accounts: normal balance is credit (credit - debit)
        $balance = in_array($account?->type, ['asset', 'expense'])
            ? $debit - $credit
            : $credit - $debit;

        return [
            'debit' => $debit,
            'credit' => $credit,
            'balance' => round($balance, 2),
        ];
    }

    /**
     * Generate a trial balance for a fiscal year.
     * Returns a collection of accounts with their debit/credit totals.
     */
    public function getTrialBalance(?int $fiscalYearId = null): Collection
    {
        $query = DB::table('journal_entry_lines as jel')
            ->join('journal_entries as je', 'jel.journal_entry_id', '=', 'je.id')
            ->join('chart_of_accounts as coa', 'jel.chart_account_id', '=', 'coa.id')
            ->where('je.is_reversed', false);

        if (tenancy()->initialized) {
            $query->where('je.tenant_id', tenant('id'));
        }

        if ($fiscalYearId) {
            $query->where('je.fiscal_year_id', $fiscalYearId);
        }

        return $query->groupBy('coa.id', 'coa.code', 'coa.name', 'coa.type')
            ->select([
                'coa.id',
                'coa.code',
                'coa.name',
                'coa.type',
                DB::raw('COALESCE(SUM(jel.debit), 0) as total_debit'),
                DB::raw('COALESCE(SUM(jel.credit), 0) as total_credit'),
            ])
            ->orderBy('coa.code')
            ->get()
            ->map(function ($row) {
                $row->balance = in_array($row->type, ['asset', 'expense'])
                    ? round($row->total_debit - $row->total_credit, 2)
                    : round($row->total_credit - $row->total_debit, 2);
                return $row;
            });
    }

    private function generateEntryNo(): string
    {
        $latest = JournalEntry::orderByDesc('id')->first();
        $sequence = $latest ? ((int) substr($latest->entry_no, 3)) + 1 : 1;
        return 'JE-' . str_pad($sequence, 6, '0', STR_PAD_LEFT);
    }

    private function validateAccountsExist(array $lines): void
    {
        $accountIds = array_unique(array_column($lines, 'account_id'));
        $existing = ChartOfAccount::whereIn('id', $accountIds)->active()->pluck('id')->toArray();
        $missing = array_diff($accountIds, $existing);

        if (!empty($missing)) {
            throw new \InvalidArgumentException(
                'Invalid or inactive chart account IDs: ' . implode(', ', $missing)
            );
        }
    }
}
