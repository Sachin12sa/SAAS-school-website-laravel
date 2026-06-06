<?php

namespace App\Services\Finance;

use App\Models\Finance\FeeConfig;

class FeeConfigService
{
    public function get(string $key, mixed $default = null): mixed
    {
        return FeeConfig::get($key, $default);
    }

    public function getBool(string $key, bool $default = false): bool
    {
        return FeeConfig::getBool($key, $default);
    }

    public function set(string $key, mixed $value): void
    {
        FeeConfig::set($key, $value);
    }

    public function getAll(): array
    {
        return FeeConfig::all()
            ->pluck('value', 'key')
            ->toArray();
    }

    /**
     * Bulk-update multiple config keys at once.
     */
    public function updateBulk(array $configs): void
    {
        foreach ($configs as $key => $value) {
            $this->set($key, $value);
        }
    }

    /**
     * Seed default config values for a new tenant (idempotent).
     */
    public function seedDefaults(): void
    {
        $defaults = [
            'enforce_invoice_first' => 'true',
            'auto_apply_advance_deposits' => 'true',
            'lock_paid_invoices' => 'true',
            'allow_advance_overdraft' => 'false',
            'auto_apply_partial_to_oldest' => 'true',
            'invoice_prefix' => 'INV',
            'receipt_prefix' => 'RCPT',
            'credit_note_prefix' => 'CN',
            'debit_note_prefix' => 'DN',
        ];

        foreach ($defaults as $key => $value) {
            FeeConfig::firstOrCreate(
                ['key' => $key],
                ['value' => $value]
            );
        }
    }
}
