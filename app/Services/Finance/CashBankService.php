<?php

namespace App\Services\Finance;

use App\Models\Finance\ChartOfAccount;
use App\Models\Finance\JournalEntryLine;
use App\Models\OfficeAccount;
use App\Models\OfficeTransaction;
use Illuminate\Support\Facades\DB;

/**
 * CashBankService — the single source of truth for the school's real
 * cash & bank accounts.
 *
 * Principle: every real money location (cash drawer, each bank account)
 * is ONE OfficeAccount backed by ONE dedicated GL chart account (1:1).
 * Fee Management, Payroll and Office Accounting all reference the same
 * account, so the books reconcile to real bank statements.
 *
 * Code ranges in the chart of accounts:
 *   1000        Cash on Hand (the default cash drawer)
 *   1011–1099   Dedicated bank / cash accounts (one per OfficeAccount)
 */
class CashBankService
{
    /**
     * Ensure an OfficeAccount has its OWN dedicated GL chart account.
     * Creates one if missing, returns the chart_account_id.
     */
    public function ensureGlAccount(OfficeAccount $account): int
    {
        // Already has a dedicated (non-shared) GL account? keep it.
        if ($account->chart_account_id && !$this->isShared($account->chart_account_id, $account->id)) {
            return $account->chart_account_id;
        }

        return DB::transaction(function () use ($account) {
            $code = $this->nextBankCode();
            $isCash = str_contains(strtolower($account->account_name), 'cash')
                || str_contains(strtolower($account->account_name), 'drawer');

            $gl = ChartOfAccount::create([
                'code'      => $code,
                'name'      => $account->account_name . ($account->account_number ? " — A/C {$account->account_number}" : ''),
                'type'      => 'asset',
                'parent_id' => null,
                'is_system' => false,
                'is_active' => true,
            ]);

            $account->update(['chart_account_id' => $gl->id]);

            return $gl->id;
        });
    }

    /**
     * Is this GL account shared by more than one office account?
     * (Generic "1010 Bank Account" mapped to several banks = shared.)
     */
    public function isShared(int $chartAccountId, ?int $exceptOfficeAccountId = null): bool
    {
        return OfficeAccount::where('chart_account_id', $chartAccountId)
            ->when($exceptOfficeAccountId, fn ($q) => $q->where('id', '!=', $exceptOfficeAccountId))
            ->exists();
    }

    /**
     * Next free GL code in the dedicated bank range (1011–1099).
     */
    public function nextBankCode(): string
    {
        $max = ChartOfAccount::whereBetween('code', ['1011', '1099'])
            ->orderByDesc('code')->value('code');

        $next = $max ? ((int) $max) + 1 : 1011;
        return (string) $next;
    }

    /**
     * Split a shared GL account: give each office account its own GL line
     * and re-point historical journal entry lines so per-bank balances are
     * accurate. Returns the number of accounts migrated.
     */
    public function splitSharedAccounts(): int
    {
        $migrated = 0;

        // Group office accounts by their current GL account; any group >1 is shared.
        $byGl = OfficeAccount::whereNotNull('chart_account_id')->get()->groupBy('chart_account_id');

        foreach ($byGl as $glId => $accounts) {
            if ($accounts->count() < 2) {
                continue; // not shared
            }

            // Keep the first account on the original GL line; give the rest dedicated accounts.
            foreach ($accounts->skip(1) as $account) {
                $oldGl = $account->chart_account_id;
                $newGl = $this->ensureGlAccount($account); // creates dedicated, updates account

                // Re-point historical JE lines that belong to THIS office account.
                $this->repointHistory($account->id, $oldGl, $newGl);
                $migrated++;
            }
        }

        return $migrated;
    }

    /**
     * Post opening-balance journal entries for cash/bank accounts so the GL
     * reflects the real starting cash position. Without this, the ledger and
     * the cash book diverge by each account's opening balance.
     *
     *   DR <account GL>  /  CR Opening Balance Equity (3000)
     *
     * Idempotent (source = the OfficeAccount). Returns count posted.
     */
    public function postOpeningBalances(): int
    {
        $equity = ChartOfAccount::where('code', '3000')->value('id');
        if (!$equity) {
            return 0;
        }

        $accounting = app(AccountingService::class);
        $posted = 0;

        foreach (OfficeAccount::whereNotNull('chart_account_id')->get() as $acc) {
            $opening = (float) $acc->opening_balance;
            if ($opening <= 0) {
                continue;
            }

            // Skip if an opening entry already exists for this account.
            $exists = \App\Models\Finance\JournalEntry::where('source_type', OfficeAccount::class)
                ->where('source_id', $acc->id)
                ->exists();
            if ($exists) {
                continue;
            }

            try {
                $accounting->createEntry(
                    $acc->created_at ?? now(),
                    'Opening balance — ' . $acc->account_name,
                    [
                        ['account_id' => $acc->chart_account_id, 'debit' => $opening, 'credit' => 0,        'description' => 'Opening cash/bank'],
                        ['account_id' => $equity,                'debit' => 0,        'credit' => $opening, 'description' => 'Opening balance equity'],
                    ],
                    $acc
                );
                $posted++;
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::error('[CashBankService] opening balance: ' . $e->getMessage());
            }
        }

        return $posted;
    }

    /**
     * Cash & Bank Position — per real account, reconcile the GL balance
     * against the office cash-book balance, with a money-in / money-out
     * breakdown by source module.
     *
     * @return array{accounts: array, totals: array}
     */
    public function positionReport(): array
    {
        $rows = [];
        $totalGl = 0;
        $totalBook = 0;

        $accounts = OfficeAccount::with('chartAccount')->orderBy('account_name')->get();

        foreach ($accounts as $acc) {
            $glId = $acc->chart_account_id;

            $debit  = $glId ? (float) JournalEntryLine::where('chart_account_id', $glId)->sum('debit')  : 0;
            $credit = $glId ? (float) JournalEntryLine::where('chart_account_id', $glId)->sum('credit') : 0;
            $glBalance = round($debit - $credit, 2); // asset normal balance

            $book = round((float) $acc->current_balance, 2);

            $rows[] = [
                'name'        => $acc->account_name,
                'account_no'  => $acc->account_number,
                'gl_code'     => $acc->chartAccount?->code,
                'in'          => round($debit, 2),
                'out'         => round($credit, 2),
                'gl_balance'  => $glBalance,
                'book_balance'=> $book,
                'reconciled'  => abs($glBalance - $book) < 0.01,
                'variance'    => round($glBalance - $book, 2),
            ];

            $totalGl   += $glBalance;
            $totalBook += $book;
        }

        return [
            'accounts' => $rows,
            'totals'   => [
                'gl_balance'   => round($totalGl, 2),
                'book_balance' => round($totalBook, 2),
                'reconciled'   => abs($totalGl - $totalBook) < 0.01,
            ],
        ];
    }

    /**
     * Move journal entry lines from $oldGl to $newGl, but only those whose
     * source journal entry came from an OfficeTransaction of this account.
     */
    private function repointHistory(int $officeAccountId, int $oldGl, int $newGl): void
    {
        // Journal entries sourced from this office account's transactions
        $jeIds = \App\Models\Finance\JournalEntry::where('source_type', OfficeTransaction::class)
            ->whereIn('source_id', OfficeTransaction::where('office_account_id', $officeAccountId)->pluck('id'))
            ->pluck('id');

        if ($jeIds->isEmpty()) {
            return;
        }

        JournalEntryLine::whereIn('journal_entry_id', $jeIds)
            ->where('chart_account_id', $oldGl)
            ->update(['chart_account_id' => $newGl]);
    }
}
